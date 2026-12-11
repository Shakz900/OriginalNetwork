<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\KitService;
use pocketmine\block\VanillaBlocks;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * /kit starter — daily starter kit (24h cooldown, persisted via PlayerDataService).
 * /kit g <name> | /kit v <name> | /kit m <name> | /kit c <name> — claim a
 *   G-Kit / V-Kit / M-Kit / C-Kit (wiki: kits need their Gem first — buy
 *   gems with Quest Tokens in /quest shop; see KitService for wiki facts
 *   and plugin defaults). V-Kits can level up on redeem (wiki formula).
 * /kit rank — claim your rank kit (wiki: each rank has a Tier #N /kit).
 * /kit list — show unlocked kits and cooldowns.
 * /kit c upgrade <name> — spend 2 Quest Tokens for one C-Kit upgrade slot
 *   (PLUGIN DEFAULT price; wiki: C-Kits use Custom Kit Upgrades).
 * /kit c preview <name> — preview a C-Kit's gear at its current upgrades.
 */
final class KitCommand extends Command{

    public const COOLDOWN_SECONDS = 86400;
    public const SPECIAL_CHEST_NAME = "§6Special Chest";
    public const SPECIAL_CHEST_LORE = "Right-click to open — chance of a spawner!";

    public function __construct(private Main $plugin){
        parent::__construct("kit", "Claim your daily starter kit and unlocked G/V/M/C kits", "/kit starter | /kit g|v|m|c <name> | /kit rank | /kit list");
        $this->setPermission("originalnetwork.command");
    }

    /** The Special Chest item given by /kit starter; opened via PlayerListener. */
    public static function makeSpecialChest() : Item{
        return VanillaBlocks::CHEST()->asItem()
            ->setCustomName(self::SPECIAL_CHEST_NAME)
            ->setLore([self::SPECIAL_CHEST_LORE]);
    }

    /** @return list<Item> */
    public static function makeStarterKit() : array{
        return [
            VanillaItems::COOKED_BEEF()->setCount(16),
            VanillaItems::BREAD()->setCount(32),
            VanillaBlocks::COBBLESTONE()->asItem()->setCount(64),
            VanillaBlocks::OAK_PLANKS()->asItem()->setCount(64),
            self::makeSpecialChest(),
        ];
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command is player-only.");
            return true;
        }
        $sub = strtolower($args[0] ?? "starter");
        if($sub === "list"){
            return $this->listKits($sender);
        }
        if($sub === "rank"){
            return $this->claimRankKit($sender);
        }
        if(in_array($sub, [KitService::TYPE_G, KitService::TYPE_V, KitService::TYPE_M, KitService::TYPE_C], true)){
            // Wiki (Milestones): G-Kits from SOTW, V-Kits day 3, M-Kits
            // day 7, C-Kits day 10. Claiming, upgrading or previewing a
            // locked kit type is blocked with the unlock time.
            if(!$this->plugin->getMilestones()->isKitTypeUnlocked($sub)){
                $milestoneId = \Network\Core\World\MilestoneService::KIT_MILESTONES[$sub];
                $sender->sendMessage("§c" . strtoupper($sub) . "-Kits are not unlocked yet. " . $this->plugin->getMilestones()->unlockMessage($milestoneId));
                return true;
            }
            if($sub === KitService::TYPE_C && strtolower($args[1] ?? "") === "upgrade"){
                return $this->upgradeCKit($sender, strtolower($args[2] ?? ""));
            }
            if($sub === KitService::TYPE_C && strtolower($args[1] ?? "") === "preview"){
                return $this->previewCKit($sender, strtolower($args[2] ?? ""));
            }
            return $this->claimKit($sender, $sub, strtolower($args[1] ?? ""));
        }
        if($sub !== "starter"){
            $sender->sendMessage("§cUsage: /kit starter | /kit g|v|m|c <name> | /kit rank | /kit list");
            return true;
        }
        return $this->claimStarter($sender);
    }

    private function claimStarter(Player $player) : bool{
        $uuid = $player->getUniqueId()->toString();
        $lastClaimed = $this->plugin->getPlayerData()->getKitClaimedAt($uuid);
        $remaining = self::COOLDOWN_SECONDS - (time() - $lastClaimed);
        if($lastClaimed > 0 && $remaining > 0){
            $hours = (int)floor($remaining / 3600);
            $minutes = (int)floor(($remaining % 3600) / 60);
            $player->sendMessage("§cYour starter kit is on cooldown. Come back in §f" . $hours . "h " . $minutes . "m§c.");
            return true;
        }
        $this->plugin->getPlayerData()->setKitClaimedAt($uuid, time());
        $dropped = $this->giveItems($player, self::makeStarterKit());
        $player->sendMessage("§aStarter kit claimed! §716 cooked beef, 32 bread, 64 cobblestone, 64 oak planks and a §6Special Chest§7.");
        if($dropped > 0){
            $player->sendMessage("§eYour inventory was full, so " . $dropped . " item stack(s) dropped at your feet.");
        }
        $this->plugin->getQuests()->recordEvent($uuid, \Network\Core\Player\QuestService::EVENT_KIT_CLAIM, 1);
        return true;
    }

    private function claimKit(Player $player, string $type, string $name) : bool{
        if($name === ""){
            $player->sendMessage("§cUsage: /kit " . $type . " <name> — see §f/kit list§c.");
            return true;
        }
        $uuid = $player->getUniqueId()->toString();
        $kits = $this->plugin->getKits();
        $kitId = KitService::kitId($type, $name);
        $row = $kits->getUnlock($uuid, $kitId);
        if($row === null){
            $player->sendMessage("§cYou have not unlocked " . KitService::displayName($kitId) . " yet. Buy its gem in §f/quest shop§c.");
            return true;
        }
        $cooldown = KitService::cooldownSeconds($type, (int)$row["level"]);
        $remaining = KitService::cooldownRemaining((int)$row["last_claimed_at"], $cooldown, time());
        if($remaining > 0){
            $player->sendMessage("§c" . KitService::displayName($kitId) . " is on cooldown. Come back in §f" . $this->formatDuration($remaining) . "§c.");
            return true;
        }
        $level = (int)$row["level"];
        $items = KitService::buildItems(KitService::contents($type, $name, $level, (int)$row["upgrades"]));
        $kits->setLastClaimed($uuid, $kitId, time());
        $dropped = $this->giveItems($player, $items);
        $message = "§a" . KitService::displayName($kitId) . " claimed!";
        if($type === KitService::TYPE_V && $level < KitService::MAX_V_LEVEL){
            // Wiki: chance to level up on redeem is [1 - (level / 10)] * 100%.
            if(KitService::vKitLevelsUp($level, mt_rand() / mt_getrandmax())){
                $kits->setLevel($uuid, $kitId, $level + 1);
                $message .= " §6It levelled up to level " . ($level + 1) . "!";
            }
        }
        $player->sendMessage($message);
        if($dropped > 0){
            $player->sendMessage("§eYour inventory was full, so " . $dropped . " item stack(s) dropped at your feet.");
        }
        $this->plugin->getQuests()->recordEvent($uuid, \Network\Core\Player\QuestService::EVENT_KIT_CLAIM, 1);
        return true;
    }

    private function claimRankKit(Player $player) : bool{
        $uuid = $player->getUniqueId()->toString();
        $rank = $this->plugin->getRanks()->getRank($uuid);
        $tier = \Network\Core\Player\RankService::tier($rank);
        $key = "rank:" . $rank;
        $kits = $this->plugin->getKits();
        $row = $kits->getUnlock($uuid, $key);
        if($row === null){
            // Rank kits come with the rank (wiki) — no gem needed.
            $kits->unlock($uuid, $key);
            $row = $kits->getUnlock($uuid, $key);
        }
        if($row === null){
            $player->sendMessage("§cCould not set up your rank kit.");
            return true;
        }
        $remaining = KitService::cooldownRemaining((int)$row["last_claimed_at"], KitService::RANK_COOLDOWN_SECONDS, time());
        if($remaining > 0){
            $player->sendMessage("§cYour rank kit is on cooldown. Come back in §f" . $this->formatDuration($remaining) . "§c.");
            return true;
        }
        $kits->setLastClaimed($uuid, $key, time());
        $dropped = $this->giveItems($player, KitService::buildItems(
            KitService::contents(KitService::TYPE_RANK, $rank, max(1, $tier), 0)
        ));
        $player->sendMessage("§aRank kit claimed! §7(" . \Network\Core\Player\RankService::displayName($rank) . " gear, power " . max(1, $tier) . ")");
        if($dropped > 0){
            $player->sendMessage("§eYour inventory was full, so " . $dropped . " item stack(s) dropped at your feet.");
        }
        $this->plugin->getQuests()->recordEvent($uuid, \Network\Core\Player\QuestService::EVENT_KIT_CLAIM, 1);
        return true;
    }

    private function listKits(Player $player) : bool{
        $uuid = $player->getUniqueId()->toString();
        $kits = $this->plugin->getKits();
        $unlocks = $kits->getUnlocks($uuid);
        $player->sendMessage("§6§lYOUR KITS §r§8» §f/kit starter §7(daily) §8· §f/kit rank §7(daily) §8· §fgems in /quest shop");
        foreach([KitService::TYPE_G, KitService::TYPE_V, KitService::TYPE_M, KitService::TYPE_C] as $type){
            $line = [];
            foreach(KitService::kitIds($type) as $kitId){
                $row = $unlocks[$kitId] ?? null;
                if($row === null){
                    $line[] = "§8" . explode(":", $kitId)[1] . " (locked)";
                    continue;
                }
                $remaining = KitService::cooldownRemaining((int)$row["last_claimed_at"], KitService::cooldownSeconds($type, (int)$row["level"]), time());
                $levelLabel = $type === KitService::TYPE_G ? "T" . $row["level"] : ($type === KitService::TYPE_V ? "Lv" . $row["level"] : "");
                $line[] = "§f" . explode(":", $kitId)[1] . " " . $levelLabel . " " . ($remaining > 0 ? "§c" . $this->formatDuration($remaining) : "§aREADY");
            }
            $milestoneSuffix = "";
            if(!$this->plugin->getMilestones()->isKitTypeUnlocked($type)){
                $milestoneSuffix = " §c(locked — unlocks in " . \Network\Core\World\MilestoneService::formatRemaining($this->plugin->getMilestones()->secondsUntil(\Network\Core\World\MilestoneService::KIT_MILESTONES[$type])) . ")";
            }
            $player->sendMessage("  §e" . strtoupper($type) . "-Kits: §7" . implode("§7, ", $line) . $milestoneSuffix);
        }
        return true;
    }

    private function upgradeCKit(Player $player, string $name) : bool{
        if($name === "" || !isset(KitService::C_KITS[$name])){
            $player->sendMessage("§cUsage: /kit c upgrade <warlord|mutant>");
            return true;
        }
        $uuid = $player->getUniqueId()->toString();
        $kits = $this->plugin->getKits();
        $kitId = KitService::kitId(KitService::TYPE_C, $name);
        $row = $kits->getUnlock($uuid, $kitId);
        if($row === null){
            $player->sendMessage("§cYou have not unlocked that C-Kit yet. Buy its unlock in §f/quest shop§c.");
            return true;
        }
        $maxSlots = KitService::C_KITS[$name];
        if((int)$row["upgrades"] >= $maxSlots){
            $player->sendMessage("§cThat C-Kit is fully upgraded (" . $maxSlots . " slots).");
            return true;
        }
        if(!$this->plugin->getQuests()->spendTokens($uuid, KitService::C_KIT_UPGRADE_TOKEN_COST)){
            $player->sendMessage("§cOne upgrade slot costs " . KitService::C_KIT_UPGRADE_TOKEN_COST . " Quest Tokens (you have " . $this->plugin->getQuests()->tokens($uuid) . ").");
            return true;
        }
        $kits->addUpgrades($uuid, $kitId, 1);
        $player->sendMessage("§6C-KIT §8» §f" . KitService::displayName($kitId) . " upgraded to " . ((int)$row["upgrades"] + 1) . "/" . $maxSlots . " slots.");
        return true;
    }

    private function previewCKit(Player $player, string $name) : bool{
        if($name === "" || !isset(KitService::C_KITS[$name])){
            $player->sendMessage("§cUsage: /kit c preview <warlord|mutant>");
            return true;
        }
        $uuid = $player->getUniqueId()->toString();
        $row = $this->plugin->getKits()->getUnlock($uuid, KitService::kitId(KitService::TYPE_C, $name));
        $upgrades = $row === null ? 0 : (int)$row["upgrades"];
        $player->sendMessage("§6C-KIT PREVIEW §8» §f" . ucwords($name) . " — " . $upgrades . "/" . KitService::C_KITS[$name] . " upgrade slots used (wiki: /ckit preview randomises the tier shown per category; this preview shows your current gear power).");
        foreach(KitService::contents(KitService::TYPE_C, $name, 1, $upgrades) as [$key, $count, $enchants]){
            $enchantText = "";
            foreach($enchants as $enchant => $level){
                $enchantText .= " " . $enchant . " " . $level;
            }
            $player->sendMessage("  §7" . $count . "x " . str_replace("_", " ", $key) . $enchantText);
        }
        return true;
    }

    /** @param list<Item> $items @return int stacks dropped (inventory full) */
    private function giveItems(Player $player, array $items) : int{
        $dropped = 0;
        foreach($items as $item){
            foreach($player->getInventory()->addItem($item) as $leftover){
                $player->getWorld()->dropItem($player->getPosition(), $leftover);
                ++$dropped;
            }
        }
        return $dropped;
    }

    private function formatDuration(int $seconds) : string{
        if($seconds >= 86400){
            return ((int)floor($seconds / 86400)) . "d " . ((int)floor(($seconds % 86400) / 3600)) . "h";
        }
        if($seconds >= 3600){
            return ((int)floor($seconds / 3600)) . "h " . ((int)floor(($seconds % 3600) / 60)) . "m";
        }
        return ((int)floor($seconds / 60)) . "m " . ($seconds % 60) . "s";
    }
}
