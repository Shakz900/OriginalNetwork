<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\player\Player;
use pocketmine\world\sound\XpLevelUpSound;

/**
 * First-join guided onboarding: the guided first-session journey.
 *
 * Steps (0..6; step 7 means the journey is complete):
 *   0 Welcome   — claim the $1,000 welcome bonus and /kit starter.
 *   1 Faction   — create or join a faction (/f create, /f join).
 *   2 Claim     — claim land for the faction (/f claim).
 *   3 Grind     — mine/kill 10 mobs, or earn $500.
 *   4 Gear Up   — visit the Enchanter (/enchanter) or buy a G-Set.
 *   5 Fight     — win a practice duel (/duel) or join KOTH / LMS.
 *   6 Raid      — breach a rival base / start a raid.
 *
 * All step rewards are PLUGIN DEFAULTS — no wiki publishes onboarding
 * rewards for this plugin, so the numbers below are ours to tune.
 *
 * Persistence: one JSON file in the plugin data folder (onboarding.json),
 * written through JsonFileStore like MilestoneService/EconomyService.
 * No Database change is needed, so this service never touches the
 * SQLite schema: the coordinator can wire it in without a migration.
 *
 * Rewards use the existing authorities only: money via EconomyService
 * (uuid credit, same authority as adjustWallet) and Quest Tokens via
 * Database::addQuestTokens. XP levels are granted on the live Player
 * path only (completeStep()), because XP needs a Player object.
 *
 * This class is testable without a PocketMine server: construct it with
 * a temp file path and stub callables; only completeStep()/claimWelcome()
 * touch a Player. Use fromPlugin() for the live wiring.
 */
final class OnboardingService{

    /** Step value stored once every step is complete. */
    public const COMPLETE = 7;

    /** Grind target for step 3 (mine/kill actions). PLUGIN DEFAULT. */
    public const GRIND_TARGET = 10;

    /** Earn target for step 3 (wallet money earned). PLUGIN DEFAULT. */
    public const EARN_TARGET = 500;

    /**
     * Step definitions. Fields: name, instruction, money, xp (levels),
     * tokens (Quest Tokens). All reward numbers are PLUGIN DEFAULTS.
     *
     * @var array<int, array{name:string, instruction:string, money:int, xp:int, tokens:int}>
     */
    public const STEPS = [
        0 => ["name" => "Welcome", "instruction" => "Claim your $1,000 welcome bonus, then grab your gear: /kit starter", "money" => 1000, "xp" => 0, "tokens" => 0],
        1 => ["name" => "Join a Faction", "instruction" => "Create or join a faction: /f create <name> or /f join <name>", "money" => 250, "xp" => 1, "tokens" => 1],
        2 => ["name" => "Claim Land", "instruction" => "Claim land for your faction: stand on it and run /f claim", "money" => 500, "xp" => 2, "tokens" => 1],
        3 => ["name" => "Grind", "instruction" => "Mine or kill 10 mobs — or earn $500 any way you like", "money" => 500, "xp" => 3, "tokens" => 2],
        4 => ["name" => "Gear Up", "instruction" => "Visit the Enchanter (/enchanter) or buy a G-Set from /shop", "money" => 500, "xp" => 2, "tokens" => 1],
        5 => ["name" => "Fight", "instruction" => "Win a practice duel (/duel) or join KOTH / LMS", "money" => 750, "xp" => 5, "tokens" => 2],
        6 => ["name" => "Raid", "instruction" => "Breach a rival base — start a raid from the Warzone", "money" => 1000, "xp" => 10, "tokens" => 3],
    ];

    /** @var array<string, array{step:int, grind:int, earned:int}> uuid => state */
    private array $players = [];

    /**
     * @param string $dataPath path of onboarding.json in the plugin data folder.
     * @param mixed $creditMoney callable(string $uuid, int $amount, string $reason): bool — EconomyService::credit. Null disables money rewards (tests / dry-run).
     * @param mixed $grantTokens callable(string $uuid, int $amount): int — Database::addQuestTokens. Null disables token rewards.
     */
    public function __construct(
        private string $dataPath,
        private mixed $creditMoney = null,
        private mixed $grantTokens = null,
    ){
        $this->load();
    }

    /** Live wiring: money via EconomyService, tokens via the Database. */
    public static function fromPlugin(Main $plugin) : self{
        return new self(
            $plugin->getDataFolder() . "onboarding.json",
            static fn(string $uuid, int $amount, string $reason): bool => $plugin->getEconomy()->credit($uuid, $amount, $reason),
            static fn(string $uuid, int $amount): int => $plugin->getDatabase()->addQuestTokens($uuid, $amount),
        );
    }

    /** Reward for a step (money, XP levels, Quest Tokens). PLUGIN DEFAULTS. */
    public static function rewardForStep(int $step) : array{
        $definition = self::STEPS[$step] ?? null;
        if($definition === null){
            return ["money" => 0, "xp" => 0, "tokens" => 0];
        }
        return ["money" => $definition["money"], "xp" => $definition["xp"], "tokens" => $definition["tokens"]];
    }

    public static function stepName(int $step) : string{
        return self::STEPS[$step]["name"] ?? "Done";
    }

    /** Current step for the player: 0..6, or self::COMPLETE (7) when done. */
    public function getStep(string $uuid) : int{
        return $this->state($uuid)["step"];
    }

    public function isComplete(string $uuid) : bool{
        return $this->getStep($uuid) >= self::COMPLETE;
    }

    /** What the player should do next (or the completion line). */
    public function nextInstruction(string $uuid) : string{
        $step = $this->getStep($uuid);
        if($step >= self::COMPLETE){
            return "Onboarding complete — you know the loop now: grind, gear up, fight, raid. Good luck out there.";
        }
        if($step === 3){
            $state = $this->state($uuid);
            return self::STEPS[3]["instruction"] . " (" . $state["grind"] . "/" . self::GRIND_TARGET . " mobs, $" . number_format($state["earned"]) . "/$" . number_format(self::EARN_TARGET) . " earned)";
        }
        return self::STEPS[$step]["instruction"];
    }

    /**
     * Pure progress snapshot for the scoreboard/menu layer.
     *
     * @return array{step:int, step_name:string, instruction:string, grind:int, grind_target:int, earned:int, earn_target:int, complete:bool}
     */
    public function progress(string $uuid) : array{
        $state = $this->state($uuid);
        return [
            "step" => $state["step"],
            "step_name" => self::stepName($state["step"]),
            "instruction" => $this->nextInstruction($uuid),
            "grind" => $state["grind"],
            "grind_target" => self::GRIND_TARGET,
            "earned" => $state["earned"],
            "earn_target" => self::EARN_TARGET,
            "complete" => $state["step"] >= self::COMPLETE,
        ];
    }

    /**
     * Complete $step for the player and move them to the next one.
     * Only the player's CURRENT step can be completed — steps cannot be
     * skipped or replayed. Grants the step's money + token reward through
     * the wired callables. Returns false when $step is not current.
     * (XP levels need a Player object: see completeStep().)
     */
    public function advance(string $uuid, int $step) : bool{
        $state = $this->state($uuid);
        if($step < 0 || $step > 6 || $state["step"] !== $step){
            return false;
        }
        $reward = self::rewardForStep($step);
        if($reward["money"] > 0 && is_callable($this->creditMoney)){
            ($this->creditMoney)($uuid, $reward["money"], "onboarding step " . $step . " (" . self::stepName($step) . ")");
        }
        if($reward["tokens"] > 0 && is_callable($this->grantTokens)){
            ($this->grantTokens)($uuid, $reward["tokens"]);
        }
        $state["step"] = $step + 1;
        $this->players[$uuid] = $state;
        $this->save();
        return true;
    }

    /**
     * Live path: complete $step for an online player — same as advance(),
     * plus XP levels, a title + level-up sound and a chat summary.
     * Returns false when $step is not the player's current step.
     */
    public function completeStep(Player $player, int $step) : bool{
        $uuid = $player->getUniqueId()->toString();
        $reward = self::rewardForStep($step);
        if(!$this->advance($uuid, $step)){
            return false;
        }
        if($reward["xp"] > 0){
            $player->getXpManager()->addXpLevels($reward["xp"]);
        }
        $next = $this->getStep($uuid);
        $player->getWorld()->addSound($player->getPosition(), new XpLevelUpSound());
        if($next >= self::COMPLETE){
            $player->sendTitle("§a§lONBOARDING COMPLETE", "§7You know the loop now — grind, gear up, fight, raid", 10, 60, 20);
            $player->sendMessage("§aOnboarding complete! §7Total earned: §a$4,500 §7+ §b23 XP levels §7+ §e10 Quest Tokens§7.");
        }else{
            $player->sendTitle("§a§lSTEP COMPLETE", "§7" . self::stepName($step) . " §8» §f" . self::stepName($next), 10, 50, 20);
            $player->sendMessage("§aStep complete: §f" . self::stepName($step) . " §7— §a+$" . number_format($reward["money"]) . ($reward["tokens"] > 0 ? " §7+ §e" . $reward["tokens"] . " Quest Token" . ($reward["tokens"] > 1 ? "s" : "") : "") . ($reward["xp"] > 0 ? " §7+ §b" . $reward["xp"] . " XP" : "") . "§7. Next: §f" . $this->nextInstruction($uuid));
        }
        return true;
    }

    /**
     * Step 0 entry point for the coordinator (PlayerListener on first
     * join): grants the $1,000 welcome bonus and points at /kit starter.
     */
    public function claimWelcome(Player $player) : bool{
        if(!$this->completeStep($player, 0)){
            return false;
        }
        $player->sendMessage("§6Welcome to Original Network! §7Your §a$1,000 §7welcome bonus is in your wallet — now grab your gear: §f/kit starter");
        return true;
    }

    /**
     * Mark step 0 done WITHOUT paying again. PlayerListener already grants
     * the $1,000 welcome bonus itself (it runs before the delayed join
     * task, so a player who disconnects in the first 10 ticks still keeps
     * it); calling claimWelcome() as well would pay $2,000. Use this when
     * the bonus was already granted, so the journey starts at step 1.
     */
    public function markWelcomeGranted(string $uuid) : void{
        if($this->getStep($uuid) !== 0){
            return;
        }
        $state = $this->state($uuid);
        $state["step"] = 1;
        $this->players[$uuid] = $state;
        $this->save();
    }

    // -- Grind hooks (coordinator wires these to listeners) -----------------

    /**
     * One mine/kill action toward step 3. Returns true when this action
     * completed step 3 (false when step 3 is not current, or not yet done).
     */
    public function recordGrind(string $uuid, int $amount = 1) : bool{
        if($this->getStep($uuid) !== 3){
            return false;
        }
        $state = $this->state($uuid);
        $state["grind"] = min(self::GRIND_TARGET, $state["grind"] + max(0, $amount));
        $this->players[$uuid] = $state;
        $this->save();
        if($state["grind"] >= self::GRIND_TARGET){
            return $this->advance($uuid, 3);
        }
        return false;
    }

    /** A mob/player kill counts as a grind action toward step 3. */
    public function recordKill(string $uuid) : bool{
        return $this->recordGrind($uuid, 1);
    }

    /**
     * Wallet money earned toward step 3 (any source: mining sales, kills,
     * shop). Returns true when this earning completed step 3.
     */
    public function recordEarn(string $uuid, int $amount) : bool{
        if($this->getStep($uuid) !== 3 || $amount <= 0){
            return false;
        }
        $state = $this->state($uuid);
        $state["earned"] = min(self::EARN_TARGET, $state["earned"] + $amount);
        $this->players[$uuid] = $state;
        $this->save();
        if($state["earned"] >= self::EARN_TARGET){
            return $this->advance($uuid, 3);
        }
        return false;
    }

    // -- Semantic step hooks (coordinator wires these to the owning systems) -

    /** Faction created or joined (FactionService). */
    public function recordFactionJoined(string $uuid) : bool{
        return $this->advance($uuid, 1);
    }

    /** Land claimed for the player's faction. */
    public function recordLandClaimed(string $uuid) : bool{
        return $this->advance($uuid, 2);
    }

    /** Enchanter visited or a G-Set bought. */
    public function recordGearUp(string $uuid) : bool{
        return $this->advance($uuid, 4);
    }

    /** Practice duel won, or KOTH / LMS joined. */
    public function recordFight(string $uuid) : bool{
        return $this->advance($uuid, 5);
    }

    /** Rival base breached / raid started. */
    public function recordRaid(string $uuid) : bool{
        return $this->advance($uuid, 6);
    }

    /** Start the journey over (admin / re-onboarding). */
    public function reset(string $uuid) : void{
        $this->players[$uuid] = ["step" => 0, "grind" => 0, "earned" => 0];
        $this->save();
    }

    /** @return array{step:int, grind:int, earned:int} */
    private function state(string $uuid) : array{
        return $this->players[$uuid] ?? ["step" => 0, "grind" => 0, "earned" => 0];
    }

    private function load() : void{
        if(!is_file($this->dataPath)){
            return;
        }
        $decoded = json_decode((string) file_get_contents($this->dataPath), true);
        if(!is_array($decoded) || !is_array($decoded["players"] ?? null)){
            return;
        }
        foreach($decoded["players"] as $uuid => $row){
            if(!is_string($uuid) || !is_array($row)){
                continue;
            }
            $step = (int)($row["step"] ?? 0);
            $this->players[$uuid] = [
                "step" => min(self::COMPLETE, max(0, $step)),
                "grind" => min(self::GRIND_TARGET, max(0, (int)($row["grind"] ?? 0))),
                "earned" => min(self::EARN_TARGET, max(0, (int)($row["earned"] ?? 0))),
            ];
        }
    }

    private function save() : void{
        $json = json_encode(["version" => 1, "players" => $this->players], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        JsonFileStore::write($this->dataPath, $json);
    }
}
