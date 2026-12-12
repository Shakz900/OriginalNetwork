<?php
declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Enchantments\EnchantmentKnowledge;
use Network\Core\Factions\AiLifecycleService;
use Network\Core\Factions\CosmicProgressionService;
use Network\Core\Gear\CosmicItemFactory;
use Network\Core\Main;
use Network\Core\Storage\JsonFileStore;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;
use pocketmine\player\Player;

/**
 * One-time owner grant (Shaakir 2026-12-12 11:38 GMT): on the next
 * join of the configured owner (standing-factions.owner-name, NOT
 * hardcoded), give a fully maxed G-Set of EVERY cosmic specialty set
 * (11 sets x 4 pieces, screenshot max spec 14-16 slots, heroic purple
 * on orange bases, crystals/masks/mods as applicable) plus max
 * sword/axe and the god bow (his screenshot spec). Placed in PVs
 * first (within the player's vault limit), overflow to inventory.
 * Idempotent: a persisted record (owner-grant.json) tracks every
 * item key placed, so rejoin/restart never duplicates; if PVs +
 * inventory are full the remainder stays pending and completes on a
 * later join. Every piece is registered in the equipment registry
 * with owner-grant provenance.
 */
final class OwnerGrantService{

    private string $path;
    /** @var array<string,array{placed:array<string,string>,complete:bool,at:int}> */
    private array $state = [];

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "owner-grant.json";
        $raw = JsonFileStore::readJson($this->path);
        if(is_array($raw) && is_array($raw["grants"] ?? null)){
            $this->state = $raw["grants"];
        }
    }

    private function save() : void{
        JsonFileStore::write($this->path, (string)json_encode(
            ["version" => 1, "grants" => $this->state], JSON_PRETTY_PRINT));
    }

    public function ownerName() : string{
        return trim((string)$this->plugin->getConfig()->getNested(
            AiLifecycleService::OWNER_CONFIG_KEY, "Void2Steps"));
    }

    /**
     * The full grant manifest: key => [set, slot, weapon_kind].
     * Pure, so tests can verify contents without a player.
     *
     * @return array<string,array{set:?string,slot:string,weapon_kind:?string}>
     */
    public static function manifest() : array{
        $out = [];
        foreach(CosmicProgressionService::sets() as $setId => $setName){
            foreach(["helmet", "chestplate", "leggings", "boots"] as $slot){
                $out[$setId . "_" . $slot] = ["set" => $setId, "slot" => $slot,
                    "weapon_kind" => null];
            }
        }
        foreach(["sword", "axe", "bow"] as $kind){
            $out["weapon_" . $kind] = ["set" => null, "slot" => "weapon",
                "weapon_kind" => $kind];
        }
        return $out;
    }

    /** Final enchants on a grant piece (heroic replaces orange base). */
    public static function enchantsFor(array $entry) : array{
        if($entry["slot"] === "weapon" && $entry["weapon_kind"] === "bow"){
            $out = [];
            foreach(CosmicEnchantItemCodec::GOD_BOW_TARGET as $want){
                if((string)$want["id"] === "sniper"){ continue; } // Lethal Sniper replaces it
                $out[(string)$want["id"]] = (int)$want["level"];
            }
            return $out;
        }
        $kind = $entry["slot"] === "weapon" ? (string)$entry["weapon_kind"] : $entry["slot"];
        return EnchantmentKnowledge::finalEnchants($kind);
    }

    /** Build one maxed grant item with slots/crystals/masks/mods. */
    public static function buildItem(array $entry) : ?Item{
        $enchants = self::enchantsFor($entry);
        $item = CosmicItemFactory::pieceItem($entry["set"], $entry["slot"],
            $entry["weapon_kind"], $enchants);
        if($item === null){ return null; }
        $slot = $entry["slot"];
        // Vanilla layer (screenshot: Prot V, Proj Prot IV, Depth
        // Strider III boots; god bow Flame/Power/Punch/Infinity).
        $vanilla = match(true){
            $slot === "weapon" && $entry["weapon_kind"] === "bow" => [
                [VanillaEnchantments::FLAME(), 1], [VanillaEnchantments::UNBREAKING(), 3],
                [VanillaEnchantments::POWER(), 5], [VanillaEnchantments::PUNCH(), 2],
                [VanillaEnchantments::INFINITY(), 1]],
            $slot === "weapon" => [
                [VanillaEnchantments::SHARPNESS(), 5],
                [VanillaEnchantments::FIRE_ASPECT(), 2],
                [VanillaEnchantments::UNBREAKING(), 3]],
            $slot === "boots" => [
                [VanillaEnchantments::PROTECTION(), 5],
                [VanillaEnchantments::PROJECTILE_PROTECTION(), 4],
                [VanillaEnchantments::DEPTH_STRIDER(), 3],
                [VanillaEnchantments::UNBREAKING(), 3]],
            default => [
                [VanillaEnchantments::PROTECTION(), 5],
                [VanillaEnchantments::UNBREAKING(), 3]],
        };
        foreach($vanilla as [$enchant, $level]){
            $item->addEnchantment(new EnchantmentInstance($enchant, $level));
        }
        // Enchantment slots: 14-16 armour (Orb +5/+6/+7), 12 god bow.
        $capacity = $slot === "weapon"
            ? ($entry["weapon_kind"] === "bow" ? 12 : 12)
            : (int)(EnchantmentKnowledge::MAX_SPEC[$slot]["slots"] ?? 14);
        $item = CosmicEnchantItemCodec::applyCapacityOrb($item, $capacity);
        $item = CosmicEnchantItemCodec::applyHolyWhiteScroll($item);
        if($slot !== "weapon"){
            // Armor Set Crystal of its own set + Anti M-Kit triple on
            // helmet/boots (screenshot), masks on helmet, item mods.
            $item = CosmicEnchantItemCodec::applyArmorSetCrystal($item, $entry["set"], 100);
            if($slot === "helmet" || $slot === "boots"){
                $item = CosmicEnchantItemCodec::applyAntiMKitCrystal($item, "triple");
            }
            if($slot === "helmet"){
                $item = CosmicEnchantItemCodec::writeMasks($item,
                    ["thanos", "animal_control", "monopoly", "terminator"]);
                $item = CosmicEnchantItemCodec::writeItemMods($item, ["neon_emotions"]);
            }elseif($slot === "chestplate"){
                $item = CosmicEnchantItemCodec::writeSockets($item,
                    ["amulet" => 1, "backpack" => 1, "belt" => 0]);
                $item = CosmicEnchantItemCodec::writeItemMods($item,
                    ["amulet_of_angels", "cosmic_cape"]);
            }elseif($slot === "leggings"){
                $item = CosmicEnchantItemCodec::writeSockets($item,
                    ["amulet" => 0, "backpack" => 0, "belt" => 1]);
                $item = CosmicEnchantItemCodec::writeItemMods($item, ["cupids_heart"]);
            }elseif($slot === "boots"){
                $item = CosmicEnchantItemCodec::writeItemMods($item, ["big_timbs"]);
            }
        }
        return $item;
    }

    /**
     * Grant on join if this player is the configured owner and the
     * grant is incomplete. Returns items placed this join.
     */
    public function grantOnJoin(Player $player) : int{
        if(strcasecmp($player->getName(), $this->ownerName()) !== 0){ return 0; }
        if(!(bool)$this->plugin->getConfig()->getNested(
            "standing-factions.owner-grant", true)){ return 0; }
        $uuid = $player->getUniqueId()->toString();
        $record = $this->state[$uuid] ?? ["placed" => [], "complete" => false, "at" => 0];
        if($record["complete"]){ return 0; }
        $vaults = $this->plugin->getPlayerVaults();
        $limit = $vaults->vaultLimit($player);
        $placedNow = 0;
        foreach(self::manifest() as $key => $entry){
            if(isset($record["placed"][$key])){ continue; }
            $item = self::buildItem($entry);
            if($item === null){ continue; }
            $where = null;
            for($v = 1; $v <= $limit && $where === null; $v++){
                $free = PlayerVaultService::firstFreeSlot($vaults->contents($uuid, $v));
                if($free !== null && $vaults->setItem($uuid, $v, $free, $item)){
                    $where = "pv" . $v;
                }
            }
            if($where === null){
                $leftovers = $player->getInventory()->addItem($item);
                if($leftovers === []){ $where = "inventory"; }
            }
            if($where === null){ continue; } // stays pending, next join
            $record["placed"][$key] = $where;
            $placedNow++;
            $lifecycle = $this->plugin->getAiLifecycle();
            if($lifecycle !== null){
                $piece = $lifecycle->registerAcquiredPiece(
                    AiLifecycleService::factionId(AiLifecycleService::PLAYER_FACTION),
                    ["set" => $entry["set"], "slot" => $entry["slot"],
                     "weapon_kind" => $entry["weapon_kind"]],
                    "owner_grant", $player->getName(), time(),
                    ["source" => "owner_grant", "placed" => $where,
                     "manifest_key" => $key],
                    self::enchantsFor($entry));
                $lifecycle->transitionPiece((string)$piece["id"], "stored",
                    $uuid, time(), "owner_grant_to_" . $where);
            }
            $this->state[$uuid] = $record;
            $this->save(); // per item: crash-safe idempotence
        }
        $record["complete"] = count($record["placed"]) >= count(self::manifest());
        if($record["complete"] && $record["at"] === 0){ $record["at"] = time(); }
        $this->state[$uuid] = $record;
        $this->save();
        if($placedNow > 0){
            $player->sendMessage("§6§lOWNER GRANT §r§a" . $placedNow
                . " fully maxed pieces placed in your PVs/inventory ("
                . count($record["placed"]) . "/" . count(self::manifest())
                . "). Every cosmic set, maxed, plus sword/axe/god bow.");
        }
        return $placedNow;
    }
}
