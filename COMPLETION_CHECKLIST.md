# OriginalNetwork — Completion Checklist

Master checklist for completing the OriginalNetwork Bedrock network
(Axolotl-PM 5.51.3, API 5.0.0, PHP 8.4, Bedrock 1.26.60).
Solo-first Bedrock PvP/Factions, CosmicPE-inspired. Source only; no live
PHAR, worlds, or player data are touched from this workspace.

Status legend: NOT STARTED / IN PROGRESS / IMPLEMENTED (code done) /
TESTED (automated test passed) / LIVE-VERIFIED (only after a real server
run + Bedrock client — impossible from this VM, leave unverified).

## 0. Environment / testing
- [x] PHP availability checked on this VM — NOT INSTALLED (`php: command not found`, checked 2026-12-08). `apt-get update` was started 2026-12-08 ~15:49 GMT to try installing php-cli; result pending. Repo AGENTS.md says use bundled `../bin/php/php.exe` + `../tools/composer.phar` + `../dev-pipeline.ps1` (Windows server paths, not available here).
- [ ] `php -l` on every changed file — blocked until a PHP runtime is available.
- [ ] Existing suite `tests/run.php` + `phpunit.xml` run — blocked (no PHP; composer install for phpunit not yet attempted).
- [ ] Live server verification — NOT STARTED (needs user's Windows server + Bedrock client + dev-pipeline.ps1).

## 1. ChatGPT-confirmed bugs (7) — IMPLEMENTED
- [x] Bot healing `instanceof` item class — `src/Bots/BotMatchService.php`
- [x] 5v5 pearl slot 1 — `src/Bots/BotTeamMatchService.php`
- [x] Miner `%4` → `%8` — `src/Factions/FactionCampaignService.php`
- [x] Outpost floorY — `src/Factions/FactionCampaignService.php`, `src/Factions/AiFactionDirector.php`
- [x] Central EOTW `AdminControlService::startEotw()` — `src/Factions/AdminControlService.php`, `src/Commands/NetworkCommand.php`, `src/UI/MenuService.php`
- [x] Siege TNT 4.0-block proximity — `src/Factions/FactionCampaignService.php`
- [x] Cannon air validation — `src/Factions/FactionCampaignService.php`
- [ ] TESTED — no PHP on this VM yet.

## 2. Enchantments
- [x] `CosmicGSetProcListener::tryDefinitionProc()` added, delegates to `EnchantmentProcEngine::tryTrigger()`; `proc()` uses catalogue chance/cooldown when a live definition exists — `src/Enchantments/CosmicGSetProcListener.php`
- [x] Mojibake `§` fixed: 1x `CosmicGSetProcListener.php`, 41x `CosmicEnchantService.php`, 130x `FactionCampaignService.php` (triple-encoded), 7x `FactionCommand.php`, 13x `FactionService.php`, 1x `FactionSpawnerService.php`, 10x `FactionTerritoryService.php`; lone invalid UTF-8 byte in `CosmicSetCommand.php:39` fixed. All `src/` files now valid UTF-8. NOTE: `FactionCampaignService.php` still contains other triple-encoded punctuation (em-dashes etc.) — cosmetic only, not fixed.
- [x] Catalogue JSON: `phoenix` made live (low_health, 0.03 +0.005/lv, 60s cd, magnitude 0.35 — values from the discarded config version); `disarmor` live (on_hit 0.04/12s, matches hardcoded G-set proc); `virus` live (on_hit 0.16/10s, matches hardcoded proc); `longbow` marked live (passive multiplier already in G-set code); `snipe` entry added (was missing entirely; elite, max 5, on_hit damage_boost). Count 227 → 228. `implemented_subset` stays 77, so the Main gate is unaffected. — `resources/cosmic-enchantments.json`
- [x] Arrow Lifesteal: `CosmicCombatListener` now resolves the Arrow's owner and rolls `arrow_lifesteal` from their held bow (previously dead — weapon loop is Player-only, damager is the Arrow).
- [x] Cooldown-key collision fixed: `guardians`/`enlighted`/`angelic` excluded from the generic `CosmicCombatListener` armor loop (they are handled by `CosmicGSetProcListener` with entity-ID keys).
- [ ] IN PROGRESS — Soul/Heroic/Mastery acquisition: no voucher tiers exist in the enchanter (`COSTS` only simple/unique/elite/ultimate/legendary; codec `readVoucher` regex only those 5). Heroic prerequisites in `apply()` are therefore unreachable, and only 65/77 (now ~69/77 with the newly-live entries) are redeemable. Fix: add soul/heroic/mastery voucher tiers + codec support.
- [ ] IN PROGRESS — Config-only enchants (23 in `resources/config.yml` `enchantments.catalog`, e.g. cringe, vampiric, frostbite, overload, celestial, guardian) are in the gameplay `EnchantmentCatalog` (merged in Main) but invisible in `/ces list/search/info`, which only reads the cosmic JSON. Fix: make `getCosmicCatalog()` return the merged catalogue.
- [ ] NOT STARTED — `drunk` (no handler, only loadouts) and `anti_silence` (no catalogue entry, only loadouts): implement or explicitly remove with a note here. `natures_wrath` alias: no catalogue entry — add entry or remove from loadouts.
- [ ] NOT STARTED — Loadout levels over max: blessed 5/max 4, vampire 4/3, deathbringer 4/3, molten 5/4, trap 5/3, rage 7/6, enrage 5/3, longbow 5/4, snipe 5 (now max 5 — OK), plus aliases. Fix: clamp in `CosmicLoadoutService::createLoadout()` and correct the literal values.
- [ ] NOT STARTED — Damage stacking single-owner + cap: verify/fix in `CosmicCombatListener` (no single owner, no cap recorded by auditor).
- [ ] NOT STARTED — Cooldown cleanup wiring: `EnchantmentProcEngine::clearPlayer()` exists but has zero callers; `CosmicGSetProcListener::$teleblockedUntil` never pruned. Fix: `PlayerListener` quit handler clearing proc-engine + G-set cooldowns for the leaving UUID.
- [ ] NOT STARTED — Combat listener tests (new tests for proc engine / combat listener / G-set procs).
- [ ] NOT STARTED — G-set vs catalogue single source of truth audit for every remaining hardcoded proc (rage/execute/deathbringer/lifesteal/vampire/trap/teleblock/divine_immolation/cleave/blessed/enrage/shockwave/smoke_bomb/yijki_revenge/valor/overload/gears/springs/fall-damage): `/ces info` must agree with actual rates.
- [ ] NOT STARTED — NPC weapon procs mostly missing; passive coverage partial; KOTH set bonus half-implemented; dead lore markers `[ONHEROICARMOR:1]`/`[ONMASK:]`/`[ONKILLTRACKER:0]`; mining `haste`/`auto_sell` gaps; `redeem()` success/destroy hardcoded (45–100 / 0–25).

## 3. Bots / Practice / Matchmaking
- [ ] NOT STARTED — `PlayerTendencyTracker::recordRetreat()` never called; aggression biased (~0.75 recorded vs ~0.32 true).
- [ ] NOT STARTED — `BotTargetScorer` distanceSquared dominates beyond ~5 blocks; focus-fire `+90` in `findTarget()` inverts scorer −5 bonus. (Test in `tests/run.php:141–146` masks it.)
- [ ] NOT STARTED — `BotCombatBrain` no hysteresis/state; deterministic attack only Tank ≥0.70 / Attacker ≤0.35, Support/Defender none; reach/CPS re-rolled every tick.
- [ ] NOT STARTED — Pathfinder Y-heuristic inadmissible (~3.4x overestimate), `maxExpanded` 140–160 vs 1,445-cell grid, silent partial-path fallback, goal not force-added walkable.
- [ ] NOT STARTED — Team movement duplicated vs `BotMovementPlanner` (team ~40% faster); `BotFormation` lateral/right offset sign NOT verifiable in code — do NOT change on speculation, needs in-game test.
- [ ] NOT STARTED — Team `spawnBot` heals slots 2–6 then overwrites slot 6 with Swiftness (4 heals not 5); `/testwar` message lists only 4 of 9 archetypes; team heal detection fragile.
- [ ] NOT STARTED — `EloCalculator::calculateDraw()` dead (no DRAW status/timer); `PracticeMatchService::handleDeath()` picks first opposing participant (correct only for 1v1 duels today); `MatchStatus::STARTING` never assigned; only NoDebuff kit; no team/FFA modes.
- [ ] NOT STARTED — Bots must not walk backwards constantly / fall to deaths / stand idle — fix movement/pathfinding/retreat logic (see items above).
- [ ] NOT STARTED — Ranked + unranked queues, parties/teams/invitations, kits/arenas, ELO/stats/leaderboards, spectating + match management — verify against docs, finish gaps.

## 4. Factions
- [ ] NOT STARTED — Stockpile unbounded (rate bounded only, no cap; gold/diamonds no sink; iron×2 in war strength, ratio gate 0.62–1.65).
- [ ] NOT STARTED — Relations never decay/break; AI vs player diplomacy disconnected; player diplomacy no decline/cancel/break, no history record on accept, ally→enemy allowed directly.
- [ ] NOT STARTED — Player outposts pay owner with 0 present; primary is arbitrary `array_keys($present)[0]`.
- [ ] NOT STARTED — `FactionDiplomacyService` request store overwrites/stale; no decline/cancel.
- [ ] NOT STARTED — Corrupt JSON saves throw and block plugin load — standardise on backup+clean-start (pattern already in `ServerHistoryService` / `SocialSimulationService`). Affected: `AiFactionDirector`, `EconomyService`, `FactionDiplomacyService`, `FactionOutpostService`, `FactionProgressionService`, `FactionSpawnerService`, `FactionTerritoryService`, `FactionTrustService`, `FactionWarService`; backup-but-still-throws in `FactionRecruitmentService`; silent overwrite in `AdminControlService`; roster regen in `FactionCampaignService::loadRoster()`.
- [ ] NOT STARTED — Organic drama permanently shrinks rosters to 4-member floor, no recruitment back; LFF broadcast only; unseeded `random_int`/`array_rand`; celebrity lines generic.
- [ ] NOT STARTED — EOTW remaining: loot waves (`eotw_loot_wave_cap` 24 never read, not settable), no loot waves, no final war trigger (director tick returns unless ACTIVE), no `/network eotw status`/`schedule`/dry-run, no PRESEASON/RESET_PENDING states, season-number bug (eotw stop → ACTIVE increments season). Do NOT implement automatic world deletion/reset (must stay manual, per docs).
- [ ] NOT STARTED — `FactionWarService` kill-scoring only, no declare/end/decay; recruitment applications never expire, kick requires online target; trust boolean only, no vetting states, offline grant/revoke impossible.
- [ ] NOT STARTED — `SocialSimulationService::adjustReputation()` zero callers so reputation stuck at 50, rep-gated branches unreachable, two divergent reputation stores, celebrity `nebula_kings` ≠ real AI faction ID `nebulakings`; `placeBounty()` zero callers, `issueGrudge()` overwrites, no escrow/payout; mercenaries/insider/spy/escrow absent.
- [ ] NOT STARTED — `StrategicAiGateway::extractText()` handles OpenAI shape only, Gemini likely fails silently, model defaults unvalidated; `ai_raids` control has no getter/zero readers, offline protection not checked at raid/claim mutation boundary.
- [ ] NOT STARTED — SOTW + land rush, Warzone/drops/events, envoys/KOTH/bosses/Space dungeons — verify against docs, finish gaps.

## 5. Main / Commands / Economy / Player / Storage / UI / World
- [ ] IN PROGRESS — `EconomyService` constructed in `Main.php:175` outside the try/catch ending ~164; JSON-backed services at 166–186 share that exposure. Fix: move inside guarded construction.
- [ ] NOT STARTED — Duplicate alias `hub` (`MenuCommand` ["hub","gui"] vs `SpawnCommand` ["hub"], menu registered first).
- [ ] NOT STARTED — Missing `testPermission()` in `MoneyCommand`, `SpawnCommand`, `WildCommand`.
- [ ] NOT STARTED — `/f testwar stop` vs `/testwar stop` call different methods (`stop()` vs `stopTemporaryWar()`).
- [ ] NOT STARTED — Config hygiene: many defined keys never read (`network.display-name`, `network.development-mode`, practice defaults, `bots.maximum-active-per-battle`, bot CPS/reach keys, `enchantments.enabled`/`default-cooldown-seconds`, factions enabled/persistent/instanced/initial-team-size); `factions.maximum-members` defaults disagree (15 vs 30); root `config.yml` stale duplicate; `resources/generated-config.yml` is `{}` with no generator; `mergeMissingConfigDefaults()` depends on `yaml_parse()` (PECL, not guaranteed).
- [ ] NOT STARTED — Economy earn loop: earning only via shop sell and Auto Sell, wallets start $0, no quests/auction/trade/mercenary escrow (only word "escrow" in `NetworkCommand.php:79`); `transfer()`/`administer()`/`purgeFaction()` save unguarded.
- [ ] NOT STARTED — Shop menu label "Shop & Trading" but no trading.
- [ ] NOT STARTED — `PlayerDataService` two-method stub, no quit handler/flush; `PlayerListener` join DB failure unguarded; dead tables/columns (`faction_profiles`, `matches`, `bot_profiles`, `player_enchants` CRUD zero callers, `practice_match_results` written never read); `Database` unchecked SQLite3/PRAGMA, `close()` double-callable; `JsonFileStore` no read path.
- [ ] NOT STARTED — UI: menu copy overpromises 298 agents / derp features; control-panel reopen loop; README omits Shop button and faction menu buttons; leather-set price hardcoded.
- [ ] NOT STARTED — `PracticeArenaBuilder::buildDerpArena()` builds no water/firing slits/rescue gate, 4-wide cell not 1-wide, `getDerpCenter()` spawn+64X no bounds/loaded check, static `$built` never invalidated, `buildPractice()` bare 25×25 pad unused by ranked duels, `WorldRegistry` lists `lobby` but nothing ever loads it, `ensureLoaded()` always Flat.
- [ ] NOT STARTED — Stale version strings (`NetworkCommand.php:377` 0.12.13 vs plugin.yml.build 0.12.37 vs README v0.12.36); usage strings omit implemented subcommands in `NetworkCommand`/`FactionCommand`/`EnchantCommand`; `FactionCommand` `join` case just refuses.
- [ ] NOT STARTED — `tools/validate-source.php` never compares config defined-vs-read, no unregistered-tasks check, no alias/permission checks; default report path `dev-scaffolds/migration-audit.json` in a directory that does not exist.
- [ ] NOT STARTED — Main log line hardcodes "227 official CosmicPE entries" (now 228 after `snipe` added).

## 6. Known discrepancies / decisions recorded
- AI faction count: code has 20 AI factions / 298 roster; brief target is ~15 factions with 30–50 active bots. DECISION PENDING — do not silently change the count; reconcile in checklist with a reasoned decision before changing.
- Blue-team wipe defeat: FALSE POSITIVE (ChatGPT-verified 2026-12-08) — blue is player + 4 bots, match ends on player death, solo clutch is intentional. Do NOT implement.
- Siege TNT distance: ~5 blocks from wall, not 11 (camp 14 forward, wall 6 forward, TNT 3 back from camp); mid-air detonation claim unconfirmed — needs in-game siege test.
- Outpost 9x9 air check at Y-1 is deliberate (builds own stone-brick platform in empty area) — fix coordinate system first, do not simply reverse the check.
- Target scorer "nearest-only beyond 5 blocks" was overstated — other terms can still change the result; needs multi-enemy testing before changing weighting.
- `src/Enchantments/CringeArrow.php` is the ONLY file using `pocketmine\network\...` (EntityIds, EntityMetadataCollection, EntityMetadataProperties, CacheableNbt) — Axolotl network-API compatibility risk. NOT touched in this pass; verify those types against Axolotl 5.51 source before touching it.
- API rule: every new `pocketmine\` call must already exist elsewhere in this repo or be verified in apidoc.pmmp.io / axolotl-pm/PocketMine-MP source. Unverified calls must be listed in the final report.
- No PHP on this VM yet — no test has passed here; nothing is LIVE-VERIFIED.

## 7. Commits (local only — no push authorised)
- (pending) Batch 1: 7 ChatGPT-confirmed fixes.
- (pending) Batch 2: enchantment P0/P1 — tryDefinitionProc, catalogue JSON, mojibake/UTF-8, arrow lifesteal, cooldown exclusion.
- (pending) Batch 3: checklist + subsequent batches as completed.
