<?php
declare(strict_types=1);

namespace Network\Core\World;

/**
 * Cosmic World Milestones — time-gated unlocks based on map age.
 *
 * Wiki facts (wiki.cosmicpe.me/wiki/Milestones, fetched 2026-12-11):
 * Milestones is a time-based progression system: features unlock as the world
 * ages. The full wiki table is reproduced in MILESTONES below (unlock day +
 * description are wiki; nothing here is invented except where noted).
 *
 * Map age: this plugin never tracked it before (see the 2026-12-11 audit).
 * The map start is the first time this service runs: it is written once to
 * milestones.json in the plugin data folder and never moves afterwards, so a
 * restart does not reset the clock. An operator who needs to re-time a map
 * (e.g. a fresh season) deletes milestones.json and restarts.
 *
 * This class is pure PHP (no PocketMine types) so tests/run.php can exercise
 * the unlock maths without a Bedrock server.
 */
final class MilestoneService{
    public const DAY_SECONDS = 86400;

    /**
     * Wiki milestone table. Fields: id, name, category, unlock day, description.
     * The wiki's "$x$ hours" for the Heroic Envoy Boss is its literal text —
     * the interval is a PLUGIN DEFAULT (4 hours, matching the wiki Bosses page
     * "once every 4 HOURS") implemented in LmsService.
     */
    public const MILESTONES = [
        ["id" => "bah_1x", "name" => "/bah (1x Listings)", "category" => "Black Market Auction House", "days" => 7, "description" => "/bah will list 1 item every 30 minutes."],
        ["id" => "bah_2x", "name" => "/bah (2x Listings)", "category" => "Black Market Auction House", "days" => 14, "description" => "Doubles listing capacity in /bah."],
        ["id" => "bah_3x", "name" => "/bah (3x Listings)", "category" => "Black Market Auction House", "days" => 21, "description" => "Triples listing capacity in /bah."],
        ["id" => "enchant_limit_7", "name" => "7 Enchant Limit", "category" => "Enchantment Slots", "days" => 0, "description" => "Base enchant limit for gear."],
        ["id" => "enchant_limit_8", "name" => "8 Enchant Limit", "category" => "Enchantment Slots", "days" => 1, "description" => "Can use up to 8 enchants."],
        ["id" => "enchant_limit_9", "name" => "9 Enchant Limit", "category" => "Enchantment Slots", "days" => 2, "description" => "Can use up to 9 enchants."],
        ["id" => "enchant_limit_10", "name" => "10 Enchant Limit", "category" => "Enchantment Slots", "days" => 3, "description" => "Can use up to 10 enchants."],
        ["id" => "enchant_limit_11", "name" => "11 Enchant Limit", "category" => "Enchantment Slots", "days" => 4, "description" => "Can use up to 11 enchants."],
        ["id" => "enchant_limit_12", "name" => "12 Enchant Limit", "category" => "Enchantment Slots", "days" => 5, "description" => "Can use up to 12 enchants."],
        ["id" => "enchant_limit_13", "name" => "13 Enchant Limit", "category" => "Enchantment Slots", "days" => 6, "description" => "Can use up to 13 enchants."],
        ["id" => "enchant_limit_15", "name" => "15 Enchant Limit", "category" => "Enchantment Slots", "days" => 7, "description" => "Can use up to 15 enchants."],
        ["id" => "enchant_limit_none", "name" => "No Enchant Limit", "category" => "Enchantment Slots", "days" => 8, "description" => "Removes enchant limits altogether."],
        ["id" => "double_masks", "name" => "Double Masks", "category" => "Masks", "days" => 3, "description" => "Enables useage of double masks."],
        ["id" => "triple_masks", "name" => "Triple Masks", "category" => "Masks", "days" => 5, "description" => "Enables useage of triple masks."],
        ["id" => "quad_masks", "name" => "Quad Masks", "category" => "Masks", "days" => 7, "description" => "Enables useage of quad masks."],
        ["id" => "penta_masks", "name" => "Penta Masks", "category" => "Masks", "days" => 10, "description" => "Enables useage of penta masks."],
        ["id" => "single_armor_sockets", "name" => "Single Armor Sockets", "category" => "Sockets & Titan Attributes", "days" => 5, "description" => "Allows use of Amulets, Backpacks and Belts."],
        ["id" => "double_armor_sockets", "name" => "Double Armor Sockets", "category" => "Sockets & Titan Attributes", "days" => 10, "description" => "Allows use of double Amulets, Backpacks and Belts."],
        ["id" => "titan_attributes", "name" => "Titan Attributes", "category" => "Sockets & Titan Attributes", "days" => 7, "description" => "Enables Titan Attributes."],
        ["id" => "gkits", "name" => "/gkits", "category" => "Kits", "days" => 0, "description" => "/gkits are accessible from SOTW."],
        ["id" => "vkits", "name" => "/vkits", "category" => "Kits", "days" => 3, "description" => "/vkit becomes available."],
        ["id" => "mkits", "name" => "/mkits", "category" => "Kits", "days" => 7, "description" => "/mkit becomes available."],
        ["id" => "ckits", "name" => "/ckits", "category" => "Kits", "days" => 10, "description" => "/ckit becomes available."],
        ["id" => "coinflip", "name" => "/coinflip", "category" => "Other Unlocks", "days" => 5, "description" => "Enables `/cf`."],
        ["id" => "disguises", "name" => "/disguises", "category" => "Other Unlocks", "days" => 1, "description" => "Unlocks `/disguise`."],
        ["id" => "warp_end", "name" => "/warp End", "category" => "Other Unlocks", "days" => 3, "description" => "Access to the End dimension."],
        ["id" => "heroic_armor", "name" => "Heroic Armor", "category" => "Other Unlocks", "days" => 5, "description" => "Heroic Armor is enabled."],
        ["id" => "heroic_envoy_boss", "name" => "Heroic Envoy Boss", "category" => "Other Unlocks", "days" => 12, "description" => "Heroic Envoy Boss will spawn at LMS every 4 hours."],
        ["id" => "heroic_envoys", "name" => "Heroic Envoys", "category" => "Other Unlocks", "days" => 21, "description" => "Enables heroic envoys."],
        ["id" => "heroic_pets", "name" => "Heroic Pets", "category" => "Other Unlocks", "days" => 7, "description" => "Heroic pets become usable."],
        ["id" => "holy_water", "name" => "Holy Water", "category" => "Other Unlocks", "days" => 7, "description" => "Holy Water becomes available."],
        ["id" => "holy_white_scroll", "name" => "Holy White Scroll", "category" => "Other Unlocks", "days" => 7, "description" => "Holy White Scrolls enabled."],
        ["id" => "stellar_well", "name" => "Stellar /well", "category" => "Other Unlocks", "days" => 7, "description" => "Access to the Stellar `/well`."],
    ];

    private int $mapStartedAt;

    /**
     * @param string $dataPath path of milestones.json in the plugin data folder.
     * @param int|null $now    clock override (tests only); defaults to time().
     */
    public function __construct(private string $dataPath, ?int $now = null){
        $now ??= time();
        $stored = null;
        if(is_file($this->dataPath)){
            $decoded = json_decode((string) file_get_contents($this->dataPath), true);
            if(is_array($decoded) && isset($decoded["map_started_at"]) && is_int($decoded["map_started_at"]) && $decoded["map_started_at"] > 0){
                $stored = $decoded["map_started_at"];
            }
        }
        if($stored === null){
            // First run: the map starts now. This is the one write that fixes
            // the clock; later restarts read the stored value back.
            $stored = $now;
            $this->save($stored);
        }
        $this->mapStartedAt = $stored;
    }

    private function save(int $mapStartedAt) : void{
        @file_put_contents($this->dataPath, json_encode(["map_started_at" => $mapStartedAt], JSON_PRETTY_PRINT) . "\n", LOCK_EX);
    }

    /** Unix timestamp the map started (first run of this service). */
    public function getMapStartedAt() : int{ return $this->mapStartedAt; }

    /** Map age in whole seconds (never negative, even if the clock moves). */
    public function getMapAgeSeconds(?int $now = null) : int{
        return max(0, ($now ?? time()) - $this->mapStartedAt);
    }

    /** Map age in whole days (floor), the unit the wiki unlock table uses. */
    public function getMapAgeDays(?int $now = null) : int{
        return (int) floor($this->getMapAgeSeconds($now) / self::DAY_SECONDS);
    }

    /** Wiki definition for a milestone id, or null for an unknown id. */
    public static function definition(string $id) : ?array{
        foreach(self::MILESTONES as $entry){
            if($entry["id"] === $id){ return $entry; }
        }
        return null;
    }

    /** True when the map is at least as old as the milestone's unlock day. */
    public function isUnlocked(string $id, ?int $now = null) : bool{
        $entry = self::definition($id);
        if($entry === null){ return false; }
        return $this->getMapAgeDays($now) >= (int) $entry["days"];
    }

    /** Seconds until a milestone unlocks (0 when already unlocked or unknown id). */
    public function secondsUntil(string $id, ?int $now = null) : int{
        $entry = self::definition($id);
        if($entry === null){ return 0; }
        $unlockAt = $this->mapStartedAt + ((int) $entry["days"]) * self::DAY_SECONDS;
        return max(0, $unlockAt - ($now ?? time()));
    }

    /** Ids of every milestone unlocked at $now. */
    public function getUnlockedIds(?int $now = null) : array{
        $ids = [];
        foreach(self::MILESTONES as $entry){
            if($this->isUnlocked((string) $entry["id"], $now)){ $ids[] = (string) $entry["id"]; }
        }
        return $ids;
    }

    /**
     * Full status table for /milestone: every wiki milestone in table order,
     * each with unlocked flag and seconds remaining (0 when unlocked).
     *
     * @return array<int, array{id: string, name: string, category: string, days: int, description: string, unlocked: bool, seconds_remaining: int}>
     */
    public function getStatus(?int $now = null) : array{
        $rows = [];
        foreach(self::MILESTONES as $entry){
            $id = (string) $entry["id"];
            $rows[] = [
                "id" => $id,
                "name" => (string) $entry["name"],
                "category" => (string) $entry["category"],
                "days" => (int) $entry["days"],
                "description" => (string) $entry["description"],
                "unlocked" => $this->isUnlocked($id, $now),
                "seconds_remaining" => $this->secondsUntil($id, $now),
            ];
        }
        return $rows;
    }

    /**
     * Current enchant limit from the wiki Enchantment Slots milestones:
     * 7 base, +1 per day to 13 at day 6, 15 at day 7, unlimited from day 8.
     * PHP_INT_MAX means "no limit". Systems without an enchant-limit feature
     * yet (none in this plugin) can still read this as the canonical value.
     */
    public function getEnchantLimit(?int $now = null) : int{
        $days = $this->getMapAgeDays($now);
        if($days >= 8){ return PHP_INT_MAX; }
        if($days >= 7){ return 15; }
        return 7 + $days;
    }

    /**
     * Masks per helmet from the wiki Masks milestones: 1 base, 2 from day 3
     * (Double Masks), 3 from day 5 (Triple), 4 from day 7 (Quad), 5 from
     * day 10 (Penta). Wired into /mask apply (and the codec's absolute cap
     * of 5 stays as the ceiling).
     */
    public function getMaxMasks(?int $now = null) : int{
        $days = $this->getMapAgeDays($now);
        if($days >= 10){ return 5; }
        if($days >= 7){ return 4; }
        if($days >= 5){ return 3; }
        if($days >= 3){ return 2; }
        return 1;
    }

    /**
     * /bah (Black Market Auction House) listing-capacity multiplier from
     * the wiki milestones: 0 = /bah not open yet (day 7), 1x from day 7,
     * 2x from day 14, 3x from day 21. Wired into /bah itself (see
     * AuctionHouseService::isBahOpen / tickBlackMarket): batches do not
     * start and bids are refused before day 7. This is NOT the /ah
     * player-listing cap — /ah is a separate system with its own 8 cap.
     */
    public function getBahListingMultiplier(?int $now = null) : int{
        $days = $this->getMapAgeDays($now);
        if($days >= 21){ return 3; }
        if($days >= 14){ return 2; }
        if($days >= 7){ return 1; }
        return 0;
    }

    /** Kit-type milestone ids: G-Kits day 0, V-Kits day 3, M-Kits day 7, C-Kits day 10. */
    public const KIT_MILESTONES = ["g" => "gkits", "v" => "vkits", "m" => "mkits", "c" => "ckits"];

    /** True when a G/V/M/C kit type is unlocked by its milestone (unknown types are never unlocked). Wired into /kit. */
    public function isKitTypeUnlocked(string $type, ?int $now = null) : bool{
        $id = self::KIT_MILESTONES[strtolower(trim($type))] ?? null;
        if($id === null){ return false; }
        return $this->isUnlocked($id, $now);
    }

    /**
     * Player-facing "not yet unlocked" message for a milestone, e.g.
     * "V-Kits unlock in 2d 4h (Milestone: /vkits, day 3).". Unknown ids
     * return a generic message.
     */
    public function unlockMessage(string $id, ?int $now = null) : string{
        $entry = self::definition($id);
        if($entry === null){ return "That feature is not unlocked yet."; }
        return (string)$entry["name"] . " unlocks in " . self::formatRemaining($this->secondsUntil($id, $now)) . " (Milestone: " . $entry["name"] . ", day " . (int)$entry["days"] . ").";
    }

    /** Human "2d 4h 12m" form of a seconds-remaining value (0 => "now"). */
    public static function formatRemaining(int $seconds) : string{
        if($seconds <= 0){ return "now"; }
        $days = (int) floor($seconds / self::DAY_SECONDS);
        $hours = (int) floor(($seconds % self::DAY_SECONDS) / 3600);
        $minutes = (int) floor(($seconds % 3600) / 60);
        $parts = [];
        if($days > 0){ $parts[] = $days . "d"; }
        if($hours > 0){ $parts[] = $hours . "h"; }
        if($minutes > 0 || $parts === []){ $parts[] = $minutes . "m"; }
        return implode(" ", $parts);
    }
}
