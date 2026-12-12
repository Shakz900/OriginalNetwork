<?php
declare(strict_types=1);
/** Enchant-finish regression tests (2026-12-12): APPROX enchants to wiki descriptions. */
use Network\Core\Enchantments\EnchantFinishRules;
if(!function_exists('check')){
    function check(bool $c, string $m): void{ if(!$c){ fwrite(STDERR, "FAIL $m\n"); exit(1);} echo "PASS $m\n"; }
}
require_once __DIR__ . '/../src/Enchantments/EnchantFinishRules.php';

// Assassin / Shadow Assassin: up to 1.25x / 1.875x close, LESS beyond 2.
check(abs(EnchantFinishRules::assassinMultiplier(5, 0.0) - 1.25) < 1e-9, 'assassin max 1.25x point blank');
check(abs(EnchantFinishRules::assassinMultiplier(5, 0.0, true) - 1.875) < 1e-9, 'shadow assassin max 1.875x');
check(EnchantFinishRules::assassinMultiplier(5, 1.0) > 1.0 && EnchantFinishRules::assassinMultiplier(5, 1.0) < 1.25, 'assassin scales with closeness');
check(EnchantFinishRules::assassinMultiplier(5, 3.0) < 1.0, 'assassin penalty beyond 2 blocks');
check(EnchantFinishRules::assassinMultiplier(5, 5.0, true) < EnchantFinishRules::assassinMultiplier(5, 3.0, true), 'shadow penalty grows with distance');
// Ghost / Ghostly Ghost /near gating.
check(EnchantFinishRules::ghostHidden(1, true, false) && !EnchantFinishRules::ghostHidden(1, false, true), 'ghost L1 own claim only');
check(EnchantFinishRules::ghostHidden(2, false, true) && !EnchantFinishRules::ghostHidden(3, false, false), 'ghost L2 ally claim, never wilderness');
check(!EnchantFinishRules::ghostlyHidden(1, 25.0) && EnchantFinishRules::ghostlyHidden(1, 26.0), 'ghostly L1 beyond 25');
check(EnchantFinishRules::ghostlyHidden(2, 51.0) && !EnchantFinishRules::ghostlyHidden(3, 100.0) && EnchantFinishRules::ghostlyHidden(3, 101.0), 'ghostly 50/100 ranges');
// Opening Combo entering combat.
check(EnchantFinishRules::openingComboShouldProc(null, null, 1000), 'opening combo first combat procs');
check(!EnchantFinishRules::openingComboShouldProc(995, null, 1000), 'opening combo no proc mid-combat');
check(!EnchantFinishRules::openingComboShouldProc(900, 970, 1000), 'opening combo 60s cooldown');
check(EnchantFinishRules::openingComboActive(1000, 1000, 1004) && !EnchantFinishRules::openingComboActive(1000, 1000, 1006), 'opening combo 5s window');
check(abs(EnchantFinishRules::openingComboMultiplier(5) - 1.10) < 1e-9, 'opening combo +2%/level');
// Aegis per-attacker.
check(EnchantFinishRules::aegisMultiplier('aegis', 5, ['a','b','c'], 'c') === 1.0, 'aegis within threshold full damage');
check(EnchantFinishRules::aegisMultiplier('aegis', 5, ['a','b','c','d'], 'd') === 0.5, 'aegis beyond threshold halved');
check(EnchantFinishRules::aegisMultiplier('aegis', 5, ['a','b','c','d'], 'a') === 1.0, 'aegis first attacker never reduced');
check(EnchantFinishRules::aegisMultiplier('holy_aegis', 6, ['a','b'], 'b') < 1.0 && EnchantFinishRules::aegisMultiplier('holy_aegis', 6, ['a','b','c'], 'c') < EnchantFinishRules::aegisMultiplier('holy_aegis', 6, ['a','b'], 'b'), 'holy aegis scales with extra attackers');
// Set negation exact.
check(abs(EnchantFinishRules::setNegateMultiplier(0.8, 0.5) - 0.9/0.8) < 1e-9, 'set negate restores half the negation exactly');
check(EnchantFinishRules::setNegateMultiplier(1.0, 0.5) === 1.0, 'set negate no-op without set bonus');
check(EnchantFinishRules::infiniteLuckNegates(1, 'yeti') && !EnchantFinishRules::infiniteLuckNegates(1, 'supreme') && EnchantFinishRules::infiniteLuckNegates(5, 'dimensional_traveler'), 'infinite luck specialty tiers');
// Skill Swipe steal cap, Poltergeist chance.
check(EnchantFinishRules::skillSwipeAmount(5, 100) === 10 && EnchantFinishRules::skillSwipeAmount(5, 3) === 3, 'skill swipe steals capped by victim XP');
check(abs(EnchantFinishRules::poltergeistNegateChance(3) - 0.45) < 1e-9, 'poltergeist negate chance capped');
// Source guards: live wiring present, fake paths gone.
$disp = file_get_contents(__DIR__ . '/../src/Enchantments/CosmicEnchantDispatcher.php');
check(str_contains($disp, 'setNegateMultiplier') && !str_contains($disp, 'approximate it as bonus damage'), 'dispatcher exact set negation wired');
check(str_contains($disp, 'getCurrentTotalXp') && str_contains($disp, 'setCurrentTotalXp'), 'skill swipe real XP transfer wired');
check(str_contains($disp, 'FOCUSING') && str_contains($disp, 'DustParticle'), 'target tracking pink arrow visual wired');
check(str_contains($disp, 'getDrops($tool)') && str_contains($disp, '"fuse"'), 'detonate destroys blocks, fuse gates smelt');
$mine = file_get_contents(__DIR__ . '/../src/Enchantments/CosmicMiningListener.php');
check(str_contains($mine, 'onObsidianClick') && str_contains($mine, 'LEFT_CLICK_BLOCK'), 'obsidian destroyer instant break wired');
$near = file_get_contents(__DIR__ . '/../src/Commands/NearCommand.php');
check(str_contains($near, 'ghostHidden') && str_contains($near, 'ghostlyHidden') && str_contains($near, 'claimAt'), 'near ghost territory/range gating wired');
$gset = file_get_contents(__DIR__ . '/../src/Enchantments/CosmicGSetProcListener.php');
check(str_contains($gset, 'poltergeist') && str_contains($gset, 'SLOWNESS'), 'nature wrath snare + poltergeist immunity wired');
echo "PASS enchants-finish complete\n";
require_once __DIR__ . '/../src/Enchantments/SkillXpService.php';
use Network\Core\Enchantments\SkillXpService;
SkillXpService::resetForTests();
check(SkillXpService::grant('u1','gathering',100,0) === 100, 'skill xp base grant');
check(SkillXpService::grant('u1','gathering',100,5) === 150, 'skilling +10%/level skill xp');
check(SkillXpService::xp('u1','gathering') === 250 && SkillXpService::level('u1','gathering') === 1, 'skill xp ledger + level');
