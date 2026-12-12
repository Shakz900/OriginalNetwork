<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use Network\Core\Main;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\utils\MobHeadType;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\Entity;
use pocketmine\entity\Human;
use pocketmine\entity\Living;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Durable;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

/**
 * PocketMine glue for the data-driven CosmicPE enchantment effects.
 *
 * The listeners roll procs through the shared EnchantmentProcEngine and
 * call into here for every id their own hard-coded cases do NOT already
 * handle. Registry entries with kind "legacy" are a deliberate no-op here:
 * their behaviour lives in CosmicCombatListener / CosmicGSetProcListener /
 * CosmicMiningListener / CosmicPassiveRules and must not be applied twice.
 *
 * Where the wiki describes a mechanic this codebase has no system for
 * (mcMMO), the registry note says so and the dispatcher applies the
 * closest real in-game approximation (vanilla XP for mcMMO XP) instead of
 * pretending the missing system exists. Summons are real now:
 * CosmicSummonService spawns iron golems, zombies, creepers, blazes and
 * robot Human NPCs that fight for the holder. /f focus IS a real system
 * now (FactionDiplomacyService + /f focus), so Target Tracking sets it.
 */
final class CosmicEnchantDispatcher{
    /** @var array<string,int> uuid => unix timestamp until which defensive procs are disabled. */
    private static array $silencedUntil = [];
    /** @var array<string,int> uuid => unix timestamp until which outgoing damage is partially reflected onto the attacker. */
    private static array $hexedUntil = [];
    /** @var array<string,float> uuid => last incoming damage, for Diminish. */
    private static array $lastDamageTaken = [];
    /** @var array<string,int> uuid => unix timestamp until which Overload/Godly Overload hearts are disabled (Mortal Coil). */
    private static array $overloadSuppressedUntil = [];
    /** @var array<string,int> uuid => unix timestamp until which all incoming damage is doubled (Mark of the Beast). */
    private static array $markedUntil = [];
    /** @var array<string,int> uuid => unix timestamp until which the three Exterminator summon types are disabled for that player. */
    private static array $summonsSuppressedUntil = [];
    /** @var array<string,int> attacker key => last combat time (Opening Combo) */
    private static array $lastCombatAt = [];
    /** @var array<string,int> attacker key => Opening Combo proc time */
    private static array $openingProcAt = [];
    /** @var array<string,array<string,int>> victim key => attacker key => last hit time (Aegis) */
    private static array $recentAttackers = [];

    /**
     * Exterminator suppression (wiki: Enchanting table — "Temporarily
     * disable your enemies Undead Ruse Zombies, Guardians, and Spirits
     * from spawning"). Keyed by the VICTIM's uuid: the player whose
     * summons are disabled. CosmicSummonService checks this before
     * spawning the three types. Nothing else is silenced — the
     * 2026-03-28 changelog records the CosmicPE bug where Exterminator
     * inverted and silenced everything except the three summons.
     */
    public static function suppressSummons(string $uuid, int $seconds) : void{
        self::$summonsSuppressedUntil[$uuid] = time() + max(1, $seconds);
    }

    public static function isSummonSuppressed(string $uuid) : bool{
        return (self::$summonsSuppressedUntil[$uuid] ?? 0) > time();
    }

    /** Mark of the Beast: all incoming damage to the target is doubled for $seconds. */
    public static function mark(string $uuid, int $seconds) : void{
        self::$markedUntil[$uuid] = time() + max(1, $seconds);
    }

    public static function isMarked(string $uuid) : bool{
        return (self::$markedUntil[$uuid] ?? 0) > time();
    }

    public static function clearMark(string $uuid) : void{
        unset(self::$markedUntil[$uuid]);
    }

    /** Mortal Coil: disable the target's Overload hearts for $seconds. */
    public static function suppressOverload(string $uuid, int $seconds) : void{
        self::$overloadSuppressedUntil[$uuid] = time() + max(1, $seconds);
    }

    public static function isOverloadSuppressed(string $uuid) : bool{
        return (self::$overloadSuppressedUntil[$uuid] ?? 0) > time();
    }

    public static function clearOverloadSuppression(string $uuid) : void{
        unset(self::$overloadSuppressedUntil[$uuid]);
    }

    /**
     * Is this damage event a bow shot? PMMP 5.51.3's Projectile::onHitEntity
     * fires EntityDamageByChildEntityEvent($owner, $arrow, $victim, ...) —
     * the DAMAGER is the shooter (a Human), the CHILD is the Arrow. Every
     * `$damager instanceof Arrow` check in the codebase was therefore false
     * for real owned arrow hits, so bow-only procs (Longbow, Lethal Sniper's
     * "bow" condition, Arrow Lifesteal, Arrow Deflect) never fired. A
     * damager that IS an Arrow is the ownerless-arrow fallback. Fixed
     * 2026-12-11 by the god-bow test.
     */
    public static function isBowShot(\pocketmine\event\entity\EntityDamageEvent $event) : bool{
        if($event instanceof \pocketmine\event\entity\EntityDamageByChildEntityEvent && $event->getChild() instanceof \pocketmine\entity\projectile\Arrow){
            return true;
        }
        return $event instanceof \pocketmine\event\entity\EntityDamageByEntityEvent && $event->getDamager() instanceof \pocketmine\entity\projectile\Arrow;
    }

    /** Lover mask: "Immune to Mortal Coil" (wiki mask description). */
    public static function wearsLoverMask(Human $entity) : bool{
        $helmet = $entity->getArmorInventory()->getHelmet();
        return in_array("lover", CosmicEnchantItemCodec::readMasks($helmet), true);
    }

    public static function silence(string $uuid, int $seconds): void{
        self::$silencedUntil[$uuid] = time() + max(1, $seconds);
    }

    public static function isSilenced(string $uuid): bool{
        return (self::$silencedUntil[$uuid] ?? 0) > time();
    }

    public static function clearSilence(string $uuid): void{
        unset(self::$silencedUntil[$uuid]);
    }

    /**
     * mcMMO XP after the rank + outpost-tier mcMMO multipliers (wiki:
     * Player Ranks, Outpost). xp_bonus enchant procs (Nimble / Skilling /
     * Training) are the plugin's mcMMO-XP channel, granted as vanilla XP.
     */
    private static function mcmmoXp(Main $plugin, Player $player, int $base): int{
        $uuid = $player->getUniqueId()->toString();
        $faction = $plugin->getDatabase()->getFactionForPlayer($uuid);
        $factionId = $faction === null ? "" : (string)$faction["faction_id"];
        return \Network\Core\Gear\CosmicBuffResolver::mcmmoXp(
            $base,
            \Network\Core\Player\RankService::mcmmoMultiplier($plugin->getRanks()->getRank($uuid)),
            $plugin->getFactionOutposts()->mcmmoMultiplierForFaction($factionId)
        );
    }

    /** Same key scheme as CosmicGSetProcListener::entityKey: player UUID, "npc:<id>" for NPCs. */
    public static function entityKey(Human $entity): string{
        return $entity instanceof Player ? $entity->getUniqueId()->toString() : "npc:" . $entity->getId();
    }

    public static function hex(string $uuid, int $seconds): void{
        self::$hexedUntil[$uuid] = time() + max(1, $seconds);
    }

    public static function isHexed(string $uuid): bool{
        return (self::$hexedUntil[$uuid] ?? 0) > time();
    }

    /** A hexed attacker takes 10% of the damage it deals back onto itself. */
    public static function applyHexFeedback(Human $attacker, float $damageDealt): void{
        if($damageDealt <= 0.0 || !self::isHexed(self::entityKey($attacker))){
            return;
        }
        $attacker->attack(new EntityDamageEvent($attacker, EntityDamageEvent::CAUSE_MAGIC, max(1.0, $damageDealt * 0.10)));
        if($attacker instanceof Player){
            $attacker->sendTip("§5HEX §7— your damage turns back on you");
        }
    }

    /** Guarded vanilla-effect lookup: unknown names return null instead of fataling. */
    public static function vanillaEffect(string $name): ?\pocketmine\entity\effect\Effect{
        $method = strtoupper($name);
        if(!method_exists(VanillaEffects::class, $method)){
            return null;
        }
        /** @var \pocketmine\entity\effect\Effect $effect */
        $effect = VanillaEffects::$method();
        return $effect;
    }

    public static function applyEffect(Living $target, string $name, int $duration, int $amplifier): void{
        $effect = self::vanillaEffect($name);
        if($effect === null || $duration <= 0){
            return;
        }
        $target->getEffects()->add(new EffectInstance($effect, $duration, $amplifier, false));
    }

    /** @return array<string,mixed> */
    private static function buildContext(Human $attacker, Living $victim, ?Entity $damager, array $victimArmorEnchants, Main $plugin, int $nearbyEnemies, int $nearbyAllies): array{
        $victimHasSlowness = $victim->getEffects()->get(VanillaEffects::SLOWNESS()) !== null;
        $victimHasHeroicArmor = false;
        foreach($victimArmorEnchants as $armorId => $armorLevel){
            $def = $plugin->getEnchantments()->get((string)$armorId);
            if($def !== null && $def->tier === EnchantmentTier::HEROIC){
                $victimHasHeroicArmor = true;
                break;
            }
        }
        $held = $victim instanceof Human ? $victim->getInventory()->getItemInHand() : null;
        $behind = false;
        if($victim instanceof Human){
            $yaw = deg2rad($victim->getLocation()->getYaw());
            $fx = -sin($yaw);
            $fz = -cos($yaw);
            $dx = $attacker->getPosition()->x - $victim->getPosition()->x;
            $dz = $attacker->getPosition()->z - $victim->getPosition()->z;
            $len = max(0.001, sqrt($dx * $dx + $dz * $dz));
            $behind = ($fx * ($dx / $len) + $fz * ($dz / $len)) < 0.0;
        }
        return [
            "victimHealthRatio" => $victim->getHealth() / max(1.0, $victim->getMaxHealth()),
            "selfHealthRatio" => $attacker->getHealth() / max(1.0, $attacker->getMaxHealth()),
            "victimIsBoss" => $victim instanceof Human && !$victim instanceof Player,
            "victimHasHeroicArmor" => $victimHasHeroicArmor,
            "victimWeaponIsAxe" => $held instanceof \pocketmine\item\Axe,
            "victimWeaponIsSword" => $held instanceof \pocketmine\item\Sword,
            "nearbyEnemies" => $nearbyEnemies,
            "nearbyAllies" => $nearbyAllies,
            "victimHasSlowness" => $victimHasSlowness,
            // Real bleed state (BleedService) when available; falls back
            // to the slowness proxy in the calculator when absent.
            "victimBleeding" => BleedService::isBleeding(BleedService::keyFor($victim)),
            "attackerBehindVictim" => $behind,
            "viaBow" => $damager instanceof Arrow,
            "distance" => $attacker->getPosition()->distance($victim->getPosition()),
            "missingHpRatio" => 1.0 - ($victim->getHealth() / max(1.0, $victim->getMaxHealth())),
        ];
    }

    /** Players (not NPCs) within $radius blocks of $center, optionally filtered. */
    /** @return array<int, Player> */
    public static function nearbyPlayers(Living $center, float $radius, ?callable $filter = null): array{
        $found = [];
        foreach($center->getWorld()->getPlayers() as $player){
            if($player === $center || !$player->isAlive()){
                continue;
            }
            if($player->getPosition()->distanceSquared($center->getPosition()) > $radius * $radius){
                continue;
            }
            if($filter !== null && !$filter($player)){
                continue;
            }
            $found[] = $player;
        }
        return $found;
    }

    public static function isSameFaction(Main $plugin, Human $a, Human $b): bool{
        if(!$a instanceof Player || !$b instanceof Player){
            return false;
        }
        $fa = $plugin->getDatabase()->getFactionForPlayer($a->getName());
        $fb = $plugin->getDatabase()->getFactionForPlayer($b->getName());
        $ia = $fa["faction_id"] ?? null;
        $ib = $fb["faction_id"] ?? null;
        return $ia !== null && $ia === $ib;
    }

    /** Hostile players near $player (not same faction), for anti-gank / AoE targeting. */
    /** @return array<int, Player> */
    public static function nearbyEnemies(Main $plugin, Human $player, float $radius): array{
        return self::nearbyPlayers($player, $radius, static fn(Player $p): bool => !self::isSameFaction($plugin, $player, $p));
    }

    /** @return array<int, Player> */
    public static function nearbyAllies(Main $plugin, Human $player, float $radius): array{
        return self::nearbyPlayers($player, $radius, static fn(Player $p): bool => self::isSameFaction($plugin, $player, $p));
    }

    private static function heal(Living $target, float $amount): void{
        if($amount <= 0.0){
            return;
        }
        $target->setHealth(min($target->getMaxHealth(), $target->getHealth() + $amount));
    }

    private static function magicDamage(Living $target, float $amount): void{
        if($amount <= 0.0 || !$target->isAlive()){
            return;
        }
        $target->attack(new EntityDamageEvent($target, EntityDamageEvent::CAUSE_MAGIC, $amount));
    }

    private static function pushAway(Living $from, Living $target, float $force, float $lift): void{
        $dx = $target->getPosition()->x - $from->getPosition()->x;
        $dz = $target->getPosition()->z - $from->getPosition()->z;
        $len = max(0.001, sqrt($dx * $dx + $dz * $dz));
        $target->setMotion(new Vector3(($dx / $len) * $force, $lift, ($dz / $len) * $force));
    }

    private static function tip(Human $entity, string $message): void{
        if($entity instanceof Player){
            $entity->sendTip($message);
        }
    }

    /** Target Tracking focus, without the "not in a faction" message for factionless attackers. */
    private static function setFocusQuietly(Main $plugin, Player $attacker, Player $victim): void{
        if($plugin->getDatabase()->getFactionForPlayer($attacker->getUniqueId()->toString()) === null){
            return;
        }
        $plugin->getFactionDiplomacy()->setFocus($attacker, $victim);
    }

    /** Unit vector of the direction $entity is facing (yaw only). @return array{float,float} */
    private static function facing(Human $entity): array{
        $yaw = deg2rad($entity->getLocation()->getYaw());
        return [-sin($yaw), -cos($yaw)];
    }

    /**
     * Apply one rolled weapon proc. Returns the outgoing-damage multiplier
     * for this hit (1.0 for pure side-effect procs).
     * @param array<string,int> $weaponEnchants
     * @param array<string,int> $victimArmorEnchants
     */
    public static function applyWeaponProc(Human $attacker, Living $victim, ?Entity $damager, string $id, int $level, array $weaponEnchants, array $victimArmorEnchants, Main $plugin, float $incomingBaseDamage): float{
        $entry = CosmicEnchantEffectRegistry::get($id);
        if($entry === null || $entry["kind"] === "legacy"){
            return 1.0;
        }
        $enemies = self::nearbyEnemies($plugin, $attacker, 8.0);
        $allies = self::nearbyAllies($plugin, $attacker, 8.0);
        $ctx = self::buildContext($attacker, $victim, $damager, $victimArmorEnchants, $plugin, count($enemies), count($allies));
        $kind = $entry["kind"];
        switch($kind){
            case "dmg_boost":
            case "bleed_synergy":
                if($id === "opening_combo"){
                    $akey = self::entityKey($attacker); $now = time();
                    $active = EnchantFinishRules::openingComboActive(self::$lastCombatAt[$akey] ?? null, self::$openingProcAt[$akey] ?? null, $now);
                    if(!$active && EnchantFinishRules::openingComboShouldProc(self::$lastCombatAt[$akey] ?? null, self::$openingProcAt[$akey] ?? null, $now)){
                        self::$openingProcAt[$akey] = $now; $active = true;
                    }
                    self::$lastCombatAt[$akey] = $now;
                    return $active ? EnchantFinishRules::openingComboMultiplier($level) : 1.0;
                }
                $mult = CosmicEnchantEffectCalculator::damageMultiplierForProc($id, $level, $ctx);
                // Screenshot ref-02: "+150% damage to <target> for 10s"
                // when a proc at least doubles-and-a-half the hit.
                if($mult >= 2.5 && $attacker instanceof Player){
                    $attacker->sendMessage(CombatProcMessages::damageBoost($victim instanceof Player ? $victim->getName() : "target", (int)round(($mult - 1.0) * 100), 10));
                }
                return $mult;
            case "set_negate":
                // Exact un-negation: victim set incoming multiplier is
                // recomputed from their equipped set; restoring fraction f
                // of the negation on the already-reduced hit is exact.
                if(!$victim instanceof Human){ return 1.0; }
                $victimSet = \Network\Core\Gear\CosmicArmorSetService::getEquippedSet($victim);
                if($id === "infinite_luck" && !EnchantFinishRules::infiniteLuckNegates($level, $victimSet)){ return 1.0; }
                $incoming = \Network\Core\Gear\CosmicArmorSetService::getCombatMultipliers($victim)["incoming"];
                return EnchantFinishRules::setNegateMultiplier($incoming, CosmicEnchantEffectCalculator::setNegation([$id => $level]));
            case "heal_self":
                self::heal($attacker, CosmicEnchantEffectCalculator::healAmount($id, $level));
                self::tip($attacker, "§a+" . number_format(CosmicEnchantEffectCalculator::healAmount($id, $level), 1) . " HP");
                return 1.0;
            case "heal_ally":
                foreach($allies as $ally){
                    self::heal($ally, CosmicEnchantEffectCalculator::allyHealAmount($id, $level));
                }
                if($id === "spirits"){
                    $plugin->getCosmicSummons()->summon($attacker, $victim, $id, $level);
                }
                return 1.0;
            case "effect_target":
                // Wiki (Mark of the Beast): "all incoming damage is
                // increased by 2x for up to 5 seconds" — that is a damage
                // multiplier on the VICTIM, not Weakness (which would make
                // the victim deal less damage, the opposite direction).
                // The old code applied Weakness; now it marks the victim
                // and CosmicCombatListener doubles incoming damage while
                // the mark lasts (registry duration: 100 ticks = 5s).
                if($id === "mark_of_the_beast" && $victim instanceof Human){
                    self::mark(self::entityKey($victim), (int)ceil(($entry["duration"] > 0 ? $entry["duration"] : 100) / 20));
                    if($attacker instanceof Player){ $attacker->sendMessage(CombatProcMessages::markOfTheBeast($victim instanceof Player ? $victim->getName() : "target", 3.0)); }
                    return 1.0;
                }
                // Wiki (Dimension Rift): turns the blocks under the target
                // to soul sand with webs on top. Implemented for real
                // (3x3 under the victim, Warzone world only — never in
                // spawn / claimed land outside the Warzone); the slowness
                // below still applies everywhere, so the slow works even
                // where the blocks cannot change.
                if($id === "dimension_rift"){
                    self::applyDimensionRift($victim, $plugin);
                }
                self::applyEffect($victim, $entry["effect"], $entry["duration"] > 0 ? $entry["duration"] : 60, $entry["amplifier"]);
                // Wiki (Mortal Coil): up to 7.5% chance to weaken or DISABLE
                // health-increasing enchantments (Overload) for up to 4s.
                // The proc roll already happened; the suppression is the
                // disable half. Lover mask wearers are immune.
                if($id === "mortal_coil" && $victim instanceof Human && !self::wearsLoverMask($victim)){
                    self::suppressOverload(self::entityKey($victim), CosmicOverloadRules::mortalCoilSuppressionSeconds($level));
                }
                return 1.0;
            case "effect_self":
                self::applyEffect($attacker, $entry["effect"], $entry["duration"] > 0 ? $entry["duration"] : 60, $entry["amplifier"]);
                return 1.0;
            case "effect_aoe":
                foreach($enemies as $enemy){
                    if($enemy->getPosition()->distanceSquared($victim->getPosition()) <= $entry["radius"] * $entry["radius"]){
                        self::applyEffect($enemy, $entry["effect"], $entry["duration"] > 0 ? $entry["duration"] : 60, $entry["amplifier"]);
                    }
                }
                return 1.0;
            case "magic_dmg":
                self::magicDamage($victim, CosmicEnchantEffectCalculator::magicDamageAmount($id, $level));
                return 1.0;
            case "aoe_dmg":
                foreach($enemies as $enemy){
                    if($enemy->getPosition()->distanceSquared($victim->getPosition()) <= $entry["radius"] * $entry["radius"]){
                        self::magicDamage($enemy, CosmicEnchantEffectCalculator::magicDamageAmount($id, $level));
                    }
                }
                return 1.0;
            case "knockback":
                self::pushAway($attacker, $victim, (float)$entry["value"], 0.6);
                return 1.0;
            case "fire_target":
                $victim->setOnFire(2 + $level);
                return 1.0;
            case "explode":
                self::magicDamage($victim, CosmicEnchantEffectCalculator::magicDamageAmount($id, $level));
                return 1.0;
            case "lightning":
                self::magicDamage($victim, CosmicEnchantEffectCalculator::magicDamageAmount($id, $level));
                self::tip($attacker, "§eLIGHTNING");
                return 1.0;
            case "teleport_behind":
                [$fx, $fz] = self::facing($victim);
                $pos = $victim->getPosition();
                $attacker->teleport(new \pocketmine\world\Position($pos->x - $fx * 2.0, $pos->y, $pos->z - $fz * 2.0, $victim->getWorld()));
                return 1.0;
            case "teleport_ally":
                if($victim instanceof Player && self::isSameFaction($plugin, $attacker, $victim)){
                    $attacker->teleport($victim->getPosition());
                    self::tip($attacker, "§bTeleported to ally");
                }
                return 1.0;
            case "pull_target":
                $dx = $attacker->getPosition()->x - $victim->getPosition()->x;
                $dz = $attacker->getPosition()->z - $victim->getPosition()->z;
                $victim->setMotion(new Vector3($dx * 0.3, 0.3, $dz * 0.3));
                return 1.0;
            case "silence":
                if($victim instanceof Human){
                    // Anti Silence enchant: full prevention (catalogue:
                    // "prevent silence effects on the wearer"). Checked
                    // before the crystal roll — it is a stronger layer.
                    $victimArmor = [];
                    if($victim instanceof Player){
                        foreach($victim->getArmorInventory()->getContents() as $piece){
                            foreach(CosmicEnchantItemCodec::readItem($piece) as $eid => $elev){
                                $victimArmor[$eid] = max((int)($victimArmor[$eid] ?? 0), (int)$elev);
                            }
                        }
                    }
                    if(AntiSilenceRules::prevents($victimArmor)){
                        self::tip($victim, "§bSilence prevented §7(Anti Silence)");
                        return 1.0;
                    }
                    // Wiki (Crystals): Dragon Slayer crystal grants +10%
                    // Silence Immunity — a chance to ignore the silence.
                    if(\Network\Core\Gear\CosmicArmorSetService::crystalImmunityResists($victim, "silence_immunity")){
                        self::tip($victim, "§bSilence resisted §7(Dragon Slayer crystal)");
                        return 1.0;
                    }
                    self::silence(self::entityKey($victim), (int)ceil(CosmicEnchantEffectCalculator::silenceDuration($id, $level) / 20));
                    self::tip($victim, "§5SILENCED §7— defensive enchants disabled");
                    if($id === "neutralize" && $attacker instanceof Player){
                        $attacker->sendMessage(CombatProcMessages::neutralize($victim instanceof Player ? $victim->getName() : "target"));
                    }
                }
                return 1.0;
            case "hex":
                if($victim instanceof Human){
                    self::hex(self::entityKey($victim), 8);
                }
                return 1.0;
            case "disarm":
                self::tryDisarm($attacker, $victim, $victimArmorEnchants);
                return 1.0;
            case "armor_dmg":
                // Wiki (Eagle Eye): "Chance to deal 1-4 durability damage
                // to ALL armor pieces; more at longer range". The registry
                // value was 0.0, so this case did NOTHING (damageArmor
                // returns early at amount <= 0) — Eagle Eye never fired.
                // Fixed 2026-12-11: 1 + distance/10, capped at 4.
                $dist = $attacker->getPosition()->distance($victim->getPosition());
                self::damageArmor($victim, min(4.0, 1.0 + $dist / 10.0));
                return 1.0;
            case "repair_self":
                self::repairArmor($attacker, (float)$entry["value"] * $level);
                // Wiki: the triggering attack deals reduced damage while the repair procs.
                return $id === "blacksmith" ? 0.5 : ($id === "master_blacksmith" ? 0.85 : 1.0);
            case "xp_bonus":
                if($id === "skill_swipe" && $attacker instanceof Player && $victim instanceof Player){
                    // Steal, never create: debit victim XP, credit attacker.
                    $victimXp = $victim->getXpManager()->getCurrentTotalXp();
                    $stolen = EnchantFinishRules::skillSwipeAmount($level, $victimXp);
                    if($stolen > 0){
                        $victim->getXpManager()->setCurrentTotalXp($victimXp - $stolen);
                        $attacker->getXpManager()->addXp($stolen);
                        self::tip($attacker, "§eSkill Swipe §7stole " . $stolen . " EXP");
                    }
                    return 1.0;
                }
                if($attacker instanceof Player){
                    $skill = ["nimble" => "acrobatics", "skilling" => "gathering", "training" => "combat"][$id] ?? null;
                    if($skill !== null){
                        SkillXpService::grant($attacker->getUniqueId()->toString(), $skill, 5, $level);
                    } else {
                        $attacker->getXpManager()->addXp(self::mcmmoXp($plugin, $attacker, max(1, (int)round(5.0 * (float)$entry["value"] * $level))));
                    }
                }
                return 1.0;
            case "summon":
                // Real summoned entities (CosmicSummonService): iron golems,
                // robots, zombies, creepers — spawned next to the holder and
                // steered onto enemies by the summon tick. The AoE debuff
                // stays as the wiki aura (golem pull + slowness, robot
                // hunger/slowness) alongside the entity.
                $spawned = $plugin->getCosmicSummons()->summon($attacker, $victim, $id, $level);
                foreach($enemies as $enemy){
                    if($enemy->getPosition()->distanceSquared($victim->getPosition()) <= $entry["radius"] * $entry["radius"]){
                        self::applyEffect($enemy, "slowness", 60, 1);
                        self::applyEffect($enemy, "weakness", 60, 0);
                    }
                }
                if($spawned > 0){
                    self::tip($attacker, "§5Summoned " . $spawned . " guardian" . ($spawned > 1 ? "s" : ""));
                }
                return 1.0;
            case "hunger_restore":
                if($attacker instanceof Player){
                    $hm = $attacker->getHungerManager();
                    $hm->setFood(min(20.0, $hm->getFood() + 2.0 + $level));
                    $hm->setSaturation(min(20.0, $hm->getSaturation() + 2.0 + $level));
                }
                return 1.0;
            case "tip_only":
                // Target Tracking: /f focus the hit target for the attacker's
                // faction (FactionDiplomacyService), plus the tip.
                if($attacker instanceof Player && $victim instanceof Player){
                    self::setFocusQuietly($plugin, $attacker, $victim);
                    // Wiki visual: pink floating arrow + ** FOCUSING **.
                    $vp = $victim->getPosition();
                    for($i = 0; $i < 5; $i++){
                        $victim->getWorld()->addParticle($vp->add(0.0, 2.6 - $i * 0.25, 0.0), new \pocketmine\world\particle\DustParticle(new \pocketmine\color\Color(255, 105, 180)));
                    }
                    $attacker->sendMessage("§d** FOCUSING ** §f" . $victim->getName());
                }
                self::tip($attacker, "§7Focused: " . ($victim instanceof Player ? $victim->getName() : "target"));
                return 1.0;
            default:
                return 1.0;
        }
    }

    /**
     * Apply one rolled armor proc. Returns the incoming-damage multiplier
     * for this hit (1.0 for pure side-effect procs, 0.0 for full immunity).
     * @param array<string,int> $armorEnchants
     */
    public static function applyArmorProc(Human $victim, ?Human $attacker, EntityDamageEvent $event, string $id, int $level, array $armorEnchants, Main $plugin, float $incomingDamage): float{
        $entry = CosmicEnchantEffectRegistry::get($id);
        if($entry === null || $entry["kind"] === "legacy"){
            return 1.0;
        }
        $uuid = self::entityKey($victim);
        $last = self::$lastDamageTaken[$uuid] ?? null;
        self::$lastDamageTaken[$uuid] = $incomingDamage;
        $enemies = $attacker !== null ? self::nearbyEnemies($plugin, $victim, 8.0) : [];
        $allies = self::nearbyAllies($plugin, $victim, 8.0);
        $ctx = $attacker !== null
            ? self::buildContext($attacker, $victim, null, $armorEnchants, $plugin, count($enemies), count($allies))
            : ["victimHealthRatio" => $victim->getHealth() / max(1.0, $victim->getMaxHealth()), "selfHealthRatio" => $victim->getHealth() / max(1.0, $victim->getMaxHealth()), "victimIsBoss" => false, "victimHasHeroicArmor" => false, "victimWeaponIsAxe" => false, "victimWeaponIsSword" => false, "nearbyEnemies" => count($enemies), "nearbyAllies" => count($allies), "victimHasSlowness" => false, "victimBleeding" => BleedService::isBleeding(BleedService::keyFor($victim)), "attackerBehindVictim" => false, "viaBow" => false, "distance" => 0.0, "missingHpRatio" => 1.0 - ($victim->getHealth() / max(1.0, $victim->getMaxHealth()))];
        $kind = $entry["kind"];
        switch($kind){
            case "dmg_reduction":
                return CosmicEnchantEffectCalculator::defenseMultiplierForProc($id, $level, $ctx);
            case "aegis":
                if($attacker === null){ return 1.0; }
                $now = time(); $vkey = self::entityKey($victim); $akey = self::entityKey($attacker);
                foreach(self::$recentAttackers[$vkey] ?? [] as $k => $t){ if($now - $t > 10){ unset(self::$recentAttackers[$vkey][$k]); } }
                if(!isset(self::$recentAttackers[$vkey][$akey])){ self::$recentAttackers[$vkey][$akey] = $now; }
                else { self::$recentAttackers[$vkey][$akey] = $now; }
                return EnchantFinishRules::aegisMultiplier($id, $level, array_keys(self::$recentAttackers[$vkey] ?? []), $akey);
            case "diminish":
                if($last !== null && $incomingDamage > 0.5 * $last){
                    $excess = $incomingDamage - 0.5 * $last;
                    if($attacker !== null){
                        self::magicDamage($attacker, $excess);
                    }
                    return 0.5 * $last / max(0.001, $incomingDamage);
                }
                return 1.0;
            case "heal_self":
                self::heal($victim, CosmicEnchantEffectCalculator::healAmount($id, $level));
                return 1.0;
            case "heal_ally":
                foreach($allies as $ally){
                    self::heal($ally, CosmicEnchantEffectCalculator::allyHealAmount($id, $level));
                }
                // Spirits (armor, on damaged): real Blaze summons that also
                // heal the holder and nearby allies (CosmicSummonService).
                if($id === "spirits" && $attacker !== null){
                    $plugin->getCosmicSummons()->summon($victim, $attacker, $id, $level);
                }
                return 1.0;
            case "effect_target":
                if($attacker !== null){
                    self::applyEffect($attacker, $entry["effect"], $entry["duration"] > 0 ? $entry["duration"] : 60, $entry["amplifier"]);
                    // Armor-proc Mortal Coil: the attacker is the effect
                    // target, so their Overload hearts are suppressed.
                    if($id === "mortal_coil" && !self::wearsLoverMask($attacker)){
                        self::suppressOverload(self::entityKey($attacker), CosmicOverloadRules::mortalCoilSuppressionSeconds($level));
                    }
                }
                return 1.0;
            case "effect_self":
                self::applyEffect($victim, $entry["effect"], $entry["duration"] > 0 ? $entry["duration"] : 60, $entry["amplifier"]);
                return 1.0;
            case "effect_aoe":
                foreach($enemies as $enemy){
                    if($enemy->getPosition()->distanceSquared($victim->getPosition()) <= $entry["radius"] * $entry["radius"]){
                        self::applyEffect($enemy, $entry["effect"], $entry["duration"] > 0 ? $entry["duration"] : 60, $entry["amplifier"]);
                    }
                }
                return 1.0;
            case "magic_dmg":
                if($attacker !== null){
                    self::magicDamage($attacker, CosmicEnchantEffectCalculator::magicDamageAmount($id, $level));
                }
                return 1.0;
            case "aoe_dmg":
                foreach($enemies as $enemy){
                    if($enemy->getPosition()->distanceSquared($victim->getPosition()) <= $entry["radius"] * $entry["radius"]){
                        self::magicDamage($enemy, CosmicEnchantEffectCalculator::magicDamageAmount($id, $level));
                    }
                }
                return 1.0;
            case "reflect":
                if($attacker !== null){
                    self::magicDamage($attacker, $incomingDamage * (float)$entry["value"]);
                }
                // Reflective Block also halves the incoming hit; the plain
                // reflect enchants only send damage back.
                return $id === "reflective_block" ? 0.5 : 1.0;
            case "silence":
                if($attacker !== null){
                    // Anti Silence enchant: full prevention, checked
                    // before the crystal roll (same layering as the
                    // weapon-proc branch above).
                    $attackerArmor = [];
                    if($attacker instanceof Player){
                        foreach($attacker->getArmorInventory()->getContents() as $piece){
                            foreach(CosmicEnchantItemCodec::readItem($piece) as $eid => $elev){
                                $attackerArmor[$eid] = max((int)($attackerArmor[$eid] ?? 0), (int)$elev);
                            }
                        }
                    }
                    if(AntiSilenceRules::prevents($attackerArmor)){
                        self::tip($attacker, "§bSilence prevented §7(Anti Silence)");
                        return 1.0;
                    }
                    // Same Dragon Slayer crystal Silence Immunity, for the
                    // attacker being silenced by the victim's armor proc.
                    if(\Network\Core\Gear\CosmicArmorSetService::crystalImmunityResists($attacker, "silence_immunity")){
                        self::tip($attacker, "§bSilence resisted §7(Dragon Slayer crystal)");
                        return 1.0;
                    }
                    self::silence(self::entityKey($attacker), (int)ceil(CosmicEnchantEffectCalculator::silenceDuration($id, $level) / 20));
                    self::tip($attacker, "§5SILENCED §7— defensive enchants disabled");
                }
                return 1.0;
            case "hex":
                if($attacker !== null){
                    self::hex(self::entityKey($attacker), 8);
                }
                return 1.0;
            case "summon":
                // Real summoned entities (CosmicSummonService): the holder
                // ($victim here) spawns golems/robots/zombies/creepers that
                // fight the attacker; the pull + slowness stays as the
                // wiki aura (golem AoE pull, zombie disorientation).
                if($attacker !== null){
                    $plugin->getCosmicSummons()->summon($victim, $attacker, $id, $level);
                }
                foreach($enemies as $enemy){
                    if($enemy->getPosition()->distanceSquared($victim->getPosition()) <= $entry["radius"] * $entry["radius"]){
                        self::applyEffect($enemy, "slowness", 60, 1);
                        self::applyEffect($enemy, "weakness", 60, 0);
                        $dx = $victim->getPosition()->x - $enemy->getPosition()->x;
                        $dz = $victim->getPosition()->z - $enemy->getPosition()->z;
                        $enemy->setMotion(new Vector3($dx * 0.2, 0.2, $dz * 0.2));
                    }
                }
                return 1.0;
            case "teleport_behind":
                if($attacker !== null){
                    [$fx, $fz] = self::facing($attacker);
                    $pos = $attacker->getPosition();
                    $victim->teleport(new \pocketmine\world\Position($pos->x - $fx * 2.0, $pos->y, $pos->z - $fz * 2.0, $attacker->getWorld()));
                }
                return 1.0;
            case "launch_self":
                $motion = $victim->getMotion();
                $victim->setMotion(new Vector3($motion->x, max($motion->y, 1.15 + 0.05 * min(3, $level)), $motion->z));
                self::applyEffect($victim, "speed", 60, 1);
                return 1.0;
            case "invisibility":
                // Ghost/Ghostly Ghost/Discombobulate are /near-only (wiki):
                // no invisibility effect. Feign Death vanishes for real.
                if($id === "feign_death"){
                    self::applyEffect($victim, "invisibility", 120, 0);
                    self::applyEffect($victim, "speed", 80, 1);
                }
                return 1.0;
            case "explode":
                foreach($enemies as $enemy){
                    if($enemy->getPosition()->distanceSquared($victim->getPosition()) <= 36.0){
                        self::magicDamage($enemy, CosmicEnchantEffectCalculator::magicDamageAmount($id, $level));
                    }
                }
                return 1.0;
            case "lightning":
                if($attacker !== null){
                    self::magicDamage($attacker, CosmicEnchantEffectCalculator::magicDamageAmount($id, $level));
                }
                return 1.0;
            case "explosion_immunity":
                $cause = $event->getCause();
                $explosionCauses = [];
                if(defined(EntityDamageEvent::class . "::CAUSE_ENTITY_EXPLOSION")){
                    $explosionCauses[] = EntityDamageEvent::CAUSE_ENTITY_EXPLOSION;
                }
                if(defined(EntityDamageEvent::class . "::CAUSE_BLOCK_EXPLOSION")){
                    $explosionCauses[] = EntityDamageEvent::CAUSE_BLOCK_EXPLOSION;
                }
                if(in_array($cause, $explosionCauses, true)){
                    return 0.0;
                }
                return 1.0;
            case "fall_reduction":
                return CosmicEnchantEffectCalculator::fallDamageMultiplier($armorEnchants);
            default:
                return 1.0;
        }
    }

    /** Knock the victim's held weapon out of their hand (Disarmor family). */
    public static function tryDisarm(Human $attacker, Living $victim, array $victimArmorEnchants): void{
        if(!$victim instanceof Human){
            return;
        }
        $resistance = CosmicEnchantEffectCalculator::disarmResistance($victimArmorEnchants);
        if($resistance > 0.0 && (mt_rand() / mt_getrandmax()) < $resistance){
            self::tip($victim, "§bResilience blocked the disarm");
            return;
        }
        $held = $victim->getInventory()->getItemInHand();
        if($held->isNull()){
            return;
        }
        $victim->getInventory()->setItemInHand(VanillaItems::AIR());
        $victim->getWorld()->dropItem($victim->getPosition(), $held);
        self::tip($attacker, "§cDisarmed your enemy!");
        self::tip($victim, "§cYou were disarmed!");
    }

    /** Deal $amount durability damage to every worn armor piece of $victim. */
    public static function damageArmor(Living $victim, float $amount): void{
        if(!$victim instanceof Human || $amount <= 0.0){
            return;
        }
        $inv = $victim->getArmorInventory();
        foreach($inv->getContents() as $slot => $item){
            if(!$item instanceof Durable){
                continue;
            }
            $item->setDamage(min($item->getMaxDurability(), $item->getDamage() + (int)ceil($amount)));
            $inv->setItem($slot, $item);
        }
    }

    /**
     * Dimension Rift (wiki): turn the blocks under the target to soul
     * sand with webs on top. 3x3 centred under the victim's feet, Warzone
     * world only (config worlds.factions, default cosmic_warzone) — never
     * in spawn or outside the Warzone, so it cannot grief claimed land.
     * Returns the positions changed (world name + x/y/z) so a test can
     * assert and restore them.
     * @return list<array{string, int, int, int}>
     */
    public static function applyDimensionRift(Living $victim, Main $plugin) : array{
        $warzone = (string)$plugin->getConfig()->getNested("worlds.factions", "cosmic_warzone");
        $world = $victim->getWorld();
        if($world->getFolderName() !== $warzone){
            return [];
        }
        $pos = $victim->getPosition();
        $bx = (int)floor($pos->x);
        $by = (int)floor($pos->y) - 1;
        $bz = (int)floor($pos->z);
        $changed = [];
        for($dx = -1; $dx <= 1; $dx++){
            for($dz = -1; $dz <= 1; $dz++){
                $world->setBlockAt($bx + $dx, $by, $bz + $dz, VanillaBlocks::SOUL_SAND());
                $changed[] = [$world->getFolderName(), $bx + $dx, $by, $bz + $dz];
                $above = $world->getBlockAt($bx + $dx, $by + 1, $bz + $dz);
                if($above->getTypeId() === BlockTypeIds::AIR){
                    $world->setBlockAt($bx + $dx, $by + 1, $bz + $dz, VanillaBlocks::COBWEB());
                    $changed[] = [$world->getFolderName(), $bx + $dx, $by + 1, $bz + $dz];
                }
            }
        }
        return $changed;
    }

    /** Restore $amount durability on the wearer's most damaged armor piece. */
    public static function repairArmor(Human $player, float $amount): void{
        if($amount <= 0.0){
            return;
        }
        $inv = $player->getArmorInventory();
        $worstSlot = null;
        $worstDamage = 0;
        foreach($inv->getContents() as $slot => $item){
            if(!$item instanceof Durable){
                continue;
            }
            if($item->getDamage() > $worstDamage){
                $worstDamage = $item->getDamage();
                $worstSlot = $slot;
            }
        }
        if($worstSlot === null){
            return;
        }
        $item = $inv->getItem($worstSlot);
        if($item instanceof Durable){
            $item->setDamage(max(0, $item->getDamage() - (int)ceil($amount)));
            $inv->setItem($worstSlot, $item);
        }
    }

    /**
     * On-kill weapon procs (XP, head drops, kill auras). The caller rolls
     * each proc through the shared engine first.
     * @param array<string,int> $weaponEnchants
     */
    public static function applyKillProc(Human $attacker, Living $victim, array $weaponEnchants, Main $plugin): void{
        foreach($weaponEnchants as $id => $level){
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry === null || $entry["kind"] === "legacy" || (int)$level <= 0){
                continue;
            }
            $level = (int)$level;
            switch($entry["kind"]){
                case "xp_bonus":
                    if($attacker instanceof Player){
                        $base = (int)round($victim->getMaxHealth() * (float)$entry["value"] * $level);
                        $attacker->getXpManager()->addXp(self::mcmmoXp($plugin, $attacker, max(1, $base)));
                    }
                    break;
                case "head_drop":
                    // Player heads are MobHead blocks with the PLAYER type
                    // in 5.51.3 (no VanillaItems::PLAYER_HEAD exists).
                    if($victim instanceof Player){
                        $victim->getWorld()->dropItem($victim->getPosition(), VanillaBlocks::MOB_HEAD()->setMobHeadType(MobHeadType::PLAYER)->asItem());
                        self::tip($attacker, "§6Head collected!");
                    }
                    break;
                case "aoe_dmg":
                    foreach(self::nearbyEnemies($plugin, $attacker, (float)$entry["radius"]) as $enemy){
                        if($enemy->getPosition()->distanceSquared($victim->getPosition()) <= $entry["radius"] * $entry["radius"]){
                            self::magicDamage($enemy, CosmicEnchantEffectCalculator::magicDamageAmount((string)$id, $level));
                        }
                    }
                    break;
                default:
                    break;
            }
        }
    }

    /**
     * When a player dies, allies wearing Lifebloom / Avenging Angel are
     * healed to full (Avenging Angel also grants absorption).
     */
    public static function applyAllyDeathProcs(Living $dead, Main $plugin): void{
        if(!$dead instanceof Player){
            return;
        }
        $faction = $plugin->getDatabase()->getFactionForPlayer($dead->getName());
        $factionId = $faction["faction_id"] ?? null;
        if($factionId === null){
            return;
        }
        foreach($plugin->getServer()->getOnlinePlayers() as $ally){
            if($ally === $dead || !$ally->isAlive()){
                continue;
            }
            $allyFaction = $plugin->getDatabase()->getFactionForPlayer($ally->getName());
            if(($allyFaction["faction_id"] ?? null) !== $factionId){
                continue;
            }
            $armor = [];
            foreach($ally->getArmorInventory()->getContents() as $piece){
                foreach(CosmicEnchantItemCodec::readItem($piece) as $aid => $alevel){
                    $armor[$aid] = max((int)($armor[$aid] ?? 0), (int)$alevel);
                }
            }
            if((int)($armor["lifebloom"] ?? 0) > 0){
                $ally->setHealth($ally->getMaxHealth());
                self::tip($ally, "§aLifebloom — fully healed");
            }elseif((int)($armor["avenging_angel"] ?? 0) > 0){
                $ally->setHealth($ally->getMaxHealth());
                self::applyEffect($ally, "absorption", 200, 1);
                self::tip($ally, "§6Avenging Angel — fully healed");
            }
        }
    }

    /**
     * Per-second passive auras: Commander haste to nearby allies,
     * Protection healing to nearby allies, Nutrition saturation.
     * @param array<string,int> $armorEnchants
     */
    public static function applyPassiveTick(Main $plugin, Player $player, array $armorEnchants): void{
        if((int)($armorEnchants["commander"] ?? 0) > 0){
            foreach(self::nearbyAllies($plugin, $player, 8.0) as $ally){
                self::applyEffect($ally, "haste", 45, 0);
            }
        }
        if((int)($armorEnchants["protection"] ?? 0) > 0){
            foreach(self::nearbyAllies($plugin, $player, 8.0) as $ally){
                if($ally->getHealth() < $ally->getMaxHealth()){
                    $ally->setHealth(min($ally->getMaxHealth(), $ally->getHealth() + 1.0));
                }
            }
        }
        if((int)($armorEnchants["nutrition"] ?? 0) > 0){
            $hm = $player->getHungerManager();
            $hm->setSaturation(min(20.0, $hm->getSaturation() + 1.0));
        }
    }

    /**
     * Tool-enchant mining procs: explosive mining, obsidian breaking and
     * the XP-bonus mining enchants. The caller (CosmicMiningListener)
     * still owns auto-smelt / auto-sell / telepathy.
     * @param array<string,int> $toolEnchants
     */
    public static function applyMineProc(Player $player, BlockBreakEvent $event, array $toolEnchants, Main $plugin): void{
        foreach($toolEnchants as $id => $level){
            $entry = CosmicEnchantEffectRegistry::get((string)$id);
            if($entry === null || $entry["kind"] === "legacy" || (int)$level <= 0){
                continue;
            }
            $level = (int)$level;
            if($entry["kind"] === "explode_mine"){
                if($id === "fuse" || $id === "explosive_expert"){ continue; }
                $definition = $plugin->getEnchantments()->get((string)$id);
                if($definition === null){
                    continue;
                }
                if(!$plugin->getEnchantmentProcEngine()->tryTrigger($definition, $player->getUniqueId()->toString(), $level, time(), mt_rand() / mt_getrandmax())){
                    continue;
                }
                $radius = (float)$entry["radius"];
                foreach(self::nearbyEnemies($plugin, $player, $radius) as $enemy){
                    if($enemy->getPosition()->distanceSquared($event->getBlock()->getPosition()) <= $radius * $radius){
                        self::magicDamage($enemy, (float)$entry["value"] * $level);
                    }
                }
                // Wiki: explosion around blocks you break destroys blocks
                // (Detonate up to 3x3x3, Atomic up to 7x7x7, scaled by
                // level). Bedrock/obsidian survive (Obsidian Destroyer is
                // the obsidian answer). Drops are real block drops; Auto
                // Smelt applies to Detonate-destroyed blocks ONLY with Fuse.
                $half = $id === "atomic_detonate" ? min(3, $level) : 1;
                $center = $event->getBlock()->getPosition();
                $world = $player->getWorld();
                $tool = $player->getInventory()->getItemInHand();
                $smelt = isset($toolEnchants["auto_smelt"]) && isset($toolEnchants["fuse"]);
                for($dx = -$half; $dx <= $half; $dx++) for($dy = -$half; $dy <= $half; $dy++) for($dz = -$half; $dz <= $half; $dz++){
                    if($dx === 0 && $dy === 0 && $dz === 0){ continue; }
                    $bx = (int)$center->x + $dx; $by = (int)$center->y + $dy; $bz = (int)$center->z + $dz;
                    $block = $world->getBlockAt($bx, $by, $bz);
                    $tid = $block->getTypeId();
                    if($tid === BlockTypeIds::AIR || $tid === BlockTypeIds::BEDROCK || $tid === BlockTypeIds::OBSIDIAN){ continue; }
                    foreach($block->getDrops($tool) as $drop){
                        if($smelt){
                            $name = CosmicMiningRules::smeltResultName($drop->getName());
                            $smelted = $name === "Iron Ingot" ? VanillaItems::IRON_INGOT() : ($name === "Gold Ingot" ? VanillaItems::GOLD_INGOT() : ($name === "Copper Ingot" ? VanillaItems::COPPER_INGOT() : null));
                            if($smelted !== null){ $smelted->setCount($drop->getCount()); $drop = $smelted; }
                        }
                        $world->dropItem(new Vector3($bx + 0.5, $by + 0.5, $bz + 0.5), $drop);
                    }
                    $world->setBlockAt($bx, $by, $bz, VanillaBlocks::AIR());
                }
            }elseif($entry["kind"] === "obsidian_break"){
                // Wiki: instantly break obsidian. Instant-break itself is
                // CosmicMiningListener; no XP bonus (wiki publishes none).
                return;
            }elseif($entry["kind"] === "xp_bonus"){
                $player->getXpManager()->addXp(self::mcmmoXp($plugin, $player, max(1, (int)round(5.0 * (float)$entry["value"] * $level))));
            }
        }
    }
}
