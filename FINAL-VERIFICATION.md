# OriginalNetwork — Final Verification Checklist (2026-12-12 reconciliation)

Single authoritative status separation. **LIVE-BEDROCK-VERIFIED is
empty for everything** — no Bedrock client test has been done; that
is Shaakir's Windows server + client step and is never claimed here.

## Git reconciliation (point 1)

- Stage A–D local commits: `60eb423 a0d371b 9b39ae5 73a41b1`
  (A), `3eabd03 af0a8f7 c49fb5d 1309991` (B), `68bb76d bbc173b
  80dca7f` (C), `8cd6226 0613519` (D), on top of timing head
  `5fd9308`. 33 files changed A–D.
- Builders did not push (by protocol); **parent snapshot-pushed**
  Stage D as `6027eb1` + `db27825` (464 eligible files). Verified
  against sync record `OriginalNetwork.muse-github-snapshot-sync.json`
  (27 entries): last two pushes contain exactly the 464 eligible
  files, none missing, none extra.
- Excluded from public repo by snapshot rules: 12 binary reference
  images (`docs/reference/*.jpg`, incl. god-bow/scoreboard/cosmic-ref
  01–10). They exist locally only. No other unpushed Stage A–D change.
- This reconciliation adds local commits `11e5f9e`, `fda9e3c`,
  `5585972` (+ this docs commit) — **not yet pushed**; parent
  verifies/pushes/phar. Final verified code SHA: `5585972`.

## Verification run against `5585972` (point 3)

| Check | Result |
|---|---|
| Full suite `tests/run.php` | **2,691 PASS, exit 0** (was 2,665; +26 reconciliation) |
| `php -l` all src | 365 files clean |
| PHPUnit | 31 tests / 128 assertions OK |
| validate-source | exit 0 (1 pre-existing EndMobSpawnerService warning) |
| PHPStan L5 vs Axolotl 5.51.3 phar | 446 findings, exit 1 — exactly the recorded baseline, none new in touched files; 3 were real (`RIGHT_CLICK_AIR` undefined) and are now fixed, so baseline should drop on next run |
| Axolotl 5.51.3 load (phar 4,038,716 bytes) | Done (9.195s), 0 CRITICAL/ERROR/Fatal, **0 leaked-entity warnings**, clean stop, 0 players |
| 7-day 20-faction sim (`SIM_DAYS=7`) | exit 0; gathered 71,632, listed 1,990 (max 12/hour), sold 378, wars 154, alliances 31, recruits 311, mercs 19, scouts 21,639, events 3,910; money reconciles exactly (294,154 + 588,146 − 135,300 = 747,000); stockpiles reconcile with provenance ledger; restart burst bounded |
| Live Bedrock | **NOT DONE** |

## Status by area

| Area | IMPLEMENTED | AUTOMATED-TESTED | AXOLOTL-LOAD-TESTED | LIVE-BEDROCK-VERIFIED |
|---|---|---|---|---|
| 20 AI factions, intel/no-omniscience, event intel, war telemetry | yes | stage-a | yes (war declared live, Stage A) | no |
| Scheduling/timing, recruitment, provenance, AH 40% supply | yes | stage-b, ai-timing | yes | no |
| Physical/simulated reconciliation, production lifecycle | yes | stage-c | yes | no |
| Trust tiers, merc escrow, diplomacy, scam propagation, ghosts | yes | stage-d | yes (siege TPS ~19–20, 0 players) | no |
| Cannon backoff, entity-leak fix, raid teleport/logout | yes (2026-12-12) | reconciliation | yes (0 leaked, 0 abort spam) | no |
| Economy conservation (jackpot/AH/escrow/merc/war vault) | yes | reconciliation, escrow, jackpot-cap, stage-b/d | partial | no |
| Practice parties, 1v1/5v5/6v6/10v10 | yes | parties-teammodes | load only | no |
| CosmicPE Raid Status | yes | chunk2, reconciliation | load only | no |
| Betrayal mechanics | yes | checkpoint22/23, stage-d | load only | no (0 betrayals in sim) |
| Enchants (230) | yes, APPROX 23 | enchant tests | smoke tests in-server | no |
| /vote claim | BLOCKED — no vote site/verification API | — | — | — |
| Hardpoint arena | BLOCKED — no coordinates from Shaakir | — | — | — |
| Jackpot defaults $500/24h/100% | plugin defaults, unconfirmed by Shaakir | jackpot-cap | load only | no |

## Outstanding defects / honest gaps

- Economy deflationary without player demand (7-day sim vaults
  747k → 294k); earning progression PARTIAL.
- Betrayals 0 in both sim runs — mechanic exists, emergence rate
  unproven live.
- PHPStan 446 baseline (always-true/false, method_exists, unused
  properties) — recorded, not clean.
- Pathfinding ~11.6ms/route is the loaded hot spot (budget-gated).
- Named Task subclasses not SafeTick-wrapped.
- Player-load performance (1 player vs 20 AI, PvP) untested.
- 12 reference JPGs local-only (snapshot binary exclusion).
