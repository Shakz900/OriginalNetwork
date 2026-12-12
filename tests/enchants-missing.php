<?php

declare(strict_types=1);

/**
 * Missing-enchants unit tests — run standalone: php tests/enchants-missing.php
 * (NOT included by tests/run.php; do not run the full suite from here.)
 *
 * Covers the three blocked/missing enchants from
 * docs/ENCHANT-VERIFICATION-2026-12-11.md (Blood Lust, Rot and Decay,
 * Lucky) and the systems they needed: BleedService (bleed DoT),
 * DecayService (decayed ground + Rotten Corpses), LuckyRules /
 * CrateCatalog::roll (crate/lootbox roll bonus). The live layers (Main
 * wiring, listeners, passive task) need a PocketMine server, so they
 * are covered by the Axolotl server load test instead.
 *
 * Every number asserted here is a PLUGIN DESIGN DECISION (the wiki
 * publishes no numbers for any of these three) — see
 * docs/MISSING-ENCHANTS-2026-12-11.md.
 */

use Network\Core\Economy\CrateCatalog;
use Network\Core\Enchantments\BleedService;
use Network\Core\Enchantments\BloodLustRules;
use Network\Core\Enchantments\CosmicEnchantEffectCalculator;
use Network\Core\Enchantments\CosmicEnchantEffectRegistry;
use Network\Core\Enchantments\DecayService;
use Network\Core\Enchantments\LuckyRules;
use Network\Core\Enchantments\RotAndDecayRules;

require_once __DIR__ . '/../src/Enchantments/BleedService.php';
require_once __DIR__ . '/../src/Enchantments/BloodLustRules.php';
require_once __DIR__ . '/../src/Enchantments/RotAndDecayRules.php';
require_once __DIR__ . '/../src/Enchantments/DecayService.php';
require_once __DIR__ . '/../src/Enchantments/LuckyRules.php';
require_once __DIR__ . '/../src/Economy/CrateCatalog.php';
require_once __DIR__ . '/../src/Enchantments/CosmicEnchantEffectRegistry.php';
require_once __DIR__ . '/../src/Enchantments/CosmicEnchantEffectCalculator.php';

if(!function_exists("check")){
    function check(bool $condition, string $message) : void{
        if(!$condition){
            throw new RuntimeException("FAILED: " . $message);
        }
        echo "PASS: " . $message . PHP_EOL;
    }
}

// ---- Bleed: damage over time with the recorded numbers ----
BleedService::reset();
check(BleedService::damagePerTick(1) === 0.5, "bleed: 0.5 HP/tick at L1");
check(BleedService::damagePerTick(3) === 1.5, "bleed: 1.5 HP/tick at L3");
check(BleedService::damagePerTick(6) === 3.0, "bleed: 3.0 HP/tick at L6");
check(BleedService::damagePerTick(0) === 0.0, "bleed: no damage at level 0");

BleedService::apply("player:aaa", 3, 1000, "player:bbb", 0);
check(BleedService::isBleeding("player:aaa"), "bleed: target is bleeding after apply");
check(BleedService::level("player:aaa") === 3, "bleed: level recorded as 3");
check(BleedService::secondsRemaining("player:aaa", 1000) === 5, "bleed: 5s duration");
check(BleedService::tick(1000) === [], "bleed: no damage in the apply second");
$due = BleedService::tick(1001);
check(count($due) === 1 && $due[0]["damage"] === 1.5 && $due[0]["key"] === "player:aaa", "bleed: 1.5 HP due at t+1s");
check(BleedService::tick(1002)[0]["damage"] === 1.5, "bleed: 1.5 HP due at t+2s");
check(BleedService::tick(1003)[0]["damage"] === 1.5, "bleed: 1.5 HP due at t+3s");
check(BleedService::tick(1004)[0]["damage"] === 1.5, "bleed: 1.5 HP due at t+4s");
check(BleedService::tick(1005) === [], "bleed: expired at t+5s, no more damage");
check(!BleedService::isBleeding("player:aaa"), "bleed: state pruned on expiry");

// ---- Bleed: refresh rule (duration resets, max level wins, no stacking) ----
BleedService::reset();
BleedService::apply("player:aaa", 2, 2000, "player:bbb", 0);
BleedService::apply("player:aaa", 4, 2001, "player:ccc", 2); // second source, higher level
check(BleedService::level("player:aaa") === 4, "bleed refresh: level rises to max (4)");
check(BleedService::secondsRemaining("player:aaa", 2001) === 5, "bleed refresh: duration resets to full 5s");
check(BleedService::deepBleedLevel("player:aaa") === 2, "bleed refresh: Deep Bleed level captured from source");
$due = BleedService::tick(2002);
check(count($due) === 1, "bleed refresh: multiple sources do NOT stack into multiple damage events");
check($due[0]["damage"] === 2.0, "bleed refresh: one tick at the max level (2.0 HP)");
BleedService::apply("player:aaa", 1, 2002, "player:ddd", 0); // lower re-apply
check(BleedService::level("player:aaa") === 4, "bleed refresh: lower re-apply does not lower the level");
check(BleedService::secondsRemaining("player:aaa", 2002) === 5, "bleed refresh: lower re-apply still refreshes duration");

// ---- Bleed: removal on death ----
BleedService::remove("player:aaa");
check(!BleedService::isBleeding("player:aaa"), "bleed: remove() clears state (death cleanup)");

// ---- Blood Lust: heal only on a bleeding target, recorded numbers ----
check(BloodLustRules::radius() === 7.0, "blood lust: 7-block radius (wiki 7x7)");
check(BloodLustRules::healPerTick(1, 0) === 1.0, "blood lust: 1.0 HP/tick at L1");
check(BloodLustRules::healPerTick(3, 0) === 3.0, "blood lust: 3.0 HP/tick at L3");
check(BloodLustRules::healPerTick(6, 0) === 6.0, "blood lust: 6.0 HP/tick at L6");
check(BloodLustRules::healPerTick(0, 0) === 0.0, "blood lust: no heal at level 0");
check(BloodLustRules::deepBleedMultiplier(0) === 1.0, "blood lust: no Deep Bleed, no multiplier");
check(BloodLustRules::deepBleedMultiplier(4) === 3.0, "blood lust: Deep Bleed IV triples the heal (up to 200% more)");
check(BloodLustRules::deepBleedMultiplier(6) === 3.0, "blood lust: Deep Bleed multiplier caps at 3x");
check(BloodLustRules::healPerTick(2, 4) === 6.0, "blood lust: L2 + Deep Bleed IV heals 6.0 HP/tick");
check(BloodLustRules::healPerTick(6, 6) === 18.0, "blood lust: L6 + Deep Bleed VI heals 18.0 HP/tick (capped)");

// Blood Lust does nothing on a non-bleeding target: no bleed state means
// no bleed tick event, and the heal path is driven only by bleed ticks.
BleedService::reset();
check(BleedService::tick(3000) === [], "blood lust: no bleed tick event for a non-bleeding target, so no heal fires");
BleedService::apply("player:aaa", 1, 3000, "player:bbb", 0);
$due = BleedService::tick(3001);
check(count($due) === 1, "blood lust: a bleeding target produces the tick event the heal fires from");
check(BloodLustRules::healPerTick(3, (int)$due[0]["deepBleedLevel"]) === 3.0, "blood lust: heal follows the bleed tick (3.0 HP at L3, no Deep Bleed)");

// ---- Rot and Decay: recorded numbers ----
check(RotAndDecayRules::decayRadius(1) === 4.0, "rot/decay: radius 4 at L1 (3+level)");
check(RotAndDecayRules::decayRadius(10) === 13.0, "rot/decay: radius 13 at L10");
check(RotAndDecayRules::decayHealthDamagePerSecond(4) === 2.0, "rot/decay: 2.0 HP/s on decayed ground at L4");
check(RotAndDecayRules::decayDurabilityPerSecond(4) === 4.0, "rot/decay: 4 durability/s on decayed ground at L4");
check(RotAndDecayRules::corpseLifetimeSeconds(1) === 22, "rot/decay: corpse lasts 22s at L1 (20+2/level)");
check(RotAndDecayRules::corpseLifetimeSeconds(10) === 40, "rot/decay: corpse lasts 40s at L10");
check(RotAndDecayRules::corpseRadius(1) === 3.5, "rot/decay: corpse radius 3.5 at L1");
check(RotAndDecayRules::corpseRadius(10) === 8.0, "rot/decay: corpse radius 8 at L10");
check(RotAndDecayRules::corpseDurabilityPerSecond(4) === 8.0, "rot/decay: corpse deals 8 durability/s at L4 (2/level)");
check(RotAndDecayRules::auraIntervalSeconds() === 5, "rot/decay: aura ticks every 5s");
check(RotAndDecayRules::MAX_CORPSES_PER_WEARER === 3, "rot/decay: max 3 corpses per wearer");

// ---- Rot and Decay: decayed ground actually decays and damages ----
DecayService::reset();
$added = DecayService::decayAround("world", 0, 10, 0, 1, 4000, "player:bbb");
check($added === 49, "rot/decay: L1 aura decays 49 blocks (disc radius 4)");
check(DecayService::decayedCount() === 49, "rot/decay: 49 decayed positions tracked");
check(DecayService::isDecayed("world", 4, 10, 0), "rot/decay: edge of radius (4,10,0) is decayed");
check(!DecayService::isDecayed("world", 5, 10, 0), "rot/decay: outside radius (5,10,0) is not decayed");
check(DecayService::decayLevelAt("world", 0, 10, 0) === 1, "rot/decay: decay level recorded");
$hits = DecayService::tickForPlayer("world", 0.5, 11.0, 0.5, 4001);
check(count($hits) === 1 && $hits[0]["source"] === "decay", "rot/decay: standing on decayed ground produces decay damage");
check($hits[0]["health"] === 0.5 && $hits[0]["durability"] === 1.0, "rot/decay: L1 ground damage is 0.5 HP + 1 durability/s");
check($hits[0]["ownerKey"] === "player:bbb", "rot/decay: decay damage carries the wearer as owner");
$hits = DecayService::tickForPlayer("world", 50.5, 11.0, 50.5, 4001);
check($hits === [], "rot/decay: no damage off decayed ground");
$hits = DecayService::tickForPlayer("world", 0.5, 11.0, 0.5, 4031);
check($hits === [], "rot/decay: decayed ground expires after 30s");

// ---- Rot and Decay: Rotten Corpse spawns, damages, caps, expires ----
DecayService::reset();
$corpseId = DecayService::spawnCorpse("player:bbb", "world", 10, 20, 10, 4, 5000);
check($corpseId > 0, "rot/decay: corpse spawns on kill");
check(DecayService::corpseCount() === 1, "rot/decay: 1 corpse tracked");
$hits = DecayService::tickForPlayer("world", 10.5, 20.0, 10.5, 5001);
check(count($hits) === 1 && $hits[0]["source"] === "corpse", "rot/decay: standing on a corpse produces corpse damage");
check($hits[0]["health"] === 0.5 && $hits[0]["durability"] === 8.0, "rot/decay: L4 corpse damage is 0.5 HP + 8 durability/s");
check($hits[0]["ownerKey"] === "player:bbb", "rot/decay: corpse damage carries the killer as owner");
$hits = DecayService::tickForPlayer("world", 30.5, 20.0, 10.5, 5001);
check($hits === [], "rot/decay: no corpse damage outside the L4 radius (5 blocks)");
DecayService::spawnCorpse("player:bbb", "world", 20, 20, 20, 4, 5001);
DecayService::spawnCorpse("player:bbb", "world", 30, 20, 30, 4, 5002);
DecayService::spawnCorpse("player:bbb", "world", 40, 20, 40, 4, 5003);
check(DecayService::corpseCount() === 3, "rot/decay: 4th corpse replaces the oldest, still max 3 per wearer");
$remaining = array_column(DecayService::corpses(), "createdAt");
sort($remaining);
check($remaining === [5001, 5002, 5003], "rot/decay: the oldest corpse (t=5000) was replaced");
$hits = DecayService::tickForPlayer("world", 10.5, 20.0, 10.5, 5029);
check($hits === [], "rot/decay: corpse expires after its lifetime (28s at L4)");

// ---- Lucky: roll bonus math ----
check(LuckyRules::weightMultiplier(10, 0) === 1.0, "lucky: no bonus at level 0");
check(LuckyRules::weightMultiplier(10, 5) === 1.5, "lucky: +10% rare weight per level (L5 = 1.5x)");
check(LuckyRules::weightMultiplier(15, 10) === 2.0, "lucky: rare weights double at L10");
check(LuckyRules::weightMultiplier(40, 10) === 1.0, "lucky: common rewards (weight > 15) untouched");
check(LuckyRules::weightMultiplier(16, 10) === 1.0, "lucky: weight 16 is not rare");
check(LuckyRules::levelFromArmor(["lucky" => 4, "overload" => 1]) === 4, "lucky: level read from worn armor");
check(LuckyRules::levelFromArmor([]) === 0, "lucky: no Lucky on gear means level 0");
$weights = LuckyRules::adjustedWeights([["weight" => 30], ["weight" => 10]], 10);
check($weights[0] === 30.0 && $weights[1] === 20.0, "lucky: adjusted weights double only the rare entry");

// ---- Lucky: seeded rolls — the bonus shifts real outcomes ----
/** Deterministic rng: always picks 55% of the way through the range. */
$fiftyFivePct = static fn(int $max) : int => (int)floor($max * 0.55);
$noLucky = CrateCatalog::roll("cosmic", $fiftyFivePct, 0);
check(count($noLucky) === 3, "lucky: cosmic crate still rolls 3 rewards without Lucky");
check(($noLucky[0]["kind"] ?? "") === "item" && ($noLucky[0]["item"] ?? "") === "phantom_chestplate", "lucky: without Lucky the 55% pick lands on Phantom Chestplate (weight 15, cursor 50-65)");
$lucky = CrateCatalog::roll("cosmic", $fiftyFivePct, 10);
check(($lucky[0]["kind"] ?? "") === "item" && ($lucky[0]["item"] ?? "") === "book_voucher_legendary", "lucky: with Lucky X the same 55% pick lands on Legendary book voucher instead (rare weights doubled, boundaries shift)");
$spaceRoll = CrateCatalog::roll("space", $fiftyFivePct, 0);
check(count($spaceRoll) === 2 && ($spaceRoll[0]["kind"] ?? "") === "xp", "lucky: space crate rolls 2 rewards; the 55% pick lands on XP without Lucky");
check(CrateCatalog::roll("lootbox", $fiftyFivePct, 0) !== [], "lucky: lootbox rolls with Lucky 0");
check(CrateCatalog::roll("unknown-crate", $fiftyFivePct, 10) === [], "lucky: unknown crate rolls nothing");

// ---- Registry: the three enchants now have live kinds ----
$bloodLust = CosmicEnchantEffectRegistry::get("blood_lust");
check($bloodLust !== null && $bloodLust["kind"] === "blood_lust", "registry: blood_lust kind is blood_lust (passive-task bleed tick, not a proc)");
$rot = CosmicEnchantEffectRegistry::get("rot_and_decay");
check($rot !== null && $rot["kind"] === "rot_decay", "registry: rot_and_decay kind is rot_decay (decay service, not a proc)");
$luckyEntry = CosmicEnchantEffectRegistry::get("lucky");
check($luckyEntry !== null && $luckyEntry["kind"] === "xp_bonus", "registry: lucky keeps its xp_bonus kind (+10% XP/level) alongside the roll bonus");
check(in_array("blood_lust", CosmicEnchantEffectRegistry::kinds(), true), "registry: blood_lust is a known kind");
check(in_array("rot_decay", CosmicEnchantEffectRegistry::kinds(), true), "registry: rot_decay is a known kind");

// ---- Regression: enchants sharing the combat path still fire ----
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("boss_slayer", 2, ["victimIsBoss" => true]) === 1.1, "regression: Boss Slayer still grants +10% vs bosses at L2");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("boss_slayer", 2, ["victimIsBoss" => false]) === 1.0, "regression: Boss Slayer still grants nothing vs non-bosses");
check(CosmicEnchantEffectCalculator::damageMultiplierForProc("planetary_deathbringer", 3, []) === 2.5, "regression: Planetary Deathbringer still reaches 2.5x at L3");
check(CosmicEnchantEffectCalculator::healAmount("death_god", 3) === 16.0, "regression: Death God still heals (level+5) hearts = 16 HP at L3");
check(CosmicEnchantEffectCalculator::conditionMatches("target_bleeding", 1, ["victimBleeding" => true]), "regression: bleed-synergy condition matches real bleed state");
check(!CosmicEnchantEffectCalculator::conditionMatches("target_bleeding", 1, ["victimBleeding" => false]), "regression: bleed-synergy condition fails when the target is not bleeding");
check(CosmicEnchantEffectCalculator::conditionMatches("target_bleeding", 1, ["victimHasSlowness" => true]), "regression: bleed-synergy slowness fallback still works");
check(CosmicEnchantEffectCalculator::conditionMatches("target_bleeding", 1, []) === false, "regression: bleed-synergy condition fails with no bleed and no slowness");

echo "ALL MISSING-ENCHANT TESTS PASSED" . PHP_EOL;
