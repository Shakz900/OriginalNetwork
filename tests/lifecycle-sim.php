<?php
declare(strict_types=1);

/**
 * Cosmic progression simulation (Shaakir 2026-12-12 09:58-10:03 GMT).
 *
 * The loop is CosmicPE, not vanilla survival: specialty cosmic sets
 * come from envoys, bosses, KOTH, lootboxes and AH/trade; XP comes
 * from grinding installed spawners in the base spawner room; XP is
 * spent at the Enchanter on books redeemed and applied to cosmic
 * pieces, deriving enchanted/G-Set/God tiers. Bases are built,
 * upgraded and defended. AH content is cosmic only. No iron armour
 * is made, no wood/dirt/ingots are traded — base materials are
 * bounded, builders-only and never sold.
 *
 * Same authorities as live: CosmicProgressionService (loot/XP/books/
 * apply/tiers), AiLifecycleService (registry/distribution/need/
 * combat), AiSocialInitiativeService (mood/proposals/ally calls/
 * loot disposition/sell-back), AiScheduleService pacing,
 * SocialGraphService market. Social life is rolled from personality/
 * mood/gear/phase — early SOTW is grind/base/cautious envoys, wars
 * scale with gear. Money conserved exactly; player demand
 * separated; betrayals only from the diplomacy decision, zero valid.
 */

use Network\Core\Factions\AiDiplomacyEngine;
use Network\Core\Factions\AiFactionPersonality;
use Network\Core\Factions\AiLifecycleService;
use Network\Core\Factions\AiResourceLedger;
use Network\Core\Factions\AiScheduleService;
use Network\Core\Factions\AiSocialInitiativeService;
use Network\Core\Factions\CosmicProgressionService;
use Network\Core\Factions\SocialGraphService;

function lifecycleSimDefinitions() : array{
    static $defs = null;
    if($defs !== null){ return $defs; }
    $raw = json_decode((string)file_get_contents(
        dirname(__DIR__) . "/resources/cosmic-enchantments.json"), true);
    $defs = [];
    foreach(($raw["enchantments"] ?? []) as $id => $e){
        $defs[(string)$id] = [
            "tier" => (string)($e["tier"] ?? "elite"),
            "max_level" => (int)($e["max_level"] ?? 3),
            "slot" => (string)($e["slot"] ?? "any"),
            "name" => (string)($e["name"] ?? $id),
        ];
    }
    return $defs;
}

function lifecycleSimScenario(array $opts = []) : array{
    $days = (int)($opts["days"] ?? 7);
    $coarse = (bool)($opts["coarse"] ?? false);
    $seedBoost = $opts["seed_boost"] ?? [];
    $rosterScale = $opts["roster_scale"] ?? [];
    $shock = $opts["shock"] ?? null;
    $runSeed = (int)($opts["seed"] ?? 20261212);
    $t0 = 1700000000;
    $step = $coarse ? 10800 : 3600;
    $tmp = sys_get_temp_dir() . "/cosmic-sim-" . getmypid() . "-" . random_int(1000, 9999);
    @mkdir($tmp, 0777, true);
    $schedule = new AiScheduleService($tmp . "/sched.json", $t0);
    $ledger = new AiResourceLedger($tmp . "/ledger.json");
    $social = new SocialGraphService($tmp . "/social.json");
    $lifecycle = new AiLifecycleService();
    $definitions = lifecycleSimDefinitions();
    foreach([$schedule, $ledger, $social] as $svc){
        if(method_exists($svc, "beginBatch")){ $svc->beginBatch(); }
    }
    $rngState = $runSeed;
    $rand = static function() use (&$rngState) : float{
        $rngState = (1103515245 * $rngState + 12345) & 0x7FFFFFFF;
        return $rngState / 2147483648.0;
    };

    $names = AiLifecycleService::allAiFactionNames();
    $roles = ["leader", "officer", "officer", "attacker", "attacker", "attacker", "defender",
        "defender", "archer", "engineer", "scout", "attacker"];
    $firstNames = ["Raven", "Koda", "Mira", "Jett", "Sable", "Orin", "Vex", "Lena", "Dario", "Ivy",
        "Kian", "Noor", "Rhea", "Silas", "Tara", "Umar", "Wren", "Yusuf", "Zola", "Ash",
        "Bex", "Cyrus", "Dina", "Ezra", "Freya", "Gio", "Hana", "Idris", "Juno", "Kofi"];
    $F = [];
    $seedTotal = 0;
    foreach($names as $idx => $name){
        $id = AiLifecycleService::factionId($name);
        $size = AiLifecycleService::NAMED_AI_FACTIONS[$name]["size"]
            ?? AiLifecycleService::COSMIC_SIZES[$idx - 8];
        if(isset($rosterScale[$id])){ $size = max(3, (int)round($size * $rosterScale[$id])); }
        $members = [];
        for($i = 0; $i < $size; $i++){
            $skill = 0.35 + ((crc32($id . "-skill-" . $i) & 0xFF) / 255.0) * 0.6;
            $members[] = AiLifecycleService::memberRecord([
                "id" => $id . "-m" . ($i + 1),
                "name" => $firstNames[($idx * 7 + $i) % count($firstNames)] . "-" . $name,
                "role" => $roles[$i % count($roles)],
                "skill" => round($skill, 3), "joined_at" => $t0,
            ], $id);
        }
        $vault = 15000 + $size * 1500 + (int)($seedBoost[$id] ?? 0);
        $seedTotal += $vault;
        $F[$id] = [
            "id" => $id, "name" => $name, "members" => $members, "vault" => $vault,
            "stock" => ["wood" => 0, "stone" => 0, "iron" => 0],
            "inventory" => [], "spawners" => [["type" => "zombie", "level" => 1],
                ["type" => "skeleton", "level" => 1]],
            "base_level" => 1, "traits" => AiFactionPersonality::traits($id),
            "allies" => [], "enemies" => [], "opinion" => [],
            "totals" => ["kills" => 0, "deaths" => 0, "xp_ground" => 0, "xp_spent" => 0,
                "books_bought" => 0, "books_applied" => 0, "envoy_chests" => 0,
                "boss_kills" => 0, "koth_wins" => 0, "warzone_seconds" => 0,
                "warzone_kills" => 0, "objectives" => 0, "pieces" => 0,
                "lootboxes_opened" => 0, "ah_sold" => 0, "ah_bought" => 0,
                "base_upgrades" => 0, "proposals" => 0, "ally_calls" => 0],
            "daily" => [],
        ];
    }
    foreach(["homerton", "hollyst", "pembury"] as $ally){
        foreach(["homerton", "hollyst", "pembury"] as $other){
            if($ally !== $other){ $F[$ally]["allies"][] = $other; }
        }
        $F[$ally]["allies"][] = "hoxton";
    }
    foreach(["londonfields", "amhurst", "bethnalgreen", "rr", "kingsmead"] as $enemy){
        $F[$enemy]["enemies"][] = "hoxton";
        foreach(["londonfields", "amhurst", "bethnalgreen", "rr", "kingsmead"] as $other){
            if($enemy !== $other && $rand() < 0.5){ $F[$enemy]["allies"][] = $other; }
        }
    }
    $cosmicIds = array_slice(array_keys($F), 8);
    foreach($cosmicIds as $id){
        if($rand() < 0.7){
            $ally = $cosmicIds[(int)floor($rand() * count($cosmicIds)) % count($cosmicIds)];
            if($ally !== $id && !in_array($ally, $F[$id]["allies"], true)){
                $F[$id]["allies"][] = $ally;
                $F[$ally]["allies"][] = $id;
                $F[$id]["opinion"][$ally] = 25.0;
                $F[$ally]["opinion"][$id] = 25.0;
            }
        }
    }
    foreach(array_keys($F) as $fid){ $schedule->seedFaction($fid, $t0); }
    $hoxton = ["name" => "Hoxton", "vault" => 40000, "members" => []];
    for($i = 0; $i < 8; $i++){
        $hoxton["members"][] = AiLifecycleService::memberRecord([
            "id" => "hoxton-m" . ($i + 1), "name" => $firstNames[$i] . "-Hoxton",
            "role" => $roles[$i % count($roles)], "skill" => 0.55 + $i * 0.03,
            "joined_at" => $t0], "hoxton");
    }
    $seedTotal += $hoxton["vault"];

    $listings = []; $battles = []; $episodes = []; $enchantsApplied = [];
    $sinks = 0; $playerDemand = 0; $eventMoney = 0;
    $hoxtonRaids = 0; $allyHelp = 0; $intelShares = 0; $betrayals = 0;
    $firsts = ["cosmic_piece" => null, "complete_cosmic_set" => null,
        "advanced_piece" => null, "gset_piece" => null, "complete_gset" => null,
        "god_piece" => null, "ah_listing" => null, "warzone_war" => null];
    $checkpoints = []; $dailySnap = [];
    $listingSeq = 0;

    $grantLoot = static function(string $fid, array $descriptors, string $source,
        string $by, int $now) use (&$F, $lifecycle, &$firsts, $t0) : array{
        $granted = ["pieces" => [], "items" => []];
        foreach($descriptors as $d){
            if(($d["kind"] ?? "") === "piece"){
                $piece = $lifecycle->registerAcquiredPiece($fid, $d, $source, $by, $now,
                    ["source" => $source]);
                $F[$fid]["totals"]["pieces"]++;
                $choice = AiLifecycleService::distributionChoice(
                    $F[$fid]["members"], $piece, $lifecycle->pieces(), "peace", $now);
                if($choice !== null){
                    foreach($F[$fid]["members"] as &$m){
                        if((string)$m["id"] !== $choice["member_id"]){ continue; }
                        $slot = (string)$piece["slot"];
                        $prev = $m["equipment"][$slot] ?? null;
                        if($prev !== null){
                            $m["previous_equipment"][$slot] = $prev;
                            $lifecycle->transitionPiece((string)$prev, "stored", null, $now,
                                "replaced_by_cosmic_piece");
                        }
                        $m["equipment"][$slot] = $piece["id"];
                        $m["received"][] = $piece["id"];
                        $lifecycle->transitionPiece($piece["id"], "equipped",
                            (string)$m["id"], $now, "issued: " . $choice["reason"]);
                        $piece["issued_to"] = (string)$m["name"];
                    }
                    unset($m);
                }
                if($firsts["cosmic_piece"] === null){
                    $firsts["cosmic_piece"] = ["at" => $now - $t0, "faction" => $F[$fid]["name"],
                        "piece" => (string)$piece["name"], "source" => $source];
                }
                $granted["pieces"][] = $piece;
                continue;
            }
            $item = (string)($d["item"] ?? "");
            if($item === "" || !CosmicProgressionService::isCosmicMarketItem($item)){ continue; }
            $count = max(1, (int)($d["count"] ?? 1));
            if(str_starts_with($item, "spawner_")){
                $capacity = 2 + $F[$fid]["base_level"] * 2;
                for($i = 0; $i < $count; $i++){
                    if(count($F[$fid]["spawners"]) < $capacity){
                        $F[$fid]["spawners"][] = ["type" => substr($item, 8), "level" => 1];
                    }else{
                        $F[$fid]["inventory"][$item] = (int)($F[$fid]["inventory"][$item] ?? 0) + 1;
                    }
                }
            }else{
                $F[$fid]["inventory"][$item] = (int)($F[$fid]["inventory"][$item] ?? 0) + $count;
            }
            $granted["items"][$item] = ($granted["items"][$item] ?? 0) + $count;
        }
        return $granted;
    };

    $partyOf = static function(array $faction, int $max) : array{
        $members = $faction["members"];
        usort($members, static fn($a, $b) => ((float)$b["skill"]) <=> ((float)$a["skill"]));
        return array_slice($members, 0, max(1, $max));
    };
    $strengthOf = static function(array $members) use ($lifecycle) : float{
        $sum = 0.0;
        foreach($members as $m){
            $sum += 0.5 + (float)$m["skill"]
                + AiLifecycleService::memberGearTier($m, $lifecycle->pieces()) * 0.45;
        }
        return $sum;
    };
    $syncMembers = static function(string $fid, array $party) use (&$F) : void{
        $byId = [];
        foreach($party as $m){ $byId[(string)$m["id"]] = $m; }
        foreach($F[$fid]["members"] as &$m){
            if(isset($byId[(string)$m["id"]])){ $m = $byId[(string)$m["id"]]; }
        }
        unset($m);
    };

    // Loot disposition for a fallen enemy piece (keep/store/AH/sell-back).
    $disposeLoot = static function(string $winnerId, string $victimId, array $piece,
        int $now) use (&$F, $lifecycle, &$listings, &$listingSeq, &$episodes, $t0) : string{
        $need = AiLifecycleService::buyNeed((string)$piece["name"],
            $F[$winnerId]["members"], $lifecycle->pieces(), [], 99)["need"];
        $disp = AiSocialInitiativeService::lootDisposition(
            $piece, $need, $F[$winnerId]["traits"],
            (int)($F[$victimId]["vault"] ?? 0), crc32($piece["id"] . $now));
        $decision = (string)$disp["action"];
        $label = (string)$piece["name"] . " (" . (string)$piece["tier"] . ")";
        if($decision === "sell_back"){
            $neg = AiSocialInitiativeService::sellBackNegotiation(
                (int)$disp["ask_price"], (int)$piece["value"], $F[$victimId]["vault"],
                $F[$victimId]["traits"], $F[$winnerId]["traits"],
                crc32($piece["id"] . "neg" . $now));
            $neg["price"] = (int)$neg["counter"];
            $neg["ask"] = (int)$disp["ask_price"];
            if($neg["accepted"] && $F[$victimId]["vault"] >= $neg["price"]){
                $F[$victimId]["vault"] -= $neg["price"];
                $F[$winnerId]["vault"] += $neg["price"];
                $lifecycle->transferPiece((string)$piece["id"], $victimId, "stored", null, $now,
                    "sold_back_after_loot");
                $episodes[] = ["at" => $now - $t0, "kind" => "sell_back",
                    "text" => $F[$winnerId]["name"] . " sold the looted " . $label
                        . " back to " . $F[$victimId]["name"] . " for $"
                        . number_format($neg["price"]) . " (asked $"
                        . number_format($neg["ask"]) . ")."];
                return "sell_back";
            }
            $decision = "ah";
        }
        if($decision === "ah"){
            $lifecycle->transferPiece((string)$piece["id"], $winnerId, "listed", null, $now,
                "looted_ah_listing");
            $price = max(100, (int)round((int)$piece["value"] * 1.15));
            $listings[++$listingSeq] = ["id" => $listingSeq, "seller" => $winnerId,
                "item" => (string)$piece["name"], "item_key" => "piece:" . $piece["id"],
                "price" => $price, "status" => "open", "at" => $now - $t0,
                "buyer" => null, "sold_price" => null];
            $episodes[] = ["at" => $now - $t0, "kind" => "loot_ah",
                "text" => $F[$winnerId]["name"] . " listed the looted " . $label
                    . " on /ah for $" . number_format($price) . "."];
            return "ah";
        }
        if($decision === "keep"){
            $lifecycle->transferPiece((string)$piece["id"], $winnerId, "stored", null, $now,
                "looted_kept_for_faction");
            $choice = AiLifecycleService::distributionChoice($F[$winnerId]["members"],
                $lifecycle->pieces()[(string)$piece["id"]], $lifecycle->pieces(), "war", $now);
            if($choice !== null){
                foreach($F[$winnerId]["members"] as &$m){
                    if((string)$m["id"] !== $choice["member_id"]){ continue; }
                    $slot = (string)$piece["slot"];
                    $prev = $m["equipment"][$slot] ?? null;
                    if($prev !== null){
                        $m["previous_equipment"][$slot] = $prev;
                        $lifecycle->transitionPiece((string)$prev, "stored", null, $now,
                            "replaced_by_looted_piece");
                    }
                    $m["equipment"][$slot] = $piece["id"];
                    $lifecycle->transitionPiece((string)$piece["id"], "equipped",
                        (string)$m["id"], $now, "looted_issue: " . $choice["reason"]);
                }
                unset($m);
            }
            return "keep";
        }
        $lifecycle->transferPiece((string)$piece["id"], $winnerId, "stored", null, $now,
            "looted_stored_in_base_vault");
        return "store";
    };

    $end = $t0 + $days * 86400;
    $shockDone = false;
    for($now = $t0; $now < $end; $now += $step){
        $age = $now - $t0;
        $phase = AiLifecycleService::phaseIndex($age);
        $day = intdiv($age, 86400) + 1;
        if($shock !== null && !$shockDone && $age >= (int)$shock[1]){
            $shockDone = true;
            $sid = (string)$shock[0];
            if(isset($F[$sid])){
                $lost = (int)round($F[$sid]["vault"] * (1.0 - (float)$shock[2]));
                $F[$sid]["vault"] -= $lost;
                $sinks += $lost; // raid/loot loss leaves the faction economy
                $F[$sid]["members"] = array_slice($F[$sid]["members"],
                    0, max(3, count($F[$sid]["members"]) - (int)$shock[3]));
            }
        }

        foreach(array_keys($F) as $fid){
            $traits = $F[$fid]["traits"];
            $goal = $phase === 0 ? "grind" : ($rand() < 0.3 ? "event" : "grind");
            $tasks = AiLifecycleService::assignTasks($F[$fid]["members"], $goal,
                $traits, $age, intdiv($age, $step));
            // Base materials: builders only, bounded top-up, never sold.
            $builders = [];
            foreach($tasks as $mid => $task){
                if($task === "build"){ $builders[] = (string)$mid; }
            }
            $plan = AiResourceLedger::baseMaterialPlan($F[$fid]["members"],
                $F[$fid]["stock"], $goal, $traits, ["assigned_ids" => $builders]);
            foreach($plan["actions"] as $action){
                $res = (string)$action["resource"];
                $amount = (int)$action["amount"];
                $before = (int)$F[$fid]["stock"][$res];
                $F[$fid]["stock"][$res] = min(AiResourceLedger::CAPS[$res],
                    $before + (int)$amount);
                $ledger->record($fid, (string)$res, (int)$F[$fid]["stock"][$res] - $before,
                    $before, (int)$F[$fid]["stock"][$res], "simulated", "builders",
                    "base", "base_material_topup", [], $now);
            }
            // Base upgrade: walls/spawner room/vault, money+material sink.
            $nextLevel = $F[$fid]["base_level"] + 1;
            if($nextLevel <= 4 && $age >= $nextLevel * 86400
                && $F[$fid]["vault"] > 30000
                && $F[$fid]["stock"]["stone"] >= 80 && $rand() < 0.25){
                $cost = 5000 * $nextLevel;
                $F[$fid]["vault"] -= $cost;
                $sinks += $cost;
                $F[$fid]["stock"]["stone"] -= 80;
                $ledger->record($fid, "stone", -80, (int)$F[$fid]["stock"]["stone"] + 80,
                    (int)$F[$fid]["stock"]["stone"],
                    "consumption", "base_upgrade", "base", "walls_spawner_room", [], $now);
                $F[$fid]["base_level"] = $nextLevel;
                $F[$fid]["totals"]["base_upgrades"]++;
            }
            // Spawner grinding -> XP/souls (room throughput shared).
            $grinderCount = max(1, count(array_filter($tasks,
                static fn($t) => $t === "grind")));
            foreach($F[$fid]["members"] as &$m){
                $task = $tasks[(string)$m["id"]] ?? "idle";
                $m["task"] = $task;
                $m["mood"] = AiSocialInitiativeService::driftMood($m, $task, $traits,
                    crc32($fid . $m["id"] . intdiv($age, 900)));
                $m["idle_seconds"] = $task === "idle"
                    ? (int)($m["idle_seconds"] ?? 0) + $step : 0;
                if($task !== "grind"){ continue; }
                $grind = CosmicProgressionService::spawnerGrind($F[$fid]["spawners"],
                    (float)$m["skill"], $step, crc32($fid . $m["id"] . $age), $grinderCount);
                $m["xp"] = (int)($m["xp"] ?? 0) + $grind["xp"];
                $m["xp_ground"] = (int)($m["xp_ground"] ?? 0) + $grind["xp"];
                $m["souls"] = (int)($m["souls"] ?? 0) + $grind["souls"];
                $m["mob_kills"] = (int)($m["mob_kills"] ?? 0) + $grind["kills"];
                $F[$fid]["totals"]["xp_ground"] += $grind["xp"];
                $F[$fid]["daily"][$day]["xp_ground"] =
                    (int)($F[$fid]["daily"][$day]["xp_ground"] ?? 0) + $grind["xp"];
            }
            unset($m);
            // Lootbox opening from inventory.
            foreach(["lootbox", "mystery_lootbox", "godly_cosmic_chest"] as $box){
                if((int)($F[$fid]["inventory"][$box] ?? 0) >= 1 && $rand() < 0.6){
                    $F[$fid]["inventory"][$box]--;
                    if($F[$fid]["inventory"][$box] <= 0){ unset($F[$fid]["inventory"][$box]); }
                    $F[$fid]["totals"]["lootboxes_opened"]++;
                    $grantLoot($fid, CosmicProgressionService::lootRoll("lootbox",
                        "legendary", crc32($fid . "box" . $age), $phase),
                        "lootbox", "lootbox_open", $now);
                    break;
                }
            }
            // Enchanter: members spend XP (or redeem vouchers), apply books.
            $attempts = 0;
            foreach($F[$fid]["members"] as &$m){
                if($attempts >= 8){ break; }
                $pieces = $lifecycle->pieces();
                // Build on the member's most-developed piece first —
                // that is how a cosmic piece becomes G/God.
                $target = null;
                foreach(["chestplate", "helmet", "leggings", "boots", "weapon"] as $slot){
                    $pid = $m["equipment"][$slot] ?? null;
                    $piece = $pid !== null ? ($pieces[$pid] ?? null) : null;
                    if($piece === null || ($piece["tier"] ?? "") === "god"
                        || count($piece["enchants"] ?? []) >= 10){ continue; }
                    if($target === null
                        || count($piece["enchants"] ?? []) > count($target["enchants"] ?? [])){
                        $target = $piece;
                    }
                }
                if($target === null){ continue; }
                $tier = null;
                foreach(array_keys($F[$fid]["inventory"]) as $itemKey){
                    if(str_starts_with((string)$itemKey, "book_voucher_")){
                        $tier = substr((string)$itemKey, 13);
                        $F[$fid]["inventory"][$itemKey]--;
                        if($F[$fid]["inventory"][$itemKey] <= 0){
                            unset($F[$fid]["inventory"][$itemKey]);
                        }
                        break;
                    }
                }
                if($tier === null){
                    $tier = CosmicProgressionService::chooseBookTier((int)($m["xp"] ?? 0),
                        $target["enchants"] ?? [], $phase);
                    if($tier === null){ continue; }
                    $cost = CosmicProgressionService::bookCostXp($tier);
                    if((int)($m["xp"] ?? 0) < $cost){ continue; }
                    $m["xp"] -= $cost;
                    $m["xp_spent"] = (int)($m["xp_spent"] ?? 0) + $cost;
                    $F[$fid]["totals"]["xp_spent"] += $cost;
                    $F[$fid]["daily"][$day]["xp_spent"] =
                        (int)($F[$fid]["daily"][$day]["xp_spent"] ?? 0) + $cost;
                }
                $attempts++;
                $m["books_bought"] = (int)($m["books_bought"] ?? 0) + 1;
                $F[$fid]["totals"]["books_bought"]++;
                $book = CosmicProgressionService::redeemBook($tier, $definitions,
                    crc32($fid . $m["id"] . $age . $attempts));
                if($book === null){ continue; }
                $protected = !empty($target["holy_protected"]);
                if(!$protected && in_array((string)$target["tier"], ["gset", "god"], true)
                    && (int)($F[$fid]["inventory"]["white_scroll"] ?? 0) >= 1){
                    $F[$fid]["inventory"]["white_scroll"]--;
                    if($F[$fid]["inventory"]["white_scroll"] <= 0){
                        unset($F[$fid]["inventory"]["white_scroll"]);
                    }
                    $lifecycle->setPieceProtected((string)$target["id"], true, $now);
                    $protected = true;
                }
                $outcome = CosmicProgressionService::applyBook($target["enchants"] ?? [],
                    $book, (string)$target["slot"],
                    (string)($target["weapon_kind"] ?? "sword"), $protected,
                    crc32($target["id"] . $age . $attempts));
                if($outcome["outcome"] === "incompatible"){
                    foreach($m["equipment"] as $slot2 => $pid2){
                        $alt = $lifecycle->pieces()[$pid2] ?? null;
                        if($alt === null || $alt["id"] === $target["id"]){ continue; }
                        $altOutcome = CosmicProgressionService::applyBook(
                            $alt["enchants"] ?? [], $book, (string)$alt["slot"],
                            (string)($alt["weapon_kind"] ?? "sword"),
                            !empty($alt["holy_protected"]),
                            crc32($alt["id"] . $age . $attempts));
                        if($altOutcome["outcome"] !== "incompatible"){
                            $target = $alt;
                            $outcome = $altOutcome;
                            break;
                        }
                    }
                }
                if($outcome["outcome"] === "applied"){
                    $updated = $lifecycle->updatePieceEnchants((string)$target["id"],
                        $outcome["enchants"], $now,
                        "enchant_applied:" . $book["id"] . "_" . $book["level"]);
                    $m["books_applied"] = (int)($m["books_applied"] ?? 0) + 1;
                    $F[$fid]["totals"]["books_applied"]++;
                    $F[$fid]["daily"][$day]["books_applied"] =
                        (int)($F[$fid]["daily"][$day]["books_applied"] ?? 0) + 1;
                    $enchantsApplied[] = ["at" => $age, "faction" => $F[$fid]["name"],
                        "member" => (string)$m["name"], "piece" => (string)$target["name"],
                        "tier" => (string)$updated["tier"], "enchant" => (string)$book["name"],
                        "level" => (int)$book["level"], "book_tier" => $tier];
                    if($firsts["advanced_piece"] === null
                        && in_array((string)$updated["tier"], ["gset", "god"], true)){
                        $firsts["advanced_piece"] = ["at" => $age, "faction" => $F[$fid]["name"],
                            "piece" => (string)$target["name"]];
                    }
                    if($firsts["gset_piece"] === null && $updated["tier"] === "gset"){
                        $firsts["gset_piece"] = ["at" => $age, "faction" => $F[$fid]["name"],
                            "piece" => (string)$target["name"]];
                    }
                    if($firsts["god_piece"] === null && $updated["tier"] === "god"){
                        $firsts["god_piece"] = ["at" => $age, "faction" => $F[$fid]["name"],
                            "piece" => (string)$target["name"]];
                    }
                }elseif($outcome["outcome"] === "destroyed"){
                    $slot = (string)$target["slot"];
                    unset($m["equipment"][$slot]);
                    $m["previous_equipment"][$slot] = $target["id"];
                    $lifecycle->transitionPiece((string)$target["id"], "lost", null, $now,
                        "destroyed_by_book");
                    $m["books_failed"] = (int)($m["books_failed"] ?? 0) + 1;
                }elseif($outcome["outcome"] === "protected"){
                    $lifecycle->setPieceProtected((string)$target["id"], false, $now);
                    $m["books_failed"] = (int)($m["books_failed"] ?? 0) + 1;
                }elseif($outcome["outcome"] === "incompatible"){
                    $key = "enchant_book_" . $tier;
                    $F[$fid]["inventory"][$key] = (int)($F[$fid]["inventory"][$key] ?? 0) + 1;
                }else{
                    $m["books_failed"] = (int)($m["books_failed"] ?? 0) + 1;
                }
            }
            unset($m);
            // Set completion firsts.
            foreach($F[$fid]["members"] as $m){
                $status = AiLifecycleService::memberSetStatus($m, $lifecycle->pieces());
                if($firsts["complete_cosmic_set"] === null && $status["cosmic_set"]){
                    $firsts["complete_cosmic_set"] = ["at" => $age,
                        "faction" => $F[$fid]["name"], "member" => (string)$m["name"]];
                }
                if($firsts["complete_gset"] === null && $status["gset"]){
                    $firsts["complete_gset"] = ["at" => $age,
                        "faction" => $F[$fid]["name"], "member" => (string)$m["name"]];
                }
            }
        }

        // ---- Envoy wave: contested chests, gear decides who loots ----
        if($age > 0 && $age % 10800 === 0){
            $chests = 10;
            $contenders = [];
            foreach(array_keys($F) as $fid){
                $want = AiSocialInitiativeService::propose($F[$fid]["members"][0],
                    $F[$fid]["traits"], ["phase" => $phase, "envoy_active" => true],
                    crc32($fid . "envoy" . $age));
                $greed = (float)($F[$fid]["traits"]["greed"] ?? 0.5);
                if($rand() < 0.35 + $greed * 0.45){
                    $party = $partyOf($F[$fid], 3 + (int)floor($rand() * 3));
                    $contenders[$fid] = ["party" => $party,
                        "strength" => $strengthOf($party) * (0.8 + $rand() * 0.45)];
                    $F[$fid]["totals"]["warzone_seconds"] += 900 * count($party);
                    $F[$fid]["daily"][$day]["warzone_seconds"] =
                        (int)($F[$fid]["daily"][$day]["warzone_seconds"] ?? 0) + 900 * count($party);
                    foreach($party as $pm){
                        foreach($F[$fid]["members"] as &$mm){
                            if($mm["id"] === $pm["id"]){
                                $mm["warzone_seconds"] = (int)($mm["warzone_seconds"] ?? 0) + 900;
                                $mm["envoy_chests"] = (int)($mm["envoy_chests"] ?? 0);
                            }
                        }
                        unset($mm);
                    }
                }
            }
            uasort($contenders, static fn($a, $b) => $b["strength"] <=> $a["strength"]);
            $tiers = ["simple", "unique", "elite", "ultimate", "legendary", "heroic"];
            $claimed = 0;
            foreach($contenders as $fid => $c){
                if($claimed >= $chests){ break; }
                $take = min($chests - $claimed, 1 + (int)floor($rand() * 2));
                for($i = 0; $i < $take; $i++){
                    $tier = $tiers[min(count($tiers) - 1,
                        (int)floor($rand() * (2 + $phase)))];
                    $grantLoot($fid, CosmicProgressionService::lootRoll("envoy", $tier,
                        crc32($fid . "chest" . $age . $i), $phase),
                        "envoy", "envoy_party", $now);
                    $F[$fid]["totals"]["envoy_chests"]++;
                    $F[$fid]["daily"][$day]["envoy_chests"] =
                        (int)($F[$fid]["daily"][$day]["envoy_chests"] ?? 0) + 1;
                    $claimed++;
                }
            }
            // Envoy skirmish between top contenders once gear exists.
            $ids = array_keys($contenders);
            if($phase >= 1 && count($ids) >= 2 && $rand() < 0.45){
                [$a, $b] = [$ids[0], $ids[1]];
                if(!in_array($b, $F[$a]["allies"], true)){
                    $pa = $contenders[$a]["party"]; $pb = $contenders[$b]["party"];
                    $battle = AiLifecycleService::resolveBattle($pa, $pb,
                        $lifecycle->pieces(), $F[$a]["traits"], $F[$b]["traits"],
                        $now, crc32("envoyfight" . $age), $a, $b, "envoy");
                    $syncMembers($a, $pa); $syncMembers($b, $pb);
                    $battles[] = ["at" => $age, "context" => "envoy",
                        "a" => $F[$a]["name"], "b" => $F[$b]["name"],
                        "winner" => $battle["winner"] === $a ? $F[$a]["name"] : $F[$b]["name"],
                        "kills" => $battle["kills"], "participants" => $battle["participants"],
                        "turning_point" => $battle["turning_point"], "loot" => []];
                    foreach($battle["kills"] as $kill){
                        $winnerFid = $kill["killer_faction"];
                        $F[$winnerFid]["totals"]["kills"]++;
                        $F[$winnerFid]["totals"]["warzone_kills"]++;
                        $F[$kill["victim_faction"]]["totals"]["deaths"]++;
                    }
                }
            }
        }
        // ---- Boss / KOTH ----
        if($age > 0 && $age % 21600 === 0){
            $bossNames = ["Brood Mother", "King Slime", "Undead Assassin",
                "Plague Bloater", "Yijki World Destroyer", "Leviathan"];
            $boss = $bossNames[(int)floor($rand() * count($bossNames)) % count($bossNames)];
            $best = null; $bestScore = -1.0;
            foreach(array_keys($F) as $fid){
                if($rand() < 0.30 + (float)($F[$fid]["traits"]["aggression"] ?? 0.5) * 0.4){
                    $party = $partyOf($F[$fid], 4);
                    $score = $strengthOf($party) * (0.75 + $rand() * 0.6);
                    $F[$fid]["totals"]["warzone_seconds"] += 1200 * count($party);
                    if($score > $bestScore){ $bestScore = $score; $best = $fid; }
                }
            }
            if($best !== null){
                $grantLoot($best, CosmicProgressionService::lootRoll("event", "legendary",
                    crc32($best . "boss" . $age), $phase), "event", "boss_kill", $now);
                $F[$best]["totals"]["boss_kills"]++;
                $F[$best]["totals"]["objectives"]++;
                $F[$best]["daily"][$day]["boss_kills"] =
                    (int)($F[$best]["daily"][$day]["boss_kills"] ?? 0) + 1;
                $episodes[] = ["at" => $age, "kind" => "boss",
                    "text" => $F[$best]["name"] . " slew " . $boss . " in the Warzone and took the cosmic loot."];
            }
        }
        if($age > 0 && $age % 21600 === 10800){
            $best = null; $bestScore = -1.0;
            foreach(array_keys($F) as $fid){
                if($rand() < 0.25 + (float)($F[$fid]["traits"]["aggression"] ?? 0.5) * 0.45){
                    $party = $partyOf($F[$fid], 4);
                    $score = $strengthOf($party) * (0.75 + $rand() * 0.6);
                    $F[$fid]["totals"]["warzone_seconds"] += 1500 * count($party);
                    if($score > $bestScore){ $bestScore = $score; $best = $fid; }
                }
            }
            if($best !== null){
                $grantLoot($best, CosmicProgressionService::lootRoll("event", "legendary",
                    crc32($best . "koth" . $age), $phase), "event", "koth_capture", $now);
                $F[$best]["vault"] += 2500;
                $eventMoney += 2500;
                $F[$best]["totals"]["koth_wins"]++;
                $F[$best]["totals"]["objectives"]++;
                $F[$best]["daily"][$day]["koth_wins"] =
                    (int)($F[$best]["daily"][$day]["koth_wins"] ?? 0) + 1;
                $episodes[] = ["at" => $age, "kind" => "koth",
                    "text" => $F[$best]["name"] . " held the KOTH hill for 5 minutes and took the cosmic loot."];
            }
        }
        // ---- Emergent social patrols / ally call-ins / wars ----
        if($phase >= 3 && $age >= 43200){
            foreach(array_keys($F) as $fid){
                $proposer = $F[$fid]["members"][(int)floor($rand() * count($F[$fid]["members"]))
                    % count($F[$fid]["members"])];
                $proposal = AiSocialInitiativeService::propose($proposer, $F[$fid]["traits"],
                    ["phase" => $phase], crc32($fid . "social" . $age . $proposer["id"]));
                if($proposal !== "warzone_patrol"){
                    continue;
                }
                if($rand() > 0.16){ continue; }
                $party = [$proposer];
                foreach($F[$fid]["members"] as $m){
                    if($m["id"] === $proposer["id"] || count($party) >= 5){ continue; }
                    if(AiSocialInitiativeService::accepts($m, "warzone_patrol",
                        $F[$fid]["traits"], 1.0, crc32($m["id"] . $age))){
                        $party[] = $m;
                    }
                }
                if(count($party) < 2){ continue; }
                $F[$fid]["totals"]["proposals"]++;
                $F[$fid]["totals"]["warzone_seconds"] += 1800 * count($party);
                // Spot an enemy faction present in Warzone (proximity, not omniscience).
                $enemyId = null;
                $candidates = array_keys($F);
                shuffle($candidates);
                foreach($candidates as $cand){
                    if($cand === $fid || in_array($cand, $F[$fid]["allies"], true)){ continue; }
                    if($rand() < 0.5){ $enemyId = $cand; break; }
                }
                if($enemyId === null){ continue; }
                $enemyParty = $partyOf($F[$enemyId], 3 + (int)floor($rand() * 3));
                $F[$enemyId]["totals"]["warzone_seconds"] += 1800 * count($enemyParty);
                $text = $proposer["name"] . " (" . $F[$fid]["name"] . ") in faction chat: \""
                    . AiSocialInitiativeService::proposalLine((string)$proposer["name"],
                        "warzone_patrol", crc32($fid . $age)) . "\" — " . count($party)
                    . " went out and spotted " . count($enemyParty) . " "
                    . $F[$enemyId]["name"] . " outside their derp.";
                // Ally gank call.
                $sideA = [$fid => $party];
                foreach($F[$fid]["allies"] as $allyId){
                    if(!isset($F[$allyId])){ continue; }
                    $decision = AiSocialInitiativeService::allyCallDecision("gank",
                        $F[$allyId]["traits"],
                        (float)($F[$allyId]["opinion"][$fid] ?? 30.0), 120.0, 1.5,
                        $strengthOf($enemyParty) / max(1.0, $strengthOf($party)),
                        count($F[$allyId]["members"]),
                        crc32($allyId . "gank" . $age), $phase);
                    if($decision["come"]){
                        $sideA[$allyId] = $partyOf($F[$allyId], min(5, max(2, $decision["party"])));
                        $F[$fid]["totals"]["ally_calls"]++;
                        $text .= " " . $F[$fid]["name"] . " called " . $F[$allyId]["name"]
                            . " (\"guys we see some " . $F[$enemyId]["name"]
                            . " members\") and they came"
                            . ($decision["delay_seconds"] > 600 ? " late" : "") . ".";
                        break;
                    }
                }
                // Enemy help call.
                $sideB = [$enemyId => $enemyParty];
                foreach($F[$enemyId]["allies"] as $allyId){
                    if(!isset($F[$allyId]) || isset($sideA[$allyId])){ continue; }
                    $decision = AiSocialInitiativeService::allyCallDecision("help",
                        $F[$allyId]["traits"],
                        (float)($F[$allyId]["opinion"][$enemyId] ?? 30.0), 140.0, 1.5,
                        $strengthOf(array_merge(...array_values($sideA)))
                            / max(1.0, $strengthOf($enemyParty)),
                        count($F[$allyId]["members"]), crc32($allyId . "help" . $age), $phase);
                    if($decision["come"]){
                        $sideB[$allyId] = $partyOf($F[$allyId], min(5, max(2, $decision["party"])));
                        $F[$enemyId]["totals"]["ally_calls"]++;
                        $text .= " " . $F[$enemyId]["name"] . " called "
                            . $F[$allyId]["name"] . " for help and they answered.";
                        break;
                    }
                }
                $attackers = array_merge(...array_values($sideA));
                $defenders = array_merge(...array_values($sideB));
                $battle = AiLifecycleService::resolveBattle($attackers, $defenders,
                    $lifecycle->pieces(), $F[$fid]["traits"], $F[$enemyId]["traits"],
                    $now, crc32("patrol" . $fid . $age), $fid, $enemyId, "warzone");
                foreach(array_merge($attackers, $defenders) as $bm){
                    $syncMembers((string)$bm["faction"], [$bm]);
                }
                $winnerSide = $battle["winner"] === $fid ? $sideA : $sideB;
                $loserSide = $battle["winner"] === $fid ? $sideB : $sideA;
                $winnerName = $battle["winner"] === $fid ? $F[$fid]["name"] : $F[$enemyId]["name"];
                $lootTexts = [];
                foreach($battle["kills"] as $kill){
                    $F[$kill["killer_faction"]]["totals"]["kills"]++;
                    $F[$kill["killer_faction"]]["totals"]["warzone_kills"]++;
                    $F[$kill["victim_faction"]]["totals"]["deaths"]++;
                    // Loot a fallen piece from the victim.
                    $victim = null;
                    foreach($F[$kill["victim_faction"]]["members"] as &$vm){
                        if($vm["name"] === $kill["victim_name"]){ $victim = &$vm; break; }
                    }
                    if($victim !== null){
                        foreach(["chestplate", "helmet", "leggings", "boots", "weapon"] as $slot){
                            $pid = $victim["equipment"][$slot] ?? null;
                            if($pid === null){ continue; }
                            $piece = $lifecycle->pieces()[$pid] ?? null;
                            if($piece === null){ continue; }
                            if(!empty($piece["holy_protected"])){
                                $lifecycle->setPieceProtected((string)$pid, false, $now);
                                $lootTexts[] = $kill["victim_name"] . "'s white scroll saved their "
                                    . $piece["name"];
                                break;
                            }
                            unset($victim["equipment"][$slot]);
                            $victim["previous_equipment"][$slot] = $pid;
                            $how = $disposeLoot($kill["killer_faction"],
                                $kill["victim_faction"], $piece, $now);
                            $lootTexts[] = $kill["victim_name"] . " dropped " . $piece["name"]
                                . " (" . $piece["tier"] . ") — " . $how;
                            break;
                        }
                    }
                    unset($vm);
                    unset($victim);
                }
                $retreat = count($battle["kills"]) > 0 && $rand() < 0.5
                    ? " The losing side retreated to their derp." : "";
                $text .= " Fight: " . count($attackers) . "v" . count($defenders)
                    . ", " . $winnerName . " won, " . count($battle["kills"])
                    . " kills." . $retreat
                    . ($lootTexts !== [] ? " Loot: " . implode("; ", $lootTexts) . "." : "");
                $episodes[] = ["at" => $age, "kind" => "warzone_war", "text" => $text];
                $battles[] = ["at" => $age, "context" => "warzone",
                    "a" => implode("+", array_map(static fn($i) => $F[$i]["name"], array_keys($sideA))),
                    "b" => implode("+", array_map(static fn($i) => $F[$i]["name"], array_keys($sideB))),
                    "winner" => $winnerName, "kills" => $battle["kills"],
                    "participants" => $battle["participants"],
                    "turning_point" => $battle["turning_point"], "loot" => $lootTexts];
                if($firsts["warzone_war"] === null){
                    $firsts["warzone_war"] = ["at" => $age, "text" => $text];
                }
                break; // one emergent war per step keeps pacing smooth
            }
        }

        // ---- AH: surplus cosmic listing, need-based AI + player demand ----
        if($phase >= 1){
            foreach(array_keys($F) as $fid){
                $unsold = 0;
                foreach($listings as $l){
                    if($l["seller"] === $fid && $l["status"] === "open"){ $unsold++; }
                }
                if($unsold >= AiLifecycleService::maxUnsoldListings($age)){ continue; }
                if(!$schedule->listingEligible($fid, $now)){ continue; }
                if($rand() > 0.30){ continue; }
                $reserves = ["white_scroll" => 2, "black_scroll" => 1,
                    "enchantment_orb" => 1, "soul_gem" => 1];
                $candidate = null; $candidatePiece = null;
                foreach($F[$fid]["inventory"] as $itemKey => $count){
                    $reserve = $reserves[$itemKey]
                        ?? (str_starts_with((string)$itemKey, "spawner_") ? 0 : 1);
                    if((int)$count <= $reserve){ continue; }
                    if(AiLifecycleService::buyNeed((string)$itemKey, $F[$fid]["members"],
                        $lifecycle->pieces(), [], 99)["need"]){ continue; }
                    $candidate = (string)$itemKey;
                    break;
                }
                if($candidate === null){
                    foreach($lifecycle->pieces() as $piece){
                        if(($piece["faction_id"] ?? "") !== $fid){ continue; }
                        if(($piece["status"] ?? "") !== "stored"){ continue; }
                        if(AiLifecycleService::buyNeed((string)$piece["name"],
                            $F[$fid]["members"], $lifecycle->pieces(), [], 99)["need"]){
                            continue;
                        }
                        $candidatePiece = $piece;
                        break;
                    }
                }
                if($candidate === null && $candidatePiece === null){ continue; }
                if(!$schedule->tryClaimListing($fid, $now, 0.0)){ continue; }
                if($candidatePiece !== null){
                    $lifecycle->transitionPiece((string)$candidatePiece["id"], "listed",
                        null, $now, "ah_surplus_listing");
                    $label = (string)$candidatePiece["name"];
                    $value = (int)$candidatePiece["value"];
                    $key = "piece:" . $candidatePiece["id"];
                }else{
                    $F[$fid]["inventory"][$candidate]--;
                    if($F[$fid]["inventory"][$candidate] <= 0){
                        unset($F[$fid]["inventory"][$candidate]);
                    }
                    $label = CosmicProgressionService::itemLabel($candidate);
                    $value = CosmicProgressionService::itemValue($candidate);
                    $key = $candidate;
                }
                $markup = AiFactionPersonality::economicProfile($fid)["sell_markup"];
                $price = max(50, (int)round($value * $markup * (0.9 + $rand() * 0.25)));
                $listings[++$listingSeq] = ["id" => $listingSeq, "seller" => $fid,
                    "item" => $label, "item_key" => $key, "price" => $price,
                    "status" => "open", "at" => $age, "buyer" => null, "sold_price" => null];
                if($firsts["ah_listing"] === null){
                    $firsts["ah_listing"] = ["at" => $age, "faction" => $F[$fid]["name"],
                        "item" => $label, "price" => $price];
                }
            }
            // Sales: AI need buyers first, then separated player demand.
            foreach($listings as &$listing){
                if($listing["status"] !== "open"){ continue; }
                if($age - (int)$listing["at"] > 86400){
                    $listing["status"] = "expired";
                    if(str_starts_with((string)$listing["item_key"], "piece:")){
                        $lifecycle->transitionPiece(substr((string)$listing["item_key"], 6),
                            "stored", null, $now, "ah_expired_return");
                    }else{
                        $k = (string)$listing["item_key"];
                        $F[$listing["seller"]]["inventory"][$k] =
                            (int)($F[$listing["seller"]]["inventory"][$k] ?? 0) + 1;
                    }
                    continue;
                }
                $buyer = null;
                foreach(array_keys($F) as $fid){
                    if($fid === $listing["seller"]){ continue; }
                    if($F[$fid]["vault"] < (int)$listing["price"] * 3){ continue; }
                    $shortage = [];
                    foreach(["white_scroll" => 2, "black_scroll" => 1,
                        "enchantment_orb" => 1, "soul_gem" => 1, "lootbox" => 1] as $k => $want){
                        $shortage[$k] = max(0, $want - (int)($F[$fid]["inventory"][$k] ?? 0));
                    }
                    if(!AiLifecycleService::buyNeed((string)$listing["item"],
                        $F[$fid]["members"], $lifecycle->pieces(), $shortage, 99)["need"]){
                        continue;
                    }
                    if($rand() < 0.35){ $buyer = $fid; break; }
                }
                $isPlayer = false;
                if($buyer === null && $rand() < 0.10){
                    $isPlayer = true; // external player demand, tracked separately
                }
                if($buyer === null && !$isPlayer){ continue; }
                $price = (int)$listing["price"];
                $fee = (int)floor($price * 0.05);
                if($isPlayer){
                    $playerDemand += $price;
                    $listing["buyer"] = "player";
                }else{
                    $F[$buyer]["vault"] -= $price;
                    $listing["buyer"] = $buyer;
                    $F[$buyer]["totals"]["ah_bought"]++;
                    if(str_starts_with((string)$listing["item_key"], "piece:")){
                        $pid = substr((string)$listing["item_key"], 6);
                        $piece = $lifecycle->pieces()[$pid] ?? null;
                        if($piece !== null){
                            $lifecycle->transferPiece($pid, $buyer, "stored", null, $now,
                                "ah_purchase");
                            $choice = AiLifecycleService::distributionChoice(
                                $F[$buyer]["members"], $lifecycle->pieces()[$pid],
                                $lifecycle->pieces(), "peace", $now);
                            if($choice !== null){
                                foreach($F[$buyer]["members"] as &$m){
                                    if((string)$m["id"] !== $choice["member_id"]){ continue; }
                                    $slot = (string)$piece["slot"];
                                    $prev = $m["equipment"][$slot] ?? null;
                                    if($prev !== null){
                                        $m["previous_equipment"][$slot] = $prev;
                                        $lifecycle->transitionPiece((string)$prev, "stored",
                                            null, $now, "replaced_by_ah_piece");
                                    }
                                    $m["equipment"][$slot] = $pid;
                                    $lifecycle->transitionPiece($pid, "equipped",
                                        (string)$m["id"], $now, "ah_issue");
                                }
                                unset($m);
                            }
                        }
                    }else{
                        $k = (string)$listing["item_key"];
                        if(str_starts_with($k, "spawner_")
                            && count($F[$buyer]["spawners"]) < 2 + $F[$buyer]["base_level"] * 2){
                            $F[$buyer]["spawners"][] = ["type" => substr($k, 8), "level" => 1];
                        }else{
                            $F[$buyer]["inventory"][$k] =
                                (int)($F[$buyer]["inventory"][$k] ?? 0) + 1;
                        }
                    }
                }
                if($isPlayer && str_starts_with((string)$listing["item_key"], "piece:")){
                    $lifecycle->transferPiece(substr((string)$listing["item_key"], 6),
                        "player", "stored", null, $now, "ah_player_purchase");
                }
                $F[$listing["seller"]]["vault"] += $price - $fee;
                $sinks += $fee;
                $F[$listing["seller"]]["totals"]["ah_sold"]++;
                $listing["status"] = "sold";
                $listing["sold_price"] = $price;
                $social->recordSale((string)$listing["item"], $price,
                    $F[$listing["seller"]]["vault"], $now, $isPlayer ? "player" : "faction");
            }
            unset($listing);
        }
        // ---- Hoxton raids + ally help + intel ----
        if($phase >= 2 && $age % 43200 === 0){
            $enemies = ["londonfields", "amhurst", "bethnalgreen", "rr", "kingsmead"];
            $raider = $enemies[(int)floor($rand() * count($enemies)) % count($enemies)];
            if($rand() < 0.75){
                $hoxtonRaids++;
                $attackers = $partyOf($F[$raider], 4);
                $defenders = array_slice($hoxton["members"], 0, 5);
                foreach(["homerton", "hollyst", "pembury"] as $allyId){
                    $decision = AiSocialInitiativeService::allyCallDecision("help",
                        $F[$allyId]["traits"], 45.0,
                        100.0, 1.5,
                        $strengthOf($attackers) / max(1.0, $strengthOf($defenders)),
                        count($F[$allyId]["members"]),
                        crc32($allyId . "hoxton" . $age), $phase);
                    if($decision["come"]){
                        $defenders = array_merge($defenders, $partyOf($F[$allyId], 3));
                        $allyHelp++;
                        $intelShares++;
                        break;
                    }
                }
                $battle = AiLifecycleService::resolveBattle($attackers, $defenders,
                    $lifecycle->pieces(), $F[$raider]["traits"],
                    ["aggression" => 0.6, "caution" => 0.4], $now,
                    crc32("hoxtonraid" . $age), $raider, "hoxton", "raid");
                foreach(array_merge($attackers, $defenders) as $bm){
                    if(isset($F[(string)$bm["faction"]])){
                        $syncMembers((string)$bm["faction"], [$bm]);
                    }
                }
                $battles[] = ["at" => $age, "context" => "raid",
                    "a" => $F[$raider]["name"], "b" => "Hoxton (+allies)",
                    "winner" => $battle["winner"] === $raider ? $F[$raider]["name"] : "Hoxton",
                    "kills" => $battle["kills"], "participants" => $battle["participants"],
                    "turning_point" => $battle["turning_point"], "loot" => []];
                foreach($battle["kills"] as $kill){
                    if(isset($F[$kill["killer_faction"]])){
                        $F[$kill["killer_faction"]]["totals"]["kills"]++;
                    }
                    if(isset($F[$kill["victim_faction"]])){
                        $F[$kill["victim_faction"]]["totals"]["deaths"]++;
                    }
                }
                $episodes[] = ["at" => $age, "kind" => "raid",
                    "text" => $F[$raider]["name"] . " raided Hoxton; "
                        . ($allyHelp > 0 ? "allies answered the call. " : "")
                        . ($battle["winner"] === $raider ? $F[$raider]["name"] . " breached."
                            : "Hoxton held the base.")];
            }
        }
        // ---- Diplomacy / betrayal (genuine decision, zero valid) ----
        if($age > 0 && $age % 86400 === 0){
            foreach(array_keys($F) as $fid){
                foreach($F[$fid]["allies"] as $allyId){
                    if(!isset($F[$allyId])){ continue; }
                    $decision = AiDiplomacyEngine::abandonDecision($F[$fid]["traits"],
                        (float)($F[$fid]["opinion"][$allyId] ?? 25.0), 60,
                        (int)$F[$allyId]["vault"],
                        ["opinion" => (float)($F[$fid]["opinion"][$allyId] ?? 25.0),
                         "shared_enemies" => 1, "alliance_age_days" => (float)$day,
                         "their_betrayals" => 0, "desperation" => 0.1,
                         "ally_strength_ratio" => 1.0]);
                    if($decision["action"] === "betray"){
                        $betrayals++;
                        $F[$fid]["allies"] = array_values(array_diff($F[$fid]["allies"], [$allyId]));
                        $F[$allyId]["allies"] = array_values(array_diff($F[$allyId]["allies"], [$fid]));
                        $episodes[] = ["at" => $age, "kind" => "betrayal",
                            "text" => $F[$fid]["name"] . " betrayed " . $F[$allyId]["name"] . "."];
                    }
                }
            }
        }
        // ---- Checkpoints / daily snapshots ----
        foreach([3600, 21600, 86400, 259200, 604800] as $cp){
            if($age === $cp || ($age > 0 && $age < $cp && $age + $step > $cp && !isset($checkpoints[$cp]))){
                $snap = [];
                foreach($F as $fid => $f){
                    $tiers = [];
                    $sets = 0; $gsets = 0;
                    foreach($f["members"] as $m){
                        $tiers[] = AiLifecycleService::memberGearTier($m, $lifecycle->pieces());
                        $status = AiLifecycleService::memberSetStatus($m, $lifecycle->pieces());
                        if($status["cosmic_set"]){ $sets++; }
                        if($status["gset"]){ $gsets++; }
                    }
                    $pieceValue = 0;
                    foreach($lifecycle->pieces() as $piece){
                        if(($piece["faction_id"] ?? "") === $fid
                            && in_array($piece["status"] ?? "", ["equipped", "stored"], true)){
                            $pieceValue += (int)$piece["value"];
                        }
                    }
                    $snap[$fid] = ["members" => count($f["members"]),
                        "vault" => $f["vault"], "net_worth" => $f["vault"] + $pieceValue,
                        "avg_tier" => $tiers !== [] ? array_sum($tiers) / count($tiers) : 0.0,
                        "cosmic_sets" => $sets, "gsets" => $gsets,
                        "base_level" => $f["base_level"],
                        "spawners" => count($f["spawners"])];
                }
                $checkpoints[$cp] = $snap;
            }
        }
        if($age > 0 && $age % 86400 === 0){
            $dailySnap[$day - 1] = $checkpoints[86400] ?? [];
        }
    }
    $checkpoints["final"] = $checkpoints[604800] ?? end($checkpoints);
    if(count($dailySnap) < $days){
        for($d = count($dailySnap) + 1; $d <= $days; $d++){ $dailySnap[$d] = $checkpoints["final"]; }
    }
    $vaultSum = $hoxton["vault"];
    foreach($F as $f){ $vaultSum += $f["vault"]; }
    // Conservation: vaults + sinks = seed + player demand + event money.
    $conservationOk = ($vaultSum + $sinks) === ($seedTotal + $playerDemand + $eventMoney);
    return [
        "factions" => $F, "hoxton" => $hoxton, "pieces" => $lifecycle->pieces(),
        "listings" => $listings, "battles" => $battles, "episodes" => $episodes,
        "enchants_applied" => $enchantsApplied, "firsts" => $firsts,
        "checkpoints" => $checkpoints, "daily_snap" => $dailySnap,
        "conservation_ok" => $conservationOk, "vault_sum" => $vaultSum,
        "sinks" => $sinks, "player_demand" => $playerDemand,
        "event_money" => $eventMoney, "seed_total" => $seedTotal,
        "hoxton_raids" => $hoxtonRaids, "ally_help" => $allyHelp,
        "intel_shares" => $intelShares, "betrayals" => $betrayals,
        "ledger" => $ledger, "days" => $days,
    ];
}

function lifecycleSimReport(array $sim) : string{
    $F = $sim["factions"];
    $money = static fn(int $v) : string => "$" . number_format($v);
    $hours = static fn(int $s) : string => round($s / 3600, 1) . "h";
    $out = [];
    $out[] = "# Seven-Day Cosmic Progression Simulation — 2026-12-12";
    $out[] = "";
    $out[] = "Automated simulation through the live authorities (CosmicProgressionService, "
        . "AiLifecycleService, AiSocialInitiativeService). This is not Axolotl load testing "
        . "and not live Bedrock verification — Bedrock verification is Shaakir's client test.";
    $out[] = "";
    $out[] = "The loop: specialty cosmic sets from envoys/bosses/KOTH/lootboxes/AH, "
        . "spawner-room XP grinding, Enchanter books applied to cosmic pieces deriving "
        . "G-Set/God tiers, bases built/upgraded/defended, cosmic-only AH. "
        . "No iron armour manufactured, no vanilla resources traded.";
    $out[] = "";
    $firsts = $sim["firsts"];
    $out[] = "## SOTW arc";
    $out[] = "";
    foreach([
        "cosmic_piece" => "First cosmic set piece",
        "complete_cosmic_set" => "First complete cosmic set equipped",
        "advanced_piece" => "First advanced (G/God) piece",
        "gset_piece" => "First G-Set piece",
        "complete_gset" => "First complete G-Set",
        "god_piece" => "First God piece",
        "ah_listing" => "First AH listing",
        "warzone_war" => "First emergent Warzone war",
    ] as $key => $label){
        $f = $firsts[$key] ?? null;
        $out[] = "- **$label:** " . ($f === null ? "not reached in 7 days"
            : $hours((int)$f["at"]) . " — " . ($f["faction"] ?? "")
                . (isset($f["piece"]) ? ", " . $f["piece"] : "")
                . (isset($f["member"]) ? ", " . $f["member"] : "")
                . (isset($f["source"]) ? " (source: " . $f["source"] . ")" : "")
                . (isset($f["item"]) ? ", " . $f["item"] . " " . $money((int)$f["price"]) : ""));
    }
    $out[] = "- Early game is grind/base/cautious envoys; contested envoys and events "
        . "build through day 1; multi-faction Warzone wars only once factions have gear "
        . "worth fighting over. No instant endgame.";
    $out[] = "";
    $out[] = "Money: vaults " . $money((int)$sim["vault_sum"]) . " + sinks "
        . $money((int)$sim["sinks"]) . " = seed " . $money((int)$sim["seed_total"])
        . " + player demand " . $money((int)$sim["player_demand"]) . " + event money "
        . $money((int)$sim["event_money"]) . " — conserved exactly: "
        . ($sim["conservation_ok"] ? "yes" : "NO") . ". Betrayals: " . $sim["betrayals"]
        . " (genuine diplomacy decision; zero in a stable run is correct).";
    $out[] = "";

    $leaderboard = static function(string $title, callable $score, callable $fmt) use ($F, &$out) : void{
        $rows = [];
        foreach($F as $fid => $f){ $rows[] = [$f["name"], $score($f)]; }
        usort($rows, static fn($a, $b) => $b[1] <=> $a[1]);
        $out[] = "### $title";
        $out[] = "";
        foreach(array_slice($rows, 0, 8) as $i => $row){
            $out[] = ($i + 1) . ". " . $row[0] . " — " . $fmt($row[1]);
        }
        $out[] = "";
    };
    $out[] = "## Leaderboards";
    $out[] = "";
    $leaderboard("Spawner XP grinding (base)",
        static fn($f) => (int)$f["totals"]["xp_ground"],
        static fn($v) => number_format((int)$v) . " XP ground");
    $grinders = [];
    foreach($F as $f){
        foreach($f["members"] as $m){
            $grinders[] = [$m["name"] . " (" . $f["name"] . ")", (int)($m["xp_ground"] ?? 0)];
        }
    }
    usort($grinders, static fn($a, $b) => $b[1] <=> $a[1]);
    $out[] = "Top grinders: " . implode("; ", array_map(
        static fn($g) => $g[0] . " " . number_format($g[1]) . " XP",
        array_slice($grinders, 0, 5))) . ".";
    $out[] = "";
    $leaderboard("Warzone presence (time + kills + objectives)",
        static fn($f) => (int)$f["totals"]["warzone_seconds"]
            + (int)$f["totals"]["warzone_kills"] * 3600
            + (int)$f["totals"]["objectives"] * 7200,
        static fn($v) => number_format((int)$v) . " warzone score");
    foreach($F as $fid => $f){
        $F[$fid]["_wz"] = $f["name"] . ": " . round($f["totals"]["warzone_seconds"] / 3600, 1)
            . "h in Warzone, " . $f["totals"]["warzone_kills"] . " Warzone kills, "
            . $f["totals"]["objectives"] . " objectives held/won";
    }
    $wzRows = array_values($F);
    usort($wzRows, static fn($a, $b) => $b["totals"]["warzone_seconds"] <=> $a["totals"]["warzone_seconds"]);
    foreach(array_slice($wzRows, 0, 5) as $f){ $out[] = "- " . $f["_wz"]; }
    $out[] = "";
    $leaderboard("Envoys looted",
        static fn($f) => (int)$f["totals"]["envoy_chests"],
        static fn($v) => (int)$v . " envoy chests");
    $leaderboard("Bosses slain",
        static fn($f) => (int)$f["totals"]["boss_kills"],
        static fn($v) => (int)$v . " boss kills");
    $leaderboard("Enchantments applied to cosmic pieces",
        static fn($f) => (int)$f["totals"]["books_applied"],
        static fn($v) => (int)$v . " enchants applied");
    $leaderboard("Kills",
        static fn($f) => (int)$f["totals"]["kills"],
        static fn($v) => (int)$v . " kills");
    $leaderboard("Richest (vault)",
        static fn($f) => (int)$f["vault"],
        static fn($v) => "$" . number_format((int)$v));
    $final = $sim["checkpoints"]["final"] ?? [];
    $leaderboard("Strongest sets (avg member gear tier)",
        static function($f) use ($final){
            foreach($final as $fid => $snap){
                if(strtolower(str_replace(" ", "", $f["name"])) === $fid){
                    return (float)$snap["avg_tier"];
                }
            }
            return 0.0;
        },
        static fn($v) => "avg tier " . round((float)$v, 2));

    $out[] = "## Enchantments put onto God/G-Set pieces";
    $out[] = "";
    $godEnchants = array_filter($sim["enchants_applied"],
        static fn($e) => in_array($e["tier"], ["gset", "god"], true));
    if($godEnchants === []){
        $out[] = "No piece reached G/God tier with applied enchants in this run.";
    }else{
        foreach(array_slice(array_values($godEnchants), -25) as $e){
            $out[] = "- " . $hours((int)$e["at"]) . " " . $e["member"] . " (" . $e["faction"]
                . ") applied " . $e["enchant"] . " " . $e["level"] . " to " . $e["piece"]
                . " → " . $e["tier"] . " (" . $e["book_tier"] . " book)";
        }
    }
    $out[] = "";

    $out[] = "## Fights and episodes";
    $out[] = "";
    $notable = array_filter($sim["battles"], static fn($b) => count($b["kills"]) >= 2);
    if($notable === [] && $sim["episodes"] === []){
        $out[] = "No notable fights occurred in this run — none invented.";
    }
    foreach(array_slice(array_values($notable), 0, 20) as $b){
        $out[] = "### " . $hours((int)$b["at"]) . " — " . $b["a"] . " vs " . $b["b"]
            . " (" . $b["context"] . ")";
        $out[] = "";
        $out[] = "Winner: " . $b["winner"] . ". Turning point: " . $b["turning_point"] . ".";
        foreach($b["participants"] as $p){
            $out[] = "- " . $p["name"] . " (" . $p["faction"] . ") — "
                . ($p["gear"] !== [] ? implode(", ", $p["gear"]) : "no cosmic pieces yet");
        }
        foreach($b["kills"] as $k){
            $out[] = "- Kill: " . $k["killer_name"] . " (" . $k["killer_faction"] . ") killed "
                . $k["victim_name"] . " (" . $k["victim_faction"] . ")";
        }
        foreach($b["loot"] ?? [] as $loot){ $out[] = "- Loot: " . $loot; }
        $out[] = "";
    }
    foreach($sim["episodes"] as $e){
        $out[] = "- " . $hours((int)$e["at"]) . " [" . $e["kind"] . "] " . $e["text"];
    }
    $out[] = "";

    $out[] = "## Auction House — cosmic items only";
    $out[] = "";
    $sold = array_filter($sim["listings"], static fn($l) => $l["status"] === "sold");
    $unsold = array_filter($sim["listings"], static fn($l) => $l["status"] !== "sold");
    $out[] = count($sim["listings"]) . " listings, " . count($sold) . " sold, "
        . count($unsold) . " unsold/expired (returned to sellers). "
        . "Content: cosmic set pieces, books, scrolls, orbs, soul gems, pets, "
        . "spawners, lootboxes — nothing else.";
    $out[] = "";
    $out[] = "| Item | Seller | Price | Buyer | Status |";
    $out[] = "|---|---|---|---|---|";
    foreach(array_slice(array_values($sim["listings"]), 0, 60) as $l){
        $seller = $F[$l["seller"]]["name"] ?? $l["seller"];
        $buyer = $l["buyer"] === null ? "—"
            : ($l["buyer"] === "player" ? "player" : ($F[$l["buyer"]]["name"] ?? $l["buyer"]));
        $out[] = "| " . $l["item"] . " | " . $seller . " | " . $money((int)$l["price"])
            . " | " . $buyer . " | " . $l["status"] . " |";
    }
    $out[] = "";

    for($day = 1; $day <= (int)$sim["days"]; $day++){
        $out[] = "## Day $day";
        $out[] = "";
        $out[] = "| Faction | XP ground | XP spent | Envoys | Bosses | KOTH | Books applied | Warzone h | Base | Spawners | Vault |";
        $out[] = "|---|---|---|---|---|---|---|---|---|---|---|";
        foreach($F as $fid => $f){
            $d = $f["daily"][$day] ?? [];
            $out[] = "| " . $f["name"] . " | " . number_format((int)($d["xp_ground"] ?? 0))
                . " | " . number_format((int)($d["xp_spent"] ?? 0))
                . " | " . (int)($d["envoy_chests"] ?? 0)
                . " | " . (int)($d["boss_kills"] ?? 0)
                . " | " . (int)($d["koth_wins"] ?? 0)
                . " | " . (int)($d["books_applied"] ?? 0)
                . " | " . round((int)($d["warzone_seconds"] ?? 0) / 3600, 1)
                . " | lvl " . $f["base_level"] . " | " . count($f["spawners"])
                . " | " . $money((int)$f["vault"]) . " |";
        }
        $out[] = "";
    }

    $out[] = "## Every faction — final state (main factions first)";
    $out[] = "";
    foreach($F as $fid => $f){
        $snap = $final[$fid] ?? [];
        $out[] = "### " . $f["name"];
        $out[] = "";
        $out[] = "- Members " . count($f["members"]) . ", vault " . $money((int)$f["vault"])
            . ", base level " . $f["base_level"] . ", spawners " . count($f["spawners"])
            . ", cosmic pieces obtained " . $f["totals"]["pieces"]
            . ", complete cosmic sets " . (int)($snap["cosmic_sets"] ?? 0)
            . ", G-Sets " . (int)($snap["gsets"] ?? 0)
            . ", avg gear tier " . round((float)($snap["avg_tier"] ?? 0), 2);
        $out[] = "- XP ground " . number_format((int)$f["totals"]["xp_ground"])
            . ", XP spent at Enchanter " . number_format((int)$f["totals"]["xp_spent"])
            . ", books bought " . $f["totals"]["books_bought"]
            . ", applied " . $f["totals"]["books_applied"]
            . ", envoys " . $f["totals"]["envoy_chests"]
            . ", bosses " . $f["totals"]["boss_kills"]
            . ", KOTH " . $f["totals"]["koth_wins"]
            . ", lootboxes opened " . $f["totals"]["lootboxes_opened"];
        $out[] = "- Warzone " . round($f["totals"]["warzone_seconds"] / 3600, 1)
            . "h, kills " . $f["totals"]["kills"] . ", deaths " . $f["totals"]["deaths"]
            . ", AH sold " . $f["totals"]["ah_sold"] . ", bought " . $f["totals"]["ah_bought"]
            . ", proposals " . $f["totals"]["proposals"]
            . ", ally calls " . $f["totals"]["ally_calls"];
        $out[] = "";
    }
    $out[] = "Hoxton (player faction): raided " . $sim["hoxton_raids"]
        . " times, ally help arrived " . $sim["ally_help"]
        . " times, intel shares " . $sim["intel_shares"] . ".";
    return implode("\n", $out) . "\n";
}
