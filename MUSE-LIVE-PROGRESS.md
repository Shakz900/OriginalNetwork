# Muse live progress — OriginalNetwork

Honest status ledger. Automated tests, in-server Axolotl load tests and
live Bedrock gameplay are three different things and are never merged.
**Live Bedrock verification has NOT been done for anything below** —
it needs Shaakir's Windows server + Bedrock client.

## 2026-12-12 — Realistic game timing (AH pacing / schedules / offline)

Shaakir inspected AuctionHouseService: the 8-listing faction cap and
40-listing global AI cap bound holdings but not timing. Implemented
and wired into the real execution paths:

- **Persistent staggered schedules** (`AiScheduleService`,
  `ai_schedule.json`): every faction has its own next-due per activity
  (director, gather, scout, build, produce, list, buy, jackpot,
  retaliation, engineering, espionage). Director + chunk-2 ticks fire
  every 5s; claims decide who acts. Periods scale with personality
  (patience/caution/greed/aggression) and market heat.
- **AH pacing**: per-faction listing cooldown (~20 min, personality
  scaled) + global AI rate limit (1 listing / 90s + jitter, max
  30/hour), claimed atomically inside `listForFaction` — the single
  gate for all AI listings. 8/40 caps retained.
- **Surplus only**: produce-for-sale only from stockpile above the
  reserve for equipment, defence, upgrades and current goal; the
  stockpile is really debited when listing.
- **Bounded offline progress**: restart after >15 min re-staggers all
  overdue schedules over their periods; missed slots are discarded,
  never replayed. 8 hours away ≠ 8 hours of catch-up in one second.
- **No login-triggered activity**: join handlers touch no AI economy;
  simulation ticks run with zero players online.
- **SOTW**: zero starting stockpile, schedules seeded in the future —
  no instant bases, fabricated stockpiles or opening AH dump.
- **Persistence**: atomic JsonFileStore writes + .bak recovery;
  claim persisted before action, so a crash loses at most one cycle
  and can never duplicate items/money.

Proof (`tests/ai-timing.php`, 36 checks): 20 factions listing as fast
as allowed for 2 simulated hours = 60 listings, max 1 in any minute,
min gap 90s; 8h-offline restart = 0 listings and single-digit
produce/buy/jackpot in the first minute; login paths clean; surplus
consumption exact, reserve intact, same stock cannot sell twice;
cooldowns survive restart and corrupt-file recovery.
Suite **2,513 PASS exit 0**, PHPUnit 31/128 OK, php -l clean
(360 src files). Axolotl 5.51.3 load: Done (8.475s), 0
CRITICAL/ERROR, schedule persisted for 20 factions with spread due
times, 0 AH listings during ~45s runtime, clean stop.
Phar 3,932,402 bytes. Commits: 52ed772, 4eb15c8 + tests/docs.
Not pushed by the builder — parent verifies and pushes.

Honest gaps: autonomous recruitment has no tick path yet (schedule
slot reserved); player-faction grind runs on the 1-minute
housekeeping gate per member; live pacing feel unverified in Bedrock.

## Earlier 2026-12-12 checkpoints (summary)

- Checkpoint 1 (playable fun): screenshot look, teammates fight,
  director real health/events, survival override. 2,341 PASS.
- 2.1: Phoenix save, production duplication killed, mercenaries fight
  with self-interest, personality economics + AH buying. 2,379 PASS.
- 2.2: contextual memory/rumour spread, decision engine, diplomacy
  re-evaluation, outcome learning, scenarios A/D/E/H. 2,413 PASS.
- 2.3: warfare roles/prep, AI cannons, engineering, espionage,
  practice adaptation, 10v10, global 44 HP, events, scenarios B/C/F/G.
- 2.4: exploit fixes (money-note tamper, jackpot double-pay, AH cap),
  leader succession, persistence hardening, ledger. 2,478 PASS.
- Details: `docs/AI-LOGIC-AUDIT-2026-12-12.md`, `WISHLIST-CHECKLIST.md` §11.
- Blocked on Shaakir: /vote site, Hardpoint coordinates, jackpot
  defaults ($500/24h/100% unconfirmed), live Bedrock play feedback.
