<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Bots\BotHuman;
use Network\Core\Bots\BotMatchService;
use Network\Core\Main;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\Entity;
use pocketmine\entity\Human;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityShootBowEvent;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\world\Position;

/**
 * In-server god-bow verification (Shaakir 2026-12-11 23:18 GMT): do all
 * 12 customs on the screenshot god bow actually FIRE, on the real Axolotl
 * server, with real BotHuman entities and real events — not just "present
 * in code". Run via /network test-godbow (console or op). The test bots
 * are spawned in the Warzone world and closed when the run ends; any
 * Dimension Rift blocks are restored to what they were.
 *
 * Phase A (deterministic): applyWeaponProc called directly per enchant on
 * the full god bow, asserting the observable (multiplier, effect, fire,
 * armour damage, blocks). Phase B (natural): single-enchant bows, real
 * EntityDamageByChildEntityEvent through the plugin manager, up to 60
 * hits each, asserting each enchant fires at least once through the real
 * proc path (chance + cooldown included). Cringe goes through a real
 * EntityShootBowEvent (projectile must become a CringeArrow).
 *
 * Every line is MATCH / APPROX / BROKEN with the evidence. Headshot has
 * no PMMP mechanic — Lethal Sniper fires on any arrow hit (APPROX,
 * recorded). CringeArrow's burst is visual + sound only (wiki does not
 * establish AoE damage — APPROX, recorded).
 */
final class GodBowTestService{

    /** Screenshot levels (god-bow target, CosmicEnchantItemCodec::GOD_BOW_TARGET). */
    public const GOD_BOW = [
        "lethal_sniper" => 5, "silence" => 4, "rage" => 6, "dimension_rift" => 4,
        "hellfire" => 5, "longbow" => 4, "eagle_eye" => 5, "unfocus" => 5,
        "arrow_lifesteal" => 5, "piercing" => 5, "snare" => 4, "cringe" => 1,
    ];

    private const MAX_HITS = 60;
    private const BASE_DAMAGE = 10.0;

    public function __construct(private Main $plugin){}

    /** Runs both phases + cringe. Returns one result line per enchant + a summary line. */
    public function run() : array{
        $lines = [];
        $warzone = $this->warzone();
        if($warzone === null){
            return ["§cGOD-BOW TEST: Warzone world is not loaded — cannot run."];
        }
        $spawn = $warzone->getSpawnLocation();
        $attacker = $this->spawnBot($spawn, "GodBowAttacker");
        $victim = $this->spawnBot(new Position($spawn->x + 25, $spawn->y, $spawn->z, $warzone), "GodBowVictim");
        $this->armVictim($victim);
        try{
            $godBow = $this->makeBow(self::GOD_BOW);
            $attacker->getInventory()->setItemInHand($godBow);
            foreach($this->phaseA($attacker, $victim, $godBow) as $line){ $lines[] = $line; $this->log($line); }
            foreach($this->phaseB($attacker, $victim) as $line){ $lines[] = $line; $this->log($line); }
            $cringe = $this->cringeTest($attacker, $victim);
            $lines[] = $cringe; $this->log($cringe);
        }finally{
            $attacker->close();
            $victim->close();
        }
        $broken = 0; $approx = 0;
        foreach($lines as $line){
            if(str_contains($line, "BROKEN")){ $broken++; }
            if(str_contains($line, "APPROX")){ $approx++; }
        }
        $lines[] = "§6GOD-BOW TEST: 12 enchants checked, " . $broken . " BROKEN, " . $approx . " APPROX, rest MATCH.";
        foreach($lines as $line){ $this->plugin->getLogger()->info($line); }
        return $lines;
    }

    /** Log one result line immediately (a later failure must not lose the earlier results). */
    private function log(string $line) : void{
        $this->plugin->getLogger()->info($line);
    }

    /** @return array<string> Phase A lines. */
    private function phaseA(Human $attacker, Human $victim, \pocketmine\item\Item $godBow) : array{
        $lines = [];
        $enchants = CosmicEnchantItemCodec::readItem($godBow);
        $key = CosmicEnchantDispatcher::entityKey($victim);
        $this->resetVictim($victim);
        // Bow-conditioned procs (Lethal Sniper, Piercing) need viaBow —
        // pass a real Arrow as the damager, like a real bow shot does.
        $arrow = new Arrow($victim->getLocation(), $attacker, false);

        // Lethal Sniper V: 4.0x (1.0 + 2.5 + 0.125 * (5-1)).
        $mult = CosmicEnchantDispatcher::applyWeaponProc($attacker, $victim, $arrow, "lethal_sniper", 5, $enchants, [], $this->plugin, self::BASE_DAMAGE);
        $lines[] = $this->line("lethal_sniper", "A", abs($mult - 4.0) < 0.01, "multiplier " . number_format($mult, 2) . "x (expected 4.00x)", "APPROX: headshot has no PMMP mechanic — fires on any arrow hit");

        // Silence IV: victim silenced (defensive enchants disabled).
        CosmicEnchantDispatcher::clearSilence($key);
        CosmicEnchantDispatcher::applyWeaponProc($attacker, $victim, $arrow, "silence", 4, $enchants, [], $this->plugin, self::BASE_DAMAGE);
        $lines[] = $this->line("silence", "A", CosmicEnchantDispatcher::isSilenced($key), "isSilenced=true");

        // Dimension Rift IV: slowness + real soul sand + webs under the victim.
        $before = $this->groundUnder($victim);
        CosmicEnchantDispatcher::applyWeaponProc($attacker, $victim, $arrow, "dimension_rift", 4, $enchants, [], $this->plugin, self::BASE_DAMAGE);
        $slow = $victim->getEffects()->has(VanillaEffects::SLOWNESS());
        $soulSand = 0; $webs = 0;
        foreach($this->groundUnder($victim) as $pos => $block){
            if($block->getTypeId() === BlockTypeIds::SOUL_SAND){ $soulSand++; }
            if($block->getTypeId() === BlockTypeIds::COBWEB){ $webs++; }
        }
        $this->restoreGround($victim->getWorld(), $before);
        $lines[] = $this->line("dimension_rift", "A", $slow && $soulSand === 9, "slowness=" . ($slow ? "yes" : "no") . ", soul sand " . $soulSand . "/9, webs " . $webs);

        // Hellfire V: victim on fire.
        $victim->extinguish();
        CosmicEnchantDispatcher::applyWeaponProc($attacker, $victim, $arrow, "hellfire", 5, $enchants, [], $this->plugin, self::BASE_DAMAGE);
        $lines[] = $this->line("hellfire", "A", $victim->isOnFire(), "on fire, " . $victim->getFireTicks() . " ticks");
        $victim->extinguish();

        // Eagle Eye V: durability damage on ALL 4 armour pieces, more at range (attacker 25 blocks away -> 3.5, ceil 4).
        $beforeDmg = $this->armorDamage($victim);
        CosmicEnchantDispatcher::applyWeaponProc($attacker, $victim, $arrow, "eagle_eye", 5, $enchants, [], $this->plugin, self::BASE_DAMAGE);
        $afterDmg = $this->armorDamage($victim);
        $hitAll = count($afterDmg) === 4;
        foreach($beforeDmg as $slot => $d){ if(($afterDmg[$slot] ?? $d) <= $d){ $hitAll = false; } }
        $lines[] = $this->line("eagle_eye", "A", $hitAll, "armour damage " . json_encode($beforeDmg) . " -> " . json_encode($afterDmg) . " at 25 blocks");
        $this->resetVictim($victim);

        // Unfocus V: weakness on the victim.
        CosmicEnchantDispatcher::applyWeaponProc($attacker, $victim, $arrow, "unfocus", 5, $enchants, [], $this->plugin, self::BASE_DAMAGE);
        $lines[] = $this->line("unfocus", "A", $victim->getEffects()->has(VanillaEffects::WEAKNESS()), "weakness applied");

        // Piercing V: 1.25x.
        $mult = CosmicEnchantDispatcher::applyWeaponProc($attacker, $victim, $arrow, "piercing", 5, $enchants, [], $this->plugin, self::BASE_DAMAGE);
        $lines[] = $this->line("piercing", "A", abs($mult - 1.25) < 0.01, "multiplier " . number_format($mult, 2) . "x (expected 1.25x)");
        $arrow->close();
        return $lines;
    }

    /** @return array<string> Phase B lines (one per enchant, natural path). */
    private function phaseB(Human $attacker, Human $victim) : array{
        $lines = [];
        foreach(self::GOD_BOW as $id => $level){
            // Cringe is shot-tested separately (it replaces the
            // projectile on EntityShootBowEvent, not on a damage hit).
            if($id === "cringe"){ continue; }
            $attacker->getInventory()->setItemInHand($this->makeBow([$id => $level]));
            $this->resetVictim($victim);
            $attacker->setHealth($attacker->getMaxHealth());
            $before = $this->groundUnder($victim);
            $beforeDmg = $this->armorDamage($victim);
            $fired = false; $evidence = ""; $hits = 0; $firedAt = 0;
            for($hits = 1; $hits <= self::MAX_HITS && !$fired; $hits++){
                $victim->setHealth($victim->getMaxHealth());
                // Arrow Lifesteal only shows when the attacker is hurt.
                if($id === "arrow_lifesteal"){ $attacker->setHealth(10.0); }
                $arrow = new Arrow($victim->getLocation(), $attacker, false);
                $event = new EntityDamageByChildEntityEvent($attacker, $arrow, $victim, EntityDamageEvent::CAUSE_PROJECTILE, self::BASE_DAMAGE);
                $event->call();
                [$fired, $evidence] = $this->observed($id, $level, $event, $attacker, $victim, $beforeDmg);
                if($fired){ $firedAt = $hits; }
                $arrow->close();
            }
            $this->restoreGround($victim->getWorld(), $before);
            $this->resetVictim($victim);
            $lines[] = $this->line($id, "B", $fired, "fired after " . ($fired ? $firedAt : self::MAX_HITS) . " hit(s): " . $evidence, $id === "lethal_sniper" ? "APPROX: headshot has no PMMP mechanic — fires on any arrow hit" : "");
        }
        return $lines;
    }

    /**
     * Did $id fire on this hit? Returns [fired, evidence]. Damage
     * multipliers are read from the event's base damage (listeners set it
     * before armour modifiers, so the ratio is exact).
     */
    private function observed(string $id, int $level, EntityDamageByChildEntityEvent $event, Human $attacker, Human $victim, array $beforeDmg) : array{
        $base = $event->getBaseDamage();
        return match($id){
            "lethal_sniper" => [$base >= self::BASE_DAMAGE * 3.9, "base damage " . number_format($base, 2) . " (expected 40.00)"],
            "piercing" => [$base >= self::BASE_DAMAGE * 1.24, "base damage " . number_format($base, 2) . " (expected 12.50)"],
            "longbow" => [$base >= self::BASE_DAMAGE * 1.15, "base damage " . number_format($base, 2) . " (expected 11.60, passive)"],
            "rage" => [$base >= self::BASE_DAMAGE * 1.35, "base damage " . number_format($base, 2) . " (expected 13.60)"],
            "silence" => [CosmicEnchantDispatcher::isSilenced(CosmicEnchantDispatcher::entityKey($victim)), "isSilenced=true"],
            "dimension_rift" => [$this->countBlocks($victim, BlockTypeIds::SOUL_SAND) === 9, "soul sand " . $this->countBlocks($victim, BlockTypeIds::SOUL_SAND) . "/9 under victim"],
            "hellfire" => [$victim->isOnFire(), "victim on fire"],
            "eagle_eye" => [$this->armorDamaged($victim, $beforeDmg), "armour damage " . json_encode($this->armorDamage($victim))],
            "unfocus" => [$victim->getEffects()->has(VanillaEffects::WEAKNESS()), "weakness applied"],
            "arrow_lifesteal" => [$attacker->getHealth() > 10.0, "attacker healed to " . number_format($attacker->getHealth(), 1) . " HP"],
            "snare" => [$victim->getEffects()->has(VanillaEffects::SLOWNESS()), "slowness applied"],
            default => [false, "no observer"],
        };
    }

    private function cringeTest(Human $attacker, Human $victim) : string{
        $attacker->getInventory()->setItemInHand($this->makeBow(["cringe" => 1]));
        $arrow = new Arrow($victim->getLocation(), $attacker, false);
        $event = new EntityShootBowEvent($attacker, $attacker->getInventory()->getItemInHand(), $arrow, 1.0);
        $event->call();
        $projectile = $event->getProjectile();
        $ok = $projectile instanceof CringeArrow;
        $arrow->close();
        if($projectile instanceof Entity && $projectile !== $arrow){ $projectile->close(); }
        return $this->line("cringe", "B", $ok, "projectile is " . ($projectile === null ? "null" : (new \ReflectionClass($projectile))->getShortName()) . " (expected CringeArrow)", "APPROX: CringeArrow burst is visual + sound only, no AoE damage (wiki does not establish it)");
    }

    private function line(string $id, string $phase, bool $ok, string $evidence, string $approxNote = "") : string{
        $status = $ok ? ($approxNote !== "" ? "APPROX" : "MATCH") : "BROKEN";
        $line = "§6GOD-BOW §f" . $id . " §8[" . $phase . "] §f" . $status . " §7— " . $evidence;
        if($status === "APPROX"){ $line .= " §e(" . $approxNote . ")"; }
        return $line;
    }

    private function makeBow(array $enchants) : \pocketmine\item\Item{
        $bow = VanillaItems::BOW();
        return CosmicEnchantItemCodec::writeItem($bow, $enchants);
    }

    private function spawnBot(Position $pos, string $name) : BotHuman{
        $bot = new BotHuman(new \pocketmine\entity\Location($pos->x, $pos->y, $pos->z, $pos->getWorld(), 0.0, 0.0), BotMatchService::createBotSkin());
        $bot->setNameTag($name);
        $bot->spawnToAll();
        return $bot;
    }

    private function armVictim(Human $victim) : void{
        $inv = $victim->getArmorInventory();
        $inv->setHelmet(VanillaItems::DIAMOND_HELMET());
        $inv->setChestplate(VanillaItems::DIAMOND_CHESTPLATE());
        $inv->setLeggings(VanillaItems::DIAMOND_LEGGINGS());
        $inv->setBoots(VanillaItems::DIAMOND_BOOTS());
    }

    /** Full health, no effects, no fire, fresh armour durability. */
    private function resetVictim(Human $victim) : void{
        $victim->setHealth($victim->getMaxHealth());
        $victim->getEffects()->clear();
        $victim->extinguish();
        CosmicEnchantDispatcher::clearSilence(CosmicEnchantDispatcher::entityKey($victim));
        $this->armVictim($victim);
    }

    /** @return array<int,int> armour slot => damage value. */
    private function armorDamage(Human $victim) : array{
        $out = [];
        foreach($victim->getArmorInventory()->getContents() as $slot => $piece){
            if(!$piece->isNull() && method_exists($piece, "getDamage")){ $out[$slot] = $piece->getDamage(); }
        }
        return $out;
    }

    private function armorDamaged(Human $victim, array $before) : bool{
        $after = $this->armorDamage($victim);
        if(count($after) !== 4){ return false; }
        foreach($before as $slot => $d){ if(($after[$slot] ?? $d) <= $d){ return false; } }
        return true;
    }

    /** 3x3 ground under the victim: "x:y:z" => block (for restore). */
    private function groundUnder(Human $victim) : array{
        $world = $victim->getWorld();
        $pos = $victim->getPosition();
        $bx = (int)floor($pos->x); $by = (int)floor($pos->y) - 1; $bz = (int)floor($pos->z);
        $out = [];
        for($dx = -1; $dx <= 1; $dx++){
            for($dz = -1; $dz <= 1; $dz++){
                $out[($bx + $dx) . ":" . $by . ":" . ($bz + $dz)] = $world->getBlockAt($bx + $dx, $by, $bz + $dz);
                $out[($bx + $dx) . ":" . ($by + 1) . ":" . ($bz + $dz)] = $world->getBlockAt($bx + $dx, $by + 1, $bz + $dz);
            }
        }
        return $out;
    }

    private function countBlocks(Human $victim, int $typeId) : int{
        $count = 0;
        foreach($this->groundUnder($victim) as $block){
            if($block->getTypeId() === $typeId){ $count++; }
        }
        return $count;
    }

    /** @param array<string,\pocketmine\block\Block> $before */
    private function restoreGround(\pocketmine\world\World $world, array $before) : void{
        foreach($before as $key => $block){
            [$x, $y, $z] = array_map("intval", explode(":", $key));
            $world->setBlockAt($x, $y, $z, $block);
        }
    }

    private function warzone() : ?\pocketmine\world\World{
        $name = (string)$this->plugin->getConfig()->getNested("worlds.factions", "cosmic_warzone");
        $manager = $this->plugin->getServer()->getWorldManager();
        $world = $manager->getWorldByName($name);
        if($world === null && $manager->loadWorld($name)){ $world = $manager->getWorldByName($name); }
        return $world;
    }
}
