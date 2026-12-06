# Feature directive: Persistent Server Memory, Drama and EOTW

Status: **Specified; implementation not yet started**
Target: OriginalNetwork / Axolotl-PM 5.x / PHP 8.4
Priority: High — build as a cohesive persistent simulation layer, not disconnected chat gimmicks.

## Product objective

Make the Factions world develop a believable, persistent social history. AI agents must remember consequential events, form relationships and rivalries, react to the human player's reputation, and generate server history that survives restarts. Keep the active NPC budget low enough for the target Windows 10 PC: the 298 roster entries remain lightweight records, not 298 simultaneously spawned entities.

## 1. Persistent memory and grudges

Create a versioned, validated persistence service (prefer SQLite through the existing Database abstraction; otherwise atomic JSON snapshots with schema versioning and backups). Persist:
- Per-agent memories: event type, actor/target IDs, faction IDs, timestamp or world-season tick, severity, evidence/reason, decay/expiry policy and last-reacted marker.
- Per-faction relationship scores: trust, hostility, rivalry, debt, fear and alliance pressure.
- Player reputation and notable achievements: KOTH captures, raid outcomes, F Top position/value, kills, deaths, betrayals, bounty claims and faction membership changes.
- A bounded event journal for readable server history, with stable event IDs and deduplication.

Record meaningful events from real game outcomes, not arbitrary proximity or fabricated kills. Examples: an AI agent is killed by the player; an identifiable valuable item/set is looted; a faction base is breached; a player steals from a faction vault; an agent is rescued or healed; an outpost changes hands; an ally is betrayed.

Memory should affect behaviour:
- Killer/looter becomes a grudge target; severity scales with loss and repetition.
- The victim's faction can issue a bounty, warn members, hunt the player, or call allies.
- Rival factions remember repeated raids and contested objectives across server restarts and map days.
- Memories have configurable decay; major betrayals and map-defining raids decay very slowly or remain in the season archive.
- Avoid omniscience: agents only react to events they witnessed, were told about, or can infer through faction intelligence.

Add a /history command (and optional form) for recent server headlines, rivalries, major raids, KOTH winners, betrayals, bounties and season milestones. Add /bounty to inspect active bounties; implement bounty placement/claiming only after the economy/escrow layer exists.

## 2. Server celebrities and dynamic reputation

Define 5–10 named celebrity agents in data, not hard-coded scattered conditionals. Each has a stable identity, distinctive gamertag, skin identifier/reference, faction or solo status, archetype, voice/chat style, combat profile, signature behaviour, reputation tags and memory. Example archetypes:
- feared solo Warzone ganker;
- wealthy auction-house merchant and rare-book collector;
- loud faction leader / trash-talker;
- respected veteran / mercenary;
- unpredictable scout / informant;
- ambitious rising star.

Use available valid Bedrock skins or existing project assets; never reference nonexistent skin files. If no compatible custom skin asset exists, use a valid default skin and keep the identity metadata ready for later asset integration.

Reputation must be evidence-based and derived from tracked outcomes. High player reputation can cause fear, respect, recruitment requests, bounty escalation, rival faction coalition pressure or avoidance. Low reputation can cause distrust, refusal to trade, revenge attempts or recruitment only from opportunists. Avoid every bot repeating the same lines: use persona-specific templates, cooldowns, context checks and a global chat rate limit.

## 3. Organic faction drama, roster churn and insiding

Build a deterministic, configurable drama director that schedules plausible events using faction morale, vault inequality, leadership trust, raid losses, member loyalty, inactivity, player reputation and relationship scores. Use seeded randomness for reproducible tests.

Supported drama:
- AI member leaves or is kicked for a reason (leadership dispute, repeated losses, loot dispute, betrayal suspicion, inactivity).
- Departing member can announce an LFF message in global chat and seek recruitment.
- Human player can vet/recruit them; recruitment must use explicit confirmation and existing faction capacity/permission rules.
- Rare spy/insider behaviour is opt-in and configurable. An agent must not gain arbitrary access to human storage: chest access is governed by actual faction permissions. An insider can only steal from containers they are explicitly authorised to access, and the event must be logged with evidence and a discoverable audit trail.
- Add a trust/vetting state (unvetted, trusted, restricted, suspected, exposed) and allow leaders to revoke container access immediately.
- Betrayal should create durable faction memories and consequences, not silently delete loot.

Mercenaries:
- Allow temporary contracts only after persistent currency and safe item escrow exist.
- Contract includes mercenary ID, employer, price/escrow, duration, target objective (raid/KOTH/defence), team affiliation, expiry and outcome.
- Mercenary AI must obey the contract, remain hostile to prior enemies only where sensible, and never bypass PvP/faction protection rules.
- On completion/expiry, settle escrow exactly once and clear temporary alliance.

## 4. EOTW season finale and map reset lifecycle

Add a season service with explicit states: PRESEASON, ACTIVE, EOTW_WARNING, EOTW_ACTIVE, RESET_PENDING, ARCHIVED. EOTW must be manually toggleable by admin and optionally scheduled by configured season end.
- Announce warnings with configurable countdowns.
- During EOTW, disable or shorten claim shields/raid protection according to config, progressively shrink/disable claims in controlled phases, and spawn repeated loot waves with strict entity/tile/item caps.
- AI factions enter an all-out campaign using existing faction relationships, raid goals and F Top scoring. No unbounded NPC spawning.
- Track EOTW kills, raids, objective captures, vault value and final F Top standings.
- End with a season archive: winners, rivalries, betrayals, celebrities, bounty leaders, major events and player achievements.
- Map reset must be a separate, explicitly confirmed admin operation. Back up season data and world data first; never wipe the world automatically merely because EOTW timer expires.
- Provide /network eotw start|stop|status|schedule and a dry-run/preview. Require originalnetwork.admin.

## 5. Admin Control Panel and life-happens protection

Add a Bedrock-native Control Panel form, available only to authorised admins, with:
- Pause/resume autonomous faction simulation and offline progression.
- Explicit offline protection mode: when the human owner is offline, stop AI raids/claim attacks against their faction and freeze hostile simulation targeting them. Keep the setting persistent across restart.
- Separate switches for world simulation, AI raids, AI-vs-AI campaigns, drama generation and event scheduling.
- AI PvP difficulty selector (easy/normal/hard/elite) that updates existing AI decision parameters without restarting the server.
- Force-start Envoy and KOTH, with confirmation and duplicate-event guards.
- EOTW status/start/stop/schedule controls.
- Read-only status: active events, next event ticks, simulation pause state, player protection state, current AI difficulty, active rivalries and recent history.

Admin controls must be permission-gated server-side, not merely hidden in the UI. Add command fallbacks for console/admin automation. Validate all inputs and log every admin state change.

Time control:
- Prefer explicit event trigger/fast-forward of event timers over changing the entire server/world clock.
- /network event envoy|koth force-starts the named event with duplicate guards.
- /network simulation pause|resume controls AI simulation.
- Do not advance real-world timers in a way that silently grants AI free raids while the owner is offline.

## 6. Architecture and integration

Suggested services (names may change to match existing conventions):
- ServerHistoryService: append/query immutable event journal.
- AgentMemoryService: store/query bounded memories and grudge decisions.
- ReputationService: calculate player/faction reputation from evidence.
- FactionRelationshipService: durable faction relations, alliances and rivalries.
- DramaDirector: low-frequency scheduled drama and roster changes.
- CelebrityRegistry: data-driven notable agents/personas.
- MercenaryContractService: escrow-backed temporary contracts.
- SeasonService: season state, EOTW phases, archive and reset safeguards.
- AdminControlService + Bedrock form: simulation pause, offline shield, difficulty and event controls.

Integrate real event hooks from existing faction campaign, raid, KOTH, Envoy, territory, player death/kill, inventory/container access and faction membership services. Use stable agent IDs and player UUIDs, not display names, as identity keys.

Performance requirements:
- Keep expensive decisions on staggered low-frequency tasks; no full roster scan every tick.
- Cap journal size, per-agent memories, active NPCs, chat announcements, bounty count, loot waves and entity counts.
- Batch persistence writes and use atomic transactions where possible.
- Simulation pause must stop all relevant AI mutation and event scheduling consistently.
- Offline protection must be checked at the actual raid/claim mutation boundary, not only in AI target selection.

## 7. Required tests and acceptance criteria

Add unit/domain tests and integration smoke commands for:
1. A kill and loot event creates a durable grudge; it survives restart and targets the correct UUID/agent ID.
2. Repeated raids increase rivalry; relationship values are bounded and decay correctly.
3. A player achievement changes reputation and causes at least two distinct celebrity reaction classes.
4. LFF recruitment works with consent/capacity checks; no automatic human invite acceptance.
5. Insider cannot access a chest without actual permission; authorised theft is logged and access can be revoked.
6. Mercenary escrow is charged/settled exactly once; expiry and disconnect are safe.
7. EOTW state transitions and loot caps work; reset never runs without explicit confirmation and backup.
8. Offline pause prevents AI raids and hostile targeting while owner is offline; normal simulation resumes safely.
9. Difficulty and forced events update live without restart; repeated force-start cannot duplicate an active event.
10. Chat rate limits, memory caps and active NPC caps hold under stress.
11. Save corruption falls back safely to backup and logs the recovery.
12. All existing tests, PHP lint, YAML validation and PHAR build remain green.

Add admin diagnostics such as /network memorycheck, /network historycheck, /network eotw status and /network controlcheck. Update README and implementation plan only after each feature is actually implemented and tested.

## Implementation order

1. Persistent event journal + agent memory + grudges + /history.
2. Relationship/rivalry model + reputation + celebrity personas and contextual chat.
3. Drama director + LFF/recruitment + permission-safe insider audit.
4. Admin simulation pause/offline shield + live difficulty + Control Panel + forced Envoy/KOTH.
5. Season lifecycle + EOTW phases + season archive and guarded reset.
6. Mercenary contracts after economy/escrow exists.

Do not mark this feature complete based on data classes or chat templates alone. Completion requires event integration, persistence across restart, tests, and live Bedrock validation.
