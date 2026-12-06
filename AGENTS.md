# OriginalNetwork source workspace instructions

Read the parent `../AGENTS.md` before making changes. This repository contains plugin source only.

## Runtime and commands
- Target runtime: Axolotl-PM 5.51.3, PHP 8.4.28, Bedrock protocol 26.60.
- Use the bundled PHP runtime: `../bin/php/php.exe`.
- Use local Composer: `../tools/composer.phar`.
- Run the full validation/build pipeline from the server root: `../dev-pipeline.ps1`.
- The pipeline builds only `../plugins/OriginalNetwork.next.phar`; deployment is a separate release-gated action controlled from the server root.

## Boundaries
- Do not edit the live PHAR, stop/restart the server, or access worlds/player data from a source-workspace coding task.
- Do not add third-party source with GPL licensing to this proprietary plugin without an explicit licensing decision.
- Do not add a second faction, economy, enchantment, or menu authority over the existing OriginalNetwork services.
- Keep Composer dev dependencies, vendor/, tests/, tools/, research clones and generated scaffolds out of the runtime PHAR.
- Use one source writer at a time. Do not run overlapping coding agents against this repository.
- Preserve existing data and unrelated changes. Do not claim Bedrock gameplay verification without an actual client test.
