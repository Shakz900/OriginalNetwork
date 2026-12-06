# Development reuse, integrations and asset inventory

This document records candidates for OriginalNetwork development on Axolotl-PM 5.51.3, PHP 8.4.28 and Bedrock 26.60. It is an inventory and selection guide; no external plugin or binary asset is installed into the live server by it.

## PocketMine and Axolotl source reuse

Use the locally inspected Axolotl/PocketMine runtime source and API stubs to verify signatures before using server APIs. Prefer small, license-compatible patterns over whole-plugin dependencies. Keep reusable gameplay ownership in OriginalNetwork: it already owns faction membership, claims, diplomacy, territory, economy, enchantments, spawners and native form menus. Do not install another faction, economy or enchantment authority.

The external audit in `docs/REUSE-AUDIT.md` identifies PiggyFactions as Apache-2.0 and API 5.3.0. Its parameterized SQL, UUID persistence, explicit permission checks, and transaction-oriented tests are useful patterns to compare with existing code. The review did not identify a specific missing implementation that justified copying code. No PiggyFactions source was incorporated. If a future change adapts a concrete file, retain its Apache-2.0 license and applicable copyright notices, mark the changed file, and document attribution.

The audit also finds that Pathfinder and InvMenu are GPL-3.0. Do not copy or bundle their code into the current proprietary distribution. MobPlugin is Apache-2.0 but pre-release and depends on GPL Pathfinder; do not bundle it or install it on the live server. Reject API-4 plugins and projects without an explicit reuse license. Check the audit against the exact checked-out revision before any future reuse.

## Existing integration points

- Runtime integration target: Axolotl-PM 5.51.3 / PocketMine API 5, PHP 8.4.28, Bedrock 26.60. Compile and exercise against the installed runtime rather than assuming upstream PocketMine behavior is identical.
- Configuration: plugin defaults live in `resources/config.yml` and `resources/generated-config.yml`; read nested options through the plugin config. Generated defaults are merged only when a key is absent, so existing server config values take precedence.
- UI: use the server native form API already integrated in the plugin. There is no current requirement for inventory-screen menus.
- Persistence: use the existing SQLite/domain services and transaction patterns. Reconsider an Apache-2.0 async SQL layer only for a concrete MySQL or async requirement.
- Optional service bridges: keep external APIs behind narrow adapters and preserve OriginalNetwork as the sole source of truth for integrated factions, wallet, enchantments and spawners.
- Development AI coding: `tools/run-codex-task.ps1 -Task "task-id" -Prompt "..." ` invokes the local Codex CLI from this Git repository with explicit workspace-write sandboxing and per-task logs. It writes JSONL, final-message, prompt, runner and stderr artifacts under ignored `dev-scaffolds/codex-logs/`. It does not request full access, network access or sandbox bypass. The runner has been tested with a read-only task. No GitHub repository or push is configured; source remains local.

## Prebuilt assets and templates inventory

| Asset category | Recommended source/format | License and compatibility checks | Current decision |
|---|---|---|---|
| Map schematics | Prefer internally authored `.mcstructure` or a documented structure format supported by the target Bedrock build; keep a text manifest with dimensions, origin and target world constraints. | Verify creator/source, redistribution license, Bedrock format/version, block palette and Axolotl import path on a disposable copy. Do not assume Java `.schem` files are directly usable. | No world/map binary imported. |
| Forms | Source templates as PHP builders using the bundled server form API. | Verify against runtime API stubs and test response/cancel paths. External menu frameworks require API and license review; GPL InvMenu is excluded. | Reuse current native forms; add templates only for repeated UI patterns. |
| Configuration | YAML examples/schema notes stored as text; validate with the server YAML extension and project validator. Keep secrets out of defaults. | Check YAML parser compatibility, key types/defaults, upgrade behavior and runtime consumers. | `resources/config.yml` and `resources/generated-config.yml` are included and validated. |
| Items | Text templates/manifests describing vanilla identifiers, names, lore, enchantments and metadata; construct through supported runtime item APIs. | Verify Bedrock 26.60 identifiers/components and custom item serialization on a disposable copy. Avoid opaque binary item packs without source and redistribution rights. | No custom resource pack yet. Customies is a future option only after a matching Bedrock pack is authored and tested. |
| Admin world editing | BuilderTools PM5 beta build for disposable/admin worlds. | The GitHub master clone is API 4; only the separately downloaded PM5 beta is API 5.0.0. Beta status means isolated testing is required. | PHAR staged and checksum-verified under `../dev-research/downloads/`; not installed on live server. |
| Custom items/blocks/entities | Customies 1.4.0. | MIT; API 5.1.3–5.99.0. Requires a matching resource pack for custom client visuals. | PHAR staged and checksum-verified; not installed or enabled because no matching resource pack is configured. |
| Loot tables | LootTable 1.0.3 virion. | MIT; API 5.5.0, PHP 8.1+. Small project with low adoption; trial weighted pools/functions in an isolated runtime before bundling. | Source cloned for evaluation; not installed as a runtime dependency. |
| Async SQL | libasynql 4.2.3 virion. | Apache-2.0; API 5.0.0–5.99.0. It is a library, not a standalone plugin. Migration requires adapting existing synchronous SQLite/domain persistence. | PHAR staged and checksum-verified; not integrated because no measured database bottleneck or MySQL requirement justified a data-layer rewrite. |

Verified staged binary SHA-256 values:
- `Customies_v1.4.0.phar`: `e76daddb7f8cc4300b272cbeb537993a0f01e9fc18394e463263c9cd8420bc56`
- `BuilderTools_v2.0.0-beta1.phar`: `405ed0e586ac18337403c8daaa4a85c725bc4dafe315e27cfceb38dc23d2bfa7`
- `libasynql_v4.2.3.phar`: `ca15f7269791fc160fe9da26d1b8e9292b1e03d6da4c2303bc4b9100b122bc7e`

Before adding any asset, record its source URL/revision, author, exact license, modifications, format/version, checksum, and a reproducible compatibility check. An unverified license, Bedrock format, or runtime compatibility is a rejection condition.

## Automated migration and scaffolding

`php tools/validate-source.php` performs static AST inspection with nikic/php-parser and writes JSON to ignored `dev-scaffolds/migration-audit.json` by default. Pass `--json <path>` to choose another location. It reports declarations, direct command/listener classification, Main registrations, scheduler calls, literal `getNested()` keys and likely unregistered classes. Review the JSON and its documented limits before changing registrations.

`php tools/scaffold-feature.php <command|listener|service> <PascalCaseName> [--config=section.key]` is a dry run. Add `--apply` to create files only beneath `dev-scaffolds/`. It preflights all paths and refuses existing outputs. It emits candidate source, a Main registration snippet, an optional nested YAML snippet, and an explicitly incomplete PHPUnit test outside the normal test suite. It never edits `src/`, Main, runtime config or the regular PHPUnit suite. Review and complete generated code before moving it into production source.

## Validation result

The development pipeline completed successfully on 2026-12-06:
- 96/96 PHP source files linted.
- Composer validation/install passed.
- PHPUnit: 9 tests, 15 assertions.
- AST audit: 96 files, 96 named declarations, 13 commands, 15 listeners, 8 scheduler registrations, 34 literal config keys, 0 unregistered command/listener classes.
- Scaffolder dry-run passed without writing its probe output.
- Domain, database, faction progression, AI faction, JSON persistence and YAML tests passed.
- Staging PHAR: 167 runtime entries, required entries verified.
- No live PHAR replacement, server restart or Bedrock client gameplay test was performed.
