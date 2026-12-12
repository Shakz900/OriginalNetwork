<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\Location;
use pocketmine\entity\object\PrimedTNT;
use pocketmine\event\entity\EntityPreExplodeEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\Position;

/**
 * Cannoning runtime: custom TNT, creeper eggs, obsidian durability, the TNT
 * cap, the cannon test range, and core-breach scoring. Wiki source:
 * wiki.cosmicpe.me/wiki/Cannoning and /wiki/Raiding.
 *
 * Notes / plugin defaults:
 * - PocketMine core has no vanilla Creeper entity, so a raid creeper egg is
 *   represented by a primed charge with the wiki creeper radius (4, or 6 when
 *   charged via /smite — see chargeCreeperEgg() and SmiteCommand). The
 *   charged blast breaks ordinary blocks in radius 6 and collects spawners
 *   (wiki: creeper eggs cannot break obsidian), while the uncharged blast
 *   does the same at radius 4.
 * - The wiki Cannon Planet is a separate creative-mode server with 40x40
 *   chunk plots. This plugin has one factions world and no separate planet,
 *   so Cannon Planet is represented by a cannon test range built in the
 *   factions world (obsidian / sand / water-protected test walls), reached
 *   with /cannon test. It is a practice range, not a separate server.
 * - Extra Gigantic/Lethal explosions are spawned as plain PrimedTNT so they
 *   detonate through the normal engine; only the primary charge is tracked.
 * - Underwater explosions deal no block damage here (durability is skipped);
 *   knockback is left to the vanilla explosion.
 * - TNT exploding inside sand bypasses water protection (wiki): durability is
 *   applied regardless of surrounding water, except for a fully underwater blast.
 */
final class CannoningService implements Listener{
    private ObsidianDurabilityTracker $tracker;
    private TntCapTracker $cap;
    /** @var array<int, array{type: string, repeats_left: int, owner: string}> tracked primed charges by entity id. */
    private array $tracked = [];
    /** @var array<string, int> defender faction id => breach cooldown expiry (unix). */
    private array $breachCooldowns = [];
    private ?Position $testRange = null;

    public function __construct(private Main $plugin){
        $this->tracker = new ObsidianDurabilityTracker();
        $this->cap = new TntCapTracker();
    }

    public function getCap() : TntCapTracker{ return $this->cap; }

    public function getTracker() : ObsidianDurabilityTracker{ return $this->tracker; }

    public function blockKey(string $world, int $x, int $y, int $z) : string{
        return $world . ":" . $x . ":" . $y . ":" . $z;
    }

    /** Query a specialty block's remaining DP (wiki: right-click with a potato). */
    public function queryDurability(string $world, int $x, int $y, int $z, int $maxDp) : int{
        $key = $this->blockKey($world, $x, $y, $z);
        $remaining = $this->tracker->remaining($key);
        return $remaining ?? $maxDp;
    }

    public function giveCustomTnt(Player $player, string $type, int $count = 1) : bool{
        if(!CustomTntRegistry::exists($type) || $count < 1){ return false; }
        $player->getInventory()->addItem(CosmicEnchantItemCodec::makeCustomTnt($type)->setCount($count));
        return true;
    }

    public function giveCreeperEgg(Player $player, int $count = 1) : bool{
        if($count < 1){ return false; }
        $player->getInventory()->addItem(CosmicEnchantItemCodec::makeRaidCreeperEgg()->setCount($count));
        return true;
    }

    /**
     * /smite (wiki Cannoning): charge the raid creeper egg held in hand,
     * raising its explosion radius from 4 to 6. One egg is charged per call;
     * a stack is split (one charged egg, the rest stay uncharged). Returns
     * false (with a message) when the held item is not an uncharged raid
     * creeper egg. Charging is free — the wiki gives no cost.
     */
    public function chargeCreeperEgg(Player $player) : bool{
        $hand = $player->getInventory()->getItemInHand();
        if(!CosmicEnchantItemCodec::isRaidCreeperEgg($hand)){
            $player->sendMessage("§cHold a Creeper Egg in your hand to charge it with /smite.");
            return false;
        }
        if(CosmicEnchantItemCodec::isChargedRaidCreeperEgg($hand)){
            $player->sendMessage("§eThat Creeper Egg is already charged (radius 6).");
            return false;
        }
        $charged = CosmicEnchantItemCodec::makeChargedRaidCreeperEgg();
        if($hand->getCount() > 1){
            $hand->setCount($hand->getCount() - 1);
            $player->getInventory()->setItemInHand($hand);
            $player->getInventory()->addItem($charged);
        }else{
            $player->getInventory()->setItemInHand($charged);
        }
        $player->sendMessage("§a§lSMITE! §r§aYour Creeper Egg is charged — explosion radius §f6§a (was 4).");
        return true;
    }

    /**
     * Right-click a block with a raid creeper egg to place it (wiki: the egg
     * is placeable even in enemy territory). The egg detonates shortly after
     * placement — PocketMine core has no Creeper entity to attack, so the
     * 5-second fuse stands in for "explodes when attacked".
     */
    public function onInteract(PlayerInteractEvent $event) : void{
        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){ return; }
        $player = $event->getPlayer();
        $item = $event->getItem();
        if(!CosmicEnchantItemCodec::isRaidCreeperEgg($item)){ return; }
        $charged = CosmicEnchantItemCodec::isChargedRaidCreeperEgg($item);
        $blockPos = $event->getBlock()->getPosition();
        $spawnPos = new Position($blockPos->x + 0.5, $blockPos->y + 1.0, $blockPos->z + 0.5, $blockPos->getWorld());
        $tnt = $this->spawnCreeperEgg($player, $spawnPos, $charged);
        if($tnt === null){ return; }
        $event->cancel();
        if($item->getCount() > 1){
            $item->setCount($item->getCount() - 1);
            $player->getInventory()->setItemInHand($item);
        }else{
            $player->getInventory()->setItemInHand(VanillaBlocks::AIR()->asItem());
        }
        $player->sendMessage("§2Creeper Egg §7placed" . ($charged ? " §a(charged, radius 6)" : " §7(radius 4)") . "§7 — it detonates in 5 seconds.");
    }

    /**
     * Prime a custom TNT charge at a position. Enforces the wiki 500 TNT cap
     * across custom charges spawned through this service.
     */
    /**
     * Raid Status (wiki: Raiding, chunk 2): TNT entering an enemy faction
     * claim starts (or refreshes) 15 minutes of Raid Status on that claim.
     * Triggering is idempotent — trigger() refreshes the same 15 minutes —
     * so it is safe to call on spawn and again at detonation.
     */
    private function triggerRaidStatus(string $ownerName, Position $pos, string $attackerFactionId = "") : void{
        $raid = $this->plugin->getRaidStatus();
        if($raid === null){ return; }
        $worldName = $pos->getWorld()->getFolderName();
        $chunkX = (int)floor($pos->x) >> 4;
        $chunkZ = (int)floor($pos->z) >> 4;
        $claim = $this->plugin->getFactionTerritory()->claimAt($worldName, $chunkX, $chunkZ);
        $victim = $claim["owner"] ?? null;
        if($victim === null){ return; }
        $owner = $this->plugin->getServer()->getPlayerExact($ownerName);
        $attackerFaction = $owner !== null ? $this->plugin->getDatabase()->getFactionForPlayer($owner->getUniqueId()->toString()) : null;
        $attackerId = $attackerFactionId !== "" ? $attackerFactionId : (string)($attackerFaction["faction_id"] ?? "");
        if($attackerId === "" || $attackerId === (string)$victim){ return; }
        $raid->trigger($worldName, $chunkX, $chunkZ, (string)$victim, $attackerId);
        $this->plugin->getLogger()->info("Raid Status triggered on " . $worldName . " (" . $chunkX . ", " . $chunkZ . "): " . $attackerId . " TNT into " . $victim . "'s claim.");
    }

    public function spawnCustomTnt(Player $owner, string $type, Position $pos) : ?PrimedTNT{
        if(!CustomTntRegistry::exists($type)){ return null; }
        if(!$this->cap->tryAcquire()){ $owner->sendMessage("§cTNT limit reached (§f500§c). Wait for charges to detonate."); return null; }
        $tnt = new PrimedTNT(new Location($pos->x, $pos->y, $pos->z, $pos->getWorld(), 0.0, 0.0));
        $tnt->setFuse(80);
        $tnt->spawnToAll();
        $this->tracked[$tnt->getId()] = ["type" => $type, "repeats_left" => 0, "owner" => $owner->getName()];
        $this->triggerRaidStatus($owner->getName(), $pos);
        return $tnt;
    }

    /** Wiki creeper egg: radius 4, or 6 when charged. */
    public function spawnCreeperEgg(Player $owner, Position $pos, bool $charged = false) : ?PrimedTNT{
        if(!$this->cap->tryAcquire()){ $owner->sendMessage("§cTNT limit reached (§f500§c). Wait for charges to detonate."); return null; }
        $tnt = new PrimedTNT(new Location($pos->x, $pos->y, $pos->z, $pos->getWorld(), 0.0, 0.0));
        // Neutral creeper: it does not blow on spawn. A 5-second fuse stands in
        // for "explodes when attacked" — PocketMine core has no Creeper entity
        // to attack, so the egg detonates shortly after placement.
        $tnt->setFuse(100);
        $tnt->spawnToAll();
        $this->tracked[$tnt->getId()] = ["type" => $charged ? "creeper_charged" : "creeper", "repeats_left" => 0, "owner" => $owner->getName()];
        $this->triggerRaidStatus($owner->getName(), $pos);
        return $tnt;
    }


    /**
     * AI cannon operation (Checkpoint 2.3): engineer crew builds a real
     * cannon platform (obsidian base + redstone torch (Axolotl 5.51.3 has no DISPENSER/REDSTONE_BLOCK in VanillaBlocks — verified against the phar)),
     * loads a custom TNT charge against the 500 cap and fires it with
     * motion toward the target. Raid Status triggers with the AI
     * faction as attacker. Material cost is debited by the caller
     * (director stockpile) before firing — never free.
     * Returns shots fired (0 when cap/type/world refuses).
     */
    public const AI_CANNON_COST = ["stone" => 20, "iron" => 5];
    public function buildAiCannon(Position $pos) : bool{
        $world = $pos->getWorld(); $x = (int)floor($pos->x); $y = (int)floor($pos->y); $z = (int)floor($pos->z);
        for($dx = -1; $dx <= 1; $dx++){ for($dz = -1; $dz <= 1; $dz++){
            $world->setBlockAt($x + $dx, $y - 1, $z + $dz, VanillaBlocks::OBSIDIAN());
        } }
        $world->setBlockAt($x, $y, $z, VanillaBlocks::OBSIDIAN());
        $world->setBlockAt($x, $y + 1, $z, VanillaBlocks::REDSTONE_TORCH());
        return true;
    }
    public function fireAiCannon(string $factionId, string $type, Position $from, Position $target) : int{
        if(!CustomTntRegistry::exists($type)){ return 0; }
        if(!$this->cap->tryAcquire()){ return 0; }
        $this->buildAiCannon($from);
        $tnt = new PrimedTNT(new Location($from->x, $from->y + 2.0, $from->z, $from->getWorld(), 0.0, 0.0));
        $tnt->setFuse(80);
        $dx = $target->x - $from->x; $dz = $target->z - $from->z;
        $dist = max(1.0, hypot($dx, $dz));
        // Lobbed shot: horizontal speed scaled to distance, fixed arc.
        $speed = min(2.2, $dist / 40.0);
        $tnt->setMotion(new Vector3($dx / $dist * $speed, 0.85, $dz / $dist * $speed));
        $tnt->spawnToAll();
        $this->tracked[$tnt->getId()] = ["type" => $type, "repeats_left" => 0, "owner" => "ai:" . $factionId];
        $this->triggerRaidStatus("", $target, $factionId);
        $this->plugin->getLogger()->info("AI cannon: " . $factionId . " fired " . $type . " TNT toward (" . (int)$target->x . "," . (int)$target->z . ").");
        return 1;
    }

    public function onPreExplode(EntityPreExplodeEvent $event) : void{
        $entity = $event->getEntity();
        if(!$entity instanceof PrimedTNT){ return; }
        $info = $this->tracked[$entity->getId()] ?? null;
        if($info === null){ return; }
        $pos = $entity->getPosition();
        $world = $entity->getWorld();

        // Faction Shield (wiki: Base Building Guide): during the shield
        // window, base claims (including the core) are protected from
        // explosive damage. An explosion centred in a protected claim is
        // cancelled outright — no vanilla blast, no custom blast, no
        // entity damage. Blasts centred outside a protected claim are
        // filtered per-block in the blast methods below.
        if($this->shieldBlocksBlast($world, (int)floor($pos->x), (int)floor($pos->z), false)){
            unset($this->tracked[$entity->getId()]);
            $this->cap->release();
            $event->cancel();
            $this->plugin->getLogger()->info("Explosion blocked by faction shield at " . $world->getFolderName() . " (" . (int)floor($pos->x) . ", " . (int)floor($pos->y) . ", " . (int)floor($pos->z) . ").");
            return;
        }
        unset($this->tracked[$entity->getId()]);
        $this->cap->release();
        $type = (string)$info["type"];
        // Raid Status refreshes at detonation too: TNT that travelled into
        // an enemy claim after being spawned elsewhere still triggers it.
        $this->triggerRaidStatus((string)$info["owner"], $pos);

        // Wiki: no explosion or durability damage above Y255.
        if($pos->y > CustomTntRegistry::MAX_Y){ $event->cancel(); return; }

        if($type === "creeper" || $type === "creeper_charged"){
            // Wiki: creeper eggs cannot break obsidian, but they collect
            // spawners and other blocks in enemy land. The blast breaks
            // ordinary blocks in the wiki radius (4, or 6 when charged by
            // /smite) and drops them as items; obsidian, enchanting tables
            // and bedrock are spared. The vanilla explosion is left in
            // place for entity damage/knockback.
            $charged = $type === "creeper_charged";
            $this->applyCreeperBlast($world, $pos, CreeperEggRules::radius($charged));
            $this->plugin->getLogger()->info("Creeper egg detonated (" . ($charged ? "charged, radius 6" : "radius 4") . ") by " . $info["owner"] . ".");
            return;
        }

        $underwater = $world->getBlockAt((int)floor($pos->x), (int)floor($pos->y), (int)floor($pos->z))->getTypeId() === VanillaBlocks::WATER()->getTypeId();

        // Tactical / Anti-Gravity never use the vanilla blast: they only
        // affect spawners / gravity blocks respectively.
        if(CustomTntRegistry::spawnersOnly($type) || CustomTntRegistry::gravityOnly($type)){
            $event->cancel();
            $this->applySelectiveBlast($world, $pos, $type);
            return;
        }

        if(!$underwater){
            $this->applyDurabilityBlast($world, $pos, $type);
        }

        // Gigantic / Lethal extra explosions at the wiki offsets.
        foreach(CustomTntRegistry::extraOffsets($type) as [$ox, $oy, $oz]){
            if($ox === 0 && $oy === 0 && $oz === 0){ continue; }
            $extra = new PrimedTNT(new Location($pos->x + $ox, $pos->y + $oy, $pos->z + $oz, $world, 0.0, 0.0), null);
            $extra->setFuse(1);
            $extra->spawnToAll();
        }

        // Mimic: repeat the same explosion every 5 seconds, 3 times total.
        if($type === "mimic"){
            $worldName = $world->getFolderName();
            $x = $pos->x; $y = $pos->y; $z = $pos->z;
            $ownerName = $info["owner"];
            for($repeat = 1; $repeat <= 2; ++$repeat){
                $this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($worldName, $x, $y, $z, $ownerName) : void{
                    $w = $this->plugin->getServer()->getWorldManager()->getWorldByName($worldName);
                    if($w === null){ return; }
                    if(!$this->cap->tryAcquire()){ return; }
                    $tnt = new PrimedTNT(new Location($x, $y, $z, $w, 0.0, 0.0), null);
                    $tnt->setFuse(1);
                    $tnt->spawnToAll();
                    $this->tracked[$tnt->getId()] = ["type" => "mimic_repeat", "repeats_left" => 0, "owner" => $ownerName];
                }), $repeat * 100);
            }
        }
    }

    /**
     * Faction Shield check for one block position. $valuableOnly = only
     * custom blocks / spawners are protected (the extended ±1h window);
     * false = the full 8h explosion protection. Returns false in
     * wilderness and for raid/premium claims (never shield-protected).
     */
    private function shieldBlocksBlast(\pocketmine\world\World $world, int $x, int $z, bool $valuableOnly): bool{
        $claim = $this->plugin->getFactionTerritory()->claimAt($world->getFolderName(), $x >> 4, $z >> 4);
        if($claim === null){ return false; }
        $shield = $this->plugin->getShield();
        $owner = (string)($claim["owner"] ?? "");
        $type = (string)($claim["type"] ?? ClaimTypeRules::TYPE_BASE);
        $claimedAt = (int)($claim["claimed_at"] ?? 0);
        return $valuableOnly
            ? $shield->isValuableProtected($owner, $type, $claimedAt)
            : $shield->isExplosionProtected($owner, $type, $claimedAt);
    }

    /**
     * Creeper-egg blast (wiki Cannoning): breaks ordinary blocks inside the
     * wiki radius and drops them as items so spawners and other blocks can
     * be collected from enemy land. Obsidian, enchanting tables and bedrock
     * are spared (wiki: creeper eggs cannot break obsidian).
     */
    private function applyCreeperBlast(\pocketmine\world\World $world, Vector3 $centre, int $radius) : void{
        $obsidianId = VanillaBlocks::OBSIDIAN()->getTypeId();
        $tableId = VanillaBlocks::ENCHANTING_TABLE()->getTypeId();
        $bedrockId = VanillaBlocks::BEDROCK()->getTypeId();
        $airId = VanillaBlocks::AIR()->getTypeId();
        $cx = (int) floor($centre->x);
        $cy = (int) floor($centre->y);
        $cz = (int) floor($centre->z);
        for($x = $cx - $radius; $x <= $cx + $radius; ++$x){
            for($y = $cy - $radius; $y <= $cy + $radius; ++$y){
                for($z = $cz - $radius; $z <= $cz + $radius; ++$z){
                    $dx = $x - $centre->x;
                    $dy = $y - $centre->y;
                    $dz = $z - $centre->z;
                    if($dx * $dx + $dy * $dy + $dz * $dz > $radius * $radius){ continue; }
                    $block = $world->getBlockAt($x, $y, $z);
                    $id = $block->getTypeId();
                    if($id === $airId || !CreeperEggRules::breaksBlock($id, $obsidianId, $tableId, $bedrockId)){ continue; }
                    // Faction Shield: no explosive damage in a protected
                    // claim (8h window); in the extended ±1h window only
                    // custom blocks / spawners are protected.
                    if($this->shieldBlocksBlast($world, $x, $z, false)){ continue; }
                    if($this->plugin->getFactionTerritory()->isValuableBlock($block) && $this->shieldBlocksBlast($world, $x, $z, true)){ continue; }
                    $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
                    $world->dropItem(new Vector3($x + 0.5, $y + 0.5, $z + 0.5), $block->asItem());
                }
            }
        }
    }

    /** Obsidian (4 DP) / enchanting-table (6 DP) damage inside the blast radius. */
    private function applyDurabilityBlast(\pocketmine\world\World $world, Vector3 $centre, string $type) : void{
        $radius = (int)ceil(CustomTntRegistry::radius($type));
        $now = time();
        $obsidianId = VanillaBlocks::OBSIDIAN()->getTypeId();
        $tableId = VanillaBlocks::ENCHANTING_TABLE()->getTypeId();
        $damage = CustomTntRegistry::obsidianDp($type);
        $cx = (int)floor($centre->x); $cy = (int)floor($centre->y); $cz = (int)floor($centre->z);
        for($x = $cx - $radius; $x <= $cx + $radius; ++$x){
            for($y = $cy - $radius; $y <= $cy + $radius; ++$y){
                for($z = $cz - $radius; $z <= $cz + $radius; ++$z){
                    $dx = $x - $centre->x; $dy = $y - $centre->y; $dz = $z - $centre->z;
                    if($dx * $dx + $dy * $dy + $dz * $dz > $radius * $radius){ continue; }
                    $id = $world->getBlockAt($x, $y, $z)->getTypeId();
                    if($id !== $obsidianId && $id !== $tableId){ continue; }
                    // Faction Shield: obsidian is a custom block, so it is
                    // protected in the extended ±1h window too; enchanting
                    // tables only in the 8h window.
                    if($this->shieldBlocksBlast($world, $x, $z, false)){ continue; }
                    if($id === $obsidianId && $this->shieldBlocksBlast($world, $x, $z, true)){ continue; }
                    $maxDp = $id === $obsidianId ? ObsidianDurabilityTracker::OBSIDIAN_DP : ObsidianDurabilityTracker::ENCHANTING_TABLE_DP;
                    $key = $this->blockKey($world->getFolderName(), $x, $y, $z);
                    $result = $this->tracker->hit($key, $maxDp, $damage, $now);
                    if(CustomTntRegistry::hexSeconds($type) > 0){ $this->tracker->weaken($key, $now + CustomTntRegistry::hexSeconds($type)); }
                    if($result["broken"]){ $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR()); }
                }
            }
        }
    }

    /** Tactical (spawners only) and Anti-Gravity (gravity blocks only). */
    private function applySelectiveBlast(\pocketmine\world\World $world, Vector3 $centre, string $type) : void{
        $radius = (int)ceil(CustomTntRegistry::radius($type));
        $cx = (int)floor($centre->x); $cy = (int)floor($centre->y); $cz = (int)floor($centre->z);
        $spawnerId = method_exists(VanillaBlocks::class, "MONSTER_SPAWNER") ? VanillaBlocks::MONSTER_SPAWNER()->getTypeId() : -1;
        $gravityIds = [VanillaBlocks::SAND()->getTypeId(), VanillaBlocks::GRAVEL()->getTypeId()];
        if(method_exists(VanillaBlocks::class, "RED_SAND")){ $gravityIds[] = VanillaBlocks::RED_SAND()->getTypeId(); }
        for($x = $cx - $radius; $x <= $cx + $radius; ++$x){
            for($y = $cy - $radius; $y <= $cy + $radius; ++$y){
                for($z = $cz - $radius; $z <= $cz + $radius; ++$z){
                    $dx = $x - $centre->x; $dy = $y - $centre->y; $dz = $z - $centre->z;
                    if($dx * $dx + $dy * $dy + $dz * $dz > $radius * $radius){ continue; }
                    $block = $world->getBlockAt($x, $y, $z);
                    $id = $block->getTypeId();
                    if(CustomTntRegistry::spawnersOnly($type) && $id === $spawnerId){
                        // Faction Shield: spawners cannot be exploded in a
                        // protected claim (8h window, extended ±1h for
                        // spawners as valuable blocks).
                        if($this->shieldBlocksBlast($world, $x, $z, false) || $this->shieldBlocksBlast($world, $x, $z, true)){ continue; }
                        $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
                        // Lucky doubles the drop chance; base spawner drop chance
                        // is a plugin default of 50%.
                        if(mt_rand(1, 100) <= (int)round(CustomTntRegistry::spawnerDropChance($type, 0.5) * 100)){
                            $world->dropItem(new Vector3($x + 0.5, $y + 0.5, $z + 0.5), VanillaBlocks::MONSTER_SPAWNER()->asItem());
                        }
                    }elseif(CustomTntRegistry::gravityOnly($type) && in_array($id, $gravityIds, true)){
                        // Faction Shield: no explosive damage in a protected claim.
                        if($this->shieldBlocksBlast($world, $x, $z, false)){ continue; }
                        $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
                    }
                }
            }
        }
    }

    /**
     * Core breach scoring (wiki Raiding): TNT fired from a raid claim into a
     * faction's core chunk steals points by breach Y level. Returns the
     * percent stolen, or null when the lob cannot breach / the defender is on
     * its 8-hour breach cooldown. No points are invented or transferred here:
     * the caller (faction progression) owns point balances, so this records
     * the breach and the cooldown for the coordinator to settle.
     */
    public function breachCore(string $attackerFactionId, string $defenderFactionId, float $y) : ?float{
        $percent = RaidBreachRules::breachPercent($y);
        if($percent === null){ return null; }
        // Audit fix: offline raid protection at the mutation boundary — a
        // player faction with nobody online cannot be core-breached.
        if($this->plugin->getDatabase()->getFactionById($defenderFactionId) !== null
            && $this->plugin->getAdminControls()->isFactionOfflineProtected($defenderFactionId)){ return null; }
        $now = time();
        if(($this->breachCooldowns[$defenderFactionId] ?? 0) > $now){ return null; }
        $this->breachCooldowns[$defenderFactionId] = $now + RaidBreachRules::BREACH_COOLDOWN_SECONDS;
        $this->plugin->getHistory()->record("core_breach", $attackerFactionId, $defenderFactionId, "", "Core breached at Y" . (int)$y . ": " . $percent . "% of faction points", 9);
        $this->plugin->getServer()->broadcastMessage("§c§lCORE BREACH §r§f" . $attackerFactionId . " §7breached " . $defenderFactionId . "'s core at Y" . (int)$y . " (§6" . $percent . "% §7of faction points).");
        return $percent;
    }

    /** Wiki raid-session defence rules (data only — see /cannon info). */
    public static function raidSessionRules() : array{
        return [
            "Obsidian has a warmup time during a raid session.",
            "Gen-buckets are disabled during a raid session.",
            "Cannot teleport to claims that are under raid.",
            "Cannot unclaim chunks that are under raid.",
            "Obsidian cannot be placed more than 15 chunks from the main shell.",
        ];
    }

    /**
     * Cannon test range ("Cannon Planet" stand-in — see class docblock).
     * A flat range in the factions world with an obsidian wall, a sand wall
     * and a water-protected wall to practise cannon shots against.
     */
    public function ensureTestRange() : ?Position{
        if($this->testRange !== null){ return $this->testRange; }
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("factions");
        $spawn = $world->getSpawnLocation();
        $cx = (int)floor($spawn->x) + 160;
        $cz = (int)floor($spawn->z) + 160;
        $y = $this->plugin->getFactionCampaign()->getFloorY();
        if($world->getBlockAt($cx + 23, $y, $cz)->getTypeId() !== VanillaBlocks::GOLD()->getTypeId()){
            for($x = -24; $x <= 24; ++$x){
                for($z = -12; $z <= 12; ++$z){
                    $world->setBlockAt($cx + $x, $y, $cz + $z, VanillaBlocks::STONE());
                }
            }
            // Obsidian test wall (4 DP per block) at the east end.
            for($h = 1; $h <= 5; ++$h){
                for($z = -5; $z <= 5; ++$z){ $world->setBlockAt($cx + 20, $y + $h, $cz + $z, VanillaBlocks::OBSIDIAN()); }
            }
            // Sand wall (Anti-Gravity target) and a water-protected obsidian wall.
            for($h = 1; $h <= 4; ++$h){
                for($z = -5; $z <= 5; ++$z){ $world->setBlockAt($cx + 14, $y + $h, $cz + $z, VanillaBlocks::SAND()); }
                for($z = -5; $z <= 5; ++$z){ $world->setBlockAt($cx + 8, $y + $h, $cz + $z, VanillaBlocks::OBSIDIAN()); }
                for($z = -5; $z <= 5; ++$z){ $world->setBlockAt($cx + 7, $y + $h, $cz + $z, VanillaBlocks::WATER()); }
            }
            // Gold target markers on the obsidian wall.
            $world->setBlockAt($cx + 20, $y + 6, $cz, VanillaBlocks::GOLD());
            $world->setBlockAt($cx + 23, $y, $cz, VanillaBlocks::GOLD());
        }
        $this->testRange = new Position($cx - 20 + 0.5, $y + 1.0, $cz + 0.5, $world);
        return $this->testRange;
    }

    public function showInfo(Player $player) : void{
        $player->sendMessage("§6§lCANNONING §7— §fwiki.cosmicpe.me/wiki/Cannoning");
        $player->sendMessage("§7TNT cap: §f" . $this->cap->active() . "§7/§f" . TntCapTracker::CAP . " §7active charges.");
        $player->sendMessage("§7Obsidian: §f4 DP §7(4 explosions to break), enchanting table: §f6 DP§7, fresh blocks break on the first hit (5-min accruement).");
        $player->sendMessage("§7Custom TNT (§f8 types§7): §fGigantic, Lethal, Lucky, Tactical, Mimic, Hex, Silent, Anti-Gravity§7. See §e/cannon tnt§7.");
        $player->sendMessage("§7Creeper egg: §fplaceable in enemy territory, radius 4 (6 charged), explodes when attacked. §e/smite §7charges the egg in your hand. Right-click a block with an egg to place it.");
        $player->sendMessage("§7Core breach: §fTNT above Y20 into a core chunk steals 10–25% of faction points by height.");
        $player->sendMessage("§7Cannon test range: §e/cannon test §7— practice range in the factions world (stand-in for the separate Cannon Planet server).");
        foreach(self::raidSessionRules() as $rule){ $player->sendMessage("§8• §7" . $rule); }
    }
}
