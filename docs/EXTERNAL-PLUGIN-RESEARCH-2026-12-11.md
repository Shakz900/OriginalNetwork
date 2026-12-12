# External Plugin Research — OriginalNetwork

Date: 2026-12-11. Target: Axolotl-PM 5.51.3 / PocketMine-MP API 5.x, PHP 8.4.28, Bedrock protocol 26.60.

Purpose: find open-source PocketMine-MP / Axolotl-PM work worth adopting instead of reinventing it, per Shaakir (2026-12-11 22:34 GMT). This file is RESEARCH ONLY — nothing here has been adopted yet. Adoption still needs the implementation agent to verify the licence file in the repo, verify API-5.51.3 compatibility in code, and wire it into our single-authority services (one faction, one economy, one enchant, one menu authority).

## Rules applied

- **Adoptable licences:** MIT, Apache-2.0, BSD, CC0 — with attribution.
- **GPL / LGPL:** NOT adoptable into this proprietary plugin without an explicit licensing decision. Recorded as REJECT (licence) even when the code is good. Idea-only is allowed: study the design, write our own implementation.
- **Unclear / no licence found:** idea-only, never copy code.
- **Leaked / pirated CosmicPE:** never searched for, never listed, never adoptable.
- **Compatibility:** "API 5" alone is NOT proof of 5.51.3 compatibility. Several projects below target PMMP 4.x or API 5.0–5.36 and would need porting. Anything adopted must be re-verified against the real 5.51.3 phar (same gate as F0–F42).
- **Maintenance:** a project last updated in 2020–2023 against API 3/4 is a design reference, not a drop-in.

Verdicts: **ADOPT** (licence clean, maintained, fits), **INSPIRE** (good idea, but licence / age / fit blocks direct reuse — take the design, write our own), **REJECT** (licence problem, dead, bad fit, or outdated — reason given).

---

## 1. Client-only entities / NPCs / visible AI

### 1.1 presentkim/client-entity-utils — ADOPT (top pick)
- Author: presentkim (kim\present)
- Source: https://packagist.org/packages/presentkim/client-entity-utils (GitHub: presentkim/client-entity-utils; formerly `presentkim/humanoid-trait`)
- Licence: **not stated on the Packagist page found — MUST verify the LICENSE file in the repo before copying any code.** (Packagist lists the package; the README shown did not include a licence line. Treat as unclear until checked.)
- What it does: `ClientEntity` — entities that exist only on the clients of their viewers (no ticking, no physics, no saving, per-viewer visibility); `HumanoidTrait` — makes a real `Entity` look like a player (skin, equipment, movement). `ClientEntity::human($skin, $pos)->setNameTag("Guide")->spawnTo($player)`.
- Compatibility: **explicitly targets axolotl-pm/PocketMine-MP, PHP 8.4+**, tested on PHP 8.4/8.5, PHPStan level 9. Version 3.0.0, 2026-12-02 — current.
- Maintained: yes, updated 2026-12-02.
- What we could adopt: the whole approach, and (licence permitting) the library itself via Composer — it is exactly our VisibleAiDirector / client-only cap design, already built and tested. It replaces our hand-rolled packet NPC code for distant/idle AI, shopkeepers, and holograms. Real entities near players stay real; distant AI become client-only.
- Adaptation needed: wire into VisibleAiDirector tiers (real <—> client-only handoff), our skins/nametags/gear, and our TPS guard. Do not let it become a second entity authority — it is a rendering layer only.

### 1.2 Slapper — INSPIRE (licence blocks direct reuse)
- Author: jojoe77777 / Vecnavium, maintained by KressentHosting
- Source: https://github.com/jojoe77777/Slapper
- Licence: **LGPL-3.0** — REJECT for direct code adoption into a proprietary plugin without a licensing decision. Idea-only.
- What it does: the classic PMMP NPC plugin — stationary human/entity NPCs with commands, rotation, cooldown, slap-back addons. NPCs are server-side entities, not client-only.
- Compatibility: v3.0.0 (Jul 2023), API 5. Not verified against 5.51.3; PMMP-only stance ("we do not support spoons").
- Maintained: last release 2023; quiet since.
- What to take: the NPC interaction model (click → command/form, rotation to face player, cooldown) as a design reference for our shopkeeper/event NPCs. Our client-entity-utils approach (1.1) is better for performance than Slapper's server-side NPCs.

### 1.3 SimpleNPC (brokiem) — REJECT (licence + age)
- Author: brokiem
- Source: https://github.com/brokiem/SimpleNPC (forks under ACM-PocketMine-MP)
- Licence: **LGPL-3.0** — REJECT for direct adoption.
- What it does: "ultimate NPC plugin" — command NPCs, skins, emotes.
- Compatibility/maintenance: last updated Sep 2024; API 5 era, not verified on 5.51.3.
- Verdict: same idea as Slapper, same licence problem, older. Inspire only.

### 1.4 BetterNPC — REJECT (licence not verified, small/old)
- Source: https://plugins.vanillamine.com/p/BetterNPC
- Licence: not established from the listing. Versions 1.0.0–1.0.1, API 5.0.0–5.99.0, Oct 2025.
- What it does: basic NPC plugin, entities saved in-world, editable by command/right-click, hit actions (emote / run command / send message).
- Verdict: REJECT as an adoption candidate (licence unverified, tiny scope, no advantage over 1.1). The hit-action table is a usable design idea for NPC clicks.

### 1.5 Muqsit/FakePlayer — INSPIRE (licence unverified, testing tool)
- Author: Muqsit
- Source: https://github.com/Muqsit/FakePlayer
- Licence: **not verified in the sources found** — Muqsit repos vary (InvMenu is GPL-3.0, PlayerVaults LGPL-2.1). Check the LICENSE file before copying anything.
- What it does: spawns real-looking fake players (indistinguishable from real ones) to debug server mechanics; `/fp chat`, per-tick Behaviours, default `fakeplayer:pvp` behaviour that makes a fake player fight all living entities; `Loader::addPlayer()` / `isFakePlayer()` API.
- Compatibility: actively maintained (published 2026-12-08, CI on master), API 5, Axolotl-aware forks exist.
- What to take: the *testing* idea is gold for us — fake players to exercise combat, trading, derp PvP and the AI director in-server without a Bedrock client (exactly the gap in our verification). The Behaviour-per-tick pattern is also a clean model for AI combat brains. Do NOT adopt the code blindly, and do NOT use fake players to inflate player counts (the author says the same).

---

## 2. Factions

### 2.1 DaPigGuy/PiggyFactions — INSPIRE (licence clean, but we already have our own)
- Author: DaPigGuy
- Source: https://github.com/DaPigGuy/PiggyFactions (maintained fork: https://github.com/ACM-PocketMine-MP/PiggyFactions, updated Mar 2026)
- Licence: **Apache-2.0** — clean.
- What it does: modern open-source factions for PMMP — claims, power, relations, wars, ScoreHud integration, addons, async storage (libasynql), in-memory caching.
- Compatibility: API 5; the ACM fork is current (Mar 2026). Not verified against 5.51.3.
- Maintained: yes (ACM fork).
- What we could adopt: design patterns only. We already have a full faction system with our own claims/power/diplomacy/Raid Status — adopting PiggyFactions whole would create a SECOND faction authority, which repo rules forbid. Useful references: async claim/power storage, LRU caching of faction data, the ScoreHud addon pattern, and its claim/relation edge-case handling.
- Adaptation needed: none as code; read it as a checklist against our FactionService/FactionDiplomacyService.

### 2.2 Jorgebyte/Factions — REJECT (licence + WIP)
- Source: https://github.com/Jorgebyte/Factions
- Licence: **NOASSERTION / no licence stated** — REJECT for code adoption; idea-only.
- What it does: modular async Factions core for PMMP 5.x, cuboid subclaims, 28 languages, in-memory LRU cache.
- Status: explicitly Work In Progress, "advanced mechanics still being refined".
- Verdict: the subclaim + LRU-cache ideas are worth reading; the code is not adoptable (no licence, unfinished).

### 2.3 ItsMax123/HCF-Kits — INSPIRE (kits/classes only)
- Source: https://github.com/ItsMax123/HCF-Kits
- Licence: not stated in the sources found — idea-only.
- What it does: HCF kits/classes — Rogue, Bard, Diamond, Archer, Miner, better pots. Author says "feel free to steal or take inspiration from the code" but also "do not use this plugin on your server" (old, unmaintained, may have bugs).
- Verdict: the Bard/Archer/Rogue class-effect pattern is a useful reference for our G-Set / role archetypes (damage / tank / ranger). Do not adopt the code.

### 2.4 ACM-PocketMine-MP/KOTH — INSPIRE
- Source: https://github.com/ACM-PocketMine-MP/KOTH
- Licence: **Apache-2.0**.
- What it does: KOTH events — custom zones, manual start/stop.
- Compatibility: API 5, current fork.
- Verdict: our KOTH is already built (5-min hold, milestones). Use as a cross-check for zone/capture edge cases (cap-point ownership, combat-tag on capture) rather than adopting.

---

## 3. Economy / auction house / trading

### 3.1 cooldogepm/BedrockEconomy — ADOPT (design reference; our wallet stays)
- Author: cooldogepm
- Source: https://github.com/cooldogepm/BedrockEconomy (listed at https://plugins.vanillamine.com/p/BedrockEconomy)
- Licence: **MIT** (per the author's repo listing).
- What it does: economy plugin focused on stability/simplicity — MySQL/SQLite, async balance updates, `/balance /pay /rich /addbalance`, migration from EconomyAPI. v4.0.4 (Mar 2024), API 5.0.0–5.99.0, ~10k downloads.
- Compatibility: API 5, but last release Mar 2024 — not verified against 5.51.3 / protocol 26.60.
- What we could adopt: the async-update + atomic-balance design (its known wart: v4.0.4 mishandles amounts with cents .01–.09 and requires Xbox auth — documented by the EcoAPI project, worth avoiding). We keep OUR EconomyService as the single authority; BedrockEconomy is a reference for how to do async, crash-safe balances, not a replacement.
- Adaptation needed: none as code unless we port the async pattern; if we ever need an external economy provider, its bridge pattern (see 3.2) is the way.

### 3.2 presentkim/payment-pool (+ nhanaz/ecoapi) — ADOPT (library pattern)
- Author: presentkim / nhanaz
- Sources: https://packagist.org/packages/presentkim/payment-pool ; https://packagist.org/packages/nhanaz/ecoapi
- Licence: **MIT** (payment-pool); **Apache-2.0** (EcoAPI).
- What they do: one async payment API in front of every economy plugin (BedrockEconomy, VaultCore, EconomyAPI…); providers are discovered at runtime by method name, so no economy plugin's licence leaks into our phar. EcoAPI is the same idea as a virion + companion plugin, API 5.0.0 floor, PHP ^8.1, CI with PHPStan max + Axolotl-PM 5.0.0 smoke test.
- Compatibility: payment-pool requires axolotl-pm/PocketMine-MP, PHP 8.4+. EcoAPI's full 5.x range is not fully verified (their own note).
- What we could adopt: the *driver protocol* idea — if we ever let an external economy plug in, do it through a runtime-discovered driver, not a hard dependency. For now our internal EconomyService already does this job; the value is the pattern + the licence-hygiene trick.
- Verdict: ADOPT as a design pattern; adopt the library itself only if we add an external economy provider.

### 3.3 ActionHouse (FrostCheatMC) — INSPIRE
- Source: https://plugins.vanillamine.com/p/ActionHouse/1.0.0
- Licence: **MIT**.
- What it does: PMMP 5 auction house — BedrockEconomy support, ShulkerBox viewer, min/max price per item, NPC interaction, `/ah` menu.
- Compatibility: v1.0.0, Jun 2025, API 5.3.0–5.99.0. Not verified on 5.51.3.
- Verdict: our /ah is already built with our settlement rules. Take the NPC-interaction + per-item min/max price ideas as design input for market-gossip / price-callout work.

### 3.4 XackiGiFF/AuctionHouse-PM5 — REJECT (licence unverified, old API)
- Source: https://github.com/XackiGiFF/AuctionHouse-PM5
- Licence: not established from the sources found.
- What it does: feature-packed AH — chest GUI, categories, admin tools, MySQL/SQLite, economy support, listing events (`ItemListedEvent`, `AuctionStartEvent`…).
- Compatibility: API up to 5.36.0; the listing-event API is a good design idea.
- Verdict: REJECT for adoption (licence unverified). The event-hook pattern (listing/buy events other systems can listen to) is worth copying as a design into our AuctionHouseService.

### 3.5 DaPigGuy/PiggyAuctions — REJECT (outdated)
- Source: https://poggit.pmmp.io/p/PiggyAuctions/1.0.4
- Licence: Apache-2.0 (clean).
- What it does: bidding-based auction house — bidding, searching, sorting, auto-refresh, pagination, SQLite default.
- Compatibility: PMMP 3.2.0+, last release Apr 2020. **Outdated by ~6 years** — API 3 code, will not run on API 5.51.3 without a rewrite.
- Verdict: REJECT as code. The bidding/searching/pagination UX is a design reference for a future /bah upgrade only.

### 3.6 VincentkDev/PlayerTrade — INSPIRE (trade UI)
- Source: https://github.com/KienMCVN/PlayerTrade (listed as VincentkDev/PlayerTrade)
- Licence: **not verified** — LICENSE.md exists in the repo; check it before copying. Idea-only until then.
- What it does: player-to-player trading "like Minecraft Java servers", built on Muqsit's InvMenu.
- Compatibility: PMMP 5.
- Verdict: our trade/escrow already exists. Take the Java-style two-sided trade window UX as a reference for the trade UI the AI shows the player (previous task: "they'll show me inside the trade the item").

### 3.7 EconomyAPI / EconomyS (onebone) — REJECT (deprecated, outdated)
- Source: https://poggit-archive.github.io/plugins/266-economyapi/1565/
- Licence: not the issue — the suite (EconomyAPI + EconomyShop/Sell/Auction/Casino…) is PMMP 3-era, last updated 2021. The community consensus (KygekEatHeal README and others) is that EconomyAPI is deprecated/obsolete for performance reasons and BedrockEconomy is the replacement.
- Verdict: REJECT. Do not build on it.

---

## 4. Enchantments / custom gear / crates

### 4.1 DaPigGuy/PiggyCustomEnchants — INSPIRE (licence clean, but API 4)
- Author: DaPigGuy
- Source: https://github.com/DaPigGuy/PiggyCustomEnchants
- Licence: **Apache-2.0** — clean.
- What it does: 90+ custom enchantments, configurable rarities/max levels/names/descriptions in JSON, `/ce enchant`, shops addon, PiggyCrates integration.
- Compatibility: **last release 3.0.12, Jun 2023, PMMP 4.21.0+, PHP 8.1**. Not API 5, not 5.51.3. Would need a port.
- Maintained: no (2023).
- What to take: the *data-driven* enchant design — rarities, max levels, display names and descriptions as JSON config, and the proc/description plumbing — as a cross-check for our EnchantmentCatalog / proc engine. Our 230-enchant catalogue is already wiki-verified; do not replace it. The JSON-driven approach is worth adopting for future enchant tuning (change numbers without code edits).

### 4.2 DaPigGuy/PiggyCrates — INSPIRE
- Source: https://github.com/DaPigGuy/PiggyCrates
- Licence: **Apache-2.0**.
- What it does: crates with unlimited crate types, supports vanilla + custom enchants (incl. PiggyCustomEnchants).
- Compatibility: PMMP 4-era; forks exist for PM5 (e.g. Jasson44/PiggyCrates-PM5, Apache-2.0).
- Verdict: our crates/lootboxes already exist. Take the unlimited-crate-type config model as a design check.

### 4.3 Customies (CustomiesDevs) — ADOPT (top pick, for custom looks)
- Author: CustomiesDevs
- Source: https://github.com/CustomiesDevs/Customies (maintained fork: https://github.com/axolotl-plugin-orphanage/Customies)
- Licence: **MIT** — clean.
- What it does: adds support for custom blocks, items and entities to PMMP via the item/block component system — i.e. real custom models/textures instead of renamed vanilla items.
- Compatibility: original last updated Aug 2025; the axolotl-plugin-orphanage fork is the maintained one for Axolotl-PM. Not yet verified against 5.51.3 in our tree.
- Maintained: yes, via the orphanage fork.
- What we could adopt: this is the answer to the "item skins" problem (White Scroll as a Map, custom G-Set looks, custom textures for scrolls/crystals/pets). Instead of faking a look with a renamed vanilla item, Customies lets the item actually look right — with a resource pack. This is the biggest visual upgrade available to us and it is MIT.
- Adaptation needed: needs a resource pack built for our items (the wiki images are the spec), and the custom items must still carry our NBT/enchant data. Do not let it become a second item authority — our ItemCodec stays the source of truth; Customies is the rendering layer.
- Caveat: the original repo went quiet in 2025; adopt the orphanage fork and pin a version.

---

## 5. Chat / conversation

### 5.1 AxolotlBucketLabs/PureChat — REJECT (licence)
- Source: https://github.com/AxolotlBucketLabs/PureChat
- Licence: **GPL-3.0** — REJECT for direct adoption.
- What it does: maintained PureChat continuation for PMMP/Axolotl-PM API 5, tested against Axolotl-PM 5.51.1 in CI, PHPStan level max. Chat formatting, prefixes/suffixes, nametags, faction integration (PiggyFactions etc.), ScoreHud tags.
- Verdict: the best-maintained chat formatter for our exact target (5.51.1 CI!) — but GPL-3.0 blocks copying it into our proprietary plugin. Take the *design*: faction-name/rank tags in chat, prefix/suffix pipeline, ScoreHud tag exposure. Write our own formatter on those lines.

### 5.2 RenzMc/PMMP-AI — REJECT (wrong tool for the job)
- Source: https://github.com/RenzMc/PMMP-AI
- Licence: **MIT**.
- What it does: an AI *assistant* plugin — hooks OpenAI/Anthropic/Google/OpenRouter into the server so players can chat with an LLM, token system, economy integration. PMMP 5.15.0+.
- Verdict: REJECT for our purpose. Our AI are game agents with brains, memory and economy — not an LLM chatbot, and we must not send player chat to an external LLM. The token/economy integration pattern is irrelevant. Do not adopt.

### 5.3 NPC dialogue virions (dresnite/npcdialog, cosmoverse/npcdialogue) — INSPIRE
- Sources: https://github.com/dresnite/npcdialog ; https://github.com/cosmoverse/npcdialogue
- Licence: not verified in the sources found — idea-only.
- What they do: virions to add dialogue trees to entities easily.
- Verdict: our NPC chatter + chat-intent system already exists. The dialogue-tree structure is a useful reference for NPC conversations (Enchanter/Tinkerer/Ragkii) — take the tree/branch design, write our own.

---

## 6. Performance

### 6.1 PocketMine-MP itself (pmmp/PocketMine-MP, LGPL-3.0) — reference only
- The server's own chunk-ticking, tick-radius, async-workers and chunk-sending settings are the first performance lever (already in our recommended pocketmine.yml). No adoption question — it is the platform.
- Note: Axolotl-PM is the fork we target; "spoon" warnings in old plugins (e.g. Slapper, Piggy*) mean those authors will not support Axolotl — another reason to prefer the Axolotl-aware libraries in §1.1/§3.2.

### 6.2 Java-side LOD / flow-field research — INSPIRE (ideas, not code)
- From the earlier performance research (2026-12-11): FancyNpcs (client-only NPCs), No Lag / Immersive Optimization / NeuroLag (staggered ticks, TPS state machine), flow-field pathfinding (one vector field, many mobs, O(1) lookup). All Java/paper, not portable as code — but the *principles* are already our design (LOD, staggered ticks, TPS guard, cached paths, no per-tick A*). client-entity-utils (§1.1) is the PMMP-native version of the FancyNpcs idea.
- Verdict: no code to adopt; keep the principles, and let 1.1 carry the client-only part.

### 6.3 AggressiveOptz / Muqsit-style tuning — INSPIRE
- Aggressive optimisation configs (falling-block queue caps, liquid shortcuts, chunk-ticking radius) trade vanilla behaviour for CPU. Already noted in our performance doc. Adopt only with the tradeoff recorded, per the existing rule.

---

## 7. Anti-cheat / dupe prevention / transaction safety

### 7.1 darkwav/SAC — REJECT (old, licence unclear)
- Source: https://github.com/darkwav/sac — "An AntiCheat software for PocketMine-MP".
- Licence / maintenance: old (PHP 7.2 era), not verified. REJECT — too old to run on API 5.51.3, and anti-cheat is not our current gap (our gap is dupe prevention in *our own* economy, which is transaction design, not movement checks).

### 7.2 LearXD Advanced Anti-Cheat — REJECT (GPL + alpha + API 2)
- Licence: **GPL-3.0**. Version 0.0.2, vAlpha, API 2.0.0 or earlier. REJECT on all three counts.

### 7.3 Nioney1277/NavroProxy — REJECT (wrong layer, too new)
- Source: https://github.com/Nioney1277/NavroProxy
- Licence: **MIT**.
- What it does: anti-cheat *proxy* (Java 21) between players and the backend, movement prediction, RakNet/NetherNet, PMMP-NG bridge. Created Nov 2026, very new.
- Verdict: REJECT for now — a proxy is the wrong layer for a single small server, and it is too new/unproven. Revisit if real players arrive and cheating becomes a problem. The movement-prediction idea is noted.

### 7.4 BedcoreProtect (matcracker) — INSPIRE
- Source: https://github.com/matcracker/bedcoreprotect
- Licence: not verified in the sources found — idea-only.
- What it does: fast data logging + anti-griefing, rollback/restore any amount of damage.
- Verdict: our escrow journal + history already log transactions. The *block-change log + rollback* idea is worth having for base griefing / raid disputes — take the design (log who changed which block, when) for a future audit tool, do not adopt the code blind.

### 7.5 Dupe prevention — no external plugin found worth adopting
- Searched for PMMP dupe-prevention work: nothing maintained and API-5-current surfaced. Our dupe protection has to be *our* transaction design (atomic wallets, crash-safe escrow, AH settlement protection, item provenance — already the standing rule). The "dupe-hunter" random event is gameplay, not a plugin to install.

---

## 8. Other useful libraries

### 8.1 Muqsit/InvMenu — REJECT (GPL-3.0)
- Source: https://github.com/Muqsit/InvMenu
- Licence: **GPL-3.0** — REJECT for direct adoption into our proprietary plugin.
- What it does: the standard virion for virtual inventories (chest/hopper/double-chest menus, transaction listeners). Used by PlayerTrade, PiggyMinions, and half the ecosystem.
- Verdict: our menus already exist. If we ever need a new virtual-inventory menu, write our own on the same pattern (or get a licensing decision first). Do not vendor GPL code.

### 8.2 CortexPE/Commando, libasynql, libFormAPI — INSPIRE (infrastructure)
- Commando (command framework), libasynql (async SQL), libFormAPI (forms) are the standard PMMP virions, used by PiggyFactions/PiggyCustomEnchants. Licences vary (Commando LGPL-3.0 in the ACM fork listing; libasynql Apache-2.0 per ifera-mc listing — verify per-repo before use).
- Verdict: our commands/forms already work. These are references for *how* to structure commands and async storage if we refactor — not adoptions now.

### 8.3 Muqsit/PlayerVaults — INSPIRE
- Source: https://poggit.pmmp.io/p/PlayerVaults/3.2.3 (Muqsit)
- Licence: LGPL-2.1 (per the Poggit changelog note) — REJECT for direct code adoption without a licensing decision.
- What it does: secondary portable inventories (54 slots, accessible anywhere) — the /pv concept.
- Verdict: our /pv already exists. The portable-vault UX is a cross-check only.

### 8.4 ScoreHud (AxolotlBucketLabs) — REJECT (GPL-3.0)
- Source: https://github.com/AxolotlBucketLabs/ScoreHud
- Licence: **GPL-3.0** — REJECT for direct adoption.
- What it does: configurable Bedrock scoreboard plugin for PMMP/Axolotl-PM API 5.
- Verdict: our scoreboard already exists. Take the tag-exposure design (economy/faction tags as scoreboard variables) as inspiration.

---

## Top 5 adoptable pieces (summary)

1. **presentkim/client-entity-utils** (§1.1) — client-only entities + humanoid trait, Axolotl-PM + PHP 8.4, current (Dec 2026). Directly replaces our hand-rolled packet NPC code for distant/idle AI and shopkeepers. *Licence must be verified in-repo before copying code.*
2. **Customies (axolotl-plugin-orphanage fork)** (§4.3) — MIT. Real custom items/blocks/entities — the answer to the item-skin problem (White Scroll as a Map, G-Set looks). Needs a resource pack built from the wiki images.
3. **Muqsit/FakePlayer** (§1.5) — fake players with per-tick behaviours, for *testing* combat/trading/derps in-server without a Bedrock client. Licence must be verified first; idea is adoptable regardless.
4. **BedrockEconomy async-balance design** (§3.1, MIT) — design reference for crash-safe async balances; keep our EconomyService as the authority.
5. **PiggyFactions / PiggyCustomEnchants data-driven design** (§2.1, §4.1, both Apache-2.0) — async storage + LRU caching (factions) and JSON-driven enchant config (enchants). Design references, not code replacements; our systems already exist and stay authoritative.

## Rejected outright (for the record)

- GPL/LGPL without a licensing decision: PureChat, InvMenu, Slapper, SimpleNPC, ScoreHud, Advanced Anti-Cheat, Jorgebyte/Factions (no licence at all).
- Outdated (API 3/4, 2020–2023): PiggyAuctions, EconomyAPI/EconomyS, SAC, LearXD anti-cheat.
- Wrong tool: PMMP-AI (LLM chatbot, not game AI), NavroProxy (proxy layer, too new).
- Never searched for, never adoptable: leaked/pirated CosmicPE source or plugins.

## Notes / caveats

- Every licence above is as stated in the search results / repo listings found on 2026-12-11. Licences change; the implementation agent MUST read the actual LICENSE file in each repo before copying a single line.
- "API 5" compatibility is a range, not a version. Nothing here is confirmed against Axolotl-PM 5.51.3 / protocol 26.60 until it is built against the real 5.51.3 phar and loaded on the real server (same gate as F0–F42).
- Where a project has a maintained Axolotl-aware fork (PiggyFactions, Customies, KOTH via ACM-PocketMine-MP), prefer the fork over the original.
