<?php

declare(strict_types=1);

namespace Network\Core\UI;

use Ramsey\Uuid\Uuid;
use Network\Core\Main;
use pocketmine\entity\Entity;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\BossEventPacket;
use pocketmine\network\mcpe\protocol\RemoveObjectivePacket;
use pocketmine\network\mcpe\protocol\SetDisplayObjectivePacket;
use pocketmine\network\mcpe\protocol\SetScorePacket;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\network\mcpe\protocol\types\entity\LongMetadataProperty;
use pocketmine\network\mcpe\protocol\types\BossBarColor;
use pocketmine\network\mcpe\protocol\types\BossBarOverlay;
use pocketmine\network\mcpe\protocol\types\ScorePacketEntry;
use pocketmine\network\mcpe\protocol\types\ScorePacketEntryAction;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;

/**
 * Persistent per-player sidebar scoreboard + event bossbar.
 *
 * Rebuilt from the public CosmicPE wiki (wiki.cosmicpe.me/wiki/Getting_Started):
 * on CosmicPE a player runs /scoreboard, picks the Default template and gets a
 * sidebar showing their live balance, and the same scoreboard can track XP,
 * armor durability, TPS, ping and more; coordinates come from the Cosmic
 * Settings "Display Coordinates: Always" HUD option. We ship the same fields
 * pre-enabled for everyone instead of making each player build the board by
 * hand: live balance, XP level, faction (+ level / /f top points), live
 * coordinates, online count, and a KOTH line. Envoy/KOTH countdowns are NOT
 * shown: FactionCampaignService keeps nextEnvoyTick/nextKothTick and the live
 * KOTH capture progress private with no public getter, so there is no honest
 * countdown to display (see getEventLine()).
 *
 * Only values that already exist in the plugin are shown. There is no rank
 * line: the wiki says every player starts as Trainee, but this plugin has no
 * rank service, so no rank is invented. There is no faction-power line:
 * faction power lives in FactionTerritoryService::$state with no public
 * getter (only showPower(), which prints it to chat).
 *
 * Layout is fixed (scores 12..2) so updates are per-line diffs: one
 * SetScorePacket TYPE_CHANGE per changed line, no objective re-creation and
 * no sidebar flicker. Lines are built top-to-bottom and must stay unique.
 *
 * UPDATE 2026-12-11 (ranks/quests/kits/settings): this service now IS the
 * single scoreboard authority and reads PlayerSettingsService for per-player
 * customisation (/scoreboard on|off, /scoreboard toggle <line>, /settings):
 * the rank line (RankService) and Quest Token line (QuestService) were added
 * once those services existed, so the stale "no rank service" note above no
 * longer applies. Armor durability / TPS / ping lines are still not offered:
 * this plugin has no honest source for them. A disabled line keeps its
 * score slot empty (never a fabricated value); a disabled scoreboard
 * removes the objective entirely.
 */
final class ScoreboardService extends Task{

    private const OBJECTIVE = "originalnetwork";
    private const TITLE = "§6§lORIGINAL NETWORK";

    /** Toggleable scoreboard lines: settings key => label. */
    public const LINE_LABELS = [
        "line_rank" => "Rank",
        "line_balance" => "Balance",
        "line_xp" => "XP level",
        "line_faction" => "Faction",
        "line_coords" => "Coordinates",
        "line_koth" => "KOTH status",
        "line_online" => "Online count",
        "line_tokens" => "Quest Tokens",
    ];

    /** @var array<string, array<int, string>> uuid => [score => line] */
    private array $lines = [];

    /** @var array<string, int> uuid => bossbar actor unique id */
    private array $bossBars = [];

    /** @var array<string, bool> uuids already warned about after a send failure */
    private array $warned = [];

    public function __construct(private Main $plugin){}

    // -- Per-player customisation (/scoreboard, /settings) --------------------

    public function isEnabled(Player $player) : bool{
        return $this->plugin->getPlayerSettings()->isScoreboardEnabled($player->getUniqueId()->toString());
    }

    public function setEnabled(Player $player, bool $enabled) : void{
        $this->plugin->getPlayerSettings()->set($player->getUniqueId()->toString(), \Network\Core\Player\PlayerSettingsService::KEY_SCOREBOARD, $enabled);
        $this->refreshNow($player);
    }

    public function isLineEnabled(Player $player, string $lineKey) : bool{
        return $this->plugin->getPlayerSettings()->isLineEnabled($player->getUniqueId()->toString(), $lineKey);
    }

    public function setLineEnabled(Player $player, string $lineKey, bool $enabled) : void{
        if(!isset(self::LINE_LABELS[$lineKey])){
            return;
        }
        $this->plugin->getPlayerSettings()->set($player->getUniqueId()->toString(), $lineKey, $enabled);
        $this->refreshNow($player);
    }

    /** Force a full rebuild for one player (after a settings change). */
    public function refreshNow(Player $player) : void{
        if(!$player->isOnline()){
            return;
        }
        try{
            $this->refresh($player, true);
        }catch(\Throwable $exception){
            $this->warnOnce($player, $exception);
        }
    }

    /** Show (or refresh) the scoreboard for a player. Idempotent. */
    public function start(Player $player) : void{
        if(!$player->isOnline()){
            return;
        }
        try{
            $this->refresh($player, true);
        }catch(\Throwable $exception){
            $this->warnOnce($player, $exception);
        }
    }

    /** Remove the scoreboard and any bossbar for a player (call on quit). */
    public function remove(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $this->hideBossBar($player);
        unset($this->lines[$uuid], $this->warned[$uuid]);
        $this->plugin->getPlayerSettings()->forget($uuid);
        if(!$player->isOnline()){
            return;
        }
        try{
            $player->getNetworkSession()->sendDataPacket(RemoveObjectivePacket::create(self::OBJECTIVE));
        }catch(\Throwable){
            // Player is leaving anyway; nothing useful to do with a failure.
        }
    }

    public function onRun() : void{
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            try{
                $this->refresh($player, false);
            }catch(\Throwable $exception){
                $this->warnOnce($player, $exception);
            }
        }
        // Prune tracking for players who left without onPlayerQuit firing.
        foreach(array_keys($this->lines) as $uuid){
            if($this->plugin->getServer()->getPlayerByUUID(Uuid::fromString($uuid)) === null){
                unset($this->lines[$uuid], $this->warned[$uuid]);
            }
        }
        $this->syncKothBossBar();
    }

    /**
     * @param bool $forceFull when true, (re)create the objective and send every line
     */
    private function refresh(Player $player, bool $forceFull) : void{
        $uuid = $player->getUniqueId()->toString();
        $settings = $this->plugin->getPlayerSettings();
        if(!$settings->isScoreboardEnabled($uuid)){
            if(isset($this->lines[$uuid])){
                unset($this->lines[$uuid]);
                $player->getNetworkSession()->sendDataPacket(RemoveObjectivePacket::create(self::OBJECTIVE));
            }
            return;
        }
        $new = $this->buildLines($player);
        $previous = $this->lines[$uuid] ?? null;
        $session = $player->getNetworkSession();

        if($previous === null || $forceFull){
            $session->sendDataPacket(SetDisplayObjectivePacket::create(
                SetDisplayObjectivePacket::DISPLAY_SLOT_SIDEBAR,
                self::OBJECTIVE,
                self::TITLE,
                "dummy",
                SetDisplayObjectivePacket::SORT_ORDER_DESCENDING
            ));
            $entries = [];
            foreach($new as $score => $text){
                $entries[] = $this->entry($score, $text);
            }
            if($entries !== []){
                $session->sendDataPacket(SetScorePacket::create($entries));
            }
            $this->lines[$uuid] = $new;
            return;
        }

        $changes = [];
        $removals = [];
        foreach($new as $score => $text){
            if(($previous[$score] ?? null) !== $text){
                $changes[] = $this->entry($score, $text);
            }
        }
        foreach($previous as $score => $text){
            if(!isset($new[$score])){
                $entry = new ScorePacketEntry();
                $entry->scoreboardId = $score;
                $entry->objectiveName = self::OBJECTIVE;
                $entry->score = $score;
                $entry->action = ScorePacketEntryAction::REMOVE;
                $entry->customName = $text;
                $removals[] = $entry;
            }
        }
        if($changes !== []){
            $session->sendDataPacket(SetScorePacket::create($changes));
        }
        if($removals !== []){
            $session->sendDataPacket(SetScorePacket::create($removals));
        }
        $this->lines[$uuid] = $new;
    }

    private function entry(int $score, string $text) : ScorePacketEntry{
        $entry = new ScorePacketEntry();
        $entry->scoreboardId = $score;
        $entry->objectiveName = self::OBJECTIVE;
        $entry->score = $score;
        $entry->action = ScorePacketEntryAction::CHANGE_FAKE_PLAYER;
        $entry->customName = $text;
        return $entry;
    }

    /**
     * Fixed layout, scores 13..2, top to bottom. Every value comes from an
     * existing service or a vanilla Player getter; a missing value changes
     * the text, never the layout. Lines disabled in /settings or
     * /scoreboard keep their score slot empty.
     *
     * @return array<int, string> [score => line]
     */
    /**
     * Screenshot layout (docs/reference/scoreboard-chat-2018-11-16.jpg,
     * CosmicPE 16/11/2018), in order, top to bottom:
     *   name (aqua) + date (white) — "Syke 11/16"
     *   "Account" (green) + account name
     *   "Balance" (gold) + $1,596,850
     *   "XP" (aqua) + 66,272 (total XP, not level)
     *   "KDR" (red) + 10.36 [114:11]
     *   "Faction" (yellow) + 1 / 3 (members online / total)
     * The red numbers down the screenshot's right edge are the
     * scoreboard's own line numbers — not copied as text. The 2018
     * date and the Windows taskbar are the screenshot, not the game.
     * Optional lines (rank, coords, KOTH, online, tokens, footer)
     * sit BELOW the screenshot block, in the same score slots.
     * Pure so tests can assert the exact order/labels/colours.
     */
    public static function screenshotLines(string $name, string $date, int $balance, int $xp, int $kills, int $deaths, ?string $factionName, int $onlineMembers, int $totalMembers) : array{
        $lines = [];
        $lines[12] = "§b" . $name . " §f" . $date;
        $lines[11] = "§aAccount §f" . $name;
        $lines[10] = "§6Balance §f$" . number_format($balance);
        $lines[9] = "§bXP §f" . number_format($xp);
        $lines[8] = "§cKDR §f" . \Network\Core\Player\PlayerKdrService::formatKdr($kills, $deaths);
        $lines[7] = $factionName !== null
            ? "§eFaction §f" . $factionName . " §7" . $onlineMembers . " / " . $totalMembers
            : "§eFaction §8None";
        return $lines;
    }

    private function buildLines(Player $player) : array{
        $uuid = $player->getUniqueId()->toString();
        $pos = $player->getPosition();
        $settings = $this->plugin->getPlayerSettings();
        $show = static fn(string $lineKey) : bool => $settings->isLineEnabled($uuid, $lineKey);

        $boss = $this->plugin->getFactionCampaign()->activeBossInfo();
        if($boss !== null){
            // Screenshot ref-10 boss scoreboard.
            $dealt = (float)($boss["damage"][$uuid] ?? 0);
            return [
                6 => "§b§l" . $boss["name"],
                5 => "§cHealth",
                4 => "§c" . number_format((float)$boss["health"], 1),
                3 => "§aDamage Dealt",
                2 => "§a" . ($dealt > 0 ? number_format($dealt, 1) : "-"),
                1 => "§eMinions",
                0 => "§e" . (int)$boss["minions"],
            ];
        }
        $lines = [13 => "§8§m------------------"];
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($uuid);
        $kdr = $this->plugin->getPlayerKdr()->kdrFor($uuid);
        $onlineMembers = 0; $totalMembers = 0;
        if($faction !== null){
            $members = $this->plugin->getDatabase()->getFactionMembers((string)$faction["faction_id"]);
            $totalMembers = count($members);
            foreach($members as $memberUuid){
                if($this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString((string)$memberUuid)) !== null){ $onlineMembers++; }
            }
        }
        foreach(self::screenshotLines($player->getName(), gmdate("n/j"), $this->plugin->getEconomy()->balance($uuid), $player->getXpManager()->getCurrentTotalXp(), (int)$kdr["kills"], (int)$kdr["deaths"], $faction !== null ? (string)$faction["name"] : null, $onlineMembers, $totalMembers) as $score => $line){
            // The screenshot block is the default layout; the player's
            // /scoreboard toggles still hide Balance / XP / Faction.
            if($score === 10 && !$show("line_balance")){ continue; }
            if($score === 9 && !$show("line_xp")){ continue; }
            if($score === 7 && !$show("line_faction")){ continue; }
            $lines[$score] = $line;
        }
        if($show("line_rank")){
            $lines[6] = "§7Rank: §b" . \Network\Core\Player\RankService::displayName($this->plugin->getRanks()->getRank($uuid));
        }
        if($show("line_coords") && $settings->get($uuid, \Network\Core\Player\PlayerSettingsService::KEY_COORDINATES) === "always"){
            $lines[5] = "§7Coords: §f" . (int)floor($pos->x) . " " . (int)floor($pos->y) . " " . (int)floor($pos->z);
        }
        if($show("line_koth")){
            $lines[4] = $this->getEventLine();
        }
        if($show("line_online")){
            $lines[3] = "§7Online: §f" . count($this->plugin->getServer()->getOnlinePlayers());
        }
        if($show("line_tokens")){
            $lines[2] = "§7Quest Tokens: §e" . $this->plugin->getQuests()->tokens($uuid);
        }
        $lines[1] = "§e/menu §7· §e/spawn §7· §e/wild §7· §e/daily";
        krsort($lines);
        return $lines;
    }

    /**
     * KOTH state line. The wiki KOTH is a daily event: capture the control
     * point for 15 minutes (milestones at 10/5/2/1/0:30). Our campaign service
     * only exposes isKothActive() — no next-start countdown and no live
     * capture percentage — so the board shows ACTIVE vs idle, never a
     * fabricated timer. Adding a countdown needs public getters for
     * nextKothTick/nextEnvoyTick in FactionCampaignService.
     */
    private function getEventLine() : string{
        if($this->plugin->getFactionCampaign()->isKothActive()){
            return "§6KOTH: §aACTIVE";
        }
        return "§6KOTH: §7—";
    }

    // -- Event bossbar -------------------------------------------------------

    /**
     * While KOTH is running, every online player gets a bossbar announcing
     * it; it is hidden again when the event ends. The bar is title-only:
     * without a public KOTH capture-progress getter there is no honest
     * percentage to show, so it stays full. Wire a real percentage here
     * once FactionCampaignService exposes the leading team's progress.
     * Envoy has no public state at all (no active/envoy-count getter), so
     * no envoy bossbar is attempted — the campaign service already
     * broadcasts envoy drops in chat and with a title.
     */
    private function syncKothBossBar() : void{
        $boss = $this->plugin->getFactionCampaign()->activeBossInfo();
        if($boss !== null){
            foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
                $this->showBossBar($player, "§b" . $boss["title"], (float)$boss["health"] / max(1.0, (float)$boss["max_health"]));
            }
            return;
        }
        $active = $this->plugin->getFactionCampaign()->isKothActive();
        foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($active){
                $this->showBossBar($player, "§6KING OF THE HILL §7— capture the central beacon!", 1.0);
            }else{
                $this->hideBossBar($player);
            }
        }
    }

    /**
     * Minimal bossbar helper: one invisible, far-below-the-world actor per
     * player, driven with BossEventPackets. Packet sends are guarded so a
     * protocol mismatch can never break the scoreboard task or the player.
     * NOTE: the bossbar packets could not be verified against the live
     * Axolotl-PM jar on this machine (no server runtime here) — confirm
     * in-game on Shaakir's server that the bar appears during KOTH.
     */
    public function showBossBar(Player $player, string $title, float $percent) : void{
        if(!$player->isOnline()){
            return;
        }
        $uuid = $player->getUniqueId()->toString();
        $percent = max(0.0, min(1.0, $percent));
        try{
            $actorId = $this->bossBars[$uuid] ?? null;
            $firstShow = $actorId === null;
            if($firstShow){
                $actorId = Entity::nextRuntimeId();
                $pos = $player->getPosition();
                $player->getNetworkSession()->sendDataPacket(AddActorPacket::create(
                    $actorId,
                    $actorId,
                    "minecraft:slime",
                    new Vector3($pos->x, $pos->y - 30.0, $pos->z),
                    null,
                    0.0, 0.0, 0.0, 0.0,
                    [],
                    [EntityMetadataProperties::FLAGS => new LongMetadataProperty(1 << EntityMetadataFlags::INVISIBLE)],
                    []
                ));
                $this->bossBars[$uuid] = $actorId;
            }
            // BossEventPacket in bedrock-protocol 64 has no playerActorUniqueId
            // or darkenScreen fields, and color/overlay are BossBarColor /
            // BossBarOverlay enums (not ints). Use the factory methods with
            // the same colours the old code used (PINK = 0, PROGRESS = 0).
            $packet = $firstShow
                ? BossEventPacket::show($actorId, $title, $percent, BossBarColor::PINK, BossBarOverlay::PROGRESS)
                : BossEventPacket::healthPercent($actorId, $percent);
            $player->getNetworkSession()->sendDataPacket($packet);
            if($firstShow){
                // Title is carried by SHOW, but send an explicit TITLE update
                // too: some clients only refresh the text on TYPE_TITLE.
                $player->getNetworkSession()->sendDataPacket(BossEventPacket::title($actorId, $title));
            }
        }catch(\Throwable $exception){
            $this->warnOnce($player, $exception);
        }
    }

    public function hideBossBar(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        $actorId = $this->bossBars[$uuid] ?? null;
        if($actorId === null){
            return;
        }
        unset($this->bossBars[$uuid]);
        if(!$player->isOnline()){
            return;
        }
        try{
            $player->getNetworkSession()->sendDataPacket(BossEventPacket::hide($actorId));
        }catch(\Throwable){
            // Cosmetic only; never fail the caller over a bossbar hide.
        }
    }

    private function warnOnce(Player $player, \Throwable $exception) : void{
        $uuid = $player->getUniqueId()->toString();
        if(isset($this->warned[$uuid])){
            return;
        }
        $this->warned[$uuid] = true;
        $this->plugin->getLogger()->warning("Scoreboard update failed for " . $player->getName() . ": " . $exception->getMessage());
    }
}
