<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Factions\RivalLadderService;
use Network\Core\Gear\CosmicArmorSetService;
use Network\Core\Main;
use Network\Core\Player\SoloDungeonService;
use Network\Core\Player\SoloJourneyService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /solo — the single-player hub, built so faction members can join in.
 *
 *   /solo                  — your journey stage, today's goals, bounty, collections
 *   /solo goals            — today's 3 session goals + claim a finished one (/solo goals claim <id>)
 *   /solo rivals           — your AI rival-ladder rung, next rival, and the scaled challenge
 *   /solo rivals challenge <rung> — start a ladder challenge (see RivalLadderService)
 *   /solo dungeon          — solo-dungeon status / start a run (/solo dungeon start, /solo dungeon wave)
 *   /solo bounty           — bounties: yours, and how to collect one
 *   /solo collection       — your G-Set / mask / trinket collections
 *   /solo party <player...> — form a party with faction members (shared progress, split money)
 *   /solo party disband    — disband your party
 *
 * Party rule (see SoloJourneyService): party members' progress counts
 * toward EVERY party member's stage and session goals at full rate, money
 * is split equally, tokens go to each contributor in full. Dungeon and
 * rival challenges scale with party size, so a team never trivialises
 * content and a solo player is never locked out.
 *
 * The dungeon's actual enemy spawning / teleporting is a live-layer step
 * (a dungeon listener owns it); this command owns the run state machine,
 * wave rewards and cooldowns through SoloDungeonService. A "wave cleared"
 * here records the cleared wave and pays the wave reward — the listener
 * calls completeWave() when the wave's enemies are actually dead, so
 * this command never pays for a wave nobody fought.
 *
 * Registered in Main.php.
 */
final class SoloCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("solo", "Your solo journey: goals, rivals, dungeon, bounty, collections", "/solo");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("§cOnly players can use /solo.");
            return true;
        }
        $sub = strtolower((string)($args[0] ?? ""));
        match($sub){
            "goals" => $this->goals($sender, $args),
            "rivals" => $this->rivals($sender, $args),
            "dungeon" => $this->dungeon($sender, $args),
            "bounty" => $this->bounty($sender),
            "collection", "collections" => $this->collection($sender),
            "party" => $this->party($sender, $args),
            default => $this->overview($sender),
        };
        return true;
    }

    private function journey() : SoloJourneyService{
        return $this->plugin->getSoloJourney();
    }

    private function ladder() : RivalLadderService{
        return $this->plugin->getRivalLadder();
    }

    private function dungeonService() : SoloDungeonService{
        return $this->plugin->getSoloDungeon();
    }

    private function uuid(Player $player) : string{
        return $player->getUniqueId()->toString();
    }

    /** Own party: the party this player leads, or the one they are in. */
    private function ownParty(Player $player) : array{
        return $this->journey()->partyContaining($this->uuid($player));
    }

    private function partySize(Player $player) : int{
        return max(1, count($this->ownParty($player)));
    }

    private function overview(Player $player) : void{
        $uuid = $this->uuid($player);
        $snapshot = $this->journey()->snapshot($uuid, time());
        $ladder = $this->ladder()->snapshot($uuid);
        $player->sendMessage("§6§lSOLO JOURNEY §r§7— §f" . $snapshot["stage_name"] . " §8(§fstage " . ($snapshot["stage"] + 1) . "/8§8)");
        $player->sendMessage("  §7Next: §f" . $snapshot["instruction"]);
        $player->sendMessage("  §7Rival ladder: §f" . $ladder["rung_name"] . " §7(§f" . $ladder["wins"] . "W–" . $ladder["losses"] . "L§7) §8— §fnext: " . $ladder["next_name"]);
        $bounty = $snapshot["bounty"];
        if($bounty !== null){
            $player->sendMessage("  §c§lBOUNTY §r§c$" . number_format((int)$bounty["amount"]) . " §7on your head — " . $bounty["reason"] . ". Someone is coming for you.");
        }
        $player->sendMessage("  §7/session goals §8· §f/solo goals §7· §f/solo rivals §7· §f/solo dungeon §7· §f/solo bounty §7· §f/solo collection §7· §f/solo party <player>");
        $player->sendMessage("  §7Faction members can join everything here — party up with §f/solo party <name>§7, progress is shared and money is split.");
    }

    private function goals(Player $player, array $args) : void{
        $uuid = $this->uuid($player);
        if(strtolower((string)($args[1] ?? "")) === "claim" && isset($args[2])){
            $granted = $this->journey()->claimSessionGoal($uuid, strtolower((string)$args[2]), $this->ownParty($player));
            if($granted > 0){
                $player->sendMessage("§aSession goal claimed! §7+§a$" . number_format($granted) . " §7(shared with your party).");
            }else{
                $player->sendMessage("§cThat goal is not finished yet, or it does not exist today.");
            }
            return;
        }
        $player->sendMessage("§6§lTODAY'S SESSION GOALS §r§7— finish them solo, or with your faction party (progress is shared).");
        foreach($this->journey()->sessionGoals($uuid) as $goalId => $goal){
            $definition = SoloJourneyService::SESSION_GOALS[$goalId] ?? null;
            if($definition === null){
                continue;
            }
            $state = $goal["claimed"] ? "§aCLAIMED" : ($goal["progress"] >= $definition["target"] ? "§aDONE §7— §e/solo goals claim " . $goalId : "§e" . $goal["progress"] . "/" . $definition["target"]);
            $player->sendMessage("  §f" . $definition["name"] . " §8— §7" . $definition["instruction"] . " §8[§f" . $state . "§8] §7+§a$" . number_format($definition["money"]) . " §7+ §e" . $definition["tokens"] . " tokens");
        }
    }

    private function rivals(Player $player, array $args) : void{
        $uuid = $this->uuid($player);
        $ladder = $this->ladder();
        if(strtolower((string)($args[1] ?? "")) === "resolve" && isset($args[2], $args[3], $args[4])){
            // Staff-only: resolve a witnessed ladder fight. The live layer
            // should call RivalLadderService::recordResult() directly when
            // a raid/skirmish resolves; this command is the staff fallback
            // so the ladder always has a working resolution path.
            if(!$player->hasPermission("originalnetwork.admin")){
                $player->sendMessage("§cOnly staff can resolve a rival challenge.");
                return;
            }
            $target = $this->plugin->getServer()->getPlayerByPrefix((string)$args[2]);
            if($target === null){
                $player->sendMessage("§cCould not find online player: " . $args[2]);
                return;
            }
            $rung = (int)$args[3];
            $won = strtolower((string)$args[4]) === "win";
            $targetUuid = $target->getUniqueId()->toString();
            $party = $this->journey()->partyContaining($targetUuid);
            $result = $ladder->recordResult($targetUuid, $rung, $won, $party === [] ? [$targetUuid] : $party);
            if($won){
                $this->plugin->getEconomy()->credit($targetUuid, $result["money"], "rival ladder rung " . $rung . " win");
                $this->plugin->getDatabase()->addQuestTokens($targetUuid, $result["tokens"]);
                $target->sendMessage("§a§lRIVAL LADDER §r§aYou beat " . RivalLadderService::rungName($rung) . "! §7Now rung " . $result["rung"] . " — +$" . number_format($result["money"]) . " + " . $result["tokens"] . " tokens.");
            }else{
                $target->sendMessage("§c§lRIVAL LADDER §r§cYou lost to " . RivalLadderService::rungName($rung) . ". §7Rung " . $result["rung"] . " — two losses in a row demotes you one rung.");
            }
            $player->sendMessage("§7Resolved rung " . $rung . " for " . $target->getName() . ": " . ($won ? "win" : "loss") . " — now rung " . $result["rung"] . ".");
            return;
        }
        if(strtolower((string)($args[1] ?? "")) === "challenge" && isset($args[2])){
            $rung = (int)$args[2];
            if(!$ladder->canChallenge($uuid, $rung)){
                $player->sendMessage("§cYou cannot challenge rung " . $rung . " — you are on rung " . $ladder->rungOf($uuid) . ". Challenge your current rung or the next one.");
                return;
            }
            $stats = RivalLadderService::challengeStats($rung, $this->partySize($player));
            $player->sendMessage("§6§lRIVAL CHALLENGE §r§7— §f" . $stats["name"] . " §8(§f" . $stats["gear"] . "§8) §7— HP x" . $stats["hp_mult"] . ", damage x" . $stats["dmg_mult"] . ". Win it to climb; reward §a$" . number_format($stats["money"]) . " §7+ §e" . $stats["tokens"] . " tokens.");
            $player->sendMessage("§7Find them in the Warzone — beat their faction in a raid or win the skirmish. Staff resolve the result with §f/solo rivals resolve <player> <rung> <win|lose>§7.");
            return;
        }
        $snapshot = $ladder->snapshot($uuid);
        $player->sendMessage("§6§lRIVAL LADDER §r§7— you are §f" . $snapshot["rung_name"] . " §7(§frung " . $snapshot["rung"] . "/9§7, §f" . $snapshot["wins"] . "W–" . $snapshot["losses"] . "L§7).");
        $next = $snapshot["next"];
        $scaled = RivalLadderService::challengeStats($snapshot["next_rung"], $this->partySize($player));
        $player->sendMessage("  §7Next rival: §f" . $snapshot["next_name"] . " §8(§f" . $next["gear"] . ", level " . $next["level"] . "§8) §7— HP x" . $scaled["hp_mult"] . ", damage x" . $scaled["dmg_mult"] . ", reward §a$" . number_format($scaled["money"]) . " §7+ §e" . $scaled["tokens"] . " tokens.");
        $player->sendMessage("  §7Challenge: §f/solo rivals challenge " . $snapshot["next_rung"] . " §7· party of " . $this->partySize($player) . " scales the fight — more members, tougher rivals, bigger rewards.");
        foreach(RivalLadderService::RUNGS as $rung => $definition){
            $mark = $rung === $snapshot["rung"] ? "§a» " : ($rung < $snapshot["rung"] ? "§7✔ " : "§8· ");
            $player->sendMessage("  " . $mark . "§f" . $rung . " " . $definition["name"] . " §8— §7" . $definition["gear"] . " §8| §a$" . number_format($definition["money"]));
        }
    }

    private function dungeon(Player $player, array $args) : void{
        $uuid = $this->uuid($player);
        $service = $this->dungeonService();
        $sub = strtolower((string)($args[1] ?? ""));
        if($sub === "start"){
            $runId = $service->startRun($uuid, $this->ownParty($player), time());
            if($runId === null){
                $remaining = $service->cooldownRemaining($uuid, time());
                $player->sendMessage($remaining > 0
                    ? "§cDungeon on cooldown — try again in " . gmdate("i:s", $remaining) . "."
                    : "§cYou already have an active dungeon run — /solo dungeon to see it.");
                return;
            }
            $partySize = $this->partySize($player);
            $player->sendMessage("§6§lSOLO DUNGEON §r§7— run started! Wave 1: §f" . SoloDungeonService::enemiesForWave(1, $partySize) . " enemies §7(HP x" . SoloDungeonService::hpForWave(1, $partySize) . "). Clear 10 waves — wave 5 pays a Space Key, wave 10 pays a Cosmic Key + Godly voucher + G-Set piece.");
            $player->sendMessage("§7Party of " . $partySize . " — difficulty and money scale with your party. Rewards earned so far are kept even if you fail.");
            return;
        }
        if($sub === "wave"){
            $run = $service->activeRunFor($uuid);
            if($run === null){
                $player->sendMessage("§cNo active dungeon run — start one with /solo dungeon start.");
                return;
            }
            $result = $service->completeWave($run["id"], time());
            if($result === null){
                $player->sendMessage("§cThat run is already over.");
                return;
            }
            // Pay the wave: money split across the party, XP to every member
            // in full, bonuses to the leader only (exactly one of each).
            $shares = SoloJourneyService::splitMoney($result["money"], count($run["party"]));
            foreach($run["party"] as $index => $memberUuid){
                $this->plugin->getEconomy()->credit($memberUuid, $shares[$index] ?? 0, "solo dungeon wave " . $result["wave"]);
                $member = $this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($memberUuid));
                if($member !== null){
                    $member->getXpManager()->addXp($result["xp"]);
                }
            }
            // Shared journey progress: one call applies the wave to the
            // whole party at full rate (recordEvent() fans out itself).
            // Stage rewards pay money + tokens inside the service; XP
            // levels need a live Player, so they are granted here.
            $completed = $this->journey()->recordEvent($uuid, SoloJourneyService::EVENT_DUNGEON_WAVE, 1, $run["party"]);
            foreach($completed as $memberUuid => $done){
                $member = $this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($memberUuid));
                if($member === null){
                    continue;
                }
                foreach($done["stages"] as $stage){
                    $member->getXpManager()->addXpLevels((int)(SoloJourneyService::STAGES[$stage]["xp"] ?? 0));
                    $member->sendMessage("§a§lJOURNEY §r§aStage complete: §f" . SoloJourneyService::stageName($stage) . "§a!");
                }
                foreach($done["goals"] as $goalId){
                    $member->sendMessage("§aSession goal done: §f" . (SoloJourneyService::SESSION_GOALS[$goalId]["name"] ?? $goalId) . " §7— claim it with §e/solo goals claim " . $goalId);
                }
            }
            $player->sendMessage("§aWave " . $result["wave"] . " cleared! §7+§a$" . number_format($result["money"]) . " party total §7(§ayour share $" . number_format($shares[0] ?? $result["money"]) . "§7) §7+ §b" . $result["xp"] . " XP each.");
            $leader = $this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString($run["leader"]));
            foreach($result["bonuses"] as $bonus){
                $player->sendMessage("  §dBonus: §f" . str_replace("_", " ", $bonus) . " §7(leader's reward).");
                if($leader === null){
                    continue;
                }
                match($bonus){
                    "space_key" => $this->plugin->getCrates()->giveKey($leader, "space", 1),
                    "cosmic_key" => $this->plugin->getCrates()->giveKey($leader, "cosmic", 1),
                    "godly_voucher" => $this->giveOrDrop($leader, CosmicEnchantItemCodec::makeVoucher("godly")),
                    "gset_piece" => $this->giveGSetPiece($leader),
                    default => null,
                };
            }
            if($result["run_over"]){
                $player->sendMessage("§6§lDUNGEON COMPLETE §r§7— all 10 waves! You are a Dungeon Delver.");
            }else{
                $player->sendMessage("§7Next: wave " . ($result["wave"] + 1) . " — §f" . SoloDungeonService::enemiesForWave($result["wave"] + 1, count($run["party"])) . " enemies§7.");
            }
            return;
        }
        $run = $service->activeRunFor($uuid);
        if($run !== null){
            $next = $service->nextWave($run["id"]);
            $player->sendMessage("§6§lSOLO DUNGEON §r§7— active run, wave §f" . $next . "/10§7, party of §f" . count($run["party"]) . "§7. Next wave: §f" . SoloDungeonService::enemiesForWave($next, count($run["party"])) . " enemies §7(HP x" . SoloDungeonService::hpForWave($next, count($run["party"])) . ").");
            $player->sendMessage("  §7/solo dungeon wave §8— §frecord a cleared wave §7· §f/solo dungeon start §8— §fnew run");
            return;
        }
        $remaining = $service->cooldownRemaining($uuid, time());
        $player->sendMessage("§6§lSOLO DUNGEON §r§7— 10 waves, solo or with your faction party. Wave 5: Space Key. Wave 10: Cosmic Key + Godly voucher + G-Set piece.");
        $player->sendMessage($remaining > 0 ? "  §7Cooldown: §f" . gmdate("i:s", $remaining) . " §7until your next run." : "  §7Ready — §f/solo dungeon start");
    }

    private function bounty(Player $player) : void{
        $uuid = $this->uuid($player);
        $bounty = $this->journey()->bountyOn($uuid, time());
        $player->sendMessage("§6§lBOUNTIES §r§7— a " . SoloJourneyService::BOUNTY_KILLSTREAK . "-kill streak puts a bounty on your head automatically. Kill a bountied player (not your own factionmate) to collect it.");
        if($bounty !== null){
            $player->sendMessage("  §c§lYOU ARE WANTED §r§c$" . number_format((int)$bounty["amount"]) . " §7— " . $bounty["reason"] . ". Expires in " . max(0, (int)gmdate("i", (int)$bounty["expires"] - time())) . "m. Stay sharp.");
        }else{
            $player->sendMessage("  §7No bounty on you right now. Get a " . SoloJourneyService::BOUNTY_KILLSTREAK . "-kill streak and there will be.");
        }
    }

    private function collection(Player $player) : void{
        $progress = $this->journey()->collectionProgress($this->uuid($player));
        $player->sendMessage("§6§lCOLLECTIONS §r§7— complete a set for §e" . SoloJourneyService::COLLECTION_COMPLETE_TOKENS . " Quest Tokens§7.");
        foreach($progress as $category => $row){
            $pct = (int)round($row["fraction"] * 100);
            $player->sendMessage("  §f" . ucfirst($category) . "s§8: §f" . $row["found"] . "/" . $row["total"] . " §8(§f" . $pct . "%§8)" . ($row["fraction"] >= 1.0 ? " §a✔ COMPLETE" : ""));
        }
        $player->sendMessage("  §7G-Sets: 11 · Masks: 36 · Soul trinkets: 7. Find them in crates, bosses, dungeons and the shop.");
    }

    private function giveOrDrop(Player $player, \pocketmine\item\Item $item) : void{
        foreach($player->getInventory()->addItem($item) as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }
    }

    /** Give the leader one random G-Set piece (wave 10 bonus) and record it in their collection + journey. */
    private function giveGSetPiece(Player $leader) : void{
        $sets = SoloJourneyService::GSET_IDS;
        $set = $sets[array_rand($sets)];
        $pieces = CosmicArmorSetService::createPieces($set);
        $piece = $pieces[0] ?? null;
        if($piece === null){
            return;
        }
        $this->giveOrDrop($leader, $piece);
        $leaderUuid = $leader->getUniqueId()->toString();
        $this->journey()->recordFound($leaderUuid, "gset", $set);
        $this->journey()->recordEvent($leaderUuid, SoloJourneyService::EVENT_GSET_PIECE, 1);
        $leader->sendMessage("§dYou got a §f" . ucfirst(str_replace("_", " ", $set)) . " §dG-Set piece!");
    }

    private function party(Player $player, array $args) : void{
        $uuid = $this->uuid($player);
        if(strtolower((string)($args[1] ?? "")) === "disband"){
            $this->journey()->disbandParty($uuid);
            $player->sendMessage("§7Party disbanded — your own progress is unaffected.");
            return;
        }
        $names = array_slice($args, 1);
        if($names === []){
            $party = $this->ownParty($player);
            $player->sendMessage($party === [] ? "§7You are not in a party. §f/solo party <player> §7to team up with faction members — progress is shared, money is split." : "§7Your party: §f" . count($party) . " member(s)§7. Progress is shared, money split equally.");
            return;
        }
        $members = [$uuid];
        foreach($names as $name){
            $target = $this->plugin->getServer()->getPlayerByPrefix((string)$name);
            if($target === null){
                $player->sendMessage("§cCould not find online player: " . $name);
                continue;
            }
            $members[] = $target->getUniqueId()->toString();
        }
        $party = $this->journey()->createParty($uuid, $members);
        $player->sendMessage("§aParty formed — §f" . count($party) . " member(s)§7. Your stage and session-goal progress is now shared, money is split equally, and dungeon / rival fights scale to your party size.");
    }
}
