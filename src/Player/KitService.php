<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\Database;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;

/**
 * G-Kits / V-Kits / M-Kits / C-Kits + rank kits.
 *
 * Wiki facts (wiki.cosmicpe.me/wiki/Kits, read 2026-12-11):
 * - A kit is a bundle of items a player unlocks and redeems periodically.
 *   Every kit has a minimum cooldown of 24 hours, higher for higher-valued
 *   kits. There are 4 kit types: G-Kits, Evolution Kits (V-Kits), Mastery
 *   Kits (M-Kits), Custom Kits (C-Kits). A kit is obtained by first
 *   obtaining its Gem (from Events, Bosses, Fallen Heroes, Lootboxes).
 * - G-Kits come equipped with various enchantments, have 3 tiers (higher
 *   tier = higher chance of higher-level enchantments), and there are 27
 *   of them. G-Kit Fallen Heroes have a 50% chance to drop the gear or the
 *   gem. An Omni Gem (/gkit) or another G-Kit gem levels a G-Kit up.
 * - V-Kits (/vkits) progressively improve through usage, have 10 levels,
 *   and the chance to level up on redeem is [1 - (level / 10)] * 100%.
 *   An Omni Gem (/vkit) levels a V-Kit up; only 1 Omni Gem per 24 hours.
 *   There are 8 V-Kits: Phoenix, Troll, Alchemist, Ogre, Slayer, Judgement,
 *   Lucky, Mimic.
 * - M-Kits (/mkits) feature mastery enchants; an M-Kit gem requires certain
 *   G-Kits unlocked and levelled to tier 3, and on redeeming it access to
 *   the required G-Kits is lost. M-Kit gear looks heroic, is stronger than
 *   diamond but ~50% weaker than heroic armor. ALL M-Kits have a 1 week
 *   cooldown. M-Kit gear is incompatible with Black Scrolls and Holy
 *   White Scrolls. M-Kits: Ghost, Necromancer, Death Knight.
 * - C-Kits (/ckits) are upgraded/customised: Warlord (5 upgrade slots,
 *   4-day cooldown) and Mutant (10 upgrade slots, 4-day cooldown, Mutant
 *   Armor Set exclusive to it, upgradeable at most 1x per 24 hours).
 *   C-Kits unlock with a Custom Kit Unlock; upgrades use Custom Kit
 *   Upgrades and can be wiped (not refunded) with a Custom Kit Wipe.
 * - Rank kits come with each rank (wiki Player_ranks: "Access to Tier #N
 *   /kit", Heroic /kit, Interstellar /kit).
 *
 * PLUGIN DEFAULTS (flagged): this plugin has no Fallen Heroes, Lootboxes,
 * Omni Gems or gem items yet, so gems are bought with Quest Tokens in the
 * Quest Master shop (/quest shop) instead of dropping from bosses. The
 * 6 G-Kits below are a starter set — only Loki is a wiki-attested name
 * (Fallen Hero: Loki); the other five names, all kit gear contents,
 * G-Kit tier cooldowns above the 24h minimum, the "2 tier-3 G-Kits" M-Kit
 * requirement count, and C-Kit upgrade pricing are plugin defaults.
 * The full 27-kit G-Kit roster and Fallen Hero gem drops are future work.
 */
final class KitService{

    public const TYPE_G = "g";
    public const TYPE_V = "v";
    public const TYPE_M = "m";
    public const TYPE_C = "c";
    public const TYPE_RANK = "rank";

    /** Minimum cooldown for every kit type (wiki: 24h minimum). */
    public const MIN_COOLDOWN_SECONDS = 86400;

    /** G-Kit cooldown per tier (PLUGIN DEFAULT — wiki only sets the 24h minimum). */
    public const G_COOLDOWNS = [1 => 86400, 2 => 172800, 3 => 259200];

    public const V_COOLDOWN_SECONDS = 86400; // wiki minimum
    public const M_COOLDOWN_SECONDS = 604800; // wiki: ALL M-Kits have a 1 week cooldown
    public const C_COOLDOWN_SECONDS = 345600; // wiki: Warlord and Mutant both 4 days
    public const RANK_COOLDOWN_SECONDS = 86400; // PLUGIN DEFAULT

    /** Tier-3 G-Kits consumed when an M-Kit gem is redeemed (PLUGIN DEFAULT count; wiki: "certain G-Kits"). */
    public const M_KIT_REQUIRED_TIER3_GKITS = 2;

    /** Quest Tokens per C-Kit upgrade slot (PLUGIN DEFAULT). */
    public const C_KIT_UPGRADE_TOKEN_COST = 2;

    /** G-Kit ids. Only "loki" is a wiki-attested name; the rest are PLUGIN DEFAULTS. */
    public const G_KITS = ["loki", "aegis", "blaze", "frost", "reaper", "titan"];

    /** V-Kit ids (wiki: the 8 V-Kits). */
    public const V_KITS = ["phoenix", "troll", "alchemist", "ogre", "slayer", "judgement", "lucky", "mimic"];

    /** M-Kit ids (wiki). */
    public const M_KITS = ["ghost", "necromancer", "death_knight"];

    /** C-Kit ids => total upgrade slots (wiki: Warlord 5, Mutant 10). */
    public const C_KITS = ["warlord" => 5, "mutant" => 10];

    public const MAX_G_TIER = 3; // wiki: all G-Kits have 3 tiers
    public const MAX_V_LEVEL = 10; // wiki: all V-Kits have 10 levels

    public function __construct(private Database $database){}

    public static function kitId(string $type, string $name) : string{
        return $type . ":" . strtolower($name);
    }

    /** @return list<string> kit ids of a type (e.g. "g:loki"). */
    public static function kitIds(string $type) : array{
        $names = match($type){
            self::TYPE_G => self::G_KITS,
            self::TYPE_V => self::V_KITS,
            self::TYPE_M => self::M_KITS,
            self::TYPE_C => array_keys(self::C_KITS),
            default => [],
        };
        return array_map(static fn(string $name) : string => self::kitId($type, $name), $names);
    }

    /** Cooldown in seconds for a kit at a given tier/level. */
    public static function cooldownSeconds(string $type, int $tierOrLevel = 1) : int{
        return match($type){
            self::TYPE_G => self::G_COOLDOWNS[min(self::MAX_G_TIER, max(1, $tierOrLevel))] ?? self::MIN_COOLDOWN_SECONDS,
            self::TYPE_V => self::V_COOLDOWN_SECONDS,
            self::TYPE_M => self::M_COOLDOWN_SECONDS,
            self::TYPE_C => self::C_COOLDOWN_SECONDS,
            self::TYPE_RANK => self::RANK_COOLDOWN_SECONDS,
            default => self::MIN_COOLDOWN_SECONDS,
        };
    }

    /**
     * V-Kit level-up chance on redeem (wiki formula): [1 - (level / 10)] * 100%.
     * Returns a 0.0-1.0 probability.
     */
    public static function vKitLevelUpChance(int $level) : float{
        if($level >= self::MAX_V_LEVEL){
            return 0.0;
        }
        return max(0.0, 1.0 - (max(1, $level) / self::MAX_V_LEVEL));
    }

    /** Roll a V-Kit level-up. $roll is a 0.0-1.0 random float (injectable for tests). */
    public static function vKitLevelsUp(int $level, float $roll) : bool{
        return $roll < self::vKitLevelUpChance($level);
    }

    /** Remaining cooldown in seconds, 0 when ready. Pure. */
    public static function cooldownRemaining(int $lastClaimedAt, int $cooldownSeconds, int $now) : int{
        return max(0, $cooldownSeconds - ($now - $lastClaimedAt));
    }

    /** @return array<string, mixed>|null unlock row, or null when locked. */
    public function getUnlock(string $uuid, string $kitId) : ?array{
        return $this->database->getKitUnlock($uuid, $kitId);
    }

    public function isUnlocked(string $uuid, string $kitId) : bool{
        return $this->getUnlock($uuid, $kitId) !== null;
    }

    /** @return array<string, array<string, mixed>> kit id => unlock row. */
    public function getUnlocks(string $uuid) : array{
        $rows = [];
        foreach($this->database->getKitUnlocks($uuid) as $row){
            $rows[$row["kit_id"]] = $row;
        }
        return $rows;
    }

    public function unlock(string $uuid, string $kitId) : void{
        $this->database->setKitUnlock($uuid, $kitId, 1, time(), 0, 0);
    }

    /** @return list<string> ids of unlocked G-Kits at tier 3. */
    public function tier3GKits(string $uuid) : array{
        $found = [];
        foreach($this->getUnlocks($uuid) as $kitId => $row){
            if(str_starts_with($kitId, "g:") && (int)$row["level"] >= self::MAX_G_TIER){
                $found[] = $kitId;
            }
        }
        return $found;
    }

    /** Consume (remove) G-Kit unlocks — wiki: access to required G-Kits is lost on M-Kit redeem. */
    public function consumeGKits(string $uuid, array $kitIds) : void{
        foreach($kitIds as $kitId){
            $this->database->deleteKitUnlock($uuid, $kitId);
        }
    }

    public function setLevel(string $uuid, string $kitId, int $level) : void{
        $row = $this->getUnlock($uuid, $kitId);
        if($row === null){
            return;
        }
        $this->database->setKitUnlock($uuid, $kitId, $level, (int)$row["unlocked_at"], (int)$row["last_claimed_at"], (int)$row["upgrades"]);
    }

    public function setLastClaimed(string $uuid, string $kitId, int $at) : void{
        $row = $this->getUnlock($uuid, $kitId);
        if($row === null){
            return;
        }
        $this->database->setKitUnlock($uuid, $kitId, (int)$row["level"], (int)$row["unlocked_at"], $at, (int)$row["upgrades"]);
    }

    public function addUpgrades(string $uuid, string $kitId, int $amount) : void{
        $row = $this->getUnlock($uuid, $kitId);
        if($row === null){
            return;
        }
        $this->database->setKitUnlock($uuid, $kitId, (int)$row["level"], (int)$row["unlocked_at"], (int)$row["last_claimed_at"], (int)$row["upgrades"] + $amount);
    }

    /**
     * Kit contents as descriptors — PLUGIN DEFAULT gear (the wiki does not
     * publish per-kit item lists). [item key, count, [enchant => level]].
     * Enchant levels scale with G-Kit tier / V-Kit level / C-Kit upgrades.
     *
     * @return list<array{0:string, 1:int, 2:array<string, int>}>
     */
    public static function contents(string $type, string $name, int $tierOrLevel = 1, int $upgrades = 0) : array{
        $power = match($type){
            self::TYPE_G => min(self::MAX_G_TIER, max(1, $tierOrLevel)),
            self::TYPE_V => (int)ceil(max(1, $tierOrLevel) / 2), // V-Kit level 1-10 -> power 1-5
            self::TYPE_M => 4, // wiki: M-Kit gear is heroic-grade, stronger than diamond
            self::TYPE_C => 2 + $upgrades, // C-Kit upgrades raise gear power
            self::TYPE_RANK => min(5, max(1, $tierOrLevel)),
            default => 1,
        };
        $food = $type === self::TYPE_M ? 32 : 16;
        return [
            ["diamond_helmet", 1, ["protection" => $power]],
            ["diamond_chestplate", 1, ["protection" => $power]],
            ["diamond_leggings", 1, ["protection" => $power]],
            ["diamond_boots", 1, ["protection" => $power, "feather_falling" => $power]],
            ["diamond_sword", 1, ["sharpness" => $power]],
            ["bow", 1, ["power" => $power]],
            ["cooked_beef", $food, []],
            ["golden_apple", 8, []],
        ];
    }

    /** Build real items from contents() descriptors. */
    public static function buildItems(array $contents) : array{
        $items = [];
        foreach($contents as [$key, $count, $enchants]){
            $item = match($key){
                "diamond_helmet" => VanillaItems::DIAMOND_HELMET(),
                "diamond_chestplate" => VanillaItems::DIAMOND_CHESTPLATE(),
                "diamond_leggings" => VanillaItems::DIAMOND_LEGGINGS(),
                "diamond_boots" => VanillaItems::DIAMOND_BOOTS(),
                "diamond_sword" => VanillaItems::DIAMOND_SWORD(),
                "bow" => VanillaItems::BOW(),
                "cooked_beef" => VanillaItems::STEAK(),
                "golden_apple" => VanillaItems::GOLDEN_APPLE(),
                "experience_bottle" => VanillaItems::EXPERIENCE_BOTTLE(),
                "tnt" => VanillaBlocks::TNT()->asItem(),
                default => null,
            };
            if($item === null){
                continue;
            }
            $item->setCount(max(1, $count));
            foreach($enchants as $enchant => $level){
                $vanilla = match($enchant){
                    "protection" => VanillaEnchantments::PROTECTION(),
                    "sharpness" => VanillaEnchantments::SHARPNESS(),
                    "power" => VanillaEnchantments::POWER(),
                    "feather_falling" => VanillaEnchantments::FEATHER_FALLING(),
                    default => null,
                };
                if($vanilla !== null){
                    $item->addEnchantment(new EnchantmentInstance($vanilla, max(1, $level)));
                }
            }
            $items[] = $item;
        }
        return $items;
    }

    public static function displayName(string $kitId) : string{
        [$type, $name] = explode(":", $kitId, 2) + ["", ""];
        $label = match($type){
            self::TYPE_G => "G-Kit",
            self::TYPE_V => "V-Kit",
            self::TYPE_M => "M-Kit",
            self::TYPE_C => "C-Kit",
            self::TYPE_RANK => "Rank Kit",
            default => "Kit",
        };
        return $label . " " . ucwords(str_replace("_", " ", $name));
    }
}
