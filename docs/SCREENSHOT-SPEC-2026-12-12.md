# Screenshot spec — 2026-12-12 (Checkpoint 1.1)

Refs: `docs/reference/cosmic-ref-01..10-2026-12-12.jpg` (Shaakir: "Ours
should also look like this and have all these" / "Colours everything fonts").

## ref-01 Loot tables — DONE
`LootboxCatalog` (Random 18 / Jackpot 10 / Bonus 2, exact names/colours,
`* Nx Item (Right Click)` display, roll 5+1+2) + `LootboxService`
right-click consumables granting real items/money/title via existing
makers. Cosmo-Slot tickets credit real money; Love Title persisted.

## ref-02 Combat proc chat — DONE (wired procs)
`CombatProcMessages` exact formats: damage-boost, Blood Lust heal,
NEUTRALIZE, Pet Exp, MARK OF THE BEAST, mask-proc per piece. Wired:
Blood Lust (passive task), Mark of the Beast + Neutralize (dispatcher).
Pet Exp / mask / +150% formatters exist; their proc sites do not yet
send them (recorded gap, Checkpoint 2).

## ref-03..09 God armour lore — DONE
Tier colours corrected from screenshots: Heroic §d, Soul §c, Mastery §4,
Legendary §6, Ultimate §e, Elite §b, Unique §a, Simple §7. Layout:
grey vanilla → blank + Dyed → customs high→low → italic-gold flavour →
armour stat block (+N Armor Value / durability / §4 stronger than
diamond) → kept lines → Souls/slots/Forged By/PROTECTED/PROTECTED
(*HOLY*)/SEMI CORRUPTED. Single MASKS ATTACHED line, ITEM MOD line,
Armor/Anti M-Kit crystal lines with set colours, multi-set armor
crystal (≤3, bonuses summed), both crystal kinds coexist, Ancient/
Mutant crystal bonuses, belt/amulet/backpack [N/A] socket lines,
Forged By written by AI gear-maker. Leather cosmic pieces defend as
diamond in combat (bridge in CosmicCombatListener).

## ref-10 Leviathan + Soul Mode — DONE
Leviathan, Emperor of the Ruins in boss rotation (3255 HP from shot,
minion waves ≤4, boss bar real health %, boss scoreboard Health /
Damage Dealt / Minions, per-player damage ledger). Not on wiki boss
table — screenshot is spec, wiki gap recorded. Soul Mode: click Soul
Gem toggles, exact ON message, drains 1 soul/5s, auto-off when out.
Soul Gem cap 10000, name `§cSoul Gem §6[N]`.

## Gaps (honest)
- Name symbols/multi-colour/[count] renaming for all gear: not done.
- Pet Exp / mask-proc / +150% chat send sites: formatters only.
- Live Bedrock verification: NOT done (needs Shaakir's client).
