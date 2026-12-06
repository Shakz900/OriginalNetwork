# GitHub-Inspired Upgrade Pass — 2026-12-06

## Implemented in source (staged, not live-loaded yet)

- Unified the normal enchantment proc engine and legacy Cosmic/G-set proc path.
- Added a shared `tryTriggerChance()` entry point for Cosmic procs that need their own balance values.
- Both proc paths now share the same player UUID + proc ID cooldown key. This prevents the same enchant from bypassing its cooldown by being reached through a different listener.
- Preserved the existing G-set proc balance model (base chance, +2.5 percentage points per level, 75% cap) rather than silently rebasing it to the normal enchantment 35% cap.
- Added deterministic-roll regression tests for the shared cooldown namespace, expiry boundary, and chance rejection.
- Added stale/closed-entity damage cancellation in the bot listener. This addresses the observed crash path where a client attack packet arrived for a despawned Human NPC and core damage handling attempted to kill an already-closed entity.
- Applied the configured PvP knockback, vertical limit and attack cooldown to real player-v-player melee and player-owned arrow hits, not only synthetic team-bot damage events.

## Validation

- All 73 PHP source files passed `php -l`.
- The full domain test suite passed, including the new shared-proc tests.
- Built `plugins/OriginalNetwork.next.phar` with 85 runtime entries and verified that the bot listener, proc engine and G-set listener are present.
- The live server (PID 9712) and Minecraft client (PID 8188) were left running. The currently loaded plugin therefore still has the previous code; the staging PHAR is ready for the next safe server restart.

## Remaining work — not falsely marked complete

### Combat and enchantments
- Audit every catalogue entry against actual item-slot checks, trigger events and effect handlers.
- 34 Cosmic entries are currently selected for live proc metadata; 193 remain reference-only. They must be implemented with real effects and tested, not simply switched on with placeholder effects.
- Audit G-set abilities, active-skill activation, per-piece bonuses, stacking rules, cooldowns, Soul Gem costs, friendly-fire checks and event recursion.
- Port and test the relevant deterministic damage/knockback calculations against this exact Axolotl-PM build. The Go reference is not a drop-in dependency.

### Bots
- Port the useful goal-priority FSM and asynchronous pathfinding patterns from MobPlugin into the existing bot architecture.
- Test movement, sprinting, strafing, line-of-sight, retreat, healing and pathfinding in live 5v5 and 10v10 matches.
- Verify bot cleanup and stale-client attack handling under repeated spawn/despawn cycles.

### Factions and persistence
- Compare claims, allies/enemies, roles, subclaims, banks, recruitment and economy flows against the researched Factions projects.
- Measure synchronous SQLite work before adding caches or async storage; preserve current prepared statements and transactions.
- Add stress tests for faction populations and war simulations.

### Economy and network
- Add auction-house listings, expiry, listing limits, category filtering and safe economy transactions after reviewing the existing economy/menu architecture.
- Add metrics and load tests before making performance changes.

## Reference projects
- `IvanCraft623/MobPlugin`: goal-priority AI and async A* patterns.
- `DaPigGuy/PiggyCustomEnchants`: enchant metadata, rarity and proc configuration patterns.
- `BedrockMC/knockback`: deterministic damage/knockback calculation reference; port concepts only.
- `zPluginsTeam/zFactions` and `Jorgebyte/Factions`: faction feature and storage architecture checklists; low maturity means do not install wholesale.
- `Shock95/AuctionHouse`: auction-house feature reference; review GPL-3.0 obligations before copying code.
- Added catalogue-driven enchantment item-slot validation at book application time. Helmet/chestplate/leggings/boots use the installed API's actual armor-slot values; weapon/tool combinations are matched against the official slot metadata. This prevents (for example) a Bow-only enchant being applied to boots.
