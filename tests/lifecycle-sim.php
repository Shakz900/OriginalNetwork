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
use Network\Core\Factions\AiInternalPoliticsService;
use Network\Core\Factions\AiFactionPersonality;
use Network\Core\Factions\AiLifecycleService;
use Network\Core\Factions\AiResourceLedger;
use Network\Core\Factions\AiScheduleService;
use Network\Core\Factions\AiSocialInitiativeService;
use Network\Core\Factions\CosmicProgressionService;
use Network\Core\Factions\SocialGraphService;
use Network\Core\Enchantments\EnchantmentKnowledge;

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
    $profile = (string)($opts["profile"] ?? "normal");
    $t0 = 1700000000;
    // Smaller intervals respecting actual activity schedules
    // (2026-12-12 correction): 15-minute steps main, 1-hour coarse
    // scenario variants. Both divide every checkpoint exactly.
    $step = $coarse ? 3600 : 900;
    $tmp = sys_get_temp_dir() . "/cosmic-sim-" . getmypid() . "-" . random_int(1000, 9999);
    @mkdir($tmp, 0777, true);
    $schedule = new AiScheduleService($tmp . "/sched.json", $t0);
    $ledger = new AiResourceLedger($tmp . "/ledger.json");
    $social = new SocialGraphService($tmp . "/social.json");
    $lifecycle = new AiLifecycleService();
    $factionPiecesById = static function(string $fid) use ($lifecycle) : array{
        $out = [];
        foreach($lifecycle->piecesForFaction($fid) as $pc){ $out[(string)$pc["id"]] = $pc; }
        return $out;
    };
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
                "traits" => [
                    "risk" => ((crc32($id . "-risk-" . $i) & 0xFF) / 255.0),
                    "loyalty" => 0.3 + ((crc32($id . "-loy-" . $i) & 0xFF) / 255.0) * 0.7,
                    "ambition" => ((crc32($id . "-amb-" . $i) & 0xFF) / 255.0),
                    "greed" => ((crc32($id . "-grd-" . $i) & 0xFF) / 255.0),
                    "sociability" => ((crc32($id . "-soc-" . $i) & 0xFF) / 255.0),
                ], "morale" => 0.7, "satisfaction" => 0.7,
            ], $id);
        }
        $vault = 15000 + $size * 1500 + (int)($seedBoost[$id] ?? 0);
        if($profile === "resource_poor"){ $vault = (int)round($vault * 0.45); }
        if($profile === "resource_rich"){ $vault = (int)round($vault * 1.9); }
        $seedTotal += $vault;
        $F[$id] = [
            "id" => $id, "name" => $name, "members" => $members, "vault" => $vault,
            "stock" => ["wood" => 0, "stone" => 0, "iron" => 0],
            "inventory" => [], "spawners" => [["type" => "zombie", "level" => 1],
                ["type" => "skeleton", "level" => 1]],
            "base_level" => 1, "claimed_land" => 4 + intdiv($size, 4),
            "initial_size" => $size,
            "traits" => (static function(array $t) use ($profile) : array{
                $shift = static fn(float $v, float $d) : float => max(0.02, min(0.98, $v + $d));
                if($profile === "aggressive"){
                    $t["aggression"] = $shift((float)$t["aggression"], 0.35);
                    $t["caution"] = $shift((float)$t["caution"], -0.25);
                }elseif($profile === "defensive"){
                    $t["aggression"] = $shift((float)$t["aggression"], -0.35);
                    $t["caution"] = $shift((float)$t["caution"], 0.3);
                }elseif($profile === "economic"){
                    $t["greed"] = $shift((float)($t["greed"] ?? 0.5), 0.35);
                    $t["aggression"] = $shift((float)$t["aggression"], -0.2);
                }
                return $t;
            })(AiFactionPersonality::traits($id)),
            "allies" => [], "enemies" => [], "opinion" => [],
            "morale" => 0.7, "reputation" => 0.0, "departed" => [], "stored_books" => [],
            "objective" => "fully_maxed_sets", "objective_since" => $t0,
            "totals" => ["kills" => 0, "deaths" => 0, "xp_ground" => 0, "xp_spent" => 0,
                "books_bought" => 0, "books_applied" => 0, "envoy_chests" => 0,
                "boss_kills" => 0, "koth_wins" => 0, "warzone_seconds" => 0,
                "warzone_kills" => 0, "objectives" => 0, "pieces" => 0,
                "lootboxes_opened" => 0, "ah_sold" => 0, "ah_bought" => 0,
                "base_upgrades" => 0, "proposals" => 0, "ally_calls" => 0,
                "assists" => 0, "recruits" => 0, "battles" => 0, "wars_won" => 0,
                "wars_lost" => 0, "betrayals" => 0, "territory_gained" => 0,
                "territory_lost" => 0, "resources_gathered" => 0,
                "resources_consumed" => 0, "ah_listed" => 0, "ah_revenue" => 0,
                "ah_spent" => 0, "scout_missions" => 0, "books_acquired" => 0, "book_outcomes" => []],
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
    if($profile === "strong_alliances"){
        foreach($cosmicIds as $id){
            $ally = $cosmicIds[(crc32($id) & 0xFF) % count($cosmicIds)];
            if($ally !== $id && !in_array($ally, $F[$id]["allies"], true)){
                $F[$id]["allies"][] = $ally; $F[$ally]["allies"][] = $id;
                $F[$id]["opinion"][$ally] = 55.0; $F[$ally]["opinion"][$id] = 55.0;
            }
        }
    }
    $competition = $profile === "high_competition" ? 1.5 : 1.0;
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
    $combatLedger = []; $eventLog = []; $activityCounts = [];
    $consolidations = [];
    $sinks = 0; $playerDemand = 0; $eventMoney = 0;
    $hoxtonRaids = 0; $allyHelp = 0; $intelShares = 0; $betrayals = 0;
    $firsts = ["cosmic_piece" => null, "complete_cosmic_set" => null,
        "advanced_piece" => null, "gset_piece" => null, "complete_gset" => null,
        "god_piece" => null, "ah_listing" => null, "warzone_war" => null];
    $checkpoints = []; $dailySnap = [];
    $listingSeq = 0;

    $grantLoot = static function(string $fid, array $descriptors, string $source,
        string $by, int $now) use (&$F, $lifecycle, &$firsts, $t0, &$eventLog) : array{
        $granted = ["pieces" => [], "items" => []];
        foreach($descriptors as $d){
            if(($d["kind"] ?? "") === "piece"){
                $piece = $lifecycle->registerAcquiredPiece($fid, $d, $source, $by, $now,
                    ["source" => $source], is_array($d["enchants"] ?? null) ? $d["enchants"] : []);
                $F[$fid]["totals"]["pieces"]++;
                $dayN = intdiv($now - $t0, 86400) + 1;
                $F[$fid]["daily"][$dayN]["pieces"] =
                    (int)($F[$fid]["daily"][$dayN]["pieces"] ?? 0) + 1;
                $eventLog[] = ["at" => $now - $t0, "kind" => "acquire",
                    "faction" => $F[$fid]["name"],
                    "text" => $F[$fid]["name"] . " acquired " . $piece["name"]
                        . " (" . $piece["id"] . ") from " . $source . "."];
                $choice = AiLifecycleService::distributionChoice(
                    $F[$fid]["members"], $piece, $lifecycle->pieces(), "peace", $now);
                if($choice !== null){
                    foreach($F[$fid]["members"] as &$m){
                        if((string)$m["id"] !== $choice["member_id"]){ continue; }
                        $slot = (string)$piece["slot"];
                        $prev = $m["equipment"][$slot] ?? null;
                        if($prev !== null){
                            $m["previous_equipment"][$slot] = $prev;
                            $lifecycle->transitionPiece((string)$prev, "stored",
                                (string)$m["id"], $now, "spare_set_piece");
                        }
                        $m["equipment"][$slot] = $piece["id"];
                        $m["received"][] = $piece["id"];
                        $lifecycle->transitionPiece($piece["id"], "equipped",
                            (string)$m["id"], $now, "issued: " . $choice["reason"]);
                        $piece["issued_to"] = (string)$m["name"];
                    }
                    unset($m);
                }
                $fresh = $lifecycle->pieces()[$piece["id"]] ?? null;
                if($fresh !== null && ($fresh["status"] ?? "") === "stored"
                    && ($fresh["owner"] ?? null) === null){
                    // Spare set building (few-sets objective): assign
                    // to the member weakest in that slot so spares
                    // accumulate into complete sets roster-wide.
                    $spareOwner = null; $spareScore = PHP_INT_MAX;
                    $sameSetSlots = [];
                    foreach($lifecycle->piecesForFaction($fid) as $ownedPc){
                        if(($ownedPc["set"] ?? null) === ($piece["set"] ?? null)
                            && ($ownedPc["owner"] ?? null) !== null
                            && !in_array($ownedPc["status"] ?? "", ["lost", "retired", "sold", "listed"], true)){
                            $sameSetSlots[(string)$ownedPc["owner"]][(string)$ownedPc["slot"]] = true;
                        }
                    }
                    foreach($F[$fid]["members"] as $candM){
                        $eqId = $candM["equipment"][(string)$piece["slot"]] ?? null;
                        $eqPiece = $eqId !== null ? $lifecycle->piece((string)$eqId) : null;
                        $haveSlots = $sameSetSlots[(string)$candM["id"]] ?? [];
                        $score = ($eqPiece === null ? -100 : count($eqPiece["enchants"] ?? []))
                            - count($haveSlots) * 50
                            + (isset($haveSlots[(string)$piece["slot"]]) ? 200 : 0)
                            + (float)($candM["skill"] ?? 0.5);
                        if($score < $spareScore){ $spareScore = $score; $spareOwner = (string)$candM["id"]; }
                    }
                    if($spareOwner !== null){
                        $lifecycle->transitionPiece($piece["id"], "stored", $spareOwner, $now,
                            "spare_assigned_few_sets_objective");
                    }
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
            if(str_starts_with($item, "book_voucher_") || str_starts_with($item, "enchant_book_")){
                $F[$fid]["totals"]["books_acquired"] += $count;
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
        // Merge combat outcomes only — never overwrite equipment/XP
        // with a pre-battle party copy (loot/consolidation during the
        // interval would be silently reverted).
        $byId = [];
        foreach($party as $m){ $byId[(string)$m["id"]] = $m; }
        foreach($F[$fid]["members"] as &$m){
            $src = $byId[(string)$m["id"]] ?? null;
            if($src === null){ continue; }
            foreach(["kills", "deaths", "assists", "damage_dealt", "damage_taken",
                "combat_xp", "potions", "recover_until", "kill_streak",
                "best_kill_streak"] as $field){
                if(isset($src[$field])){ $m[$field] = $src[$field]; }
            }
        }
        unset($m);
    };

    // Loot disposition for a fallen enemy's gear as a GROUP (keep /
    // leader offer / faction chest / AH bundle premium / sell-back —
    // only if they want, personality/needs/value; Shaakir 11:31 GMT).
    $issueLootPiece = static function(string $winnerId, array $piece, int $now,
        ?string $onlyMemberId = null) use (&$F, $lifecycle) : void{
        $lifecycle->transferPiece((string)$piece["id"], $winnerId, "stored", null, $now,
            "looted_kept_for_faction");
        $choice = $onlyMemberId !== null ? ["member_id" => $onlyMemberId, "reason" => "leader accepted the offer"]
            : AiLifecycleService::distributionChoice($F[$winnerId]["members"],
                $lifecycle->pieces()[(string)$piece["id"]], $lifecycle->pieces(), "war", $now);
        if($choice === null){ return; }
        foreach($F[$winnerId]["members"] as &$m){
            if((string)$m["id"] !== $choice["member_id"]){ continue; }
            $slot = (string)$piece["slot"];
            $prev = $m["equipment"][$slot] ?? null;
            if($prev !== null && (string)$prev !== (string)$piece["id"]){
                $m["previous_equipment"][$slot] = $prev;
                $lifecycle->transitionPiece((string)$prev, "stored",
                    (string)$m["id"], $now, "spare_set_piece");
            }
            $m["equipment"][$slot] = $piece["id"];
            $lifecycle->transitionPiece((string)$piece["id"], "equipped",
                (string)$m["id"], $now, "looted_issue: " . $choice["reason"]);
        }
        unset($m);
    };
    $disposeLootGroup = static function(string $winnerId, string $victimId,
        array $pieces, string $victimName, int $now)
        use (&$F, $lifecycle, &$listings, &$listingSeq, &$episodes, $t0, $issueLootPiece) : string{
        if($pieces === []){ return "none"; }
        $value = array_sum(array_map(static fn($pc) => (int)$pc["value"], $pieces));
        $armour = array_filter($pieces, static fn($pc) => ($pc["slot"] ?? "") !== "weapon");
        $sets = array_unique(array_map(static fn($pc) => (string)($pc["set"] ?? ""), $armour));
        $completeSet = count($armour) >= 4 && count($sets) === 1 && $sets[0] !== "";
        $hasWeapon = count($pieces) > count($armour);
        $best = $pieces[0];
        foreach($pieces as $pc){ if((int)$pc["value"] > (int)$best["value"]){ $best = $pc; } }
        $need = false;
        foreach($pieces as $pc){
            if(AiLifecycleService::buyNeed((string)$pc["name"], $F[$winnerId]["members"],
                $lifecycle->pieces(), [], 99)["need"]){ $need = true; break; }
        }
        $probe = $best; $probe["value"] = $value;
        $disp = AiSocialInitiativeService::lootDisposition($probe, $need,
            $F[$winnerId]["traits"], (int)($F[$victimId]["vault"] ?? 0),
            crc32($best["id"] . $now),
            ["complete_set" => $completeSet, "weapon" => $hasWeapon,
             "piece_count" => count($pieces)]);
        $decision = (string)$disp["action"];
        $label = $completeSet
            ? "complete " . (string)($best["set_name"] ?? "cosmic") . " set"
                . ($hasWeapon ? " + weapon" : "") . " (" . count($pieces) . " pieces)"
            : count($pieces) . " looted piece(s) incl. " . (string)$best["name"];
        if($decision === "sell_back"){
            $neg = AiSocialInitiativeService::sellBackNegotiation(
                (int)$disp["ask_price"], $value, $F[$victimId]["vault"],
                $F[$victimId]["traits"], $F[$winnerId]["traits"],
                crc32($best["id"] . "neg" . $now));
            if($neg["accepted"] && $F[$victimId]["vault"] >= (int)$neg["counter"]){
                $price = (int)$neg["counter"];
                $F[$victimId]["vault"] -= $price;
                $F[$winnerId]["vault"] += $price;
                foreach($pieces as $pc){
                    $lifecycle->transferPiece((string)$pc["id"], $victimId, "stored", null,
                        $now, "sold_back_after_loot");
                }
                $episodes[] = ["at" => $now - $t0, "kind" => "sell_back",
                    "text" => $F[$winnerId]["name"] . " sold the looted " . $label
                        . " back to " . $F[$victimId]["name"] . " for $"
                        . number_format($price) . " (asked $"
                        . number_format((int)$disp["ask_price"]) . ")."];
                return "sell_back";
            }
            $decision = "ah";
        }
        if($decision === "leader_offer"){
            $leader = null;
            foreach($F[$winnerId]["members"] as $m){
                if(($m["role"] ?? "") === "leader"){ $leader = $m; break; }
            }
            $leaderNeeds = $leader !== null && AiLifecycleService::buyNeed(
                (string)$best["name"], [$leader], $lifecycle->pieces(), [], 99)["need"];
            $answer = AiSocialInitiativeService::leaderLootDecision(
                $F[$winnerId]["traits"], $leaderNeeds, $need, $value,
                crc32($best["id"] . "leader" . $now));
            $episodes[] = ["at" => $now - $t0, "kind" => "leader_loot_offer",
                "text" => "[Faction] " . $F[$winnerId]["name"] . ": looted " . $label
                    . " from " . $victimName . " offered to leader "
                    . (string)($leader["name"] ?? "?") . " — " . $answer["decision"]
                    . " (" . $answer["reason"] . ")."];
            if($answer["decision"] === "accept" && $leader !== null){
                foreach($pieces as $pc){ $issueLootPiece($winnerId, $pc, $now, (string)$leader["id"]); }
                return "leader_accept";
            }
            if($answer["decision"] === "redirect"){
                foreach($pieces as $pc){ $issueLootPiece($winnerId, $pc, $now); }
                return "leader_redirect";
            }
            $decision = "faction_chest";
        }
        if($decision === "ah"){
            $ids = [];
            foreach($pieces as $pc){
                $ids[] = (string)$pc["id"];
                $lifecycle->transferPiece((string)$pc["id"], $winnerId, "listed", null, $now,
                    "looted_ah_bundle_listing");
            }
            $price = max(100, (int)$disp["ask_price"]);
            $listings[++$listingSeq] = ["id" => $listingSeq, "seller" => $winnerId,
                "item" => $label, "item_key" => "bundle:" . implode(",", $ids),
                "item_id" => implode(",", $ids), "piece_ids" => $ids,
                "category" => $completeSet ? "looted_set_bundle" : "looted_weapon",
                "original_owner" => $victimName, "original_faction" => $victimId,
                "reason" => (string)$disp["reason"],
                "price" => $price, "status" => "open", "at" => $now - $t0,
                "listed_at" => $now, "buyer" => null, "sold_price" => null,
                "sold_at" => null, "fee" => null];
            $F[$winnerId]["totals"]["ah_listed"]++;
            $episodes[] = ["at" => $now - $t0, "kind" => "loot_ah",
                "text" => $F[$winnerId]["name"] . " listed the looted " . $label
                    . " (was " . $victimName . "'s) on /ah for $"
                    . number_format($price) . "."];
            return "ah";
        }
        if($decision === "keep"){
            foreach($pieces as $pc){ $issueLootPiece($winnerId, $pc, $now); }
            return "keep";
        }
        foreach($pieces as $pc){
            $lifecycle->transferPiece((string)$pc["id"], $winnerId, "faction_chest", null,
                $now, "looted_to_faction_chest");
        }
        $episodes[] = ["at" => $now - $t0, "kind" => "loot_chest",
            "text" => $F[$winnerId]["name"] . " put the looted " . $label
                . " in the faction chest."];
        return "faction_chest";
    };

    $duration = $days * 86400;
    $end = $t0 + $duration;
    $steps = intdiv($duration, $step);
    if($steps * $step !== $duration){
        throw new RuntimeException("simulation step does not divide duration exactly");
    }
    // Immutable historical snapshot of actual state at a boundary.
    $captureSnapshot = static function(int $age) use (&$F, $lifecycle, &$listings, $factionPiecesById) : array{
        $snap = ["timestamp" => $age, "factions" => []];
        $ownedByMember = AiLifecycleService::ownedSetsByMember($lifecycle->pieces());
        $heroicByFaction = [];
        foreach($lifecycle->pieces() as $pc){
            if(in_array($pc["status"] ?? "", ["lost", "retired", "sold"], true)){ continue; }
            foreach(array_keys($pc["enchants"] ?? []) as $eid){
                if(isset(\Network\Core\Enchantments\CosmicEnchantItemCodec::HEROIC_BASE[$eid])){
                    $heroicByFaction[(string)($pc["faction"] ?? "")] =
                        (int)($heroicByFaction[(string)($pc["faction"] ?? "")] ?? 0) + 1;
                }
            }
        }
        foreach($F as $fid => $f){
            $tiers = []; $memberRows = [];
            foreach($f["members"] as $m){
                $tier = AiLifecycleService::memberPieceTierValue($m, $lifecycle->pieces());
                $tiers[] = $tier;
                $gear = [];
                foreach($m["equipment"] ?? [] as $slot => $pid){
                    $piece = $lifecycle->pieces()[$pid] ?? null;
                    if($piece !== null){
                        $gear[$slot] = ["id" => $pid, "name" => $piece["name"],
                            "set" => $piece["set_name"] ?? null, "tier" => $piece["tier"],
                            "enchants" => $piece["enchants"] ?? []];
                    }
                }
                $memberRows[] = ["id" => $m["id"], "name" => $m["name"],
                    "role" => $m["role"], "gear_tier" => $tier,
                    "stage" => AiLifecycleService::memberGearStage($m, $lifecycle->pieces()),
                    "equipment" => $gear, "xp" => (int)($m["xp"] ?? 0),
                    "xp_ground" => (int)($m["xp_ground"] ?? 0),
                    "xp_spent" => (int)($m["xp_spent"] ?? 0),
                    "books_acquired" => (int)($m["books_acquired"] ?? 0),
                    "books_bought" => (int)($m["books_bought"] ?? 0),
                    "books_applied" => (int)($m["books_applied"] ?? 0),
                    "kills" => (int)($m["kills"] ?? 0), "deaths" => (int)($m["deaths"] ?? 0),
                    "assists" => (int)($m["assists"] ?? 0),
                    "combat_xp" => (int)($m["combat_xp"] ?? 0),
                    "mob_kills" => (int)($m["mob_kills"] ?? 0),
                    "equipment_lost" => (int)($m["equipment_lost"] ?? 0),
                    "task" => $m["task"] ?? "idle",
                    "readiness" => round((float)($m["skill"] ?? 0.5) + $tier * 0.3, 2),
                    "owned_sets" => $ownedByMember[(string)$m["id"]]
                        ?? ["cosmic" => 0, "gset" => 0, "god" => 0, "maxed" => 0, "sets" => []],
                    "objective" => (($ownedByMember[(string)$m["id"]]["maxed"] ?? 0) >= 1
                        ? "max_more_sets"
                        : (($ownedByMember[(string)$m["id"]]["gset"] ?? 0) >= 3
                        ? "fully_maxed_set"
                        : (($ownedByMember[(string)$m["id"]]["gset"] ?? 0) >= 1
                        ? "few_gsets"
                        : (($ownedByMember[(string)$m["id"]]["cosmic"] ?? 0) >= 1
                        ? "complete_gset" : "first_cosmic_set"))))];
            }
            $pieceValue = 0; $eq = ["total" => 0, "equipped" => 0, "stored" => 0,
                "listed" => 0, "gset" => 0, "god" => 0, "cosmic" => 0, "enchanted" => 0];
            foreach($lifecycle->piecesForFaction($fid) as $piece){
                if(in_array($piece["status"] ?? "", ["lost", "retired", "sold"], true)){ continue; }
                $eq["total"]++;
                if(isset($eq[$piece["status"] ?? ""])){ $eq[$piece["status"]]++; }
                if(isset($eq[$piece["tier"] ?? ""])){ $eq[$piece["tier"]]++; }
                if(in_array($piece["status"] ?? "", ["equipped", "stored"], true)){
                    $pieceValue += (int)$piece["value"];
                }
            }
            $ahOpen = 0; $ahSold = 0; $ahExpired = 0;
            foreach($listings as $l){
                if($l["seller"] !== $fid){ continue; }
                if($l["status"] === "open"){ $ahOpen++; }
                elseif($l["status"] === "sold"){ $ahSold++; }
                elseif($l["status"] === "expired"){ $ahExpired++; }
            }
            $progress = AiLifecycleService::setProgress($f["members"], $factionPiecesById($fid), $fid);
            $snap["factions"][$fid] = [
                "name" => $f["name"], "vault" => $f["vault"],
                "net_worth" => $f["vault"] + $pieceValue,
                "base_level" => $f["base_level"], "claimed_land" => $f["claimed_land"],
                "spawners" => $f["spawners"], "spawner_count" => count($f["spawners"]),
                "members" => count($f["members"]), "member_rows" => $memberRows,
                "avg_tier" => $tiers !== [] ? array_sum($tiers) / count($tiers) : 0.0,
                "equipment" => $eq, "inventory" => $f["inventory"],
                "stock" => $f["stock"], "allies" => $f["allies"],
                "enemies" => $f["enemies"], "totals" => $f["totals"],
                "ah" => ["open" => $ahOpen, "sold" => $ahSold, "expired" => $ahExpired],
                "cosmic_sets" => count($progress["complete_cosmic"]),
                "gsets" => count($progress["complete_gset"]),
                "god_sets" => count($progress["complete_god"]),
                "set_progress" => $progress,
                "daily_activity" => $f["daily"][intdiv($age, 86400)] ?? [],
                "heroic_enchants" => (int)($heroicByFaction[$fid] ?? 0),
            ];
        }
        // Deep copy: later mutation can never rewrite history.
        return unserialize(serialize($snap));
    };
    $recordBattle = static function(array $battle, string $context, int $age,
        array $loot = []) use (&$F, &$combatLedger, &$eventLog) : void{
        $winnerFactions = [];
        foreach($battle["kills"] as $kill){
            $combatLedger[] = $kill + ["at" => $age, "location" => $context,
                "loot" => $loot, "equipment_lost" => $kill["equipment_lost"] ?? []];
            if(isset($F[$kill["killer_faction"]])){
                $F[$kill["killer_faction"]]["totals"]["kills"]++;
                if($context === "warzone" || $context === "envoy"){
                    $F[$kill["killer_faction"]]["totals"]["warzone_kills"]++;
                }
                $d = intdiv($age, 86400) + 1;
                $F[$kill["killer_faction"]]["daily"][$d]["kills"] =
                    (int)($F[$kill["killer_faction"]]["daily"][$d]["kills"] ?? 0) + 1;
            }
            if(isset($F[$kill["victim_faction"]])){
                $F[$kill["victim_faction"]]["totals"]["deaths"]++;
                $d = intdiv($age, 86400) + 1;
                $F[$kill["victim_faction"]]["daily"][$d]["deaths"] =
                    (int)($F[$kill["victim_faction"]]["daily"][$d]["deaths"] ?? 0) + 1;
            }
            foreach($kill["assists"] ?? [] as $assistId){
                foreach($F as $fid2 => $f2){
                    foreach($f2["members"] as $m2){
                        if((string)$m2["id"] === (string)$assistId){
                            $F[$fid2]["totals"]["assists"]++;
                        }
                    }
                }
            }
        }
        foreach(array_unique(array_column($battle["participants"], "faction")) as $pf){
            if(isset($F[$pf])){
                $F[$pf]["totals"]["battles"]++;
                $d = intdiv($age, 86400) + 1;
                $F[$pf]["daily"][$d]["battles"] =
                    (int)($F[$pf]["daily"][$d]["battles"] ?? 0) + 1;
            }
        }
    };
    $checkpoints[0] = $captureSnapshot(0);
    $shockDone = false;
    for($stepIndex = 0; $stepIndex < $steps; $stepIndex++){
        $now = $t0 + $stepIndex * $step;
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
            // Scheduler governs all important activities: one claim
            // per activity per period, missed slots discarded.
            $claims = [];
            foreach(["gather", "mining", "build", "spawner", "enchanting",
                "distribution", "restock", "recruit", "scout", "trading"] as $act){
                $claims[$act] = $schedule->claim($fid, $act, $now);
                if($claims[$act]){
                    $activityCounts[$act] = (int)($activityCounts[$act] ?? 0) + 1;
                }
            }
            $goal = $phase === 0 ? "grind" : ($rand() < 0.3 ? "event" : "grind");
            $tasks = AiLifecycleService::assignTasks($F[$fid]["members"], $goal,
                $traits, $age, intdiv($age, $step));
            // Base materials: builders only, bounded top-up, never sold.
            $builders = [];
            foreach($tasks as $mid => $task){
                if($task === "build"){ $builders[] = (string)$mid; }
            }
            $plan = ($claims["gather"] || $claims["mining"])
                ? AiResourceLedger::baseMaterialPlan($F[$fid]["members"],
                    $F[$fid]["stock"], $goal, $traits, ["assigned_ids" => $builders])
                : ["actions" => []];
            foreach($plan["actions"] as $action){
                $res = (string)$action["resource"];
                $amount = (int)$action["amount"];
                $before = (int)$F[$fid]["stock"][$res];
                $F[$fid]["stock"][$res] = min(AiResourceLedger::CAPS[$res],
                    $before + (int)$amount);
                $gained = (int)$F[$fid]["stock"][$res] - $before;
                $F[$fid]["totals"]["resources_gathered"] += $gained;
                $F[$fid]["daily"][$day]["resources_gathered"] =
                    (int)($F[$fid]["daily"][$day]["resources_gathered"] ?? 0) + $gained;
                $ledger->record($fid, (string)$res, $gained,
                    $before, (int)$F[$fid]["stock"][$res], "simulated", "builders",
                    "base", "base_material_topup", [], $now);
            }
            // Base upgrade: walls/spawner room/vault, money+material sink.
            $nextLevel = $F[$fid]["base_level"] + 1;
            if($claims["build"] && $nextLevel <= 4 && $age >= $nextLevel * 86400
                && $F[$fid]["vault"] > 30000
                && $F[$fid]["stock"]["stone"] >= 80 && $rand() < 0.25 * $step / 3600){
                $cost = 5000 * $nextLevel;
                $F[$fid]["vault"] -= $cost;
                $sinks += $cost;
                $F[$fid]["stock"]["stone"] -= 80;
                $F[$fid]["totals"]["resources_consumed"] += 80;
                $F[$fid]["claimed_land"] += 2;
                $F[$fid]["totals"]["territory_gained"] += 2;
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
                if($task !== "grind" || !$claims["spawner"]){ continue; }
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
                if($claims["distribution"]
                    && (int)($F[$fid]["inventory"][$box] ?? 0) >= 1 && $rand() < 0.6 * $step / 3600){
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
            // Set-completion focus: candidate member first, then
            // members holding the most-developed pieces. Books/XP are
            // not scattered evenly across the roster.
            $candProgress = AiLifecycleService::setProgress(
                $F[$fid]["members"], $factionPiecesById($fid), $fid);
            $memberOrder = array_keys($F[$fid]["members"]);
            usort($memberOrder, static function($a, $b) use ($F, $fid, $candProgress){
                $ma = $F[$fid]["members"][$a]; $mb = $F[$fid]["members"][$b];
                $sa = ((string)$ma["id"] === (string)$candProgress["candidate"]["member_id"] ? 100 : 0)
                    + (float)$ma["skill"] * 10 + (int)($ma["xp"] ?? 0) / 100000.0;
                $sb = ((string)$mb["id"] === (string)$candProgress["candidate"]["member_id"] ? 100 : 0)
                    + (float)$mb["skill"] * 10 + (int)($mb["xp"] ?? 0) / 100000.0;
                return $sb <=> $sa;
            });
            $equippedAlts = [];
            foreach($F[$fid]["members"] as $altMember){
                foreach($altMember["equipment"] ?? [] as $altPid){
                    $altPiece = $lifecycle->piece((string)$altPid);
                    if($altPiece !== null){ $equippedAlts[] = $altPiece; }
                }
            }
            usort($equippedAlts, static fn($a, $b) =>
                count($b["enchants"] ?? []) <=> count($a["enchants"] ?? []));
            $equippedAlts = array_slice($equippedAlts, 0, 24);
            // A member applies several books per Enchanter visit.
            for($enchantPass = 0; $enchantPass < 3; $enchantPass++){
            foreach($memberOrder as $memberIdx){
                $m = &$F[$fid]["members"][$memberIdx];
                if(!$claims["enchanting"] || $attempts >= max(12, count($F[$fid]["members"])) * 3){ unset($m); break; }
                // Build on the member's most-developed piece first —
                // that is how a cosmic piece becomes G/God.
                $target = null;
                foreach(["chestplate", "helmet", "leggings", "boots", "weapon"] as $slot){
                    $pid = $m["equipment"][$slot] ?? null;
                    $piece = $pid !== null ? $lifecycle->piece((string)$pid) : null;
                    if($piece === null || ($piece["tier"] ?? "") === "god"
                        || count($piece["enchants"] ?? []) >= 12
                        || ($phase < 3 && count($piece["enchants"] ?? []) >= 4)){ continue; }
                    $candSet = $candProgress["candidate"]["set"] ?? null;
                    $isCandPiece = $candSet !== null && ($piece["set"] ?? null) === $candSet
                        && (string)$m["id"] === (string)$candProgress["candidate"]["member_id"];
                    $targetIsCand = $target !== null && $candSet !== null
                        && ($target["set"] ?? null) === $candSet
                        && (string)$m["id"] === (string)$candProgress["candidate"]["member_id"];
                    if($target === null || ($isCandPiece && !$targetIsCand)
                        || ($isCandPiece === $targetIsCand
                            && count($piece["enchants"] ?? []) < count($target["enchants"] ?? []))){
                        $target = $piece;
                    }
                }
                // Faction set-completion focus: enchanting effort pools
                // onto the candidate's set pieces (least-enchanted
                // first) whoever pays the XP — that is how a faction
                // deliberately completes a G-Set.
                $candId = (string)($candProgress["candidate"]["member_id"] ?? "");
                $candSetId = $candProgress["candidate"]["set"] ?? null;
                if($candId !== "" && $candSetId !== null
                    && (int)($candProgress["candidate"]["have"] ?? 0) >= 99){
                    foreach($F[$fid]["members"] as $candMember){
                        if((string)$candMember["id"] !== $candId){ continue; }
                        $candTarget = null;
                        foreach(["helmet", "chestplate", "leggings", "boots"] as $slot){
                            $pid = $candMember["equipment"][$slot] ?? null;
                            $pc = $pid !== null ? ($lifecycle->pieces()[$pid] ?? null) : null;
                            if($pc === null || ($pc["set"] ?? null) !== $candSetId){ continue; }
                            if(($pc["tier"] ?? "") === "god"){ continue; }
                            if($candTarget === null
                                || count($pc["enchants"] ?? []) < count($candTarget["enchants"] ?? [])){
                                $candTarget = $pc;
                            }
                        }
                        if($candTarget !== null){ $target = $candTarget; }
                    }
                }
                if($target !== null && count($target["enchants"] ?? []) >= 6){
                    foreach($lifecycle->piecesForFaction($fid) as $spare){
                        if(($spare["owner"] ?? null) !== (string)$m["id"]
                            || ($spare["status"] ?? "") !== "stored"){ continue; }
                        if(count($spare["enchants"] ?? []) < count($target["enchants"] ?? [])){
                            $target = $spare;
                        }
                    }
                }
                if($target === null){ continue; }
                $book = null; $tier = null;
                // Reuse a stored book only if it can actually apply
                // to a faction piece (slot + level + heroic base);
                // otherwise keep it stored/traded and buy fresh.
                if(($F[$fid]["stored_books"] ?? []) !== [] && $target !== null){
                    // Best stored book FOR THIS TARGET (bounded scan;
                    // full book x piece cross-product is quadratic at
                    // tuned volumes and changes nothing strategically).
                    $bestIdx = null; $bestScore = 0;
                    foreach(array_slice($F[$fid]["stored_books"], 0, 6, true) as $sbIdx => $sb){
                        $score = CosmicProgressionService::bookFitScore($sb, $target);
                        if($score > $bestScore){ $bestScore = $score; $bestIdx = $sbIdx; }
                    }
                    if($bestIdx !== null){
                        $book = $F[$fid]["stored_books"][$bestIdx];
                        array_splice($F[$fid]["stored_books"], $bestIdx, 1);
                        $tier = (string)$book["tier"];
                        $attempts++;
                    }
                }
                foreach($book === null ? array_keys($F[$fid]["inventory"]) : [] as $itemKey){
                    if(str_starts_with((string)$itemKey, "book_voucher_")){
                        $tier = substr((string)$itemKey, 13);
                        $F[$fid]["inventory"][$itemKey]--;
                        if($F[$fid]["inventory"][$itemKey] <= 0){
                            unset($F[$fid]["inventory"][$itemKey]);
                        }
                        break;
                    }
                }
                if($book === null && $tier === null){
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
                if($book === null){
                    $attempts++;
                    $m["books_bought"] = (int)($m["books_bought"] ?? 0) + 1;
                    $m["books_acquired"] = (int)($m["books_acquired"] ?? 0) + 1;
                    $F[$fid]["totals"]["books_acquired"]++;
                    $F[$fid]["totals"]["books_bought"]++;
                    $book = CosmicProgressionService::redeemBook($tier, $definitions,
                        crc32($fid . $m["id"] . $age . $attempts));
                    if($book === null){ continue; }
                }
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
                    // A real faction checks the revealed book against
                    // every piece it owns (candidate set first), not
                    // just the buyer's equipment. Incompatible books
                    // are stored for later, never trapped/vanished.
                    foreach($equippedAlts as $alt){
                        if($alt["id"] === $target["id"]){ continue; }
                        if($phase < 3 && count($alt["enchants"] ?? []) >= 4){ continue; }
                        if(count($alt["enchants"] ?? []) >= 12){ continue; }
                        $alt = $lifecycle->piece((string)$alt["id"]) ?? $alt;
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
                $F[$fid]["totals"]["book_outcomes"][$outcome["outcome"]] =
                    (int)($F[$fid]["totals"]["book_outcomes"][$outcome["outcome"]] ?? 0) + 1;
                if($outcome["outcome"] === "applied"){
                    $updated = $lifecycle->updatePieceEnchants((string)$target["id"],
                        $outcome["enchants"], $now,
                        "enchant_applied:" . $book["id"] . "_" . $book["level"]);
                    $m["books_applied"] = (int)($m["books_applied"] ?? 0) + 1;
                    $F[$fid]["totals"]["books_applied"]++;
                    $F[$fid]["daily"][$day]["books_applied"] =
                        (int)($F[$fid]["daily"][$day]["books_applied"] ?? 0) + 1;
                    $eventLog[] = ["at" => $age, "kind" => "enchant",
                        "faction" => $F[$fid]["name"],
                        "text" => $m["name"] . " (" . $F[$fid]["name"] . ") applied "
                            . $book["name"] . " " . $book["level"] . " to "
                            . $target["name"] . " -> " . $updated["tier"] . "."];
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
                    foreach($F[$fid]["members"] as &$ownerM){
                        if(($ownerM["equipment"][$slot] ?? null) === $target["id"]){
                            unset($ownerM["equipment"][$slot]);
                            $ownerM["previous_equipment"][$slot] = $target["id"];
                            $ownerM["equipment_lost"] = (int)($ownerM["equipment_lost"] ?? 0) + 1;
                        }
                    }
                    unset($ownerM);
                    $lifecycle->transitionPiece((string)$target["id"], "lost", null, $now,
                        "destroyed_by_book");
                    $m["books_failed"] = (int)($m["books_failed"] ?? 0) + 1;
                }elseif($outcome["outcome"] === "protected"){
                    $lifecycle->setPieceProtected((string)$target["id"], false, $now);
                    $m["books_failed"] = (int)($m["books_failed"] ?? 0) + 1;
                }elseif($outcome["outcome"] === "incompatible"){
                    $F[$fid]["stored_books"][] = $book;
                }else{
                    $m["books_failed"] = (int)($m["books_failed"] ?? 0) + 1;
                }
            }
            unset($m);
            }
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
            // Inter-faction book trading: a stored book that fits no
            // own piece but fits another faction's candidate is swapped
            // for one of theirs that fits ours, or sold at book value
            // (vault-to-vault, money conserved). No forced drops.
            if($claims["trading"] && $age % 3600 === 0 && ($F[$fid]["stored_books"] ?? []) !== []){
                $ownPieces = array_slice(array_values(array_filter($lifecycle->piecesForFaction($fid),
                    static fn($pc) => in_array($pc["status"] ?? "", ["equipped", "stored"], true))), 0, 24);
                foreach(array_slice($F[$fid]["stored_books"], 0, 4, true) as $sbIdx => $sb){
                    if(CosmicProgressionService::bestStoredBook([$sb], $ownPieces) !== null){ continue; }
                    foreach($F as $otherId => $other){
                        if($otherId === $fid){ continue; }
                        $otherPieces = array_slice(array_values(array_filter($lifecycle->piecesForFaction($otherId),
                            static fn($pc) => in_array($pc["status"] ?? "", ["equipped", "stored"], true))), 0, 24);
                        if(CosmicProgressionService::bestStoredBook([$sb], $otherPieces) === null){ continue; }
                        $swap = null;
                        foreach($other["stored_books"] ?? [] as $obIdx => $ob){
                            if(CosmicProgressionService::bestStoredBook([$ob], $ownPieces) !== null
                                && CosmicProgressionService::bestStoredBook([$ob], $otherPieces) === null){
                                $swap = [$obIdx, $ob]; break;
                            }
                        }
                        if($swap !== null){
                            array_splice($F[$fid]["stored_books"], $sbIdx, 1);
                            array_splice($F[$otherId]["stored_books"], $swap[0], 1);
                            $F[$fid]["stored_books"][] = $swap[1];
                            $F[$otherId]["stored_books"][] = $sb;
                            $F[$fid]["totals"]["book_trades"] = (int)($F[$fid]["totals"]["book_trades"] ?? 0) + 1;
                            $eventLog[] = ["at" => $age, "kind" => "trade",
                                "faction" => $F[$fid]["name"],
                                "text" => $F[$fid]["name"] . " swapped a stored "
                                    . $sb["name"] . " book with " . $other["name"]
                                    . " for " . $swap[1]["name"] . " (each fits the other's set)"];
                        }elseif($F[$otherId]["vault"] > 5000){
                            $price = CosmicProgressionService::itemValue(
                                "enchant_book_" . strtolower((string)$sb["tier"]));
                            if($price > 0 && $F[$otherId]["vault"] >= $price){
                                array_splice($F[$fid]["stored_books"], $sbIdx, 1);
                                $F[$otherId]["stored_books"][] = $sb;
                                $F[$otherId]["vault"] -= $price;
                                $F[$fid]["vault"] += $price;
                                $F[$fid]["totals"]["book_trades"] = (int)($F[$fid]["totals"]["book_trades"] ?? 0) + 1;
                                $eventLog[] = ["at" => $age, "kind" => "trade",
                                    "faction" => $F[$fid]["name"],
                                    "text" => $other["name"] . " bought a stored "
                                        . $sb["name"] . " book from " . $F[$fid]["name"]
                                        . " for $" . number_format($price) . " (fits their candidate)"];
                            }
                        }
                        break 2;
                    }
                }
            }
            // Excess stored books become sellable cosmic inventory
            // (trading trapped books instead of hoarding them).
            if($claims["trading"] && count($F[$fid]["stored_books"] ?? []) > 12){
                $excess = array_splice($F[$fid]["stored_books"], 12);
                foreach($excess as $sb){
                    $key = "enchant_book_" . strtolower((string)$sb["tier"]);
                    $F[$fid]["inventory"][$key] = (int)($F[$fid]["inventory"][$key] ?? 0) + 1;
                }
            }
            // Consolidation sweep: compatible pieces onto candidate.
            if($claims["distribution"] && $age % 3600 === 0){
                $moves = $lifecycle->consolidateSets($F[$fid]["members"], $fid, $now);
                $lifecycle->assembleOwnedSets($F[$fid]["members"], $fid, $now);
                foreach($moves as $move){
                    $consolidations[] = ["at" => $age, "faction" => $F[$fid]["name"]] + $move;
                    $eventLog[] = ["at" => $age, "kind" => "consolidate",
                        "faction" => $F[$fid]["name"],
                        "text" => $F[$fid]["name"] . " consolidated " . $move["piece"]
                            . " from " . $move["from"] . " onto " . $move["to"]
                            . " to complete the " . $move["set"] . " set."];
                }
            }
            // Scouting: intel missions, claim competition early.
            if($claims["scout"]){
                $F[$fid]["totals"]["scout_missions"]++;
                if($phase <= 1 && $rand() < 0.2 * $step / 3600){
                    $F[$fid]["claimed_land"]++;
                    $F[$fid]["totals"]["territory_gained"]++;
                }
            }
            // Recruitment: real fee sink, roster cap, personality gate.
            if($claims["recruit"] && $phase >= 1
                && count($F[$fid]["members"]) < (int)$F[$fid]["initial_size"] + 6
                && $F[$fid]["vault"] > 25000
                && $rand() < (0.10 + (float)($traits["ambition"] ?? 0.5) * 0.15) * $step / 3600){
                $fee = 2500;
                $F[$fid]["vault"] -= $fee; $sinks += $fee;
                $n = count($F[$fid]["members"]) + 1;
                $F[$fid]["members"][] = AiLifecycleService::memberRecord([
                    "id" => $fid . "-r" . $n . "-" . $age,
                    "name" => $firstNames[(crc32($fid . $age) & 0xFF) % count($firstNames)]
                        . "-" . $F[$fid]["name"],
                    "role" => ["attacker", "defender", "archer", "engineer"][$n % 4],
                    "skill" => 0.35 + $rand() * 0.4, "joined_at" => $now,
                    "traits" => ["risk" => $rand(), "loyalty" => 0.3 + $rand() * 0.7,
                        "ambition" => $rand(), "greed" => $rand(), "sociability" => $rand()],
                    "morale" => 0.7, "satisfaction" => 0.7,
                ], $fid);
                $F[$fid]["totals"]["recruits"]++;
                $F[$fid]["daily"][$day]["recruits"] =
                    (int)($F[$fid]["daily"][$day]["recruits"] ?? 0) + 1;
                $eventLog[] = ["at" => $age, "kind" => "recruit",
                    "faction" => $F[$fid]["name"],
                    "text" => $F[$fid]["name"] . " recruited a new member for $"
                        . number_format($fee) . "."];
            }
            // Restock potions from shop sink when low (consequence prep).
            if($claims["restock"] && $phase >= 2 && $F[$fid]["vault"] > 20000){
                $need = 0;
                foreach($F[$fid]["members"] as $m){
                    if((int)($m["potions"] ?? 0) < 1){ $need++; }
                }
                $buy = min($need, 6);
                if($buy > 0 && $rand() < 0.5 * $step / 3600){
                    $cost = $buy * 400;
                    $F[$fid]["vault"] -= $cost; $sinks += $cost;
                    $given = 0;
                    foreach($F[$fid]["members"] as &$m){
                        if($given >= $buy){ break; }
                        if((int)($m["potions"] ?? 0) < 1){ $m["potions"] = 1; $given++; }
                    }
                    unset($m);
                }
            }
            // Morale/satisfaction drift toward faction morale; rare
            // dissatisfied low-loyalty member leaves (consequence).
            foreach($F[$fid]["members"] as &$m){
                $m["morale"] = max(0.05, min(1.0, (float)($m["morale"] ?? 0.7)
                    + ((float)$F[$fid]["morale"] - (float)($m["morale"] ?? 0.7)) * 0.02));
                $m["satisfaction"] = max(0.05, min(1.0, (float)($m["satisfaction"] ?? 0.7)
                    + ((float)$F[$fid]["morale"] - 0.6) * 0.01));
            }
            unset($m);
            // Internal politics: influence/rivalry/challenge/succession
            // from member records; stability feeds faction morale.
            if($claims["trading"]){
                $gearById = [];
                foreach($F[$fid]["members"] as $pm){
                    $gearById[(string)$pm["id"]] = AiLifecycleService::memberPieceTierValue($pm, $lifecycle->pieces());
                }
                $politics = AiInternalPoliticsService::evaluate($F[$fid]["members"],
                    (float)$F[$fid]["morale"], $gearById, $now, crc32($fid . "politics" . $age));
                $F[$fid]["stability"] = $politics["stability"];
                $F[$fid]["morale"] = max(0.1, min(1.0,
                    (float)$F[$fid]["morale"] + $politics["morale_delta"]));
                foreach($politics["events"] as $pev){
                    if(in_array($pev["kind"], ["challenge", "succession"], true)){
                        AiInternalPoliticsService::applyLeadershipChange($F[$fid]["members"], $pev);
                        $F[$fid]["totals"]["leadership_changes"] =
                            (int)($F[$fid]["totals"]["leadership_changes"] ?? 0) + 1;
                    }
                    if($pev["kind"] !== "leaving_risk"){
                        $eventLog[] = ["at" => $age, "kind" => "politics",
                            "faction" => $F[$fid]["name"],
                            "text" => $F[$fid]["name"] . ": " . $pev["text"] . "."];
                    }
                }
            }
            if($phase >= 4 && count($F[$fid]["members"]) > 6 && $rand() < 0.004 * $step / 3600){
                foreach($F[$fid]["members"] as $idx => $m){
                    if((float)($m["satisfaction"] ?? 1) < 0.35
                        && (float)($m["traits"]["loyalty"] ?? 1) < 0.35
                        && ($m["role"] ?? "") !== "leader"){
                        $eventLog[] = ["at" => $age, "kind" => "leave",
                            "faction" => $F[$fid]["name"],
                            "text" => $m["name"] . " left " . $F[$fid]["name"]
                                . " dissatisfied with leadership."];
                        $F[$fid]["departed"][] = $m;
                        array_splice($F[$fid]["members"], $idx, 1);
                        $F[$fid]["morale"] = max(0.1, (float)$F[$fid]["morale"] - 0.03);
                        break;
                    }
                }
            }
        }
        // ---- Envoy wave: contested chests, gear decides who loots ----
        if($age > 0 && $age % CosmicProgressionService::TUNING["envoy_wave_seconds"] === 0){
            $chests = CosmicProgressionService::TUNING["envoy_chests"];
            $contenders = [];
            foreach(array_keys($F) as $fid){
                $want = AiSocialInitiativeService::propose($F[$fid]["members"][0],
                    $F[$fid]["traits"], ["phase" => $phase, "envoy_active" => true],
                    crc32($fid . "envoy" . $age));
                $greed = (float)($F[$fid]["traits"]["greed"] ?? 0.5);
                if($schedule->claim($fid, "envoy", $now)
                    && $rand() < min(0.95, (0.35 + $greed * 0.45) * $competition)){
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
                $take = min($chests - $claimed, 2 + (int)floor($rand() * 3));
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
            if($phase >= 1 && count($ids) >= 2 && $rand() < 0.30){
                [$a, $b] = [$ids[0], $ids[1]];
                if(!in_array($b, $F[$a]["allies"], true)){
                    $pa = $contenders[$a]["party"]; $pb = $contenders[$b]["party"];
                    $battle = AiLifecycleService::resolveBattle($pa, $pb,
                        $lifecycle->pieces(), $F[$a]["traits"], $F[$b]["traits"],
                        $now, crc32("envoyfight" . $age), $a, $b, "envoy");
                    $syncMembers($a, $pa); $syncMembers($b, $pb);
                    $battles[] = ["at" => $age, "context" => "envoy",
                        "a" => $F[$a]["name"], "b" => $F[$b]["name"],
                        "winner" => $battle["winner"] === "attacker" ? $F[$a]["name"] : $F[$b]["name"],
                        "kills" => $battle["kills"], "participants" => $battle["participants"],
                        "turning_point" => $battle["turning_point"], "loot" => []];
                    $recordBattle($battle, "envoy", $age);
                    $winF = $battle["winner"] === "attacker" ? $a : $b;
                    $F[$winF]["morale"] = min(1.0, (float)$F[$winF]["morale"] + 0.02);
                    $loserF = $winF === $a ? $b : $a;
                    $F[$loserF]["morale"] = max(0.1, (float)$F[$loserF]["morale"] - 0.02);
                }
            }
        }
        // ---- Boss / KOTH ----
        if($age > 0 && $age % CosmicProgressionService::TUNING["boss_seconds"] === 0){
            $bossNames = ["Brood Mother", "King Slime", "Undead Assassin",
                "Plague Bloater", "Yijki World Destroyer", "Leviathan"];
            $boss = $bossNames[(int)floor($rand() * count($bossNames)) % count($bossNames)];
            $best = null; $bestScore = -1.0;
            foreach(array_keys($F) as $fid){
                if($schedule->claim($fid, "boss", $now)
                    && $rand() < min(0.95, (0.30 + (float)($F[$fid]["traits"]["aggression"] ?? 0.5) * 0.4) * $competition)){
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
        if($age > 0 && $age % CosmicProgressionService::TUNING["koth_seconds"] === 1800){
            $best = null; $bestScore = -1.0;
            foreach(array_keys($F) as $fid){
                if($schedule->claim($fid, "koth", $now)
                    && $rand() < min(0.95, (0.25 + (float)($F[$fid]["traits"]["aggression"] ?? 0.5) * 0.45) * $competition)){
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
                if(!$schedule->claim($fid, "war", $now)){ continue; }
                $activityCounts["war"] = (int)($activityCounts["war"] ?? 0) + 1;
                if($rand() > 0.18 * $competition){ continue; }
                // Risk/equipment preservation: a faction whose best
                // gear is irreplaceable G/God and supplies are thin
                // does not patrol into unknown enemies.
                $prog = AiLifecycleService::setProgress($F[$fid]["members"], $lifecycle->pieces(), $fid);
                $potions = 0;
                foreach($F[$fid]["members"] as $mm){ $potions += (int)($mm["potions"] ?? 0); }
                if($prog["complete_gset"] !== [] && $potions < 2
                    && (float)($traits["caution"] ?? 0.5) > 0.55){
                    continue;
                }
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
                // Seeded ordering (deterministic runs; no unseeded shuffle).
                usort($candidates, static fn($a, $b) =>
                    crc32($a . $age . $fid) <=> crc32($b . $age . $fid));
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
                $winnerSide = $battle["winner"] === "attacker" ? $sideA : $sideB;
                $loserSide = $battle["winner"] === "attacker" ? $sideB : $sideA;
                $winnerName = $battle["winner"] === "attacker" ? $F[$fid]["name"] : $F[$enemyId]["name"];
                $lootTexts = [];
                $recordBattle($battle, "warzone", $age, $lootTexts ?? []);
                foreach($battle["kills"] as $kill){
                    // Loot a fallen piece from the victim.
                    $victim = null;
                    foreach($F[$kill["victim_faction"]]["members"] as &$vm){
                        if($vm["name"] === $kill["victim_name"]){ $victim = &$vm; break; }
                    }
                    if($victim !== null){
                        $looted = [];
                        foreach(["chestplate", "helmet", "leggings", "boots", "weapon"] as $slot){
                            $pid = $victim["equipment"][$slot] ?? null;
                            if($pid === null){ continue; }
                            $piece = $lifecycle->pieces()[$pid] ?? null;
                            if($piece === null){ continue; }
                            if(!empty($piece["holy_protected"])){
                                $lifecycle->setPieceProtected((string)$pid, false, $now);
                                $lootTexts[] = $kill["victim_name"] . "'s white scroll saved their "
                                    . $piece["name"];
                                continue;
                            }
                            unset($victim["equipment"][$slot]);
                            $victim["previous_equipment"][$slot] = $pid;
                            $victim["equipment_lost"] = (int)($victim["equipment_lost"] ?? 0) + 1;
                            $looted[] = $piece;
                        }
                        if($looted !== []){
                            $how = $disposeLootGroup($kill["killer_faction"],
                                $kill["victim_faction"], $looted,
                                (string)$kill["victim_name"], $now);
                            $lootTexts[] = $kill["victim_name"] . " dropped "
                                . count($looted) . " piece(s) — " . $how;
                        }
                    }
                    unset($vm);
                    unset($victim);
                }
                // Consequences: morale, reputation, territory.
                $winFid = $battle["winner"] === "attacker" ? $fid : $enemyId;
                $loseFid = $winFid === $fid ? $enemyId : $fid;
                $F[$winFid]["morale"] = min(1.0, (float)$F[$winFid]["morale"] + 0.04);
                $F[$winFid]["reputation"] = (float)$F[$winFid]["reputation"] + 1.0;
                $F[$winFid]["totals"]["wars_won"]++;
                $F[$loseFid]["morale"] = max(0.1, (float)$F[$loseFid]["morale"] - 0.05);
                $F[$loseFid]["totals"]["wars_lost"]++;
                if($F[$loseFid]["claimed_land"] > 2){
                    $F[$loseFid]["claimed_land"]--;
                    $F[$loseFid]["totals"]["territory_lost"]++;
                    $F[$winFid]["claimed_land"]++;
                    $F[$winFid]["totals"]["territory_gained"]++;
                }
                $retreat = ($battle["retreated"] ?? null) !== null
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
            $unsoldByFaction = [];
            foreach($listings as $l){
                if($l["status"] === "open"){
                    $unsoldByFaction[$l["seller"]] = (int)($unsoldByFaction[$l["seller"]] ?? 0) + 1;
                }
            }
            foreach(array_keys($F) as $fid){
                $unsold = (int)($unsoldByFaction[$fid] ?? 0);
                if($unsold >= AiLifecycleService::maxUnsoldListings($age)){ continue; }
                if(!$schedule->listingEligible($fid, $now)){ continue; }
                if($rand() > 0.04 * $step / 3600){ continue; }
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
                $storedSpares = 0;
                foreach($lifecycle->piecesForFaction($fid) as $sp){
                    if(($sp["status"] ?? "") === "stored"){ $storedSpares++; }
                }
                if($candidate === null || $storedSpares > count($F[$fid]["members"]) * 2){
                    $candP = AiLifecycleService::setProgress($F[$fid]["members"], $factionPiecesById($fid), $fid)["candidate"];
                    foreach($lifecycle->piecesForFaction($fid) as $piece){
                        if(($piece["status"] ?? "") !== "stored"){ continue; }
                        // Never sell a reserved set-completion piece.
                        if(($candP["set"] ?? null) !== null
                            && ($piece["set"] ?? null) === $candP["set"]
                            && in_array($piece["slot"] ?? "", $candP["missing_slots"] ?? [], true)){
                            continue;
                        }
                        if(in_array($piece["tier"] ?? "", ["gset", "god"], true)){ continue; }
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
                    "item_id" => str_starts_with($key, "piece:") ? substr($key, 6) : $key,
                    "category" => str_starts_with($key, "piece:") ? "cosmic_piece"
                        : (str_contains($key, "scroll") ? "scroll"
                        : (str_contains($key, "book") || str_contains($key, "voucher") ? "book"
                        : (str_starts_with($key, "spawner_") ? "spawner" : "cosmic_item"))),
                    "reason" => "genuine surplus above member need/reserve",
                    "status" => "open", "at" => $age, "listed_at" => $now,
                    "buyer" => null, "sold_price" => null, "sold_at" => null, "fee" => null];
                $F[$fid]["totals"]["ah_listed"]++;
                $F[$fid]["daily"][$day]["ah_listed"] =
                    (int)($F[$fid]["daily"][$day]["ah_listed"] ?? 0) + 1;
                $activityCounts["list"] = (int)($activityCounts["list"] ?? 0) + 1;
                if($firsts["ah_listing"] === null){
                    $firsts["ah_listing"] = ["at" => $age, "faction" => $F[$fid]["name"],
                        "item" => $label, "price" => $price];
                }
            }
            // Sales: AI need buyers first, then separated player demand.
            foreach($listings as &$listing){
                if($listing["status"] !== "open"){ continue; }
                if($age < (int)($listing["next_sale_check"] ?? 0)){ continue; }
                $listing["next_sale_check"] = $age + 3600;
                if($age - (int)$listing["at"] > 86400){
                    $listing["status"] = "expired";
                    $F[$listing["seller"]]["daily"][$day]["ah_expired"] =
                        (int)($F[$listing["seller"]]["daily"][$day]["ah_expired"] ?? 0) + 1;
                    if(str_starts_with((string)$listing["item_key"], "piece:")){
                        $lifecycle->transitionPiece(substr((string)$listing["item_key"], 6),
                            "stored", null, $now, "ah_expired_return");
                    }elseif(str_starts_with((string)$listing["item_key"], "bundle:")){
                        foreach($listing["piece_ids"] ?? [] as $bpid){
                            $lifecycle->transitionPiece((string)$bpid,
                                "faction_chest", null, $now, "ah_bundle_expired_return");
                        }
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
                    $listingNeed = str_starts_with((string)$listing["item_key"], "bundle:")
                        || AiLifecycleService::buyNeed((string)$listing["item"],
                        $F[$fid]["members"], $lifecycle->pieces(), $shortage, 99)["need"];
                    if(!$listingNeed){
                        continue;
                    }
                    if($schedule->claim($fid, "buy", $now) && $rand() < 0.20){ $buyer = $fid; break; }
                }
                $isPlayer = false;
                if($buyer === null && $rand() < 0.04){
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
                    if(str_starts_with((string)$listing["item_key"], "bundle:")){
                        foreach($listing["piece_ids"] ?? [] as $bpid){
                            $lifecycle->transferPiece((string)$bpid, $buyer, "stored", null,
                                $now, "ah_bundle_purchase");
                            $bpiece = $lifecycle->pieces()[(string)$bpid] ?? null;
                            if($bpiece === null){ continue; }
                            $bchoice = AiLifecycleService::distributionChoice(
                                $F[$buyer]["members"], $bpiece, $lifecycle->pieces(), "peace", $now);
                            if($bchoice === null){ continue; }
                            foreach($F[$buyer]["members"] as &$bm){
                                if((string)$bm["id"] !== $bchoice["member_id"]){ continue; }
                                $bslot = (string)$bpiece["slot"];
                                $bprev = $bm["equipment"][$bslot] ?? null;
                                if($bprev !== null){
                                    $bm["previous_equipment"][$bslot] = $bprev;
                                    $lifecycle->transitionPiece((string)$bprev, "stored",
                                        (string)$bm["id"], $now, "spare_set_piece");
                                }
                                $bm["equipment"][$bslot] = (string)$bpid;
                                $lifecycle->transitionPiece((string)$bpid, "equipped",
                                    (string)$bm["id"], $now, "ah_bundle_issue");
                            }
                            unset($bm);
                        }
                    }elseif(str_starts_with((string)$listing["item_key"], "piece:")){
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
                if($isPlayer && str_starts_with((string)$listing["item_key"], "bundle:")){
                    foreach($listing["piece_ids"] ?? [] as $bpid){
                        $lifecycle->transferPiece((string)$bpid,
                            "player", "stored", null, $now, "ah_bundle_player_purchase");
                    }
                }
                $F[$listing["seller"]]["vault"] += $price - $fee;
                $sinks += $fee;
                $F[$listing["seller"]]["totals"]["ah_sold"]++;
                $F[$listing["seller"]]["totals"]["ah_revenue"] += $price - $fee;
                $F[$listing["seller"]]["daily"][$day]["ah_sold"] =
                    (int)($F[$listing["seller"]]["daily"][$day]["ah_sold"] ?? 0) + 1;
                if($buyer !== null){
                    $F[$buyer]["totals"]["ah_spent"] += $price;
                }
                $listing["status"] = "sold";
                $listing["sold_price"] = $price;
                $listing["sold_at"] = $now;
                $listing["fee"] = $fee;
                $eventLog[] = ["at" => $age, "kind" => "ah_sale",
                    "faction" => $F[$listing["seller"]]["name"],
                    "text" => $F[$listing["seller"]]["name"] . " sold " . $listing["item"]
                        . " (" . ($listing["item_id"] ?? $listing["item_key"]) . ") for $"
                        . number_format($price) . " to "
                        . ($isPlayer ? "a player" : $F[$buyer]["name"]) . "."];
                $social->recordSale((string)$listing["item"], $price,
                    $F[$listing["seller"]]["vault"], $now, $isPlayer ? "player" : "faction");
            }
            unset($listing);
        }
        // ---- Hoxton raids + ally help + intel ----
        if($phase >= 2 && $age % 43200 === 0){
            $enemies = ["londonfields", "amhurst", "bethnalgreen", "rr", "kingsmead"];
            $raider = $enemies[(int)floor($rand() * count($enemies)) % count($enemies)];
            if($schedule->claim($raider, "raid", $now) && $rand() < 0.75){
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
                    "winner" => $battle["winner"] === "attacker" ? $F[$raider]["name"] : "Hoxton",
                    "kills" => $battle["kills"], "participants" => $battle["participants"],
                    "turning_point" => $battle["turning_point"], "loot" => []];
                $recordBattle($battle, "raid", $age);
                if($battle["winner"] === "attacker"){
                    $F[$raider]["morale"] = min(1.0, (float)$F[$raider]["morale"] + 0.03);
                    $F[$raider]["totals"]["wars_won"]++;
                }else{
                    $F[$raider]["morale"] = max(0.1, (float)$F[$raider]["morale"] - 0.05);
                    $F[$raider]["totals"]["wars_lost"]++;
                }
                $episodes[] = ["at" => $age, "kind" => "raid",
                    "text" => $F[$raider]["name"] . " raided Hoxton; "
                        . ($allyHelp > 0 ? "allies answered the call. " : "")
                        . ($battle["winner"] === "attacker" ? $F[$raider]["name"] . " breached."
                            : "Hoxton held the base.")];
            }
        }
        // ---- Diplomacy / betrayal (genuine decision, zero valid) ----
        if($age > 0 && ($age + $step) % 86400 === 0){
            foreach(array_keys($F) as $fid){
                if(!$schedule->claim($fid, "diplomacy", $now)){ continue; }
                $activityCounts["diplomacy"] = (int)($activityCounts["diplomacy"] ?? 0) + 1;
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
                        $F[$fid]["totals"]["betrayals"]++;
                        $F[$fid]["opinion"][$allyId] = -80.0;
                        $F[$allyId]["opinion"][$fid] = -80.0;
                        $F[$allyId]["enemies"][] = $fid;
                        $F[$fid]["reputation"] = (float)$F[$fid]["reputation"] - 3.0;
                        $F[$fid]["allies"] = array_values(array_diff($F[$fid]["allies"], [$allyId]));
                        $F[$allyId]["allies"] = array_values(array_diff($F[$allyId]["allies"], [$fid]));
                        $episodes[] = ["at" => $age, "kind" => "betrayal",
                            "text" => $F[$fid]["name"] . " betrayed " . $F[$allyId]["name"] . "."];
                    }
                }
            }
        }
        // ---- Checkpoints / daily snapshots at exact boundaries ----
        // Activities above ran over [age, age+step); state now is the
        // state AT age+step. Capture there — never earlier, never
        // substituted.
        $ageAfter = $age + $step;
        $requiredCheckpoints = [3600, 10800, 21600, 43200, 86400,
            172800, 259200, 432000, $duration];
        if(in_array($ageAfter, $requiredCheckpoints, true)
            && !isset($checkpoints[$ageAfter])){
            $checkpoints[$ageAfter] = $captureSnapshot($ageAfter);
        }
        if($ageAfter % 86400 === 0){
            $dailySnap[intdiv($ageAfter, 86400)] = $captureSnapshot($ageAfter);
        }
    }
    // Exact endpoint: fail loudly if any required checkpoint missing.
    foreach([0, 3600, 10800, 21600, 43200, 86400, 172800, 259200, 432000, $duration] as $cp){
        if($cp > $duration){ continue; }
        if(!isset($checkpoints[$cp]) || (int)$checkpoints[$cp]["timestamp"] !== $cp){
            throw new RuntimeException("missing required checkpoint at {$cp}s");
        }
    }
    for($d = 1; $d <= $days; $d++){
        if(!isset($dailySnap[$d]) || (int)$dailySnap[$d]["timestamp"] !== $d * 86400){
            throw new RuntimeException("missing daily snapshot for day $d");
        }
    }
    $checkpoints["final"] = $checkpoints[$duration];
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
        "start_timestamp" => $t0, "end_timestamp" => $end,
        "duration_seconds" => $duration, "steps" => $steps, "step_seconds" => $step,
        "seed" => $runSeed, "profile" => $profile, "coarse" => $coarse,
        "combat_ledger" => $combatLedger, "event_log" => $eventLog,
        "activity_counts" => $activityCounts, "consolidations" => $consolidations,
        "schedule" => $schedule,
    ];
}

function lifecycleSimReport(array $sim) : string{
    $F = $sim["factions"];
    $money = static fn(int $v) : string => "$" . number_format($v);
    $hours = static fn(int $s) : string => round($s / 3600, 1) . "h";
    $out = [];
    $out[] = "# Seven-Day Cosmic Progression Simulation — 2026-12-12";
    $out[] = "";
    $out[] = "Simulation start " . gmdate("Y-m-d H:i:s", (int)($sim["start_timestamp"] ?? 0))
        . " UTC, end " . gmdate("Y-m-d H:i:s", (int)($sim["end_timestamp"] ?? 0))
        . " UTC, duration " . (int)($sim["duration_seconds"] ?? 0) . "s ("
        . round(((int)($sim["duration_seconds"] ?? 0)) / 3600, 1) . "h), "
        . (int)($sim["steps"] ?? 0) . " steps of " . (int)($sim["step_seconds"] ?? 0)
        . "s, seed " . (int)($sim["seed"] ?? 0) . ", profile "
        . (string)($sim["profile"] ?? "normal") . ". Final checkpoint timestamp: "
        . (int)($sim["checkpoints"]["final"]["timestamp"] ?? -1) . "s.";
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

    // Canonical reporting (2026-12-12 audit fix): every section below
    // reads the SAME immutable final snapshot + equipment/combat/AH
    // ledgers. No section recalculates from live faction state with a
    // different definition.
    $finalSnap = $sim["checkpoints"]["final"]["factions"] ?? [];
    $leaderboard = static function(string $title, callable $score, callable $fmt) use ($F, $finalSnap, &$out) : void{
        $rows = [];
        foreach($F as $fid => $f){
            $snap = $finalSnap[$fid] ?? [];
            $rows[] = [$f["name"], $score($snap + ["totals" => $snap["totals"] ?? []])];
        }
        usort($rows, static fn($a, $b) => $b[1] <=> $a[1]);
        $out[] = "### $title";
        $out[] = "";
        foreach(array_slice($rows, 0, 8) as $i => $row){
            $out[] = ($i + 1) . ". " . $row[0] . " — " . $fmt($row[1]);
        }
        $out[] = "";
    };
    // G-Set frequency tuning evidence (Shaakir 11:30 GMT): per-member
    // owned complete sets (equipped + spares) distribution by day.
    $out[] = "## G-Sets per member (few by day 5-6, striving fully maxed)";
    $out[] = "";
    foreach([1, 3, 5, 6, 7] as $d){
        $snap = $sim["daily_snap"][$d]["factions"] ?? null;
        if($snap === null){ continue; }
        $gs = []; $mx = 0; $heroic = 0;
        foreach($snap as $f){
            $heroic += (int)($f["heroic_enchants"] ?? 0);
            foreach($f["member_rows"] ?? [] as $m){
                $gs[] = (int)($m["owned_sets"]["gset"] ?? 0);
                $mx += (int)($m["owned_sets"]["maxed"] ?? 0);
            }
        }
        sort($gs);
        $q = static fn(float $p) => $gs[min(count($gs) - 1, (int)floor($p * count($gs)))] ?? 0;
        $out[] = "- Day $d: members " . count($gs) . ", G-Sets/member median "
            . $q(0.5) . " (Q1 " . $q(0.25) . ", Q3 " . $q(0.75) . ", mean "
            . round(array_sum($gs) / max(1, count($gs)), 2) . ", total "
            . array_sum($gs) . "), fully maxed sets $mx, heroic (purple) enchants "
            . "on pieces $heroic.";
    }
    $out[] = "";
    $out[] = "Heroic purple only atop orange bases (enforced in applyBook/canApply/"
        . "live apply); SOTW purple count stays low and grows over days (above).";
    $out[] = "";
    // Fully maxed progress: strongest owned sets at final snapshot.
    $maxedRows = [];
    foreach($finalSnap as $fid => $f){
        foreach($f["member_rows"] ?? [] as $m){
            foreach($m["owned_sets"]["sets"] ?? [] as $set){
                $maxedRows[] = [$m["name"] . " (" . $f["name"] . ")", $set];
            }
        }
    }
    usort($maxedRows, static fn($a, $b) => $b[1]["enchants"] <=> $a[1]["enchants"]);
    $out[] = "### Closest to fully maxed (12+ enchants/piece + God weapon)";
    $out[] = "";
    foreach(array_slice($maxedRows, 0, 8) as $row){
        $out[] = "- " . $row[0] . ": " . $row[1]["set"] . " (" . $row[1]["tier"]
            . "), " . $row[1]["enchants"] . " enchants, per piece "
            . implode("/", array_values($row[1]["slots"])) . ".";
    }
    $out[] = "";
    // Looted set/weapon AH bundle sales.
    $bundleSales = array_filter($sim["listings"] ?? [], static fn($l) =>
        in_array($l["category"] ?? "", ["looted_set_bundle", "looted_weapon"], true));
    $out[] = "### Looted set/weapon AH bundles";
    $out[] = "";
    $out[] = "- Listed " . count($bundleSales) . ", sold "
        . count(array_filter($bundleSales, static fn($l) => $l["status"] === "sold")) . ".";
    foreach(array_slice(array_values(array_filter($bundleSales,
        static fn($l) => $l["status"] === "sold")), 0, 8) as $l){
        $out[] = "- " . $l["item"] . " sold $" . number_format((int)$l["sold_price"])
            . " by " . ($F[$l["seller"]]["name"] ?? $l["seller"]) . " to "
            . ($l["buyer"] === "player" ? "a player" : ($F[$l["buyer"]]["name"] ?? $l["buyer"]))
            . " (originally " . ($l["original_owner"] ?? "?") . "'s).";
    }
    $out[] = "";

    $out[] = "## Leaderboards";
    $out[] = "";
    $leaderboard("Spawner XP grinding (base)",
        static fn($f) => (int)($f["totals"]["xp_ground"] ?? 0),
        static fn($v) => number_format((int)$v) . " XP ground");
    $grinders = [];
    foreach($F as $fid => $f){
        foreach($finalSnap[$fid]["member_rows"] ?? [] as $m){
            $grinders[] = [$m["name"] . " (" . $f["name"] . ")", (int)($m["xp_ground"] ?? 0)];
        }
    }
    usort($grinders, static fn($a, $b) => $b[1] <=> $a[1]);
    $out[] = "Top grinders: " . implode("; ", array_map(
        static fn($g) => $g[0] . " " . number_format($g[1]) . " XP",
        array_slice($grinders, 0, 5))) . ".";
    $out[] = "";
    $leaderboard("Warzone presence (time + kills + objectives)",
        static fn($f) => (int)($f["totals"]["warzone_seconds"] ?? 0)
            + (int)($f["totals"]["warzone_kills"] ?? 0) * 3600
            + (int)($f["totals"]["objectives"] ?? 0) * 7200,
        static fn($v) => number_format((int)$v) . " warzone score");
    $wzRows = [];
    foreach($F as $fid => $f){
        $t = $finalSnap[$fid]["totals"] ?? [];
        $wzRows[] = ["_wz" => $f["name"] . ": " . round(((int)($t["warzone_seconds"] ?? 0)) / 3600, 1)
            . "h in Warzone, " . (int)($t["warzone_kills"] ?? 0) . " Warzone kills, "
            . (int)($t["objectives"] ?? 0) . " objectives held/won",
            "totals" => $t];
    }
    usort($wzRows, static fn($a, $b) => ((int)($b["totals"]["warzone_seconds"] ?? 0)) <=> ((int)($a["totals"]["warzone_seconds"] ?? 0)));
    foreach(array_slice($wzRows, 0, 5) as $f){ $out[] = "- " . $f["_wz"]; }
    $out[] = "";
    $leaderboard("Envoys looted",
        static fn($f) => (int)($f["totals"]["envoy_chests"] ?? 0),
        static fn($v) => (int)$v . " envoy chests");
    $leaderboard("Bosses slain",
        static fn($f) => (int)($f["totals"]["boss_kills"] ?? 0),
        static fn($v) => (int)$v . " boss kills");
    $leaderboard("Enchantments applied to cosmic pieces",
        static fn($f) => (int)($f["totals"]["books_applied"] ?? 0),
        static fn($v) => (int)$v . " enchants applied");
    $leaderboard("Kills",
        static fn($f) => (int)($f["totals"]["kills"] ?? 0),
        static fn($v) => (int)$v . " kills");
    $leaderboard("Richest (vault)",
        static fn($f) => (int)($f["vault"] ?? 0),
        static fn($v) => "$" . number_format((int)$v));
    $leaderboard("Strongest sets (avg member gear tier, canonical continuous 0-6)",
        static fn($snap) => (float)($snap["avg_tier"] ?? 0.0),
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

    // ---- Equipment ledger (auditable, item-level) ----
    $pieces = $sim["pieces"];
    $byStatus = []; $byTier = []; $bySource = [];
    foreach($pieces as $piece){
        $byStatus[$piece["status"] ?? "?"] = (int)($byStatus[$piece["status"] ?? "?"] ?? 0) + 1;
        $byTier[$piece["tier"] ?? "?"] = (int)($byTier[$piece["tier"] ?? "?"] ?? 0) + 1;
        $bySource[$piece["source"] ?? "?"] = (int)($bySource[$piece["source"] ?? "?"] ?? 0) + 1;
    }
    $completeCosmic = 0; $completeG = 0; $completeGod = 0;
    foreach($finalSnap as $snap){
        $completeCosmic += (int)($snap["cosmic_sets"] ?? 0);
        $completeG += (int)($snap["gsets"] ?? 0);
        $completeGod += (int)($snap["god_sets"] ?? 0);
    }
    $out[] = "## Cosmic equipment ledger";
    $out[] = "";
    $out[] = "- Total cosmic pieces acquired: " . count($pieces)
        . " (unique item ids: " . count(array_unique(array_column($pieces, "id"))) . ")";
    $out[] = "- Current by status: " . json_encode($byStatus);
    $out[] = "- By derived tier: " . json_encode($byTier)
        . " (G-Set pieces " . (int)($byTier["gset"] ?? 0)
        . ", God pieces " . (int)($byTier["god"] ?? 0) . ")";
    $out[] = "- By acquisition source: " . json_encode($bySource);
    $out[] = "- Complete Cosmic sets possessed by a member: $completeCosmic; "
        . "complete G-Sets: $completeG; complete God Sets: $completeGod. "
        . "A set counts only when one member possesses all 4 compatible armour pieces "
        . "(G/God: every piece at that tier) — never from gear XP.";
    $out[] = "";
    $out[] = "### Per-faction set progress and exact bottleneck";
    $out[] = "";
    $out[] = "| Faction | Cosmic | Enchanted | G pieces | God pieces | Equipped | Stored | Listed | Complete Cosmic/G/God | Candidate | Progress | Reason not completed |";
    $out[] = "|---|---|---|---|---|---|---|---|---|---|---|---|";
    foreach($F as $fid => $f){
        $snap = $finalSnap[$fid] ?? [];
        $eq = $snap["equipment"] ?? [];
        $prog = $snap["set_progress"] ?? [];
        $cand = $prog["candidate"] ?? [];
        $out[] = "| " . $f["name"] . " | " . (int)($eq["cosmic"] ?? 0)
            . " | " . (int)($eq["enchanted"] ?? 0) . " | " . (int)($eq["gset"] ?? 0)
            . " | " . (int)($eq["god"] ?? 0) . " | " . (int)($eq["equipped"] ?? 0)
            . " | " . (int)($eq["stored"] ?? 0) . " | " . (int)($eq["listed"] ?? 0)
            . " | " . (int)($snap["cosmic_sets"] ?? 0) . "/" . (int)($snap["gsets"] ?? 0)
            . "/" . (int)($snap["god_sets"] ?? 0)
            . " | " . (($cand["member_name"] ?? "") !== "" ? $cand["member_name"] : "—")
            . " | " . (int)($cand["have"] ?? 0) . "/4 " . ($cand["set_name"] ?? "")
            . " (" . (int)($cand["g_pieces"] ?? 0) . " G) | " . ($prog["reason"] ?? "") . " |";
    }
    $out[] = "";
    $out[] = "Consolidation moves (compatible pieces moved onto candidate): "
        . count($sim["consolidations"] ?? []) . ".";
    foreach(array_slice($sim["consolidations"] ?? [], 0, 30) as $move){
        $out[] = "- " . $hours((int)$move["at"]) . " " . $move["faction"] . ": "
            . $move["piece"] . " (" . $move["piece_id"] . ") " . $move["from"]
            . " -> " . $move["to"];
    }
    $out[] = "";
    $out[] = "### Exact equipment inventory (every piece)";
    $out[] = "";
    $out[] = "| ID | Piece | Set | Slot | Tier | Enchants | Source | Acquired | Original faction | Current faction | Owner | Status |";
    $out[] = "|---|---|---|---|---|---|---|---|---|---|---|---|";
    foreach($pieces as $piece){
        $ench = [];
        foreach($piece["enchants"] ?? [] as $eid => $lvl){ $ench[] = $eid . " " . $lvl; }
        $ownerName = "—";
        if(($piece["owner"] ?? null) !== null){
            foreach($F as $f2){
                foreach(array_merge($f2["members"], $f2["departed"] ?? []) as $m2){
                    if((string)$m2["id"] === (string)$piece["owner"]){ $ownerName = $m2["name"]; }
                }
            }
        }
        $out[] = "| " . $piece["id"] . " | " . $piece["name"] . " | "
            . ($piece["set_name"] ?? "Cosmic") . " | " . $piece["slot"] . " | "
            . $piece["tier"] . " | " . ($ench !== [] ? implode(", ", $ench) : "—")
            . " | " . ($piece["source"] ?? "?") . " | "
            . $hours(max(0, (int)($piece["acquired_at"] ?? $piece["created_at"] ?? 0)
                - (int)($sim["start_timestamp"] ?? 0)))
            . " | " . AiLifecycleService::displayName((string)($piece["original_faction"] ?? $piece["faction"] ?? ""))
            . " | " . AiLifecycleService::displayName((string)($piece["faction"] ?? ""))
            . " | " . $ownerName . " | " . $piece["status"] . " |";
    }
    $out[] = "";

    // ---- G-Set investigation evidence (hypotheses) ----
    $totXp = 0; $totXpSpent = 0; $totBooks = 0; $totApplied = 0; $totFailed = 0;
    foreach($F as $f){
        $totXp += (int)$f["totals"]["xp_ground"];
        $totXpSpent += (int)$f["totals"]["xp_spent"];
        $totBooks += (int)$f["totals"]["books_bought"];
        $totApplied += (int)$f["totals"]["books_applied"];
        foreach($f["members"] as $m){ $totFailed += (int)($m["books_failed"] ?? 0); }
    }
    $soldPieces = count(array_filter($sim["listings"],
        static fn($l) => $l["status"] === "sold" && ($l["category"] ?? "") === "cosmic_piece"));
    $out[] = "## Why complete G-Sets did/did not happen — evidence";
    $out[] = "";
    $out[] = "1. Drop rates: " . count($pieces) . " cosmic pieces acquired across "
        . count($F) . " factions in 7 days by source " . json_encode($bySource)
        . " — acquisition happens; compatible-set completion is the constraint (see per-faction candidate table).";
    $out[] = "2. Enchanting: " . number_format($totXp) . " spawner XP ground, "
        . number_format($totXpSpent) . " spent, $totBooks books bought/redeemed, "
        . "$totApplied applied, $totFailed failed/protected/destroyed outcomes. "
        . "G tier needs 6+ enchants with 3 canonical matches or 7+ enchants on one piece; "
        . "God needs 9+ with 6 matches — on every armour piece of one set for one member.";
    $out[] = "3. Set assembly recognition: setProgress tracks candidate/missing slots; "
        . count($sim["consolidations"] ?? []) . " consolidation moves executed.";
    $out[] = "4. Distribution: candidate-first distribution + consolidation sweep; "
        . "complete Cosmic sets possessed: $completeCosmic, complete G-Sets: $completeG.";
    $out[] = "5. Trading/transfer: AH piece sales $soldPieces, consolidations "
        . count($sim["consolidations"] ?? []) . ", looted/sell-back transfers in episodes below.";
    $out[] = "6. AH selling needed items: reserved candidate-compatible and G/God pieces "
        . "are never listed; only stored surplus after need/reserve checks is listed.";
    $out[] = "7. Timing: first cosmic piece, first G piece and first complete set are in the "
        . "SOTW arc above with exact timestamps; no item is granted for reaching an hour.";
    $out[] = "";

    // ---- Combat ledger summary ----
    $out[] = "## Combat ledger";
    $out[] = "";
    $ledgerKills = $sim["combat_ledger"] ?? [];
    $out[] = count($ledgerKills) . " attributed kills in the combat ledger "
        . "(attacker/victim/assists/factions/location/timestamp/equipment/outcome per event). "
        . "Casualties are deaths in that ledger, never counted as kills.";
    $fighters = [];
    foreach($F as $f){
        foreach(array_merge($f["members"], $f["departed"] ?? []) as $m){
            $fighters[] = [$m["name"] . " (" . $f["name"] . ")", (int)$m["kills"],
                (int)$m["deaths"], (int)$m["assists"],
                round((int)$m["kills"] / max(1, (int)$m["deaths"]), 2),
                (int)($m["best_kill_streak"] ?? 0), (int)($m["equipment_lost"] ?? 0)];
        }
    }
    usort($fighters, static fn($a, $b) => [$b[1], $b[3]] <=> [$a[1], $a[3]]);
    $out[] = "";
    $out[] = "| Fighter | Kills | Deaths | Assists | K/D | Best streak | Equipment lost |";
    $out[] = "|---|---|---|---|---|---|---|";
    foreach(array_slice($fighters, 0, 15) as $row){
        $out[] = "| " . implode(" | ", $row) . " |";
    }
    $out[] = "";

    // ---- AH analytics ----
    $out[] = "## Auction House analytics";
    $out[] = "";
    $byDay = []; $byCat = []; $sellerRevenue = []; $salePrices = [];
    foreach($sim["listings"] as $l){
        $d = intdiv((int)$l["at"], 86400) + 1;
        $byDay[$d]["listed"] = (int)($byDay[$d]["listed"] ?? 0) + 1;
        if($l["status"] === "sold"){
            $sd = intdiv((int)($l["sold_at"] ?? $sim["start_timestamp"]) - (int)$sim["start_timestamp"], 86400) + 1;
            $byDay[$sd]["sold"] = (int)($byDay[$sd]["sold"] ?? 0) + 1;
            $salePrices[] = (int)$l["sold_price"];
            $sellerRevenue[$l["seller"]] = (int)($sellerRevenue[$l["seller"]] ?? 0)
                + (int)$l["sold_price"] - (int)($l["fee"] ?? 0);
        }
        if($l["status"] === "expired"){
            $byDay[$d]["expired"] = (int)($byDay[$d]["expired"] ?? 0) + 1;
        }
        $cat = (string)($l["category"] ?? "cosmic_item");
        $byCat[$cat] = (int)($byCat[$cat] ?? 0) + 1;
    }
    foreach($byDay as $d => $row){
        $out[] = "- Day $d: listed " . (int)($row["listed"] ?? 0)
            . ", sold " . (int)($row["sold"] ?? 0)
            . ", expired/failed " . (int)($row["expired"] ?? 0);
    }
    $out[] = "- Categories: " . json_encode($byCat);
    $out[] = "- Average sale price: " . ($salePrices !== []
        ? $money((int)round(array_sum($salePrices) / count($salePrices))) : "—")
        . "; total fees (sink): " . $money((int)array_sum(array_column($sim["listings"], "fee")));
    arsort($sellerRevenue);
    $topSeller = array_key_first($sellerRevenue);
    $out[] = "- Market concentration: top seller "
        . ($topSeller !== null ? ($F[$topSeller]["name"] ?? $topSeller) : "—")
        . " revenue " . $money((int)($sellerRevenue[$topSeller] ?? 0))
        . " of " . $money((int)array_sum($sellerRevenue)) . " seller revenue.";
    $out[] = "- Scheduler activity claims: " . json_encode($sim["activity_counts"] ?? []);
    $out[] = "";

    // ---- Chronological significant events / real sequences ----
    $out[] = "## Chronological significant events (from event ledger)";
    $out[] = "";
    $significant = array_filter($sim["event_log"] ?? [],
        static fn($e) => in_array($e["kind"], ["acquire", "enchant", "ah_sale",
            "consolidate", "recruit", "leave"], true));
    foreach(array_slice(array_values($significant), 0, 120) as $e){
        $out[] = "- " . $hours((int)$e["at"]) . " [" . $e["kind"] . "] " . $e["text"];
    }
    $out[] = "";

    // ---- Member progression examples ----
    $out[] = "## Member progression examples";
    $out[] = "";
    $examples = [];
    foreach($F as $fid => $f){
        foreach($f["members"] as $m){
            $examples[] = [$m, $f["name"], $fid];
        }
    }
    usort($examples, static fn($a, $b) =>
        [(int)($b[0]["xp_ground"] ?? 0) + (int)$b[0]["kills"] * 5000]
        <=> [(int)($a[0]["xp_ground"] ?? 0) + (int)$a[0]["kills"] * 5000]);
    foreach(array_slice($examples, 0, 10) as [$m, $fname, $fid]){
        $traj = [];
        for($d = 1; $d <= (int)$sim["days"]; $d++){
            foreach($sim["daily_snap"][$d]["factions"][$fid]["member_rows"] ?? [] as $row){
                if($row["id"] === $m["id"]){
                    $traj[] = "D$d tier " . round((float)$row["gear_tier"], 2)
                        . "/" . $row["stage"] . " XP " . number_format((int)$row["xp_ground"]);
                }
            }
        }
        $gearNames = [];
        foreach($m["equipment"] ?? [] as $slot => $pid){
            $piece = $pieces[$pid] ?? null;
            if($piece !== null){ $gearNames[] = $piece["name"] . " (" . $piece["tier"] . ")"; }
        }
        $out[] = "- " . $m["name"] . " (" . $fname . ", " . $m["role"] . "): "
            . implode(" -> ", $traj) . ". Final gear: "
            . ($gearNames !== [] ? implode(", ", $gearNames) : "none")
            . ". Books bought/applied " . (int)$m["books_bought"] . "/"
            . (int)$m["books_applied"] . ", K/D/A " . (int)$m["kills"] . "/"
            . (int)$m["deaths"] . "/" . (int)$m["assists"] . ".";
    }
    $out[] = "";

    if(!empty($sim["scenarios"])){
        $out[] = "## Multiple seeds / scenarios";
        $out[] = "";
        $out[] = "Step size is part of the input: the main run uses 900s steps; "
            . "multi-seed scenarios use coarse 3600s steps. Same seed + different step "
            . "is a different input and legitimately diverges; identical inputs "
            . "(seed, profile, step, options) are deterministic — proven in stage-d "
            . "by running identical options twice and comparing summary hashes.";
        $out[] = "";
        $out[] = "| Scenario | Seed | Step | Listings | Sales | Kills | Pieces | Complete G | Vaults | Conservation |";
        $out[] = "|---|---|---|---|---|---|---|---|---|---|";
        foreach($sim["scenarios"] as $sc){
            $out[] = "| " . $sc["profile"] . " | " . $sc["seed"] . " | "
                . (int)($sc["step_seconds"] ?? 3600) . "s"
                . (!empty($sc["coarse"]) ? " (coarse)" : " (fine)")
                . " | " . $sc["listings"]
                . " | " . $sc["sales"] . " | " . $sc["kills"] . " | " . $sc["pieces"]
                . " | " . $sc["complete_gset"] . " | " . $money((int)$sc["vault_sum"])
                . " | " . ($sc["conservation_ok"] ? "exact" : "FAILED") . " |";
        }
        $out[] = "";
    }

    for($day = 1; $day <= (int)$sim["days"]; $day++){
        $out[] = "## Day $day (snapshot at " . ($day * 24) . "h, historical state)";
        $out[] = "";
        $out[] = "| Faction | Vault | Base | Land | Spawners | Members | XP ground | XP spent | Envoys | Bosses | KOTH | Books | Pieces | K/D | AH listed/sold |";
        $out[] = "|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|";
        foreach($F as $fid => $f){
            $snap = $sim["daily_snap"][$day]["factions"][$fid] ?? [];
            $d = $snap["daily_activity"] ?? [];
            $out[] = "| " . $f["name"] . " | " . $money((int)($snap["vault"] ?? 0))
                . " | lvl " . (int)($snap["base_level"] ?? 0)
                . " | " . (int)($snap["claimed_land"] ?? 0)
                . " | " . (int)($snap["spawner_count"] ?? 0)
                . " | " . (int)($snap["members"] ?? 0)
                . " | " . number_format((int)($d["xp_ground"] ?? 0))
                . " | " . number_format((int)($d["xp_spent"] ?? 0))
                . " | " . (int)($d["envoy_chests"] ?? 0)
                . " | " . (int)($d["boss_kills"] ?? 0)
                . " | " . (int)($d["koth_wins"] ?? 0)
                . " | " . (int)($d["books_applied"] ?? 0)
                . " | " . (int)($d["pieces"] ?? 0)
                . " | " . (int)($d["kills"] ?? 0) . "/" . (int)($d["deaths"] ?? 0)
                . " | " . (int)($d["ah_listed"] ?? 0) . "/" . (int)($d["ah_sold"] ?? 0) . " |";
        }
        $out[] = "";
    }

    $out[] = "## Every faction — final state (main factions first)";
    $out[] = "";
    // Ledger-derived piece counts (canonical): obtained = pieces whose
    // original faction is this faction; held now = final snapshot total.
    $obtainedByFaction = [];
    foreach($pieces as $piece){
        $of = (string)($piece["original_faction"] ?? $piece["faction"] ?? "");
        $obtainedByFaction[$of] = (int)($obtainedByFaction[$of] ?? 0) + 1;
    }
    foreach($F as $fid => $f){
        $snap = $finalSnap[$fid] ?? [];
        $t = $snap["totals"] ?? [];
        $out[] = "### " . $f["name"];
        $out[] = "";
        $out[] = "- Members " . (int)($snap["members"] ?? 0) . ", vault " . $money((int)($snap["vault"] ?? 0))
            . ", base level " . (int)($snap["base_level"] ?? 0) . ", spawners " . (int)($snap["spawner_count"] ?? 0)
            . ", cosmic pieces obtained (ledger, original faction) " . (int)($obtainedByFaction[$fid] ?? 0)
            . ", held now " . (int)($snap["equipment"]["total"] ?? 0)
            . ", complete cosmic sets " . (int)($snap["cosmic_sets"] ?? 0)
            . ", G-Sets " . (int)($snap["gsets"] ?? 0)
            . ", God Sets " . (int)($snap["god_sets"] ?? 0)
            . ", avg gear tier " . round((float)($snap["avg_tier"] ?? 0), 2);
        $out[] = "- XP ground " . number_format((int)($t["xp_ground"] ?? 0))
            . ", XP spent at Enchanter " . number_format((int)($t["xp_spent"] ?? 0))
            . ", books bought " . (int)($t["books_bought"] ?? 0)
            . ", applied " . (int)($t["books_applied"] ?? 0)
            . ", envoys " . (int)($t["envoy_chests"] ?? 0)
            . ", bosses " . (int)($t["boss_kills"] ?? 0)
            . ", KOTH " . (int)($t["koth_wins"] ?? 0)
            . ", lootboxes opened " . (int)($t["lootboxes_opened"] ?? 0);
        $out[] = "- Objective " . ($f["objective"] ?? "complete_gset")
            . ", morale " . round((float)($f["morale"] ?? 0.7), 2)
            . ", reputation " . round((float)($f["reputation"] ?? 0), 1)
            . ", claimed land " . (int)($snap["claimed_land"] ?? 0)
            . ", recruits " . (int)($t["recruits"] ?? 0)
            . ", set bottleneck: " . (($snap["set_progress"]["reason"] ?? "") !== ""
                ? $snap["set_progress"]["reason"]
                : "no bottleneck recorded — treated as reporting defect");
        $out[] = "- Warzone " . round(((int)($t["warzone_seconds"] ?? 0)) / 3600, 1)
            . "h, kills " . (int)($t["kills"] ?? 0) . ", deaths " . (int)($t["deaths"] ?? 0)
            . ", AH sold " . (int)($t["ah_sold"] ?? 0) . ", bought " . (int)($t["ah_bought"] ?? 0)
            . ", proposals " . (int)($t["proposals"] ?? 0)
            . ", ally calls " . (int)($t["ally_calls"] ?? 0);
        $out[] = "";
    }
    $out[] = "Hoxton (player faction): raided " . $sim["hoxton_raids"]
        . " times, ally help arrived " . $sim["ally_help"]
        . " times, intel shares " . $sim["intel_shares"] . ".";
    return implode("\n", $out) . "\n";
}


/** Multiple independent seeds/scenarios (coarse steps), summary only. */
function lifecycleSimMultiSeed() : array{
    $scenarios = [
        ["profile" => "normal", "seed" => 20261212],
        ["profile" => "normal", "seed" => 777001],
        ["profile" => "resource_poor", "seed" => 20261212],
        ["profile" => "resource_rich", "seed" => 20261212],
        ["profile" => "aggressive", "seed" => 20261212],
        ["profile" => "defensive", "seed" => 20261212],
        ["profile" => "economic", "seed" => 20261212],
        ["profile" => "strong_alliances", "seed" => 20261212],
        ["profile" => "high_competition", "seed" => 20261212],
        ["profile" => "normal", "seed" => 20261212,
            "shock" => ["pembury", 86400, 0.25, 8]],
    ];
    $out = [];
    foreach($scenarios as $opts){
        $label = $opts["profile"] . (isset($opts["shock"]) ? "+early_losses" : "");
        $sim = lifecycleSimScenario($opts + ["coarse" => true]);
        $kills = 0; $completeG = 0;
        foreach($sim["factions"] as $f){ $kills += (int)$f["totals"]["kills"]; }
        foreach($sim["checkpoints"]["final"]["factions"] as $snap){
            $completeG += (int)($snap["gsets"] ?? 0);
        }
        $out[] = ["profile" => $label, "seed" => (int)$opts["seed"],
            "listings" => count($sim["listings"]),
            "sales" => count(array_filter($sim["listings"],
                static fn($l) => $l["status"] === "sold")),
            "kills" => $kills, "pieces" => count($sim["pieces"]),
            "complete_gset" => $completeG, "vault_sum" => $sim["vault_sum"],
            "conservation_ok" => $sim["conservation_ok"],
            "duration_seconds" => $sim["duration_seconds"],
            "step_seconds" => (int)$sim["step_seconds"], "coarse" => (bool)$sim["coarse"],
            "summary_hash" => lifecycleSimSummaryHash($sim),
            "final_timestamp" => (int)$sim["checkpoints"]["final"]["timestamp"]];
    }
    return $out;
}

/** Deterministic summary hash of a scenario outcome (inputs excluded). */
function lifecycleSimSummaryHash(array $sim) : string{
    $summary = ["vault_sum" => $sim["vault_sum"], "sinks" => $sim["sinks"],
        "pieces" => count($sim["pieces"]), "listings" => count($sim["listings"]),
        "battles" => count($sim["battles"]), "betrayals" => $sim["betrayals"],
        "factions" => []];
    foreach($sim["checkpoints"]["final"]["factions"] as $fid => $snap){
        $summary["factions"][$fid] = [$snap["vault"], $snap["members"],
            $snap["cosmic_sets"], $snap["gsets"], $snap["god_sets"],
            round((float)$snap["avg_tier"], 3), $snap["equipment"]["total"],
            $snap["totals"]["kills"] ?? 0, $snap["totals"]["xp_ground"] ?? 0];
    }
    ksort($summary["factions"]);
    return hash("sha256", json_encode($summary, JSON_THROW_ON_ERROR));
}
