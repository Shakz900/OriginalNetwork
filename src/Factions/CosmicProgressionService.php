<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Enchantments\CosmicEnchantService;
use Network\Core\Enchantments\EnchantmentKnowledge;
use Network\Core\Gear\CosmicArmorSetService;

/**
 * The CosmicPE progression loop (Shaakir, 2026-12-12 09:58 GMT).
 *
 * Equipment progression is NOT vanilla manufacturing. A faction member
 * gets a real specialty set piece (Phantom / Yeti / Engineer /
 * Dimensional Traveler / Dragon Slayer / Ranger / Mother of Yijki /
 * Supreme / KOTH / Ancient / Mutant) from an envoy, boss/event loot, a
 * lootbox/crate, or the Auction House / trade. They then build on that
 * piece: grind XP at the base spawner room, spend that XP at the
 * Enchanter on random books at the published tier prices, redeem and
 * apply the books to the cosmic piece (real success/destroy rates).
 * Enough applied enchants on a cosmic piece makes it a G-Set piece;
 * a near-complete canonical build makes it a God piece. Nothing here
 * forges iron/diamond armour and nothing here farms wood/dirt/stone
 * for sale — base materials are a bounded building reserve only.
 *
 * This class is the ONE authority shared by the live tick and the
 * 7-day simulation: loot rolls, spawner-grind yields, enchanter
 * purchase/redeem/apply outcomes, cosmic-item classification for the
 * AH, and reference values. Pure and deterministic for a given seed
 * so simulation results are reproducible and auditable; live callers
 * pass a time-derived seed.
 */
final class CosmicProgressionService{

    /** Armour slots a cosmic set piece can occupy, plus the weapon slot. */
    public const SLOTS = ["helmet", "chestplate", "leggings", "boots", "weapon"];

    /** Legitimate acquisition sources for a cosmic piece / cosmic item. */
    public const SOURCES = ["envoy", "loot", "lootbox", "event", "ah", "trade"];

    /** Enchanter book tiers in price order (CosmicEnchantService::COSTS). */
    public const BOOK_TIERS = ["simple", "unique", "elite", "ultimate",
        "legendary", "soul", "heroic", "mastery"];

    /**
     * Reference market values for cosmic items. These seed AH pricing
     * and net-worth accounting only; actual sale prices come from the
     * recorded market / demand model. Spawner values are scaled down
     * from the wiki f-top values (millions) to this server's economy.
     *
     * @var array<string,int>
     */
    public const ITEM_VALUES = [
        "white_scroll" => 3500, "black_scroll" => 6000,
        "heroic_black_scroll" => 18000, "godly_black_scroll" => 45000,
        "enchantment_orb" => 5000, "soul_gem" => 4000,
        "lootbox" => 12000, "mystery_lootbox" => 9000,
        "godly_cosmic_chest" => 40000, "cosmic_crate_key" => 15000,
        "space_crate_key" => 4000, "pet" => 8000,
        "money_note" => 1000, "xp_bottle" => 1500,
        "enchant_book_simple" => 600, "enchant_book_unique" => 1200,
        "enchant_book_elite" => 3500, "enchant_book_ultimate" => 7000,
        "enchant_book_legendary" => 30000, "enchant_book_soul" => 55000,
        "enchant_book_heroic" => 110000, "enchant_book_mastery" => 220000,
        "book_voucher_simple" => 500, "book_voucher_unique" => 1000,
        "book_voucher_elite" => 3000, "book_voucher_ultimate" => 6000,
        "book_voucher_legendary" => 28000, "book_voucher_soul" => 52000,
        "book_voucher_heroic" => 105000, "book_voucher_mastery" => 210000,
    ];

    /** Spawner reference values by mob type (server economy scale). */
    public const SPAWNER_VALUES = [
        "zombie" => 9000, "skeleton" => 9000, "spider" => 7000,
        "cave_spider" => 8000, "creeper" => 16000, "blaze" => 22000,
        "enderman" => 20000, "zombie_pigman" => 18000,
        "iron_golem" => 60000, "magma_cube" => 45000, "slime" => 30000,
        "ghast" => 80000, "bat" => 25000, "snowman" => 25000,
        "cow" => 6000, "pig" => 5000, "chicken" => 5000,
        "sheep" => 6000, "mooshroom" => 20000, "wolf" => 6000,
    ];

    /**
     * G-Set frequency tuning (Shaakir 2026-12-12 11:30 GMT): by
     * day 5-6 a typical active member should hold a FEW complete
     * G-Sets, striving onward to fully maxed sets. Bottleneck maths
     * at previous rates: ~360 pieces + 915 applied enchants across
     * ~430 members in 7 days (~0.8 pieces, ~2 enchants/member) vs a
     * G-Set needing 4 same-set pieces x 6+ enchants. The choke was
     * acquisition cadence (sim envoy 10 chests/3h vs live 15-30
     * chests/30min), one piece per chest, expensive book tiers, and
     * enchanting pooled on one candidate. Tuning aligns sim to live
     * cadence, multi-piece chests, cheap-core books first, and
     * roster-wide enchanting. No forced drops: every piece/book/XP
     * still comes from a real roll, grind, or purchase; phase gates
     * keep hour 1 bare-cosmic only.
     */
    public const TUNING = [
        "envoy_wave_seconds" => 1800,   // live: 36000 ticks
        "envoy_chests" => 24,           // live: 15-30 by population
        "boss_seconds" => 3600,         // live: 72000 ticks
        "koth_seconds" => 3600,         // live KOTH every 20min; AI contest hourly
        "enchant_attempts_per_member_cycle" => 1,
    ];

    /** Set rarity weight: common specialty sets drop more often than KOTH/Ancient. */
    private const SET_WEIGHTS = [
        "yeti" => 14, "engineer" => 14, "ranger" => 13,
        "dimensional_traveler" => 12, "dragon_slayer" => 11,
        "phantom" => 10, "mutant" => 9, "mother_of_yijki" => 8,
        "supreme" => 7, "ancient" => 5, "koth" => 4,
    ];

    /** Deterministic LCG step; returns [nextState, float 0..1). */
    private static function rand(int &$state) : float{
        $state = (($state & 0x7FFFFFFF) * 1103515245 + 12345) & 0x7FFFFFFF;
        return $state / 0x7FFFFFFF;
    }

    private static function pickWeighted(array $weights, int &$state) : string{
        $total = array_sum($weights);
        $roll = self::rand($state) * $total;
        foreach($weights as $key => $weight){
            $roll -= $weight;
            if($roll <= 0){ return (string)$key; }
        }
        return (string)array_key_first($weights);
    }

    /** @return array<string,string> set id => display name (all 11 specialty sets) */
    public static function sets() : array{
        return CosmicArmorSetService::allSetNames();
    }

    public static function setName(?string $setId) : string{
        if($setId === null){ return "Cosmic"; }
        return self::sets()[$setId] ?? ucwords(str_replace("_", " ", $setId));
    }

    /**
     * Roll one cosmic set piece descriptor. Armour pieces belong to a
     * named specialty set; weapons are cosmic weapons (sword/axe/bow
     * kind recorded) built up with enchants the same way.
     *
     * @return array{kind:string,set:?string,set_name:string,slot:string,weapon_kind:?string,value:int}
     */
    public static function rollPiece(int $seed, int $phase = 0, bool $allowWeapon = true) : array{
        $state = $seed === 0 ? 987654321 : abs($seed);
        $weaponChance = $allowWeapon ? 0.16 : 0.0;
        if(self::rand($state) < $weaponChance){
            $kind = ["sword", "sword", "axe", "bow"][(int)floor(self::rand($state) * 4) % 4];
            return ["kind" => "piece", "set" => null, "set_name" => "Cosmic",
                "slot" => "weapon", "weapon_kind" => $kind,
                "value" => self::pieceValue(null, "weapon", [])];
        }
        $set = self::pickWeighted(self::SET_WEIGHTS, $state);
        $slot = ["helmet", "chestplate", "leggings", "boots"][(int)floor(self::rand($state) * 4) % 4];
        return ["kind" => "piece", "set" => $set, "set_name" => self::setName($set),
            "slot" => $slot, "weapon_kind" => null,
            "value" => self::pieceValue($set, $slot, [])];
    }

    /**
     * Reference value of a cosmic piece from its set rarity, slot and
     * applied enchants. A bare specialty piece is already worth more
     * than any vanilla piece was; enchants are where the real value is.
     *
     * @param array<string,int> $enchants
     */
    public static function pieceValue(?string $set, string $slot, array $enchants) : int{
        $rarity = $set === null ? 1.0
            : (15 - (self::SET_WEIGHTS[$set] ?? 8)) / 7.0; // koth ~1.57, yeti ~0.14+1
        $base = (int)round(4500 * (0.75 + $rarity * 0.55)
            * match($slot){ "chestplate" => 1.3, "leggings" => 1.15,
                "weapon" => 1.1, "boots" => 0.85, default => 0.95 });
        $enchantValue = 0;
        foreach($enchants as $id => $level){
            $enchantValue += 900 + (int)$level * 650;
        }
        return $base + $enchantValue;
    }

    /**
     * Loot roll for one acquisition event. $source is envoy / loot /
     * lootbox / event (boss, KOTH, LMS, outpost). $tier is the envoy
     * or reward tier where one exists (simple..godly). Returns item
     * descriptors; the caller registers pieces in the lifecycle
     * registry and puts consumables in faction cosmic inventory —
     * every descriptor is a real item that exists exactly once.
     *
     * Envoy chests always carry progression: a book voucher of the
     * chest tier, a scroll/orb chance, and a cosmic set piece chance
     * that rises with tier (simple chests rarely carry a piece;
     * legendary/heroic/godly chests usually do). Boss/event loot is
     * richer. Lootboxes are the richest single open.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function lootRoll(string $source, string $tier, int $seed, int $phase = 0) : array{
        $state = $seed === 0 ? 123456789 : abs($seed);
        $tier = strtolower(trim($tier));
        $tierRank = ["simple" => 0, "unique" => 1, "elite" => 2, "ultimate" => 3,
            "legendary" => 4, "soul" => 5, "heroic" => 6, "mastery" => 7, "godly" => 7][$tier] ?? 1;
        $items = [];
        $pieceChance = match($source){
            "envoy" => 0.22 + $tierRank * 0.11,          // simple .22 .. godly .99
            "lootbox" => 0.85,
            "event" => 0.65 + min(0.25, $phase * 0.04),  // boss/KOTH/LMS
            default => 0.45,                              // generic loot
        };
        // A CosmicPE envoy/lootbox chest holds several progression
        // items, not one coin-flip piece. Rolls scale with tier and
        // phase; phase 0 (first hour) stays sparse bare-cosmic.
        $pieceRolls = match($source){
            "envoy" => $phase === 0 ? 1 : 2 + intdiv($tierRank, 3),
            "lootbox" => $phase === 0 ? 2 : 4,
            "event" => $phase === 0 ? 1 : 3,
            default => $phase === 0 ? 1 : 2,
        };
        for($r = 0; $r < $pieceRolls; $r++){
            if(self::rand($state) < min(0.97, $pieceChance)){
                $piece = self::rollPiece($state * 31 + 7 + $r * 101, $phase);
                // CosmicPE envoy/lootbox/boss gear drops ENCHANTED.
                // Count scales with source/tier/phase; hour 1 stays
                // near-bare, heroic (purple) only from phase 4 and
                // only as the finished form of its orange base.
                $enchantCount = $phase === 0 ? (self::rand($state) < 0.5 ? 0 : 1)
                    : match($source){
                        "lootbox" => 5 + (int)floor(self::rand($state) * 4),
                        "event" => 5 + intdiv($phase, 2) + (int)floor(self::rand($state) * 3),
                        default => 3 + intdiv($tierRank, 2) + (int)floor(self::rand($state) * 3),
                    };
                // SOTW arc: no G/God piece before 6h, first advanced
                // 6-12h — dropped enchants capped by phase.
                if($phase === 1 || $phase === 2){ $enchantCount = min($enchantCount, 2); }
                if($phase === 3){ $enchantCount = min($enchantCount, 4); }
                $kind = $piece["slot"] === "weapon"
                    ? (string)($piece["weapon_kind"] ?? "sword") : (string)$piece["slot"];
                $pool = EnchantmentKnowledge::finalEnchants($kind);
                // Heroic (purple) scarcity: none dropped before day 2,
                // then only a minority of pieces carry one (orange
                // base first everywhere else; Shaakir 11:35 GMT).
                $heroicAllowed = $phase >= 6
                    || ($phase === 5 && self::rand($state) < 0.25);
                if(!$heroicAllowed){
                    foreach(array_keys($pool) as $eid){
                        if(isset(\Network\Core\Enchantments\CosmicEnchantItemCodec::HEROIC_BASE[$eid])){
                            unset($pool[$eid]);
                        }
                    }
                }
                $ids = array_keys($pool);
                $enchants = [];
                for($e = 0; $e < min($enchantCount, count($ids)); $e++){
                    $pick = (int)floor(self::rand($state) * count($ids)) % count($ids);
                    $eid = $ids[$pick];
                    array_splice($ids, $pick, 1);
                    $enchants[$eid] = max(1, (int)$pool[$eid]
                        - (self::rand($state) < 0.35 ? 1 : 0));
                }
                $piece["enchants"] = $enchants;
                $piece["value"] = self::pieceValue($piece["set"] ?? null,
                    (string)$piece["slot"], $enchants);
                $items[] = $piece;
            }
        }
        // Book voucher: envoy tier, or a phase-appropriate tier elsewhere.
        $voucherTier = in_array($tier, self::BOOK_TIERS, true) ? $tier
            : self::BOOK_TIERS[min(4, max(0, $phase))];
        if($tier === "godly"){ $voucherTier = "heroic"; }
        $voucherCount = $phase === 0 ? 1 : match($source){
            "lootbox" => 3, "event" => 2,
            default => 1 + intdiv($tierRank, 2),
        };
        $items[] = ["kind" => "item", "item" => "book_voucher_" . $voucherTier,
            "count" => $voucherCount,
            "value" => self::ITEM_VALUES["book_voucher_" . $voucherTier] * $voucherCount];
        // Scrolls / orbs / soul gems — the AH staples.
        $scrollRoll = self::rand($state);
        if($scrollRoll < 0.38){
            $items[] = ["kind" => "item", "item" => "white_scroll", "count" => 1,
                "value" => self::ITEM_VALUES["white_scroll"]];
        }elseif($scrollRoll < 0.55){
            $items[] = ["kind" => "item", "item" => "black_scroll", "count" => 1,
                "value" => self::ITEM_VALUES["black_scroll"]];
        }
        if(self::rand($state) < 0.22 + $tierRank * 0.03){
            $items[] = ["kind" => "item", "item" => "enchantment_orb", "count" => 1,
                "value" => self::ITEM_VALUES["enchantment_orb"]];
        }
        if(self::rand($state) < 0.18){
            $items[] = ["kind" => "item", "item" => "soul_gem", "count" => 1,
                "value" => self::ITEM_VALUES["soul_gem"]];
        }
        if($source === "lootbox" || $source === "event"){
            if(self::rand($state) < 0.20){
                $spawners = ["zombie", "skeleton", "spider", "cave_spider", "blaze", "creeper"];
                $type = $spawners[(int)floor(self::rand($state) * count($spawners)) % count($spawners)];
                $items[] = ["kind" => "item", "item" => "spawner_" . $type, "count" => 1,
                    "value" => self::SPAWNER_VALUES[$type]];
            }
            if(self::rand($state) < 0.14){
                $items[] = ["kind" => "item", "item" => "pet", "count" => 1,
                    "value" => self::ITEM_VALUES["pet"]];
            }
            if(self::rand($state) < 0.16){
                $items[] = ["kind" => "item", "item" => "lootbox", "count" => 1,
                    "value" => self::ITEM_VALUES["lootbox"]];
            }
        }
        return $items;
    }

    /**
     * Spawner-room grinding yield for one member session. Yield comes
     * from the faction's ACTUAL installed spawners (type + level from
     * FactionSpawnerService::MOB_TYPES wiki XP) and the member's time
     * and skill — no spawners, no XP. Kills are bounded by spawner
     * throughput; souls trickle from kills for soul enchants/gems.
     *
     * @param array<int,array{type:string,level:int}> $spawners installed spawners
     * @return array{kills:int,xp:int,souls:int,by_type:array<string,int>}
     */
    public static function spawnerGrind(array $spawners, float $skill, int $seconds, int $seed,
        int $grinders = 1) : array{
        if($spawners === [] || $seconds <= 0){
            return ["kills" => 0, "xp" => 0, "souls" => 0, "by_type" => []];
        }
        $state = $seed === 0 ? 555555555 : abs($seed);
        $hours = $seconds / 3600.0;
        // A member can only work so many spawners at once; extra
        // spawners help up to a cap (room throughput, not magic).
        $effective = array_slice(array_values($spawners), 0, 12);
        $kills = 0; $xp = 0; $byType = [];
        foreach($effective as $spawner){
            $type = strtolower((string)($spawner["type"] ?? "zombie"));
            $data = FactionSpawnerService::MOB_TYPES[$type]
                ?? FactionSpawnerService::MOB_TYPES["zombie"];
            $level = max(1, min(5, (int)($spawner["level"] ?? 1)));
            // Mob HP bounds kill rate: a grinder kills roughly one mob
            // per (hp/6) seconds of focused work, level raises spawn rate.
            $killsPerHour = (3600.0 / max(2.0, (int)$data["hp"] / 5.0))
                * (0.55 + 0.15 * $level) * (0.7 + $skill * 0.6);
            $killsPerHour = min(950.0, $killsPerHour * 2.2);
            // The spawner room's throughput is shared by everyone
            // grinding it at once — ten members do not each get a
            // full room's worth of mobs.
            $typeKills = (int)floor($killsPerHour * $hours
                * (0.85 + self::rand($state) * 0.3) / max(1.0, sqrt((float)$grinders)));
            if($typeKills <= 0){ continue; }
            $xpPerKill = is_int($data["xp"]) ? $data["xp"] : 2; // "1-3" averages 2
            $kills += $typeKills;
            $xp += $typeKills * $xpPerKill;
            $byType[$type] = ($byType[$type] ?? 0) + $typeKills;
        }
        $souls = (int)floor($kills * 0.04 * (0.7 + self::rand($state) * 0.6));
        return ["kills" => $kills, "xp" => $xp, "souls" => $souls, "by_type" => $byType];
    }

    /** Enchanter XP price of one book of $tier (same price players pay). */
    public static function bookCostXp(string $tier) : int{
        return CosmicEnchantService::bookCostXp($tier);
    }

    /**
     * Which book tier a member should buy next for a piece: the
     * cheapest tier that can still progress the canonical build and
     * that their XP affords, preferring higher tiers once the piece
     * already carries the low-tier core. Phase gates the top tiers
     * (no heroic/mastery books in the first hours, however rich).
     *
     * @param array<string,int> $currentEnchants
     */
    public static function chooseBookTier(int $memberXp, array $currentEnchants, int $phase) : ?string{
        $maxTierIndex = match(true){
            $phase <= 0 => 1,   // simple/unique in hour 1
            $phase === 1 => 3,  // up to ultimate 1-3h
            $phase === 2 => 4,  // legendary from 3-6h
            $phase === 3 => 5,  // soul 6-12h
            $phase === 4 => 6,  // heroic 12-24h
            default => 7,       // mastery days 2+
        };
        $enchantCount = count($currentEnchants);
        // Heroic books require a base enchant already on the piece
        // and mastery books are endgame: buying them for a bare piece
        // wastes XP on books that cannot apply. Cap by development.
        $developmentCap = $enchantCount < 3 ? 3 : ($enchantCount < 6 ? 4
            : ($enchantCount < 9 ? 6 : 7));
        $maxTierIndex = min($maxTierIndex, $developmentCap);
        // Early piece: cheap books build the core. Developed piece:
        // only high tiers move it toward G/God.
        // Elite/ultimate first: simple/unique books are mostly
        // weapon/tool enchants and cannot build armour; elite has
        // the best armour density per XP. Expensive tiers only once
        // the piece is developed and striving for fully maxed.
        $preferred = $enchantCount < 3 ? [2, 3, 1]
            : ($enchantCount < 6 ? [2, 3, 4]
            : ($enchantCount < 9 ? [3, 4, 2, 5] : [4, 5, 6, 7]));
        foreach($preferred as $index){
            if($index > $maxTierIndex){ continue; }
            $tier = self::BOOK_TIERS[$index];
            if($memberXp >= self::bookCostXp($tier)){ return $tier; }
        }
        // Fall back to the best affordable allowed tier.
        for($index = $maxTierIndex; $index >= 0; $index--){
            $tier = self::BOOK_TIERS[$index];
            if($memberXp >= self::bookCostXp($tier)){ return $tier; }
        }
        return null;
    }

    /**
     * How well a revealed book fits a piece (2026-12-12 book-slot
     * strategy): 0 = cannot apply; canonical-build match and level
     * score highest, so factions spend/store/trade books by fit to
     * the candidate set's missing slots instead of first-fit scatter.
     *
     * @param array<string,mixed> $book @param array<string,mixed> $piece
     */
    public static function bookFitScore(array $book, array $piece) : float{
        $kind = ($piece["slot"] ?? "") === "weapon"
            ? (string)($piece["weapon_kind"] ?? "sword") : (string)($piece["slot"] ?? "");
        $check = EnchantmentKnowledge::canApply($piece["enchants"] ?? [],
            (string)($book["id"] ?? ""), (int)($book["level"] ?? 1),
            (string)($book["slot"] ?? ""), $kind);
        if(!$check["ok"]){ return 0.0; }
        $score = 10.0 + (int)($book["level"] ?? 1) * 2.0
            + (int)($book["success"] ?? 50) / 10.0
            - (int)($book["destroy"] ?? 0) / 5.0;
        foreach(EnchantmentKnowledge::targetFor($kind) as $want){
            if((string)$want["id"] === (string)($book["id"] ?? "")){
                $score += 50.0; // canonical missing slot for this piece
                if((int)($book["level"] ?? 1) >= (int)$want["level"]){ $score += 15.0; }
                break;
            }
        }
        return round($score, 2);
    }

    /**
     * Best stored book for the given pieces (candidate pieces first
     * in $pieces order is honoured by a priority bonus).
     *
     * @param array<int,array<string,mixed>> $storedBooks
     * @param array<int,array<string,mixed>> $pieces priority-ordered
     * @return array{index:int,book:array<string,mixed>,piece:array<string,mixed>,score:float}|null
     */
    public static function bestStoredBook(array $storedBooks, array $pieces) : ?array{
        // Bounded scan: priority pieces/books first (tuned volumes
        // make the full cross-product quadratic).
        $pieces = array_slice($pieces, 0, 60);
        $storedBooks = array_slice($storedBooks, 0, 40, true);
        $best = null;
        foreach($storedBooks as $i => $book){
            foreach($pieces as $priority => $piece){
                $score = self::bookFitScore($book, $piece);
                if($score <= 0){ continue; }
                $score += max(0, 20 - $priority * 2);
                if($best === null || $score > $best["score"]){
                    $best = ["index" => $i, "book" => $book, "piece" => $piece, "score" => $score];
                }
            }
        }
        return $best;
    }

    /**
     * Missing canonical enchant slots across candidate pieces — what
     * targeted AH book buying / inter-faction trading should hunt.
     *
     * @param array<int,array<string,mixed>> $pieces
     * @return array<int,string> enchant ids still missing
     */
    public static function missingEnchantSlots(array $pieces) : array{
        $missing = [];
        foreach($pieces as $piece){
            $kind = ($piece["slot"] ?? "") === "weapon"
                ? (string)($piece["weapon_kind"] ?? "sword") : (string)($piece["slot"] ?? "");
            foreach(EnchantmentKnowledge::targetFor($kind) as $want){
                if((int)(($piece["enchants"] ?? [])[$want["id"]] ?? 0) < (int)$want["level"]){
                    $missing[(string)$want["id"]] = true;
                }
            }
        }
        return array_keys($missing);
    }

    /**
     * Redeem a book voucher of $tier into a revealed book: random
     * enchant of that tier from the real catalogue, random level,
     * success 45-100, destroy 0-25 — exactly the player redeem rates
     * (CosmicEnchantService::redeem). $definitions is the enchant
     * catalogue normalised to id => [tier, max_level, slot, name].
     *
     * @param array<string,array{tier:string,max_level:int,slot:string,name:string}> $definitions
     * @return array{id:string,name:string,level:int,tier:string,slot:string,success:int,destroy:int}|null
     */
    public static function redeemBook(string $tier, array $definitions, int $seed) : ?array{
        $tier = strtolower(trim($tier));
        static $candidateCache = [];
        $cacheKey = $tier . "|" . count($definitions);
        if(!isset($candidateCache[$cacheKey])){
            $candidates = [];
            foreach($definitions as $id => $def){
                if(strtolower((string)($def["tier"] ?? "")) === $tier){
                    $candidates[(string)$id] = $def;
                }
            }
            $candidateCache[$cacheKey] = $candidates;
        }
        $candidates = $candidateCache[$cacheKey];
        if($candidates === []){ return null; }
        $state = $seed === 0 ? 777777777 : abs($seed);
        $ids = array_keys($candidates);
        $id = $ids[(int)floor(self::rand($state) * count($ids)) % count($ids)];
        $def = $candidates[$id];
        $maxLevel = max(1, (int)($def["max_level"] ?? 1));
        return [
            "id" => $id,
            "name" => (string)($def["name"] ?? ucwords(str_replace("_", " ", $id))),
            "level" => 1 + (int)floor(self::rand($state) * $maxLevel) % $maxLevel,
            "tier" => $tier,
            "slot" => (string)($def["slot"] ?? ""),
            "success" => 45 + (int)floor(self::rand($state) * 56) % 56,
            "destroy" => (int)floor(self::rand($state) * 26) % 26,
        ];
    }

    /**
     * Apply a revealed book to a piece's enchants. Enforces the wiki
     * rules via EnchantmentKnowledge::canApply (slot fit, no
     * downgrade/double, heroic prerequisite), then the book's own
     * success/destroy rolls. A white-scroll-protected piece cannot be
     * destroyed (the scroll is consumed instead — caller tracks it).
     *
     * @param array<string,int> $currentEnchants
     * @param array{id:string,level:int,slot:string,success:int,destroy:int} $book
     * @return array{outcome:string,enchants:array<string,int>,reason:string}
     *         outcome: applied|failed|destroyed|protected|incompatible
     */
    public static function applyBook(array $currentEnchants, array $book, string $pieceSlot,
        string $weaponKind = "sword", bool $whiteScrollProtected = false, int $seed = 1) : array{
        $itemKind = $pieceSlot === "weapon" ? $weaponKind : $pieceSlot;
        $check = EnchantmentKnowledge::canApply($currentEnchants, (string)$book["id"],
            (int)$book["level"], (string)($book["slot"] ?? ""), $itemKind);
        if(!$check["ok"]){
            return ["outcome" => "incompatible", "enchants" => $currentEnchants,
                "reason" => $check["reason"]];
        }
        $state = $seed === 0 ? 333333333 : abs($seed);
        $roll = self::rand($state) * 100.0;
        if($roll < (int)$book["success"]){
            $enchants = $currentEnchants;
            // Heroic (purple) replaces its orange/legendary base,
            // which had to be applied first (canApply enforces it;
            // Shaakir 2026-12-12 11:35 GMT). No heroic without base.
            $heroicBase = \Network\Core\Enchantments\CosmicEnchantItemCodec::heroicBase((string)$book["id"]);
            if($heroicBase !== null){ unset($enchants[$heroicBase[0]]); }
            $enchants[(string)$book["id"]] = (int)$book["level"];
            return ["outcome" => "applied", "enchants" => $enchants, "reason" => ""];
        }
        $destroyRoll = self::rand($state) * 100.0;
        if($destroyRoll < (int)$book["destroy"]){
            if($whiteScrollProtected){
                return ["outcome" => "protected", "enchants" => $currentEnchants,
                    "reason" => "White Scroll saved the piece"];
            }
            return ["outcome" => "destroyed", "enchants" => $currentEnchants,
                "reason" => "destroy roll"];
        }
        return ["outcome" => "failed", "enchants" => $currentEnchants,
            "reason" => "success roll failed"];
    }

    /**
     * Derived piece tier from what is actually on the cosmic piece:
     * cosmic (bare specialty piece) -> enchanted (building) ->
     * gset (strong canonical build) -> god (near-complete build).
     * Tier is never manufactured; it is read off applied enchants.
     *
     * @param array<string,int> $enchants
     */
    public static function derivedTier(array $enchants, string $slot, string $weaponKind = "sword") : string{
        $count = count($enchants);
        if($count === 0){ return "cosmic"; }
        $kind = $slot === "weapon" ? $weaponKind : $slot;
        $target = EnchantmentKnowledge::targetFor($kind);
        $matched = 0;
        foreach($target as $want){
            if((int)($enchants[(string)$want["id"]] ?? 0) >= (int)$want["level"]){ $matched++; }
        }
        if($count >= 10 && $matched >= 7){ return "god"; } // max spec is 12-15 enchants/piece (screenshots 2026-12-12)
        if($count >= 6 && $matched >= 3){ return "gset"; }
        if($count >= 7){ return "gset"; }
        return "enchanted";
    }

    /**
     * Is this item name cosmic AH content? AI factions may only list
     * and buy cosmic items: specialty set pieces, God/G pieces, books
     * and vouchers, scrolls, orbs, soul gems, pets, spawners,
     * lootboxes/crates/keys, money notes. Vanilla resources and gear
     * (wood, dirt, stone, iron, diamonds, iron/diamond armour...) are
     * never AI AH content.
     */
    public static function isCosmicMarketItem(string $itemName) : bool{
        $key = strtolower(str_replace([" ", "-"], "_", trim($itemName)));
        $key = preg_replace('/§./u', '', $key) ?? $key;
        if(isset(self::ITEM_VALUES[$key])){ return true; }
        if(str_starts_with($key, "spawner_")){ return true; }
        if(str_starts_with($key, "enchant_book_") || str_starts_with($key, "book_voucher_")){ return true; }
        foreach(self::sets() as $setId => $setName){
            $setKey = strtolower(str_replace(" ", "_", $setName));
            if(str_starts_with($key, $setKey . "_") || str_starts_with($key, $setId . "_")){
                return true;
            }
        }
        foreach(["gset_", "god_", "godset_", "cosmic_", "heroic_", "mask_", "item_mod_",
            "soul_", "titan_", "lootbox", "crate"] as $prefix){
            if(str_contains($key, $prefix)){ return true; }
        }
        return false;
    }

    /** Reference value for a cosmic item name, or null when not cosmic content. */
    public static function itemValue(string $itemName) : ?int{
        $key = strtolower(str_replace([" ", "-"], "_", trim($itemName)));
        if(isset(self::ITEM_VALUES[$key])){ return self::ITEM_VALUES[$key]; }
        if(str_starts_with($key, "spawner_")){
            return self::SPAWNER_VALUES[substr($key, 8)] ?? 9000;
        }
        if(self::isCosmicMarketItem($key)){ return 6000; }
        return null;
    }

    /** Display label for a cosmic item key (AH listings / report). */
    public static function itemLabel(string $itemKey) : string{
        $key = strtolower(trim($itemKey));
        if(str_starts_with($key, "spawner_")){
            return FactionSpawnerService::displayName(substr($key, 8)) . " Spawner";
        }
        if(str_starts_with($key, "book_voucher_")){
            return ucfirst(substr($key, 13)) . " Book Voucher";
        }
        if(str_starts_with($key, "enchant_book_")){
            return ucfirst(substr($key, 13)) . " Enchant Book";
        }
        return ucwords(str_replace("_", " ", $key));
    }
}
