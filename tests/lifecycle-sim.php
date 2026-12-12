<?php
declare(strict_types=1);

/**
 * Lifecycle simulation (Shaakir 2026-12-12 09:27-09:30 GMT).
 *
 * Drives the REAL systems — AiLifecycleService (phase gates, piece
 * catalogue, registry, distribution, need-based AH, combat),
 * AiResourceLedger gather plans, AiScheduleService pacing,
 * AiProductionService recipes/prices, AiFactionPersonality/Brain,
 * SocialGraphService market, AiIntelService — for the MAIN named
 * estate factions (Homerton/HollyST/Pembury allies, LondonFields/
 * Amhurst/BethnalGreen/RR/Kingsmead enemies of Hoxton) plus the 20
 * cosmic AI factions. Hoxton is the player faction: player demand
 * and enemy raids/ally help involve it explicitly.
 *
 * Nothing is manufactured: pieces exist only after a production job
 * consumed resources/market ingredients/money over craft time;
 * kills only from modelled damage by equipped members; money
 * conserved exactly (vaults + sinks - player demand = seed).
 */

use Network\Core\Factions\AiDiplomacyEngine;
use Network\Core\Factions\AiEventEngine;
use Network\Core\Factions\AiPhysicalService;
use Network\Core\Factions\AiFactionBrain;
use Network\Core\Factions\AiFactionPersonality;
use Network\Core\Factions\AiIntelService;
use Network\Core\Factions\AiLifecycleService;
use Network\Core\Factions\AiProductionService;
use Network\Core\Factions\AiResourceLedger;
use Network\Core\Factions\AiScheduleService;
use Network\Core\Factions\SocialGraphService;

function lifecycleSimScenario(array $opts = []) : array{
    $days = (int)($opts["days"] ?? 7);
    $coarse = (bool)($opts["coarse"] ?? false);
    $seedBoost = $opts["seed_boost"] ?? [];       // factionId => explicit scenario money
    $rosterScale = $opts["roster_scale"] ?? [];   // factionId => factor
    $shock = $opts["shock"] ?? null;              // [factionId, at, vault_factor, member_loss]
    $t0 = 1700000000;
    $end = $t0 + $days * 86400;
    $tmp = sys_get_temp_dir() . "/lifecycle-sim-" . getmypid() . "-" . random_int(1000, 9999);
    @mkdir($tmp, 0777, true);
    $schedule = new AiScheduleService($tmp . "/sched.json", $t0);
    $prod = new AiProductionService($tmp . "/prod.json");
    $ledger = new AiResourceLedger($tmp . "/ledger.json");
    $intel = new AiIntelService($tmp . "/intel.json");
    $social = new SocialGraphService($tmp . "/social.json");
    $lifecycle = new AiLifecycleService(); // in-memory registry
    foreach([$schedule, $prod, $ledger, $intel, $social] as $svc){
        if(method_exists($svc, "beginBatch")){ $svc->beginBatch(); }
    }
    $schedule->beginBatch();

    $names = AiLifecycleService::allAiFactionNames(); // main named first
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
            "id" => $id, "name" => $name, "main" => AiLifecycleService::isNamedMain($id),
            "standing" => AiLifecycleService::standingRelation($id),
            "members" => $members, "target_roster" => $size,
            "vault" => $vault, "gear_fund" => 0,
            "stock" => ["wood" => 0, "stone" => 0, "iron" => 0, "gold" => 0, "diamonds" => 0],
            "market_stock" => ["enchant_book_legendary" => 0, "netherite_ingot" => 0, "strength_potion" => 0],
            "items" => [], // generic produced items: [name, value, made_at]
            "infra" => 0, "infra_progress" => 0.0, "infra_paid" => false,
            "territory" => 3, "goal" => "grind", "cycle" => 0,
            "jobs" => [], "allies" => [], "enemies" => [], "grudges" => [],
            "wins" => 0, "losses" => 0, "last_war" => 0, "last_raid_hoxton" => 0,
            "sets_completed" => [], "god_sets" => [],
            "totals" => [], "daily" => [],
        ];
        $schedule->seedFaction($id, $t0);
    }
    // Standing diplomacy: allies allied, enemies hostile to allies + Hoxton.
    foreach($F as $id => &$f){
        foreach($F as $otherId => $other){
            if($id === $otherId){ continue; }
            if($f["standing"] === "ally" && $other["standing"] === "ally"){ $f["allies"][] = $otherId; }
            if(($f["standing"] === "ally" && $other["standing"] === "enemy")
                || ($f["standing"] === "enemy" && $other["standing"] === "ally")){
                $f["enemies"][] = $otherId;
            }
        }
        if($f["standing"] === "enemy"){ $f["grudges"]["hoxton"] = 45; }
    }
    unset($f);
    // Hoxton (player faction): owner + recruited AI garrison, explicit
    // scenario state. Gear comes from player purchases (demand below
    // equips them over time); allies help defend, enemies raid.
    $hoxtonMembers = [];
    for($i = 0; $i < 6; $i++){
        $hoxtonMembers[] = AiLifecycleService::memberRecord([
            "id" => "hoxton-m" . ($i + 1), "name" => ["Void2Steps", "HoxtonGuard", "HoxtonArcher",
                "HoxtonTank", "HoxtonScout", "HoxtonEngineer"][$i],
            "role" => ["leader", "defender", "archer", "defender", "scout", "engineer"][$i],
            "skill" => 0.55 + $i * 0.05, "joined_at" => $t0, "potions" => 2,
        ], "hoxton");
    }

    $sinks = 0; $playerDemand = 0;
    $listings = []; $nextListing = 1; $liveListingIdx = []; $unsoldByFaction = [];
    $firsts = ["advanced_piece" => null, "gset_piece" => null, "complete_gset" => null,
        "god_piece" => null, "god_set" => null, "ah_listing" => null, "ah_sale" => null, "kill" => null];
    $battles = []; $betrayals = 0; $alliancesFormed = 0; $events = 0; $espionage = 0;
    $hoxtonRaids = 0; $allyHelp = 0; $intelShares = 0;
    $checkpoints = []; $checkpointTimes = [3600, 10800, 21600, 43200, 86400, 172800, 259200, 432000, 604800];
    $dailySnap = [];
    $infraCosts = [1 => ["wood" => 60, "stone" => 60], 2 => ["wood" => 80, "stone" => 120, "iron" => 10],
        3 => ["stone" => 250, "iron" => 40, "gold" => 10], 4 => ["stone" => 500, "iron" => 80, "gold" => 30, "diamonds" => 10]];
    $infraHours = [1 => 6, 2 => 12, 3 => 24, 4 => 48];
    $reserve = ["wood" => 120, "stone" => 200, "iron" => 30, "gold" => 10, "diamonds" => 6];

    $dayOf = static fn(int $now) : int => min($days, (int)floor(($now - $t0) / 86400) + 1);
    $counter = static function (array &$f, int $now, string $key, float $amount = 1) use ($dayOf) : void{
        $f["totals"][$key] = ($f["totals"][$key] ?? 0) + $amount;
        $d = $dayOf($now);
        $f["daily"][$d][$key] = ($f["daily"][$d][$key] ?? 0) + $amount;
    };
    $stockValue = static function (array $f) : int{
        $prices = ["wood" => 5, "stone" => 5, "iron" => 40, "gold" => 150, "diamonds" => 800];
        $v = 0;
        foreach($f["stock"] as $res => $amt){ $v += $amt * $prices[$res]; }
        foreach($f["market_stock"] as $item => $amt){
            $v += $amt * (AiProductionService::INGREDIENT_SOURCES[$item]["reference_price"] ?? 200);
        }
        return $v;
    };
    $equipmentValue = static function (string $fid) use ($lifecycle) : int{
        $v = 0;
        foreach($lifecycle->piecesForFaction($fid) as $piece){
            if(in_array($piece["status"], ["equipped", "stored", "listed"], true)){ $v += (int)$piece["value"]; }
        }
        return $v;
    };
    $snapshot = static function (array $f, int $now) use ($lifecycle, $stockValue, $equipmentValue) : array{
        $pieces = $lifecycle->pieces();
        $tiers = []; $stageCounts = []; $equipped = 0; $stored = 0; $lost = 0; $gsets = 0; $godSets = 0;
        foreach($f["members"] as $m){
            $tiers[] = AiLifecycleService::memberGearTier($m, $pieces);
            $stage = AiLifecycleService::memberGearStage($m, $pieces);
            $stageCounts[$stage] = ($stageCounts[$stage] ?? 0) + 1;
            $set = AiLifecycleService::memberSetStatus($m, $pieces);
            if($set["gset"] !== null){ $gsets++; }
            if($set["god"]){ $godSets++; }
        }
        foreach($lifecycle->piecesForFaction($f["id"]) as $piece){
            if($piece["status"] === "equipped"){ $equipped++; }
            elseif($piece["status"] === "stored"){ $stored++; }
            elseif($piece["status"] === "lost"){ $lost++; }
        }
        return ["at" => $now, "vault" => $f["vault"], "members" => count($f["members"]),
            "net_worth" => $f["vault"] + $f["gear_fund"] + $stockValue($f) + $equipmentValue($f["id"]),
            "stock" => $f["stock"], "infra" => $f["infra"], "territory" => $f["territory"],
            "avg_tier" => $tiers === [] ? 0.0 : round(array_sum($tiers) / count($tiers), 2),
            "stages" => $stageCounts, "equipped_pieces" => $equipped, "stored_pieces" => $stored,
            "lost_pieces" => $lost, "complete_gsets" => $gsets, "god_sets" => $godSets,
            "wins" => $f["wins"], "losses" => $f["losses"], "goal" => $f["goal"]];
    };
    foreach($F as $id => $f){ $checkpoints[0][$id] = $snapshot($f, $t0); }
    $dailySnap[0] = $checkpoints[0];

    // ---- production planning ----
    $nextGearJob = static function (array $f, int $now) use ($lifecycle, $t0) : ?array{
        $age = $now - $t0;
        $phase = AiLifecycleService::phaseIndex($age);
        $pieces = $lifecycle->pieces();
        $candidates = [];
        $memberTier = []; $memberAdvanced = [];
        $storedBest = [];
        foreach($lifecycle->piecesForFaction($f["id"]) as $sp){
            if($sp["status"] !== "stored"){ continue; }
            $v = AiLifecycleService::TIER_VALUE[$sp["tier"]] ?? 0;
            if($v > ($storedBest[$sp["slot"]] ?? 0)){ $storedBest[$sp["slot"]] = $v; }
        }
        foreach($f["members"] as $m){
            $memberTier[$m["id"]] = AiLifecycleService::memberGearTier($m, $pieces);
            $adv = 0;
            foreach($m["equipment"] as $eqId){
                $eq = $pieces[$eqId] ?? null;
                if($eq !== null && in_array($eq["tier"], ["gset", "god"], true)){ $adv += 2; }
                elseif($eq !== null && $eq["tier"] === "enchanted"){ $adv++; }
            }
            $memberAdvanced[$m["id"]] = $adv;
        }
        foreach($f["members"] as $m){
            if((int)($m["recover_until"] ?? 0) > $now){ continue; }
            foreach(AiLifecycleService::SLOTS as $slot){
                $curId = $m["equipment"][$slot] ?? null;
                $cur = $curId !== null ? ($pieces[$curId] ?? null) : null;
                $curTier = $cur !== null ? (string)$cur["tier"] : "none";
                if($cur !== null && $cur["status"] !== "equipped"){ continue; }
                $nextTier = match($curTier){
                    "none" => $phase >= 1 && $f["infra"] >= 1 ? "diamond" : "iron",
                    "iron" => "diamond", "diamond" => "enchanted",
                    "enchanted" => "gset", "gset" => "god", default => null,
                };
                if($nextTier === null){ continue; }
                if(($storedBest[$slot] ?? 0) >= (AiLifecycleService::TIER_VALUE[$nextTier] ?? 0)){ continue; }
                $cost = AiLifecycleService::pieceCost($nextTier, $slot);
                if($phase < $cost["min_phase"] || $f["infra"] < $cost["infra"]){ continue; }
                // Priority: frontline roles + skill + tier jump; spread
                // basics across roster before deepening one member.
                $roleWeight = ["leader" => 30, "attacker" => 26, "defender" => 24, "officer" => 20,
                    "archer" => 16, "engineer" => 12, "scout" => 8][$m["role"]] ?? 10;
                $score = $roleWeight + (float)$m["skill"] * 20
                    + (AiLifecycleService::TIER_VALUE[$nextTier] - (AiLifecycleService::TIER_VALUE[$curTier] ?? 0)) * 6
                    - $memberTier[$m["id"]] * 3;
                // Once advanced manufacturing opens, leaders finish
                // sets for their best frontline before spreading
                // diamond to every recruit (set completion matters).
                if($phase >= 1 && in_array($nextTier, ["diamond", "enchanted", "gset", "god"], true)){
                    $score += AiLifecycleService::TIER_VALUE[$nextTier] * 3;
                }
                if($phase >= 2 && in_array($nextTier, ["diamond", "enchanted", "gset", "god"], true)){
                    $score += $roleWeight * 0.8 + AiLifecycleService::TIER_VALUE[$nextTier] * 4;
                    // Finish sets: members already carrying advanced
                    // pieces get the next piece before a fresh member.
                    $score += $memberAdvanced[$m["id"]] * 45;
                    if($slot === "weapon" && $memberAdvanced[$m["id"]] < 8){ continue; } // armour set first
                    if($nextTier === "god" && $memberAdvanced[$m["id"]] < 8){ $score -= 70; } // complete set before god
                }
                $candidates[] = ["score" => $score, "member_id" => $m["id"], "slot" => $slot,
                    "tier" => $nextTier, "base_piece_id" => $curId, "cost" => $cost];
            }
        }
        usort($candidates, static fn($a, $b) => $b["score"] <=> $a["score"]);
        return array_slice($candidates, 0, 8);
    };

    $shockApplied = false;
    $now = $t0;
    while($now < $end){
        $step = $coarse ? 1800 : ($now - $t0 < 86400 ? 300 : 900);
        $now = min($end, $now + $step);
        $age = $now - $t0;
        $phase = AiLifecycleService::phaseIndex($age);
        if($shock !== null && !$shockApplied && $age >= (int)$shock[1] && isset($F[$shock[0]])){
            $shockApplied = true;
            $lost = (int)round($F[$shock[0]]["vault"] * (1 - (float)$shock[2]));
            $F[$shock[0]]["vault"] -= $lost; $sinks += $lost; // raid/loot sink, explicit
            $F[$shock[0]]["members"] = array_slice($F[$shock[0]]["members"], 0,
                max(3, count($F[$shock[0]]["members"]) - (int)$shock[3]));
        }
        foreach($F as $id => &$f){
            $traits = AiFactionPersonality::traits($id);
            // --- complete production jobs ---
            foreach($f["jobs"] as $ji => $job){
                if($job["completes_at"] > $now){ continue; }
                unset($f["jobs"][$ji]);
                if($job["kind"] === "potion"){
                    $f["market_stock"]["strength_potion"] += 4;
                    $counter($f, $now, "potions_brewed", 4);
                    continue;
                }
                if($job["base_piece_id"] !== null){
                    $lifecycle->transitionPiece($job["base_piece_id"], "consumed", null, $now,
                        "upgraded_into_" . $job["tier"]);
                }
                $piece = $lifecycle->registerPiece($id, $job["tier"], $job["slot"],
                    $job["archetype"], $job["crafter_id"], $now, $job["provenance"]);
                $counter($f, $now, "pieces_made");
                $counter($f, $now, "pieces_" . $job["tier"]);
                $f["daily"][$dayOf($now)]["made_list"][] = $job["tier"] . " " . $job["slot"]
                    . ($piece["set_name"] !== null ? " (" . $piece["set_name"] . ")" : "");
                foreach($f["members"] as &$m){
                    if($m["id"] === $job["crafter_id"]){ $m["manufactured"][] = $piece["id"]; }
                }
                unset($m);
                if(in_array($job["tier"], ["enchanted", "gset", "god"], true) && $firsts["advanced_piece"] === null){
                    $firsts["advanced_piece"] = ["at" => $age, "faction" => $f["name"], "piece" => $piece,
                        "chain" => $job["provenance"]];
                }
                if($job["tier"] === "gset" && $firsts["gset_piece"] === null){
                    $firsts["gset_piece"] = ["at" => $age, "faction" => $f["name"], "piece" => $piece,
                        "chain" => $job["provenance"]];
                }
                if($job["tier"] === "god" && $firsts["god_piece"] === null){
                    $firsts["god_piece"] = ["at" => $age, "faction" => $f["name"], "piece" => $piece,
                        "chain" => $job["provenance"]];
                }
                // Distribute strategically (context: war if at war).
                $context = ($f["goal"] === "raid" || $f["goal"] === "contest") ? "war"
                    : ($f["goal"] === "defend" ? "defence" : "peace");
                // The job was planned for a specific member (strategic
                // choice at planning time); issue to them so set
                // chains complete. Spares/purchases use open
                // distributionChoice instead.
                $choice = null;
                foreach($f["members"] as $m){
                    if($m["id"] === ($job["intended_member_id"] ?? null)
                        && (int)($m["recover_until"] ?? 0) <= $now){
                        $choice = ["member_id" => $m["id"], "score" => 0.0,
                            "reason" => "planned manufacture for " . $m["role"] . " " . $m["name"]
                                . " (set-chain / frontline priority)"];
                    }
                }
                if($choice === null){
                    $choice = AiLifecycleService::distributionChoice($f["members"], $piece,
                        $lifecycle->pieces(), $context, $now);
                }
                if($choice !== null){
                    foreach($f["members"] as &$m){
                        if($m["id"] !== $choice["member_id"]){ continue; }
                        $prev = $m["equipment"][$job["slot"]] ?? null;
                        if($prev !== null && $prev !== $job["base_piece_id"]){
                            $m["previous_equipment"][$job["slot"]] = $prev;
                            $lifecycle->transitionPiece($prev, "stored", null, $now, "replaced_by_upgrade");
                        }
                        if($job["base_piece_id"] !== null){
                            $m["previous_equipment"][$job["slot"]] = $job["base_piece_id"];
                        }
                        $m["equipment"][$job["slot"]] = $piece["id"];
                        $m["received"][] = $piece["id"];
                        $lifecycle->transitionPiece($piece["id"], "equipped", $m["id"], $now,
                            "issued: " . $choice["reason"]);
                        $counter($f, $now, "pieces_distributed");
                        $set = AiLifecycleService::memberSetStatus($m, $lifecycle->pieces());
                        if($set["gset"] !== null && !isset($f["sets_completed"][$m["id"]])){
                            $f["sets_completed"][$m["id"]] = $now;
                            $counter($f, $now, "gsets_completed");
                            $m["achievements"][] = "complete_gset_day" . $dayOf($now);
                            if($firsts["complete_gset"] === null){
                                $firsts["complete_gset"] = ["at" => $age, "faction" => $f["name"],
                                    "member" => $m["name"], "set" => $set["gset"],
                                    "why" => $choice["reason"]];
                            }
                        }
                        if($set["god"] && !isset($f["god_sets"][$m["id"]])){
                            $f["god_sets"][$m["id"]] = $now;
                            $counter($f, $now, "godsets_completed");
                            $m["achievements"][] = "god_set_day" . $dayOf($now);
                            if($firsts["god_set"] === null){
                                $firsts["god_set"] = ["at" => $age, "faction" => $f["name"],
                                    "member" => $m["name"], "why" => $choice["reason"]];
                            }
                        }
                    }
                    unset($m);
                }else{
                    $counter($f, $now, "pieces_stored");
                }
            }
            $f["jobs"] = array_values($f["jobs"]);

            // --- director goal ---
            if($schedule->claim($id, "director", $now)){
                $pieces = $lifecycle->pieces();
                $avgTier = 0.0;
                foreach($f["members"] as $m){ $avgTier += AiLifecycleService::memberGearTier($m, $pieces); }
                $avgTier /= max(1, count($f["members"]));
                $f["goal"] = AiFactionBrain::chooseGoal([], [
                    "avg_gear_tier" => $avgTier, "at_war" => false, "top_grudge" => 0,
                    "event" => "", "war_score" => $f["wins"] - $f["losses"], "vault" => $f["vault"],
                    "stockpile_total" => array_sum($f["stock"]), "health_ratio" => 1.0,
                    "members" => count($f["members"])]);
                if($phase === 0){ $f["goal"] = "grind"; }
            }
            $tasks = AiLifecycleService::assignTasks($f["members"], $f["goal"], $traits, $age, $f["cycle"]);
            foreach($f["members"] as &$m){ $m["task"] = $tasks[$m["id"]] ?? "idle"; }
            unset($m);

            // --- gathering (task-assigned, phase-gated) ---
            if($schedule->claim($id, "gather", $now)){
                $f["cycle"]++;
                $assigned = [];
                foreach($tasks as $mid => $task){ if($task === "gather"){ $assigned[] = $mid; } }
                $plan = AiResourceLedger::simulatedGatherPlan($f["members"], $f["stock"],
                    $f["goal"], $traits, ["season_age" => $age, "assigned_ids" => $assigned,
                    "cycle" => $f["cycle"], "faction_id" => $id]);
                foreach($plan["consumed"] as $res => $amt){
                    $amt = min($amt, $f["stock"][$res] ?? 0);
                    if($amt <= 0){ continue; }
                    $before = $f["stock"][$res]; $f["stock"][$res] -= $amt;
                    $ledger->record($id, $res, -$amt, $before, $f["stock"][$res],
                        "consumption", "tools", "base", "tool_upkeep", [], $now);
                    $counter($f, $now, "consumed_" . $res, $amt);
                }
                foreach($plan["actions"] as $action){
                    $res = $action["resource"];
                    $cap = AiResourceLedger::CAPS[$res] ?? 999;
                    $added = min($action["amount"], max(0, $cap - $f["stock"][$res]));
                    if($added <= 0){ continue; }
                    $before = $f["stock"][$res]; $f["stock"][$res] += $added;
                    $ledger->record($id, $res, $added, $before, $f["stock"][$res],
                        "simulated", $action["actor"], $action["location"], "gather", [], $now);
                    $counter($f, $now, "gathered_" . $res, $added);
                    foreach($f["members"] as &$m){
                        if($m["id"] === $action["actor"]){
                            $m["gathered"][$res] = ($m["gathered"][$res] ?? 0) + $added;
                        }
                    }
                    unset($m);
                }
            }

            // --- infrastructure building ---
            $builders = count(array_filter($tasks, static fn($t) => $t === "build"));
            if($f["infra"] < 4 && $builders >= 2){
                $nextLevel = $f["infra"] + 1;
                if(!$f["infra_paid"]){
                    $cost = $infraCosts[$nextLevel];
                    $affordable = true;
                    foreach($cost as $res => $amt){
                        if(($f["stock"][$res] ?? 0) < $amt){ $affordable = false; }
                    }
                    if($affordable){
                        foreach($cost as $res => $amt){
                            $before = $f["stock"][$res]; $f["stock"][$res] -= $amt;
                            $ledger->record($id, $res, -$amt, $before, $f["stock"][$res],
                                "consumption", "builders", "base", "infrastructure_" . $nextLevel, [], $now);
                            $counter($f, $now, "consumed_" . $res, $amt);
                        }
                        $f["infra_paid"] = true; $f["infra_progress"] = 0.0;
                    }
                }else{
                    $f["infra_progress"] += $builders * ($step / 3600.0);
                    if($f["infra_progress"] >= $infraHours[$nextLevel]){
                        $f["infra"] = $nextLevel; $f["infra_paid"] = false; $f["infra_progress"] = 0.0;
                        $counter($f, $now, "infra_levels");
                    }
                }
            }

            // --- production planning (gear first, surplus last) ---
            if($schedule->claim($id, "produce", $now)){
                // Reissue stored spares before manufacturing new pieces.
                foreach($lifecycle->piecesForFaction($id) as $spare){
                    if($spare["status"] !== "stored"){ continue; }
                    $choice = AiLifecycleService::distributionChoice($f["members"], $spare,
                        $lifecycle->pieces(), "peace", $now);
                    if($choice === null){ continue; }
                    // Never break a member's set chain with a spare
                    // from a different set.
                    if(($spare["set"] ?? null) !== null){
                        $breaksSet = false;
                        foreach($f["members"] as $m){
                            if($m["id"] !== $choice["member_id"]){ continue; }
                            foreach($m["equipment"] as $eqId){
                                $eq = $lifecycle->piece($eqId);
                                if($eq !== null && ($eq["set"] ?? null) !== null
                                    && $eq["set"] !== $spare["set"]){ $breaksSet = true; }
                            }
                        }
                        if($breaksSet){ continue; }
                    }
                    foreach($f["members"] as &$m){
                        if($m["id"] !== $choice["member_id"]){ continue; }
                        $prev = $m["equipment"][$spare["slot"]] ?? null;
                        if($prev !== null){
                            $m["previous_equipment"][$spare["slot"]] = $prev;
                            $lifecycle->transitionPiece($prev, "stored", null, $now, "replaced_by_spare");
                        }
                        $m["equipment"][$spare["slot"]] = $spare["id"];
                        $m["received"][] = $spare["id"];
                        $lifecycle->transitionPiece($spare["id"], "equipped", $m["id"], $now,
                            "spare_reissued: " . $choice["reason"]);
                        $counter($f, $now, "pieces_distributed");
                    }
                    unset($m);
                }
                $engineers = array_values(array_filter($f["members"],
                    static fn($m) => $m["role"] === "engineer"));
                $maxJobs = min(3, 1 + count($engineers));
                $gearJobs = count(array_filter($f["jobs"], static fn($j) => $j["kind"] === "gear"));
                $jobAttempts = 0;
                while($gearJobs < $maxJobs && $jobAttempts < $maxJobs){ $jobAttempts++;
                    $job = null;
                    foreach($nextGearJob($f, $now) as $candidate){
                        // Extra slots only for advanced manufacturing.
                        if($jobAttempts > 1 && $phase >= 2
                            && in_array($candidate["tier"], ["leather", "iron"], true)){ continue; }
                        $affordable = true;
                        foreach($candidate["cost"]["resources"] as $res => $amt){
                            if(($f["stock"][$res] ?? 0) < $amt){ $affordable = false; }
                        }
                        if($affordable){ $job = $candidate; break; }
                    }
                    if($job !== null){
                        $cost = $job["cost"];
                        $missing = [];
                        foreach($cost["resources"] as $res => $amt){
                            if(($f["stock"][$res] ?? 0) < $amt){ $missing[$res] = $amt - $f["stock"][$res]; }
                        }
                        $marketCost = 0; $marketMissing = [];
                        foreach($cost["market"] as $item => $amt){
                            $have = $f["market_stock"][$item] ?? 0;
                            if($have < $amt){
                                $marketMissing[$item] = $amt - $have;
                                $marketCost += ($amt - $have)
                                    * (AiProductionService::INGREDIENT_SOURCES[$item]["reference_price"] ?? 1000);
                            }
                        }
                        $moneyTotal = $cost["money"] + $marketCost;
                        if($missing === [] && $f["vault"] >= $moneyTotal + 2000
                            && AiFactionPersonality::canAffordDiscretionary($id, $f["vault"] + $moneyTotal, $moneyTotal, 0.45)){
                            foreach($cost["resources"] as $res => $amt){
                                $before = $f["stock"][$res]; $f["stock"][$res] -= $amt;
                                $ledger->record($id, $res, -$amt, $before, $f["stock"][$res],
                                    "consumption", "crafters", "base", "manufacture_" . $job["tier"] . "_" . $job["slot"], [], $now);
                                $counter($f, $now, "consumed_" . $res, $amt);
                            }
                            foreach($cost["market"] as $item => $amt){
                                $f["market_stock"][$item] = max(0, ($f["market_stock"][$item] ?? 0) - $amt);
                                $counter($f, $now, "consumed_" . $item, $amt);
                            }
                            if($marketMissing !== []){
                                $counter($f, $now, "market_purchases", $marketCost);
                            }
                            $f["vault"] -= $moneyTotal; $sinks += $moneyTotal;
                            $counter($f, $now, "craft_fees", $moneyTotal);
                            $crafter = $engineers[0] ?? $f["members"][0];
                            foreach($engineers as $e){
                                if($e["skill"] > $crafter["skill"]){ $crafter = $e; }
                            }
                            $member = null;
                            foreach($f["members"] as $m){ if($m["id"] === $job["member_id"]){ $member = $m; } }
                            $archetype = AiLifecycleService::archetypeForMember($member ?? ["role" => "attacker"]);
                            if($job["base_piece_id"] !== null){
                                $lifecycle->transitionPiece($job["base_piece_id"], "in_production",
                                    $job["member_id"], $now, "upgrade_started_" . $job["tier"]);
                            }
                            $f["jobs"][] = ["kind" => "gear", "tier" => $job["tier"], "slot" => $job["slot"],
                                "archetype" => $archetype, "crafter_id" => $crafter["id"],
                                "base_piece_id" => $job["base_piece_id"],
                                "completes_at" => $now + (int)round($cost["craft_seconds"] / (0.7 + $crafter["skill"] * 0.6)),
                                "intended_member_id" => $job["member_id"],
                                "provenance" => ["resources" => $cost["resources"], "market" => $cost["market"],
                                    "money" => $moneyTotal, "started_at" => $now, "phase" => $phase,
                                    "for_member" => $job["member_id"], "base_piece" => $job["base_piece_id"]]];
                            $counter($f, $now, "jobs_started");
                            $gearJobs++;
                        }else{ break; }
                    }else{ break; }
                    if($gearJobs >= $maxJobs){ break; }
                }
                if($gearJobs < $maxJobs && $phase >= 1 && $f["market_stock"]["strength_potion"] < count($f["members"])
                        && $f["stock"]["gold"] >= 4 && $f["vault"] >= 4000){
                        // Brew potions for war readiness (real inputs).
                        $before = $f["stock"]["gold"]; $f["stock"]["gold"] -= 2;
                        $ledger->record($id, "gold", -2, $before, $f["stock"]["gold"],
                            "consumption", "brewers", "base", "brew_potions", [], $now);
                        $counter($f, $now, "consumed_gold", 2);
                        $f["vault"] -= 200; $sinks += 200;
                        $f["jobs"][] = ["kind" => "potion", "completes_at" => $now + 1800];
                }
                // Surplus production for sale: trader/greedy factions
                // forge diamond gear for the market only from stock
                // above reserve + planned gear needs, phase >= 1,
                // unsold below cap. Income funds legendary books.
                $unsold = $unsoldByFaction[$id] ?? 0;
                if($phase >= 1 && $unsold < AiLifecycleService::maxUnsoldListings($age)
                    && count($f["items"]) < 2 && $traits["greed"] > 0.45){
                    $forge = ["diamond_sword" => ["diamonds" => 2, "iron" => 2, "value" => 500],
                        "diamond_helmet" => ["diamonds" => 4, "value" => 600],
                        "diamond_chestplate" => ["diamonds" => 6, "iron" => 2, "value" => 900]];
                    foreach($forge as $itemName => $recipe){
                        $surplus = true;
                        foreach($recipe as $res => $amt){
                            if($res === "value"){ continue; }
                            if(($f["stock"][$res] ?? 0) < $amt + ($reserve[$res] ?? 0) * 2){ $surplus = false; }
                        }
                        if(!$surplus){ continue; }
                        $demand = $social->demandIndex($itemName, $now);
                        $decision = AiProductionService::keepOrSell($itemName, $unsold, 2.0, 4.0,
                            $social->recordedPrice($itemName) ?? (int)round($recipe["value"] * 1.2),
                            (int)$recipe["value"], $demand);
                        if($decision !== "sell"){ continue; }
                        foreach($recipe as $res => $amt){
                            if($res === "value"){ continue; }
                            $before = $f["stock"][$res]; $f["stock"][$res] -= $amt;
                            $ledger->record($id, $res, -$amt, $before, $f["stock"][$res],
                                "consumption", "crafters", "base", "produce_" . $itemName, [], $now);
                            $counter($f, $now, "consumed_" . $res, $amt);
                        }
                        $f["items"][] = ["name" => $itemName, "value" => (int)$recipe["value"],
                            "made_at" => $now];
                        $counter($f, $now, "items_produced");
                        break;
                    }
                }
            }

            // --- AH listing: genuine surplus only, phase cap ---
            if($schedule->listingEligible($id, $now)){
                $unsold = $unsoldByFaction[$id] ?? 0;
                if($unsold < AiLifecycleService::maxUnsoldListings($age)){
                    $candidate = null; $candidateKind = null;
                    // Stored surplus pieces first (nobody needs them).
                    $storedBySlot = [];
                    foreach($lifecycle->piecesForFaction($id) as $piece){
                        if($piece["status"] === "stored"){ $storedBySlot[$piece["slot"]] = ($storedBySlot[$piece["slot"]] ?? 0) + 1; }
                    }
                    foreach($lifecycle->piecesForFaction($id) as $piece){
                        if($piece["status"] !== "stored"){ continue; }
                        $lastListed = 0;
                        foreach($piece["history"] as $h){
                            if($h["event"] === "ah_listed"){ $lastListed = max($lastListed, (int)$h["at"]); }
                        }
                        if($now - $lastListed < 172800 && $lastListed > 0){ continue; }
                        if(AiLifecycleService::isSurplusPiece($f["members"], $piece, $lifecycle->pieces(),
                            $storedBySlot[$piece["slot"]] ?? 0, $age)){
                            $candidate = $piece; $candidateKind = "piece"; break;
                        }
                    }
                    if($candidate === null && $f["items"] !== [] && $phase >= 1){
                        $candidate = $f["items"][0]; $candidateKind = "item";
                    }
                    if($candidate !== null && $schedule->tryClaimListing($id, $now)){
                        $itemName = $candidateKind === "piece"
                            ? $candidate["tier"] . "_" . $candidate["slot"] : $candidate["name"];
                        $recorded = $social->recordedPrice($itemName) ?? (int)$candidate["value"];
                        $price = (int)round($social->demandAdjustedPrice($itemName, $recorded, $now)
                            * AiFactionPersonality::economicProfile($id)["sell_markup"]);
                        $liveListingIdx[] = count($listings);
                        $unsoldByFaction[$id] = ($unsoldByFaction[$id] ?? 0) + 1;
                        $listings[] = ["id" => $nextListing++, "seller" => $id, "item" => $itemName,
                            "kind" => $candidateKind, "piece_id" => $candidateKind === "piece" ? $candidate["id"] : null,
                            "price" => max(50, $price), "listed_at" => $now, "expires_at" => $now + 86400,
                            "status" => "live", "buyer" => null];
                        if($candidateKind === "piece"){
                            $lifecycle->transitionPiece($candidate["id"], "listed", null, $now, "ah_listed");
                        }else{
                            array_shift($f["items"]);
                        }
                        $counter($f, $now, "ah_listings");
                        $f["daily"][$dayOf($now)]["listed_items"][] = $itemName . " $" . max(50, $price);
                        if($firsts["ah_listing"] === null){
                            $firsts["ah_listing"] = ["at" => $age, "faction" => $f["name"],
                                "item" => $itemName, "price" => max(50, $price),
                                "why" => "genuine surplus after member needs/reserves, phase "
                                    . AiLifecycleService::phaseId($age)];
                        }
                    }
                }
            }

            // --- AH buying: need-based only ---
            if($schedule->claim($id, "buy", $now)){
                $shortage = [];
                $plannedJob = $nextGearJob($f, $now)[0] ?? null;
                if($plannedJob !== null){
                    foreach($plannedJob["cost"]["market"] as $item => $amt){
                        if(($f["market_stock"][$item] ?? 0) < $amt){ $shortage[$item] = $amt; }
                    }
                }
                foreach($liveListingIdx as $li){
                    $listing = &$listings[$li];
                    if($listing["status"] !== "live" || $listing["seller"] === $id){ unset($listing); continue; }
                    $recorded = $social->recordedPrice($listing["item"]) ?? $listing["price"];
                    if(AiFactionPersonality::marketDecision($id, $f["vault"], $listing["price"],
                        $recorded, $social->demandIndex($listing["item"], $now)) !== "buy"){ continue; }
                    $need = AiLifecycleService::buyNeed($listing["item"], $f["members"],
                        $lifecycle->pieces(), $shortage, $f["market_stock"]["strength_potion"]);
                    if(!$need["need"]){ continue; }
                    $fee = (int)floor($listing["price"] * 0.05);
                    if($f["vault"] < $listing["price"] + $fee + 1500){ continue; }
                    $f["vault"] -= $listing["price"] + $fee;
                    $F[$listing["seller"]]["vault"] += $listing["price"];
                    $sinks += $fee;
                    $listing["status"] = "sold"; $listing["buyer"] = $id;
                    $unsoldByFaction[$listing["seller"]] = max(0, ($unsoldByFaction[$listing["seller"]] ?? 1) - 1);
                    $counter($f, $now, "ah_purchases");
                    $counter($f, $now, "ah_spend", $listing["price"]);
                    $counter($F[$listing["seller"]], $now, "ah_sales");
                    $counter($F[$listing["seller"]], $now, "ah_revenue", $listing["price"]);
                    $social->recordSale($listing["item"], $listing["price"], $f["vault"], $now, "faction");
                    if($firsts["ah_sale"] === null){
                        $firsts["ah_sale"] = ["at" => $age, "buyer" => $f["name"],
                            "seller" => $F[$listing["seller"]]["name"], "item" => $listing["item"],
                            "price" => $listing["price"], "why" => $need["reason"]];
                    }
                    if($listing["kind"] === "piece" && $listing["piece_id"] !== null){
                        $piece = $lifecycle->piece($listing["piece_id"]);
                        // Ownership transfers: piece now belongs to buyer.
                        $lifecycle->transitionPiece($listing["piece_id"], "stored", null, $now,
                            "sold_to_" . $id);
                        $choice = $piece !== null ? AiLifecycleService::distributionChoice(
                            $f["members"], $piece, $lifecycle->pieces(), "peace", $now) : null;
                        if($choice !== null && $piece !== null){
                            foreach($f["members"] as &$m){
                                if($m["id"] !== $choice["member_id"]){ continue; }
                                $prev = $m["equipment"][$piece["slot"]] ?? null;
                                if($prev !== null){
                                    $m["previous_equipment"][$piece["slot"]] = $prev;
                                    $lifecycle->transitionPiece($prev, "stored", null, $now, "replaced_by_purchase");
                                }
                                $m["equipment"][$piece["slot"]] = $piece["id"];
                                $m["received"][] = $piece["id"];
                                $lifecycle->transitionPiece($piece["id"], "equipped", $m["id"], $now, "bought_and_issued");
                            }
                            unset($m);
                        }
                    }elseif(isset($f["market_stock"][$listing["item"]])){
                        $f["market_stock"][$listing["item"]]++;
                    }else{
                        $f["items"][] = ["name" => $listing["item"], "value" => $listing["price"], "made_at" => $now];
                    }
                    break;
                }
                unset($listing);
            }

            // --- recruitment (autonomous, personality-gated) ---
            if($schedule->claim($id, "recruit", $now)){
                $decision = AiPhysicalService::autonomousRecruitDecision($f["members"],
                    $f["vault"], $f["goal"], false, $traits);
                if($decision["recruit"] && $f["vault"] >= AiPhysicalService::RECRUIT_FEE + 1000){
                    $f["vault"] -= AiPhysicalService::RECRUIT_FEE; $sinks += AiPhysicalService::RECRUIT_FEE;
                    $n = count($f["members"]) + 1;
                    $f["members"][] = AiLifecycleService::memberRecord([
                        "id" => $id . "-r" . $n . "-" . $now,
                        "name" => "Recruit" . $n . "-" . $f["name"],
                        "role" => $decision["role"] ?? $roles[$n % count($roles)],
                        "skill" => 0.35 + ((crc32($id . "-recruit-" . $now) & 0xFF) / 255.0) * 0.5,
                        "joined_at" => $now], $id);
                    $counter($f, $now, "recruits");
                }
            }

            // --- espionage (paid, gated) ---
            if($schedule->claim($id, "espionage", $now) && $phase >= 2
                && AiFactionPersonality::canAffordDiscretionary($id, $f["vault"], 25000, 0.20)){
                $targets = array_values(array_diff(array_keys($F), [$id], $f["allies"]));
                $target = $targets[(crc32($id . $now) & 0xFF) % count($targets)];
                $intel->recordReport($id, $target, ["members_est" => count($F[$target]["members"])],
                    "spy", 0.9, $now, "paid espionage");
                $f["vault"] -= 25000; $sinks += 25000; $espionage++;
                $counter($f, $now, "espionage_spend", 25000);
            }
        }
        unset($f);

        // --- listing expiry: items return to storage, never vanish ---
        foreach($liveListingIdx as $li){
            $listing = &$listings[$li];
            if($listing["status"] === "live" && $listing["expires_at"] <= $now){
                $listing["status"] = "expired";
                $unsoldByFaction[$listing["seller"]] = max(0, ($unsoldByFaction[$listing["seller"]] ?? 1) - 1);
                $counter($F[$listing["seller"]], $now, "ah_expired");
                if($listing["kind"] === "piece" && $listing["piece_id"] !== null){
                    $lifecycle->transitionPiece($listing["piece_id"], "stored", null, $now, "listing_expired_returned");
                }else{
                    $F[$listing["seller"]]["items"][] = ["name" => $listing["item"],
                        "value" => $listing["price"], "made_at" => $listing["listed_at"]];
                }
            }
        }
        unset($listing);
        if(count($liveListingIdx) > 400){
            $liveListingIdx = array_values(array_filter($liveListingIdx,
                static fn($li) => $listings[$li]["status"] === "live"));
        }

        // --- player demand (hourly): real external source ---
        if($age % 3600 < $step && $phase >= 1){
            $live = array_values(array_filter($listings, static fn($l) => $l["status"] === "live"));
            for($pd = 0; $pd < 2 && $live !== []; $pd++){
                $pick = $live[(crc32("player" . $now . $pd) & 0xFF) % count($live)];
                $live = array_values(array_filter($live, static fn($l) => $l["id"] !== $pick["id"]));
                $recorded = $social->recordedPrice($pick["item"]) ?? $pick["price"];
                if($pick["price"] <= (int)round($recorded * 1.30)){
                    foreach($listings as &$listing){
                        if($listing["id"] !== $pick["id"]){ continue; }
                        $fee = (int)floor($listing["price"] * 0.05);
                        $F[$listing["seller"]]["vault"] += $listing["price"];
                        $playerDemand += $listing["price"] + $fee; $sinks += $fee;
                        $listing["status"] = "sold"; $listing["buyer"] = "player";
                        $unsoldByFaction[$listing["seller"]] = max(0, ($unsoldByFaction[$listing["seller"]] ?? 1) - 1);
                        $counter($F[$listing["seller"]], $now, "ah_sales");
                        $counter($F[$listing["seller"]], $now, "ah_revenue", $listing["price"]);
                        $social->recordSale($listing["item"], $listing["price"], 100000, $now, "player");
                        if($listing["kind"] === "piece" && $listing["piece_id"] !== null){
                            $lifecycle->transitionPiece($listing["piece_id"], "sold", "player", $now, "bought_by_player");
                            // Player equips Hoxton garrison with bought gear.
                            $piece = $lifecycle->piece($listing["piece_id"]);
                            if($piece !== null){
                                $choice = AiLifecycleService::distributionChoice($hoxtonMembers, $piece,
                                    $lifecycle->pieces(), "defence", $now);
                                if($choice !== null){
                                    foreach($hoxtonMembers as &$hm){
                                        if($hm["id"] === $choice["member_id"]){
                                            $hm["equipment"][$piece["slot"]] = $piece["id"];
                                            $hm["received"][] = $piece["id"];
                                        }
                                    }
                                    unset($hm);
                                }
                            }
                        }
                    }
                    unset($listing);
                }
            }
        }

        // --- diplomacy / wars / events every 6h ---
        if($age % 21600 < $step && $age > 0){
            // Alliance formation + re-evaluation (standing never lapses).
            foreach($F as $id => &$f){
                $traits = AiFactionPersonality::traits($id);
                if($traits["diplomacy"] > 0.55 && count($f["allies"]) < 2){
                    foreach($F as $otherId => $other){
                        if($otherId === $id || in_array($otherId, $f["allies"], true)
                            || in_array($otherId, $f["enemies"], true)){ continue; }
                        if($social->opinionOf($id, $otherId, $now) < -20){ continue; }
                        if(AiFactionPersonality::traits($otherId)["diplomacy"] > 0.5
                            && (crc32($id . $otherId . $now) & 0xFF) / 255.0 < 0.25){
                            $f["allies"][] = $otherId; $F[$otherId]["allies"][] = $id;
                            $alliancesFormed++;
                            $intel->recordReport($id, $otherId, ["members_est" => count($F[$otherId]["members"])],
                                "scout", 0.6, $now, "alliance scouting");
                            $intelShares += $intel->shareWithAllies($id, $otherId, [$otherId => 0.8], $now);
                            break;
                        }
                    }
                }
                foreach($f["allies"] as $allyId){
                    $standingPair = ($f["standing"] === "ally" && $F[$allyId]["standing"] === "ally");
                    if($standingPair){ continue; }
                    $opinion = $social->opinionOf($id, $allyId, $now);
                    $shared = count(array_intersect($f["enemies"], $F[$allyId]["enemies"]));
                    $eval = AiDiplomacyEngine::allianceValue($traits, $opinion, $shared,
                        count($F[$allyId]["members"]) * 10, count($f["members"]) * 10, 0);
                    $weakness = (int)round(max(0.0, min(100.0,
                        100.0 - (count($F[$allyId]["members"]) / max(1, count($f["members"]))) * 60.0)));
                    $decision = AiDiplomacyEngine::abandonDecision($traits, $eval["value"],
                        $weakness, 0, ["opinion" => $opinion, "shared_enemies" => $shared,
                        "alliance_age_days" => $age / 86400.0, "their_betrayals" => 0,
                        "desperation" => $f["vault"] < 5000 ? 1.0 : ($f["vault"] < 15000 ? 0.6 : 0.0),
                        "ally_strength_ratio" => count($F[$allyId]["members"]) / max(1, count($f["members"]))]);
                    if($decision["action"] === "betray"){
                        $f["allies"] = array_values(array_diff($f["allies"], [$allyId]));
                        $F[$allyId]["allies"] = array_values(array_diff($F[$allyId]["allies"], [$id]));
                        $f["enemies"][] = $allyId; $F[$allyId]["enemies"][] = $id;
                        $social->recordContextual($allyId, $id, "betrayal", "witness", 0, $now, "alliance betrayal");
                        $betrayals++;
                    }elseif($decision["action"] === "abandon" && $eval["value"] < 5){
                        $f["allies"] = array_values(array_diff($f["allies"], [$allyId]));
                        $F[$allyId]["allies"] = array_values(array_diff($F[$allyId]["allies"], [$id]));
                    }
                }
            }
            unset($f);

            // Wars: intel + grudge + strength window; actual participants.
            foreach($F as $id => &$f){
                $traits = AiFactionPersonality::traits($id);
                if($phase < 2 || $now - $f["last_war"] < 172800){ continue; }
                if($traits["aggression"] < 0.45 && $f["enemies"] === []){ continue; }
                $roll = (crc32($id . "-war-" . $now) & 0xFF) / 255.0;
                if($roll > $traits["aggression"] * 0.40){ continue; }
                $candidates = array_values(array_filter($f["enemies"],
                    static fn($e) => isset($F[$e])));
                if($candidates === []){
                    $candidates = array_values(array_diff(array_keys($F), [$id], $f["allies"]));
                }
                $targetId = $candidates[(crc32($id . "-target-" . $now) & 0xFF) % count($candidates)];
                $target = &$F[$targetId];
                if(!$intel->knows($id, $targetId, $now)){
                    $intel->recordReport($id, $targetId,
                        AiIntelService::scoutObservation(["members" => count($target["members"]),
                            "power" => count($target["members"]) * 18], 0.1),
                        "scout", 0.6, $now, "pre-war scouting");
                    continue; // scout first, war later — no omniscience
                }
                $strength = static function (array $fac) use ($lifecycle) : float{
                    $pieces = $lifecycle->pieces(); $s = 0.0;
                    foreach($fac["members"] as $m){
                        $s += 10 + AiLifecycleService::memberGearTier($m, $pieces) * 8 + $m["skill"] * 6;
                    }
                    return $s;
                };
                $ratio = $strength($f) / max(1.0, $strength($target));
                if($ratio < 0.75 && $traits["caution"] > 0.4){ continue; }
                $pickParty = static function (array $fac, int $max) use ($lifecycle, $now) : array{
                    $pieces = $lifecycle->pieces();
                    $members = array_values(array_filter($fac["members"],
                        static fn($m) => (int)($m["recover_until"] ?? 0) <= $now));
                    usort($members, static function ($a, $b) use ($pieces){
                        $score = static fn($m) => AiLifecycleService::memberGearTier($m, $pieces) * 10
                            + $m["skill"] * 5 + (int)($m["kills"] ?? 0);
                        return $score($b) <=> $score($a);
                    });
                    return array_slice($members, 0, $max);
                };
                $partySize = min(10, max(5, (int)round(count($f["members"]) * 0.35)));
                $attackers = $pickParty($f, $partySize);
                $defenders = $pickParty($target, min(10, max(5, (int)round(count($target["members"]) * 0.35))));
                foreach([&$attackers, &$defenders] as &$party){
                    foreach($party as &$m){
                        $m["potions"] = min(3, (int)($m["potions"] ?? 0) + 1);
                    }
                    unset($m);
                }
                unset($party);
                $record = AiLifecycleService::resolveBattle($attackers, $defenders,
                    $lifecycle->pieces(), $traits, AiFactionPersonality::traits($targetId),
                    $now, (int)(crc32($id . $targetId . $now) & 0x7FFFFFFF), $id, $targetId);
                $lifecycle->recordBattle($record);
                $battles[] = $record;
                $f["last_war"] = $now; $target["last_war"] = $now;
                // Apply member outcomes back to rosters + equipment loss.
                $applyParty = static function (array &$fac, array $party) use ($lifecycle, $now, $counter) : void{
                    $byId = [];
                    foreach($party as $m){ $byId[$m["id"]] = $m; }
                    foreach($fac["members"] as &$m){
                        if(!isset($byId[$m["id"]])){ continue; }
                        $updated = $byId[$m["id"]];
                        $died = (int)$updated["deaths"] > (int)($m["deaths"] ?? 0);
                        $m = $updated;
                        if($died){
                            $counter($fac, $now, "casualties");
                            foreach($m["equipment"] as $slot => $pieceId){
                                $piece = $lifecycle->piece($pieceId);
                                if($piece !== null && !empty($piece["holy_protected"])){
                                    $counter($fac, $now, "holy_saves");
                                    continue; // White Scroll: god piece retained
                                }
                                $m["previous_equipment"][$slot] = $pieceId;
                                unset($m["equipment"][$slot]);
                                $lifecycle->transitionPiece($pieceId, "lost", null, $now,
                                    "died_in_battle_vs_" . $fac["id"]);
                                $counter($fac, $now, "pieces_lost");
                            }
                        }
                    }
                    unset($m);
                };
                $applyParty($f, $attackers);
                $applyParty($target, $defenders);
                foreach($record["kills"] as $kill){
                    $killerFac = $kill["killer_faction"] === $id ? $f : $target;
                    $counter($F[$kill["killer_faction"]], $now, "kills");
                    $counter($F[$kill["victim_faction"]], $now, "deaths");
                    $F[$kill["killer_faction"]]["daily"][$dayOf($now)]["kill_vs"][$kill["victim_faction"]] =
                        ($F[$kill["killer_faction"]]["daily"][$dayOf($now)]["kill_vs"][$kill["victim_faction"]] ?? 0) + 1;
                    if($firsts["kill"] === null){
                        $firsts["kill"] = ["at" => $age, "killer_faction" => $F[$kill["killer_faction"]]["name"],
                            "victim_faction" => $F[$kill["victim_faction"]]["name"]];
                    }
                }
                $counter($f, $now, "wars_fought"); $counter($target, $now, "wars_fought");
                $counter($f, $now, "potions_used", $record["potions_used"]);
                if($record["winner"] === "attacker"){
                    $f["wins"]++; $target["losses"]++;
                    $counter($f, $now, "wars_won"); $counter($target, $now, "wars_lost");
                    $loot = min(8000, (int)round($target["vault"] * 0.06));
                    $target["vault"] -= $loot; $f["vault"] += $loot;
                    $counter($f, $now, "loot", $loot);
                    if($target["territory"] > 1){ $target["territory"]--; $f["territory"]++; }
                    $target["grudges"][$id] = min(100, ($target["grudges"][$id] ?? 0) + 25);
                    $social->recordContextual($targetId, $id, "raid", "witness", $loot, $now, "war defeat");
                }else{
                    $target["wins"]++; $f["losses"]++;
                    $counter($target, $now, "wars_won"); $counter($f, $now, "wars_lost");
                    $f["grudges"][$targetId] = min(100, ($f["grudges"][$targetId] ?? 0) + 15);
                }
                unset($target);
            }
            unset($f);

            // Enemy main factions hunt/raid Hoxton; allies help defend.
            foreach($F as $id => &$f){
                if($f["standing"] !== "enemy" || $phase < 3){ continue; }
                if($now - $f["last_raid_hoxton"] < 259200){ continue; }
                $roll = (crc32($id . "-hoxton-" . $now) & 0xFF) / 255.0;
                if($roll > 0.45){ continue; }
                $f["last_raid_hoxton"] = $now; $hoxtonRaids++;
                $attackers = array_slice(array_values(array_filter($f["members"],
                    static fn($m) => (int)($m["recover_until"] ?? 0) <= $now)), 0, 8);
                $defenders = $hoxtonMembers;
                $helpers = 0;
                foreach($F as $allyId => $ally){
                    if($ally["standing"] !== "ally"){ continue; }
                    $party = array_slice(array_values(array_filter($ally["members"],
                        static fn($m) => (int)($m["recover_until"] ?? 0) <= $now)), 0, 3);
                    foreach($party as $m){ $defenders[] = $m; $helpers++; }
                    $intel->recordReport($allyId, $id, ["members_est" => count($f["members"])],
                        "scout", 0.6, $now, "watching Hoxton enemy");
                    $intelShares += $intel->shareWithAllies($allyId, $id, ["hoxton" => 0.9], $now);
                }
                if($helpers > 0){ $allyHelp++; }
                $record = AiLifecycleService::resolveBattle($attackers, $defenders,
                    $lifecycle->pieces(), AiFactionPersonality::traits($id),
                    ["aggression" => 0.5, "caution" => 0.6], $now,
                    (int)(crc32($id . "hoxton" . $now) & 0x7FFFFFFF), $id, "hoxton");
                $battles[] = $record;
                $counter($f, $now, "hoxton_raids");
                foreach($record["kills"] as $kill){
                    if($kill["killer_faction"] === $id){ $counter($f, $now, "kills"); }
                    if($kill["victim_faction"] === $id){ $counter($f, $now, "deaths"); }
                }
                // Enemy casualties lose gear/recover; Hoxton/ally records
                // are scenario state (ally member stats applied below).
                $byId = [];
                foreach($attackers as $m){ $byId[$m["id"]] = $m; }
                foreach($f["members"] as &$m){
                    if(isset($byId[$m["id"]])){ $m = $byId[$m["id"]]; }
                }
                unset($m);
                $defById = [];
                foreach($defenders as $m){ $defById[$m["id"]] = $m; }
                foreach($hoxtonMembers as &$hm){
                    if(isset($defById[$hm["id"]])){ $hm = $defById[$hm["id"]]; }
                }
                unset($hm);
                foreach($F as $allyId => &$ally){
                    if($ally["standing"] !== "ally"){ continue; }
                    foreach($ally["members"] as &$m){
                        if(isset($defById[$m["id"]])){
                            $m = $defById[$m["id"]];
                            $counter($ally, $now, "ally_help_defences");
                        }
                    }
                    unset($m);
                }
                unset($ally);
            }
            unset($f);
            foreach($F as $eid => $ef){
                if(AiEventEngine::chooseEvent(["koth", "envoy", "lms", "outpost"],
                    ["members" => count($ef["members"]), "vault" => $ef["vault"]],
                    AiFactionPersonality::traits($eid)) !== null){ $events++; }
            }
        }

        foreach($checkpointTimes as $cp){
            if($age >= $cp && !isset($checkpoints[$cp])){
                foreach($F as $id => $f){ $checkpoints[$cp][$id] = $snapshot($f, $now); }
            }
        }
        $day = $dayOf($now);
        if($age >= $day * 86400 - $step && !isset($dailySnap[$day])){
            foreach($F as $id => $f){ $dailySnap[$day][$id] = $snapshot($f, $now); }
        }
    }

    foreach($F as $id => $f){ $checkpoints["final"][$id] = $snapshot($f, $end); }
    $dailySnap[$days] = $checkpoints["final"];
    $vaultSum = 0;
    foreach($F as $f){ $vaultSum += $f["vault"] + $f["gear_fund"]; }
    $membersByFaction = [];
    foreach($F as $id => $f){ $membersByFaction[$id] = $f["members"]; }
    $membersByFaction["hoxton"] = $hoxtonMembers;
    $result = [
        "factions" => $F, "hoxton_members" => $hoxtonMembers, "lifecycle" => $lifecycle,
        "listings" => $listings, "battles" => $battles, "firsts" => $firsts,
        "checkpoints" => $checkpoints, "daily_snap" => $dailySnap,
        "seed_total" => $seedTotal, "vault_sum" => $vaultSum, "sinks" => $sinks,
        "player_demand" => $playerDemand, "betrayals" => $betrayals,
        "alliances" => $alliancesFormed, "events" => $events, "espionage" => $espionage,
        "hoxton_raids" => $hoxtonRaids, "ally_help" => $allyHelp, "intel_shares" => $intelShares,
        "fighter_leaderboard" => AiLifecycleService::fighterLeaderboard($membersByFaction, 25),
        "ledger" => $ledger, "t0" => $t0, "days" => $days,
        "conservation_ok" => $vaultSum + $sinks - $playerDemand === $seedTotal,
    ];
    foreach([$schedule, $prod, $ledger, $intel, $social] as $svc){
        if(method_exists($svc, "endBatch")){ $svc->endBatch(); }
    }
    return $result;
}

/** Full 7-day report: every day, every faction, main named first. */
function lifecycleSimReport(array $r) : string{
    $out = [];
    $out[] = "# 7-Day Faction Lifecycle Simulation — 2026-12-12";
    $out[] = "";
    $out[] = "Main named estate factions (Hoxton is the player faction; Homerton, HollyST, Pembury allied; "
        . "LondonFields, Amhurst, BethnalGreen, RR, Kingsmead hostile) plus the 20 cosmic AI factions, "
        . "driven through the real lifecycle systems (AiLifecycleService registry/provenance/distribution/"
        . "combat, AiResourceLedger gathering, AiScheduleService pacing, personality/brain decisions, "
        . "need-based Auction House). Pieces exist only after production jobs consumed inputs over craft "
        . "time; kills only from modelled damage by equipped members; money conserved exactly.";
    $out[] = "";
    $out[] = sprintf("Money: seed $%s = vaults+gear funds $%s + sinks $%s − player demand $%s. Conservation: %s.",
        number_format($r["seed_total"]), number_format($r["vault_sum"]), number_format($r["sinks"]),
        number_format($r["player_demand"]), $r["conservation_ok"] ? "EXACT" : "FAILED");
    $out[] = sprintf("Battles %d, Hoxton raids %d (ally help in %d), alliances formed %d, betrayals %d, "
        . "espionage ops %d, intel shares %d, event participations %d.",
        count($r["battles"]), $r["hoxton_raids"], $r["ally_help"], $r["alliances"],
        $r["betrayals"], $r["espionage"], $r["intel_shares"], $r["events"]);
    $listings = $r["listings"];
    $sold = array_filter($listings, static fn($l) => $l["status"] === "sold");
    $expired = array_filter($listings, static fn($l) => $l["status"] === "expired");
    $out[] = sprintf("Auction House: %d listings over 7 days (%.1f/hour average, cap is a maximum not a target), "
        . "%d sold, %d expired and returned to storage, %d still live.",
        count($listings), count($listings) / 168, count($sold), count($expired),
        count($listings) - count($sold) - count($expired));
    $out[] = "";
    $out[] = "## Firsts (exact chains)";
    foreach($r["firsts"] as $key => $first){
        if($first === null){ $out[] = "- $key: none in 7 days"; continue; }
        $who = $first["faction"] ?? (isset($first["buyer"])
            ? $first["buyer"] . " bought from " . $first["seller"]
            : (($first["killer_faction"] ?? "") . " killed " . ($first["victim_faction"] ?? "")));
        $line = sprintf("- %s at %.1fh: %s", $key, $first["at"] / 3600, $who);
        if(isset($first["piece"])){
            $p = $first["piece"];
            $line .= sprintf(" — %s %s%s, enchants %s", $p["tier"], $p["slot"],
                $p["set_name"] !== null ? " (" . $p["set_name"] . ")" : "",
                json_encode($p["enchants"]));
        }
        if(isset($first["member"])){ $line .= " — " . $first["member"]; }
        if(isset($first["item"])){ $line .= " — " . $first["item"] . " $" . ($first["price"] ?? ""); }
        if(isset($first["why"])){ $line .= " — why: " . $first["why"]; }
        if(isset($first["chain"])){ $line .= " — inputs: " . json_encode($first["chain"]); }
        $out[] = $line;
    }
    $out[] = "";
    $out[] = "## Checkpoints";
    $out[] = "| Checkpoint | Complete G-Sets | God Sets | Equipped pieces | Avg gear tier | Main-faction avg tier |";
    $out[] = "|---|---|---|---|---|---|";
    foreach([0 => "SOTW", 3600 => "1h", 10800 => "3h", 21600 => "6h", 43200 => "12h",
        86400 => "24h", 172800 => "Day 2", 259200 => "Day 3", 432000 => "Day 5", 604800 => "Day 7"] as $cp => $label){
        $rows = $r["checkpoints"][$cp] ?? null;
        if($rows === null){ continue; }
        $g = 0; $god = 0; $eq = 0; $tier = 0.0; $mainTier = 0.0; $mainCount = 0;
        foreach($rows as $fid => $row){
            $g += $row["complete_gsets"]; $god += $row["god_sets"]; $eq += $row["equipped_pieces"];
            $tier += $row["avg_tier"];
            if(AiLifecycleService::isNamedMain($fid)){ $mainTier += $row["avg_tier"]; $mainCount++; }
        }
        $out[] = sprintf("| %s | %d | %d | %d | %.2f | %.2f |", $label, $g, $god, $eq,
            $tier / max(1, count($rows)), $mainTier / max(1, $mainCount));
    }
    $out[] = "";
    $out[] = "## Global comparison (Day 7, main factions first)";
    $out[] = "| Faction | Main | Vault | Net worth | Members | Infra | Territory | W/L | Avg tier | G-Sets | God Sets | Kills | Deaths | AH sales | AH revenue |";
    $out[] = "|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|";
    foreach($r["factions"] as $id => $f){
        $snap = $r["checkpoints"]["final"][$id];
        $out[] = sprintf("| %s | %s | $%s | $%s | %d | %d | %d | %d/%d | %.2f | %d | %d | %d | %d | %d | $%s |",
            $f["name"], $f["main"] ? "MAIN" : "", number_format($f["vault"]),
            number_format($snap["net_worth"]), count($f["members"]), $f["infra"], $f["territory"],
            $f["wins"], $f["losses"], $snap["avg_tier"], $snap["complete_gsets"], $snap["god_sets"],
            (int)($f["totals"]["kills"] ?? 0), (int)($f["totals"]["deaths"] ?? 0),
            (int)($f["totals"]["ah_sales"] ?? 0), number_format((int)($f["totals"]["ah_revenue"] ?? 0)));
    }
    $out[] = "";
    $out[] = "## Top AI fighters";
    foreach($r["fighter_leaderboard"] as $i => $row){
        $out[] = sprintf("%d. %s (%s%s) — %d kills, %d deaths, %d assists, KD %.2f, damage %.0f",
            $i + 1, $row["name"], $row["faction"], $row["main_faction"] ? ", main" : "",
            $row["kills"], $row["deaths"], $row["assists"], $row["kd"], $row["damage"]);
    }
    $out[] = "";
    $resources = ["wood", "stone", "iron", "gold", "diamonds"];
    for($day = 1; $day <= $r["days"]; $day++){
        $out[] = "## Day $day";
        foreach($r["factions"] as $id => $f){
            $d = $f["daily"][$day] ?? [];
            $start = $r["daily_snap"][$day - 1][$id] ?? $r["daily_snap"][0][$id];
            $end = $r["daily_snap"][$day][$id] ?? $r["checkpoints"]["final"][$id];
            $gathered = []; $consumed = [];
            foreach($resources as $res){
                $gathered[] = "$res " . (int)($d["gathered_$res"] ?? 0);
                $consumed[] = "$res " . (int)($d["consumed_$res"] ?? 0);
            }
            $killVs = [];
            foreach($d["kill_vs"] ?? [] as $victim => $n){
                $killVs[] = AiLifecycleService::displayName($victim) . " x$n";
            }
            $stages = [];
            foreach($end["stages"] as $stage => $n){ $stages[] = "$stage $n"; }
            $out[] = sprintf("### %s%s", $f["name"], $f["main"] ? " (MAIN" . ($f["standing"] !== null ? ", " . $f["standing"] . " of Hoxton" : "") . ")" : "");
            $out[] = sprintf("- Overview: balance $%s → $%s, net worth $%s, members %d (recruited %d, casualties %d), wars %dW/%dL, territory %d, objective %s",
                number_format($start["vault"]), number_format($end["vault"]), number_format($end["net_worth"]),
                $end["members"], (int)($d["recruits"] ?? 0), (int)($d["casualties"] ?? 0),
                (int)($d["wars_won"] ?? 0), (int)($d["wars_lost"] ?? 0), $end["territory"], $end["goal"]);
            $out[] = sprintf("- Resources: gathered [%s]; consumed [%s]; market purchases $%s; remaining %s",
                implode(", ", $gathered), implode(", ", $consumed),
                number_format((int)($d["market_purchases"] ?? 0)), json_encode($end["stock"]));
            $out[] = sprintf("- Equipment: made %d (iron %d, diamond %d, enchanted %d, G-Set %d, God %d), distributed %d, stored %d, lost %d, complete G-Sets %d, God Sets %d, equipped pieces %d",
                (int)($d["pieces_made"] ?? 0), (int)($d["pieces_iron"] ?? 0), (int)($d["pieces_diamond"] ?? 0),
                (int)($d["pieces_enchanted"] ?? 0), (int)($d["pieces_gset"] ?? 0), (int)($d["pieces_god"] ?? 0),
                (int)($d["pieces_distributed"] ?? 0), $end["stored_pieces"], (int)($d["pieces_lost"] ?? 0),
                $end["complete_gsets"], $end["god_sets"], $end["equipped_pieces"]);
            if(!empty($d["made_list"])){
                $out[] = "- Pieces made: " . implode(", ", array_slice($d["made_list"], 0, 24))
                    . (count($d["made_list"]) > 24 ? " … (" . count($d["made_list"]) . " total)" : "");
            }
            $kills = (int)($d["kills"] ?? 0); $deaths = (int)($d["deaths"] ?? 0);
            $out[] = sprintf("- Combat: %d kills, %d deaths, KD %.2f, potions used %d%s",
                $kills, $deaths, $kills / max(1, $deaths), (int)($d["potions_used"] ?? 0),
                $killVs !== [] ? ", kills vs " . implode(", ", $killVs) : "");
            $out[] = sprintf("- Auction House: listed %d, sold %d, expired/returned %d, revenue $%s, spend $%s%s",
                (int)($d["ah_listings"] ?? 0), (int)($d["ah_sales"] ?? 0), (int)($d["ah_expired"] ?? 0),
                number_format((int)($d["ah_revenue"] ?? 0)), number_format((int)($d["ah_spend"] ?? 0)),
                !empty($d["listed_items"]) ? "; items: " . implode(", ", array_slice($d["listed_items"], 0, 12)) : "");
            $out[] = sprintf("- Progression: avg gear tier %.2f, roster stages [%s], infrastructure level %d",
                $end["avg_tier"], implode(", ", $stages), $end["infra"]);
        }
        $out[] = "";
    }
    $out[] = "Simulation only — not Axolotl load proof and not live Bedrock verification (Shaakir's client test).";
    return implode("\n", $out) . "\n";
}
