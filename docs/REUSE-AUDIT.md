# OriginalNetwork third-party reuse and development integration audit
Date: 2026-12-06
Target runtime: Axolotl-PM 5.51.3, PHP 8.4.28, Bedrock protocol 26.60
Project distribution: proprietary. Do not bundle GPL code without an explicit licensing decision.

## Executive decisions

- Do not install a second factions, raids, economy, enchantments or combat authority alongside OriginalNetwork. The existing plugin already owns those systems.
- Use permissively licensed repositories as audited references and port isolated code only when there is a specific missing feature and a tested compatibility case.
- Keep the current A* pathfinder. A real premature-arrival defect was found and fixed; adding a second navigation engine would create duplicate path state and extra runtime cost.
- MobPlugin is a useful AI architecture reference, but it is pre-release and depends on GPL Pathfinder. Do not bundle it.
- InvMenu and Pathfinder are GPL-3.0. Do not copy or shade them into the proprietary PHAR without a licensing decision.
- Customies is a credible MIT option for genuine custom items/blocks/entities, but the server has no matching Bedrock resource pack yet.
- LootTable 1.0.3 is a small MIT virion worth an isolated trial for configurable envoy/vault loot. It has low adoption and has not been added to runtime.
- libPiggyEconomy and libasynql are useful optional libraries, but neither justifies replacing the existing wallet/database without a concrete integration requirement or measured bottleneck.
- No external gameplay plugin was installed into the live server. The source clones and downloaded PHARs remain isolated in `dev-research/`.

## Repository audit

| Repository | Snapshot / compatibility | Licence | Decision |
|---|---|---|---|
| IvanCraft623/MobPlugin | Axolotl dependency ^5.51.2; PHP ^8.2; last inspected commit ca1fa96 (2026-11-23); no stable release | Apache-2.0, but depends on Pathfinder | Reuse its goal-priority FSM, navigation and stuck-recovery architecture as a design reference. Do not bundle its GPL Pathfinder dependency into OriginalNetwork. |
| IvanCraft623/Pathfinder | API 5.0; PHP 8.1; last inspected commit 55d9d6c (2026-11-06); requires ext-igbinary | GPL-3.0 | Not bundled in proprietary OriginalNetwork. Existing project A* remains the navigation engine. |
| Muqsit/InvMenu | v4.7.5; PM API >=5.51.0; last inspected commit 446a26c (2026-11-02) | GPL-3.0 | Excellent API fit, but excluded from the proprietary PHAR. Current MenuService already uses native Bedrock forms. |
| DaPigGuy/PiggyFactions | v2.1.0; API 5.3.0; last inspected commit b715765 (2024-04-24) | Apache-2.0 | Reference for role permissions, diplomacy, UUID persistence, economy adapters and SQL patterns. Too old and too overlapping to install as a second factions plugin. |
| qingzen/PiggyCustomEnchants-PM5 | v3.1.0; API 5.3.0; last inspected commit 138bae3 (2023-10-10); Customies integration | Apache-2.0 | Reference only. Its age and dependency do not justify replacing the existing 77 implemented Cosmic effects. |
| DaPigGuy/libPiggyEconomy | Virion 3.0.3; API 5.0; last inspected commit c149d14 (2026-02-11) | Apache-2.0 | Optional adapter if external economy-provider interoperability is required. Internal wallet and faction bank remain authoritative. |
| poggit/libasynql | Virion 4.2.3; API 5.0; last inspected commit 0cb1cb8 (2026-02-08) | Apache-2.0 | Strong future async SQL option. Current Database uses direct SQLite3 and wallet persistence is JSON-backed; a migration requires a full async data-layer rewrite and persistence plan. |
| kostamax27/LootTable | Virion 1.0.3; API 5.5.0; PHP 8.1; last inspected commit 17d333a (2026-11-04) | MIT | Trial candidate for weighted pools, conditions, count ranges and custom item resolvers. Low adoption; runtime compatibility and deterministic tests are mandatory before bundling. |
| CustomiesDevs/Customies | v1.4.0; API 5.1.3–5.99.0; last inspected commit b1aa5e6 (2025-08-18) | MIT | Candidate for custom item/block/entity identifiers. Requires a matching Bedrock resource pack; staged, not installed or enabled. |
| platz1de/EasyEdit | v3.1.0; API 5.12–5.99; inspected release 2024-03-27 | GPL-3.0 | Capable editor with async edits and schematics, but not bundled in proprietary source. |
| CzechPMDevs/BuilderTools | Cloned master is v1.4.0 / API 4.0.0; commit b7b3f24 (2022-12-18). Separate downloaded PM5 beta build reports API 5.0.0. | Apache-2.0 | Do not use the cloned API-4 source. PM5 beta is staged for future isolated admin-world testing, not installed on live. |
| DaPigGuy/PiggyAuctions | v2.0.2; API 4.0.0; last inspected commit e501300 (2022-12-22) | Apache-2.0 | Incompatible API generation. Do not install. |
| ACM-PocketMine-MP/KOTH | v2.0.0; API 4.0.0; last inspected commit 240bb56 (2022-06-20) | Apache-2.0 | Incompatible API generation. OriginalNetwork already has its own event implementation. |
| DaPigGuy/PiggyMinions | API 3.0.0; last inspected commit ba855da (2021-07-23); repository says plugin dropped | Apache-2.0 | Abandoned and incompatible. Do not use. |
| zPluginsTeam/zFactions | v1.0.0; API 5.0.0; last inspected commit 0d2133d (2025-11-28); requires BedrockEconomy | MIT | Small reference only; not mature enough to replace current faction services. |
| NitroFaction/kitmap | API 5.0.0; last inspected commit 8ad3f03 (2026-12-03) | LICENSE says MIT, but README claims non-commercial use only | Do not copy until the license conflict is resolved. Architecture reference only. |

## Verified staged binaries

Downloaded into `dev-research/downloads/`, SHA-256 verified, and inspected; none was copied into the live `plugins/` directory.

| File | SHA-256 | Purpose / current status |
|---|---|---|
| Customies_v1.4.0.phar | `e76daddb7f8cc4300b272cbeb537993a0f01e9fc18394e463263c9cd8420bc56` | Custom items/blocks/entities; requires resource pack before useful activation. |
| BuilderTools_v2.0.0-beta1.phar | `405ed0e586ac18337403c8daaa4a85c725bc4dafe315e27cfceb38dc23d2bfa7` | Admin world editing; PM5 beta only, requires isolated compatibility test. |
| libasynql_v4.2.3.phar | `ca15f7269791fc160fe9da26d1b8e9292b1e03d6da4c2303bc4b9100b122bc7e` | Virion/library, not a standalone gameplay plugin; no database migration performed. |

## Composer and developer tooling installed

- Composer PHAR installed under the server's local tools directory after SHA-384 installer signature verification.
- PHPUnit 11.5.58 and nikic/php-parser 5.10.0 are direct development dependencies.
- Composer autoload maps `Network\\Core\\` to `src/` and the unit-test namespace to `tests/unit/`.
- `composer.lock` pins the dependency tree. Development dependencies and `vendor/` are not packaged into the runtime PHAR.
- The development pipeline refreshes Composer dependencies from the lock file, runs PHPUnit and AST validation, and checks the generated config resource is packaged.

## Actual source changes

1. `src/Bots/BotPathfinder.php`: replaced the broad 1.5-block early-arrival tolerance with exact walkable waypoint completion. The old condition could treat the starting position as having reached a nearby destination, causing bots to stop short. Obstructed goals retain the bounded best-reachable-node fallback.
2. `tests/unit/BotPathfinderTest.php` and `BotMovementPlannerTest.php`: regression coverage for exact straight paths, blocked routes, unreachable targets, diagonal corner clipping, step-up movement, approach/retreat/strafe and movement clamps.
3. `src/Main.php` and `resources/generated-config.yml`: bundled generated defaults are merged into the default config; existing user config values take precedence.
4. `tools/validate-source.php`: PHP AST inventory for declarations, command/listener classes, Main registrations, scheduler calls, literal config keys, duplicate declarations and likely unregistered classes.
5. `tools/scaffold-feature.php`: safe dry-run/apply scaffolder. It writes only beneath ignored `dev-scaffolds/`, refuses existing output, and emits candidate command/listener/service source, registration/config snippets and an explicitly incomplete PHPUnit scaffold. It does not edit production source or Main.
6. `tools/run-codex-task.ps1`: local Codex CLI runner with workspace-write sandboxing, per-task JSONL/final/stderr/prompt logs, and no full-access or sandbox-bypass flag.
7. `AGENTS.md`, `DEVELOPMENT-ASSETS.md`, Composer files, PHPUnit config and pipeline/YAML validation updates document and enforce the development workflow.

## AI coding integration

- Codex CLI 0.174.0 is installed and authenticated on the development PC.
- Local Codex config uses `workspace-write`, Windows unelevated sandboxing and network access disabled.
- The repository has a local Git baseline commit. The Codex runner was tested with read-only prompts; it completed with exit code 0 and produced separate JSONL, final-message and stderr logs.
- No GitHub remote is configured and no source was pushed. GitHub connector integration remains optional; connect it and choose a private remote before any source upload or PR workflow.

## Validation evidence (2026-12-06)

Full command: `../dev-pipeline.ps1`

- 96/96 PHP source files linted.
- Composer manifest validation and lock-file install passed.
- PHPUnit: 9 tests, 15 assertions.
- AST audit: 96 PHP files, 96 named declarations, 13 commands, 15 listeners, 8 scheduler registrations, 34 literal config keys, 0 unregistered command/listener classes.
- Feature scaffolder dry-run passed and did not create its probe file.
- Domain/practice/bot/enchantment tests passed.
- SQLite/database tests passed.
- Faction progression tests passed.
- AI faction systems tests passed.
- JSON persistence regression and audit passed.
- Plugin/config/generated-config YAML validation passed.
- Staging PHAR built with 167 runtime entries; all required entries verified.
- Staging PHAR SHA-256: `3e453b61ae39e515103260d6668e4d11bc601903e3d439bd93fc46c5f511b0ab`.
- Current live PHAR SHA-256: `0a89d247b412d98e3278419ca60d7dde5a637fab0d97f94fb0fb6bbbe9a3ca52`.
- Live PHAR was not replaced; server and Minecraft client were not restarted. No Bedrock multiplayer gameplay test was performed as part of this tooling/reuse task.
