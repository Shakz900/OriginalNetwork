# Attribution — OriginalNetwork, 2026-12-11

Shaakir's standing rule (22:34 GMT): research first, reuse good work, licence-checked, integrated into the existing authorities, attributed. Full research: `docs/EXTERNAL-PLUGIN-RESEARCH-2026-12-11.md`.

## Adopted — design only, own implementation (no code copied)

### presentkim/client-entity-utils — MIT (verified in the repo LICENSE file, 2026-12-11 22:42 UTC)
- Source: https://github.com/presentkim-pm/client-entity-utils (the `github.com/presentkim/client-entity-utils` URL 404s — the repo lives under the presentkim-pm org; do not re-fetch the old URL unchanged). Author: presentkim. Updated 2026-12-02, Axolotl-PM + PHP 8.4, PHPStan level 9.
- Adopted as design for `src/Bots/ClientEntityLayer.php`: client-only entities as packets (PlayerList add, AddPlayerPacket, MoveActorAbsolutePacket, RemoveActorPacket), following the server's own `Human::sendSpawnPacket` exactly. Our implementation is written from the protocol, not copied. Cap: `VisibleAiDirector::MAX_CLIENT_ONLY` (120). Ghosts never tick/save/physics.

### Muqsit/FakePlayer — MIT (verified 2026-12-11 22:42 UTC)
- Source: https://github.com/Muqsit/FakePlayer. Author: Muqsit.
- Adopted as an IDEA only: real-looking fake players with per-tick behaviours (incl. a built-in PvP behaviour) to test combat/trading/derps in-server without a Bedrock client — exactly our verification gap. The phar was NOT downloaded and no code was copied. Latest release targets Axolotl-PM v5.52.0; the server is 5.51.3 — check API compatibility at install time. Do NOT use to inflate player counts.

### BedrockEconomy (cooldogepm) — MIT
- Source: https://github.com/cooldogepm/BedrockEconomy.
- Design reference only for async, crash-safe balance design. `EconomyService` stays the single economy authority; no code copied.
- Wart noted: v4.0.4 mishandles cent amounts .01–.09. Our wallet stores integer cents (never floats) — pinned by `tests/unit/EconomyCentAmountsTest.php` (`(int)(0.29 * 100) === 28` is the float bug).

### PiggyFactions + PiggyCustomEnchants (DaPigGuy) — Apache-2.0
- Sources: https://github.com/DaPigGuy/PiggyFactions, https://github.com/DaPigGuy/PiggyCustomEnchants.
- Design references only: async storage + LRU caching (factions), JSON-driven enchant config. Our systems already exist and stay authoritative; nothing replaced.

### InvMenu pattern (dktapps) — GPL-3.0, NOT copied
- The virtual-inventory pattern (a virtual chest inventory opened for the player, drag/click via `InventoryTransactionEvent`) inspired `src/UI/VirtualInventory.php` / `VirtualWindow.php` / `VirtualMenu.php` / `VirtualGlass.php`. InvMenu itself is GPL and was in the rejected list — NO InvMenu code was copied; our implementation is written from the Axolotl-PM 5.51.3 API (`InventoryManager::getContainerOpenCallbacks`, `Player::setCurrentWindow`, `ContainerOpenPacket`, `UpdateBlockPacket`).

## Deferred (design noted, integration not done)

- **Customies** (axolotl-plugin-orphanage fork) — reported MIT, licence NOT yet verified in the repo LICENSE file. The answer to the item-skin problem (White Scroll as a Map, G-Set looks) instead of renamed vanilla items. Needs a resource pack built from the wiki images + a client test. No code copied, no integration yet.
- **presentkim/client-block-utils** — MIT. Noted as future, not adopted.

## Rejected (with reasons)

- GPL/LGPL without a licensing decision: PureChat (GPL-3.0), Slapper, SimpleNPC, ScoreHud, Advanced Anti-Cheat, presentkim/identifier-utils (LGPL-3.0), Jorgebyte/Factions (AGPL-3.0), PocketAI (GPL-3.0 + highly experimental).
- PMMP-AI (LLM chatbot): we must NOT send player chat to an external LLM.
- NavroProxy: too new/unproven. AntiGlitch (ItsMax123): API 3-era. SimpleFaction: licence unclear. salmonde/pathfinding A* virion: reviewed, not adopted — in-repo `BotPathfinder` already exists. shock95/auctionhouse: reviewed, not adopted — /ah already exists.
- Leaked/pirated CosmicPE was never searched for. Public docs/wiki/YouTube/discussions only.

## Licence rule (standing)

Only reuse code whose licence allows it. Permissive licences (MIT, Apache-2.0, BSD, CC0) are fine with attribution. If the licence is unclear, take the IDEA only and write our own implementation. NO GPL third-party source without an explicit licensing decision (repo AGENTS.md).
