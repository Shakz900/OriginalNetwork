<?php

declare(strict_types=1);

namespace Network\Core\Economy;

/**
 * Crates and lootboxes.
 *
 * Wiki facts (wiki.cosmicpe.me, Changelog 2020-07-31): Cosmic Crates (CCs)
 * "take space chests to a whole new level. These crates offer OP loot and
 * will only get better each time! They can be purchased from the webstore or
 * obtained through a few methods in-game. For example, Vote Store, Lootboxes
 * and many more." Lootboxes are "special items which can be redeemed to
 * receive a randomised assortment of epic loot! Every week will feature a
 * new custom themed lootbox with unique items, some of which can be
 * exclusive to the lootbox of that week! Once that week is over, the
 * lootbox and treasure will be gone forever!"
 *
 * The wiki publishes no loot tables, so every reward table below is a
 * PLUGIN DEFAULT: weights and amounts were chosen to match the wiki's
 * framing (Space < Lootbox < Cosmic in value) and are flagged as such.
 * Crates open with a matching key item held in the inventory; a lootbox is
 * itself the consumable item.
 *
 * This class is pure (no PocketMine types): rewards are descriptors and
 * CrateService turns them into money / XP / items.
 *
 * Reward descriptor shapes:
 *   ["kind" => "money", "min" => int, "max" => int, "weight" => int]
 *   ["kind" => "xp",    "min" => int, "max" => int, "weight" => int]
 *   ["kind" => "item",  "item" => string, "min" => int, "max" => int, "weight" => int]
 *   ["kind" => "key",   "crate" => string, "count" => int, "weight" => int]
 * A roll returns one entry per reward slot, resolved to:
 *   ["kind" => "money"|"xp", "amount" => int]
 *   ["kind" => "item", "item" => string, "count" => int]
 *   ["kind" => "key", "crate" => string, "count" => int]
 */
final class CrateCatalog{

    /** Crate id => [name, key item name (null = the crate is itself consumable), rolls, rewards]. */
    public const CRATES = [
        // Space Chest tier: the wiki's base crate tier ("Space Chests" predate CCs).
        "space" => [
            "name" => "Space Crate",
            "key_name" => "Space Key",
            "rolls" => 2,
            "rewards" => [
                ["kind" => "money", "min" => 500, "max" => 5000, "weight" => 40],
                ["kind" => "xp", "min" => 100, "max" => 500, "weight" => 25],
                ["kind" => "item", "item" => "book_voucher_elite", "min" => 1, "max" => 2, "weight" => 15],
                ["kind" => "item", "item" => "white_scroll", "min" => 1, "max" => 2, "weight" => 10],
                ["kind" => "item", "item" => "soul_gem", "min" => 1, "max" => 1, "weight" => 10],
            ],
        ],
        // Cosmic Crate (CC): the wiki's top tier, "OP loot".
        "cosmic" => [
            "name" => "Cosmic Crate",
            "key_name" => "Cosmic Key",
            "rolls" => 3,
            "rewards" => [
                ["kind" => "money", "min" => 50000, "max" => 500000, "weight" => 30],
                ["kind" => "xp", "min" => 1000, "max" => 5000, "weight" => 20],
                ["kind" => "item", "item" => "phantom_chestplate", "min" => 1, "max" => 1, "weight" => 15],
                ["kind" => "item", "item" => "book_voucher_legendary", "min" => 1, "max" => 2, "weight" => 15],
                ["kind" => "item", "item" => "enchantment_orb", "min" => 1, "max" => 1, "weight" => 10],
                ["kind" => "item", "item" => "black_scroll", "min" => 1, "max" => 1, "weight" => 5],
                ["kind" => "key", "crate" => "cosmic", "count" => 1, "weight" => 5],
            ],
        ],
        // Weekly themed lootbox: wiki says one new theme per week, exclusive
        // items gone forever after the week. Theme name is a PLUGIN DEFAULT;
        // the theme rotates only when an admin changes it (no weekly timer
        // service exists yet).
        "lootbox" => [
            "name" => "Lootbox: Starfall",
            "key_name" => null,
            "rolls" => 3,
            "rewards" => [
                ["kind" => "money", "min" => 5000, "max" => 50000, "weight" => 30],
                ["kind" => "xp", "min" => 500, "max" => 2000, "weight" => 25],
                ["kind" => "item", "item" => "engineer_helmet", "min" => 1, "max" => 1, "weight" => 15],
                ["kind" => "item", "item" => "spawner_zombie", "min" => 1, "max" => 1, "weight" => 10],
                ["kind" => "item", "item" => "lootbox", "min" => 1, "max" => 1, "weight" => 10],
                ["kind" => "key", "crate" => "space", "count" => 1, "weight" => 10],
            ],
        ],
    ];

    public static function exists(string $crateId) : bool{
        return isset(self::CRATES[strtolower(trim($crateId))]);
    }

    /** @return string[] */
    public static function ids() : array{
        return array_keys(self::CRATES);
    }

    public static function name(string $crateId) : string{
        return (string)(self::CRATES[strtolower(trim($crateId))]["name"] ?? $crateId);
    }

    public static function keyName(string $crateId) : ?string{
        $name = self::CRATES[strtolower(trim($crateId))]["key_name"] ?? null;
        return is_string($name) ? $name : null;
    }

    public static function rolls(string $crateId) : int{
        return (int)(self::CRATES[strtolower(trim($crateId))]["rolls"] ?? 0);
    }

    /**
     * Weighted roll of one crate's reward slots.
     *
     * @param callable(int $max): int $rng returns an int in [0, $max); defaults to random_int.
     * @param int $luckyLevel the opener's Lucky level (0 = none). Rare
     *   rewards (weight <= 15) get +10% weight per Lucky level
     *   (LuckyRules); with 0 the roll is byte-identical to the old path.
     * @return array<int, array<string, mixed>> resolved reward descriptors.
     */
    public static function roll(string $crateId, ?callable $rng = null, int $luckyLevel = 0) : array{
        $crate = self::CRATES[strtolower(trim($crateId))] ?? null;
        if($crate === null){
            return [];
        }
        $rng ??= static fn(int $max) : int => random_int(0, $max - 1);
        $rewards = $crate["rewards"];
        $totalWeight = 0;
        $weights = [];
        foreach($rewards as $i => $reward){
            // Lucky scales rare weights x100 so the weighted pick stays
            // integer-based (the $rng contract is ints in [0, $max)).
            $weight = (int)$reward["weight"];
            if($luckyLevel > 0){
                $weight = (int)round($weight * \Network\Core\Enchantments\LuckyRules::weightMultiplier($weight, $luckyLevel) * 100);
            }
            $weights[$i] = $weight;
            $totalWeight += $weight;
        }
        if($totalWeight <= 0){
            return [];
        }
        $out = [];
        for($i = 0; $i < (int)$crate["rolls"]; ++$i){
            $pick = $rng($totalWeight);
            $cursor = 0;
            foreach($rewards as $j => $reward){
                $cursor += $weights[$j];
                if($pick < $cursor){
                    $out[] = self::resolve($reward, $rng);
                    break;
                }
            }
        }
        return $out;
    }

    /** @param array<string, mixed> $reward @return array<string, mixed> */
    private static function resolve(array $reward, callable $rng) : array{
        $kind = (string)($reward["kind"] ?? "");
        if($kind === "key"){
            return ["kind" => "key", "crate" => (string)($reward["crate"] ?? "space"), "count" => (int)($reward["count"] ?? 1)];
        }
        $min = (int)($reward["min"] ?? 0);
        $max = (int)($reward["max"] ?? $min);
        $amount = $max > $min ? $min + $rng($max - $min + 1) : $min;
        if($kind === "item"){
            return ["kind" => "item", "item" => (string)($reward["item"] ?? ""), "count" => $amount];
        }
        return ["kind" => $kind, "amount" => $amount];
    }

    /** Human-readable preview lines for /crate preview. @return string[] */
    public static function preview(string $crateId) : array{
        $crate = self::CRATES[strtolower(trim($crateId))] ?? null;
        if($crate === null){
            return [];
        }
        $totalWeight = 0;
        foreach($crate["rewards"] as $reward){
            $totalWeight += (int)$reward["weight"];
        }
        $lines = [];
        foreach($crate["rewards"] as $reward){
            $chance = $totalWeight > 0 ? round((int)$reward["weight"] / $totalWeight * 100, 1) : 0;
            $kind = (string)($reward["kind"] ?? "");
            $label = match($kind){
                "money" => "$" . number_format((int)$reward["min"]) . "–$" . number_format((int)$reward["max"]),
                "xp" => (int)$reward["min"] . "–" . (int)$reward["max"] . " XP",
                "item" => (string)($reward["item"] ?? "?") . " x" . (int)$reward["min"] . "–" . (int)$reward["max"],
                "key" => "+" . (int)($reward["count"] ?? 1) . " " . self::name((string)($reward["crate"] ?? "")) . " Key",
                default => $kind,
            };
            $lines[] = "§7- §f" . $label . " §8(" . $chance . "% per roll, " . (int)$crate["rolls"] . " rolls)";
        }
        return $lines;
    }
}
