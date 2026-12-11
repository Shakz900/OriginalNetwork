# AI Deception Rules — 2026-12-11

**Status: PLUGIN DESIGN DECISION, not wiki canon.** The CosmicPE wiki
publishes NO deception mechanic — no fake offers, no betrayal decision,
no scam system, no `/report`. Everything in this document is an
OriginalNetwork design decision made by Shaakir on 2026-12-11
(18:18–18:19 GMT). Do not cite it as CosmicPE behaviour, and do not
"fix" it by matching a wiki page that does not exist.

Code: `src/Economy/DeceptionService.php`, `src/Economy/DeceptionConfig.php`,
`src/Economy/ReportService.php`, `src/Commands/ReportCommand.php`.
Tests: `tests/deception.php` (standalone, `php tests/deception.php`).

## 1. The split — the one rule that matters most

| Counterparty | Escrow / AH / jackpot / atomic settlement | Unprotected direct trade / negotiation |
|---|---|---|
| **Player** | **ALWAYS SAFE.** An AI cannot deceptively alter a player escrow deal after confirmation. The escrow state machine holds the exact deposited item (encoded at deposit, enchants/NBT preserved) and money; `DeceptionService::attemptPlayerEscrowDeception()` always refuses and never touches the deal (test-proven: the deal record is byte-identical afterwards). | Deception allowed, bounded by §2–§5. The deception is in what was PROMISED vs what is actually offered — always inspectable before the player accepts. |
| **Another AI faction** | **CAN be scammed inside escrow** (Shaakir 18:19 GMT). The scam goes through the REAL escrow state machine (pending → active → ready → releasing → completed / disputed / cancelled) — no bypass, no second escrow. The scammer submits a deceptive offer/confirmation the victim AI accepted; on release the victim receives the lesser item / worse terms. Real money/item effect on faction funds, journal entry, reputation drop, grudge. | Same unprotected-trade deception as vs players. |

**Vouched middleman:** a deal with a vouched middleman is immune to
AI-AI escrow scams even for AI. `DeceptionService::hasVouchedMiddleman()`
is the hook point — by default it reads `vouched_middleman: true` on the
deal record; the integrator wires the sibling middleman system into it
(see §8). A middleman deal is the safe route even for AI.

## 2. When AI may deceive (DeceptionService::decideDeception)

Per-archetype BASE chance (before gain/detection modifiers), as named
constants `DeceptionService::BASE_CHANCE`:

| Archetype | Base chance | Why |
|---|---|---|
| opportunistic | 0.35 | Lives by the deal; most likely to con |
| trader | 0.30 | Deals are the whole game; will bend one |
| raider | 0.18 | Prefers taking by force, but will cheat a mark |
| aggressive | 0.08 | Prefers a straight fight to a con |
| defensive / honourable | 0.05 | Almost never risks its standing |

("Honourable" is not an archetype in `AiFactionPersonality` — it maps to
defensive here.)

The decision weighs gain vs cost like a human would:

```
chance = base × (1 + min(1, gain / $50,000) × 0.5) × (1 − detection × 0.5)
clamped to 0–0.60. willDeceive = roll < chance.
```

Hard gates (any one denies, with a reason string):
- Deception disabled in config → `deception_disabled`.
- Context is protected (`escrow`, `ah`, `jackpot`, `atomic`, `middleman`) → `protected_context`.
- Unknown context → refused (only the listed unprotected contexts are allowed).
- Protected player (§5) → `protected_player`.
- Only god set / irreplaceable item → `irreplaceable_item`.
- Value over cap (§5) → `value_over_cap`.
- Severity over the configured max → `severity_over_max`.
- Barred from direct trades → `barred_from_direct_trades`.
- Cooldown running → `cooldown`.
- Daily budget exhausted → `daily_budget_exhausted`.

**Budget + cooldown:** max **3 deceptions per AI per day**, max **1 per
hour**, **1-hour cooldown after ANY deception** (attempted or not). The
budget is spent on the attempt, not the success — trying and being
caught still costs the AI its slot. WHY: deception must stay rare
enough that most AI deals are honest, so players can still trust the
system; a faction that cons constantly would be unplayable to trade
with and the reputation system would have nothing left to protect.

## 3. How AI deceives (concrete mechanics, not flavour)

Every kind produces a concrete offer — promised vs actual — that the
trade/negotiation layer presents, with the actual item/NBT inspectable
before accepting. No hidden theft ever.

| Kind | Severity | Mechanic |
|---|---|---|
| `lowball_bait` | low | Quote a low price, demand more at the last step. Player sees the new price before paying. |
| `false_scarcity` | low | "Last one" when stock exists. Only words; the item and price are real. |
| `item_swap` | medium | Promised item vs actual item differs (e.g. god set piece → plain diamond piece). `verifyOffer()` catches it. |
| `fake_promise` | medium | Promised terms vs actual terms differ (price, count, delivery). |
| `honour_then_betray` | high | Break a truce/deal for a gain. Full reputation + grudge + diplomacy consequences. |

Tell: every kind ships a `tellFor()` line — an inconsistency the
player can spot ("The price changed between the first quote and the
final offer", "The enchantments / lore do not match what was promised").

**What AI may NEVER do:** bypass transaction security, duplicate
items/money, steal via exploits, or use admin powers. A deception is a
real in-game action with a real item/money effect, inspectable before
confirming.

## 4. Detection + counterplay

- **Inspect before accepting.** The actual item (name, count,
  enchantments, lore, NBT) is shown before the player confirms. The
  deception is in the promise, not in a hidden swap.
- **Verify step.** `DeceptionService::verifyOffer($promised, $actual)`
  compares every field and returns `["clean" => bool, "discrepancies" =>
  [...]]`. The trade layer calls this before the player accepts.
- **Escrow is the safe route** (2% fee) — always, for players.
- **Reputation warning.** `DeceptionService::warningLine($score,
  $playerMemory)` returns the line the rep display shows (wiring in
  §8, the rep command itself is NOT edited here):
  - score < 20 or 2+ scams: "HIGH RISK — this faction has scammed before. Use /escrow only; never pay first."
  - score < 40 or 1 scam / broken deals: "Caution — low reputation / broken deals on record…"
  - score ≥ 70 and 3+ honoured: "Trusted trader…"
  - otherwise: "No scam history on record. Still verify the actual item…"
- **AI tells / inconsistencies** (§3) and low reputation / scam
  history are visible before dealing. High-rep AI is trusted; low-rep
  AI is visibly suspect.
- **AI-AI detection.** `DeceptionService::detectionChance()`:
  base 0.40 (defensive/trader), 0.35 (opportunistic), 0.30 (aggressive),
  0.25 (raider); +0.10 if the scammer's unified rep is < 40; +0.15 per
  past scam by that scammer (cap +0.30); clamped 0.05–0.85. The victim
  rolls against it before release.

## 5. Safety bounds

| Bound | Value | Why |
|---|---|---|
| New-player protection | First **hour** on the server AND first **3 trades** (`isProtectedPlayer`) | A new player has no rep history to read and no escrow habit yet; the first trades must teach trust, not punish its absence. Uses `Player::hasPlayedBefore()` / first-join time in the live layer. |
| Irreplaceable items | A player's ONLY god set / irreplaceable item can never be the target (`mayTargetItem`) | Losing the one thing you cannot get back is not gameplay, it is griefing. |
| Value cap | `MAX_VALUE_PER_DECEPTION = $250,000` per deception | One con can sting; it cannot wipe a player or a faction. WHY $250k: above the price of most single items, below a god set — a bounded lesson, not a bankruptcy. |
| Config | `DeceptionConfig`: `enabled` (default true), `maxSeverity` (default `medium`), `maxValuePerDeception`, `newPlayerProtectionSeconds` — from `config.yml` `deception:` | Server owners can turn the whole system off or cap it without code. Severity never lifts the bounds above. |

## 6. Consequences

Caught / reported AI pays, through the systems that already exist:

- **Unified reputation** (`UnifiedReputationService::recordEvent`):
  `scam` −20, `scam_attempt` −8, `agreement_broken` −10,
  `betrayal` −15. Scores feed the existing gates (score < 20: AI
  refuse unprotected deals; < 40: direct trades refused; ≥ 70:
  trusted).
- **Grudge in BotMemory + director:** victim remembers the scammer —
  `DeceptionService::recordScamInBotMemory()` feeds BotMemory's grudge
  channel (harm by name raises `grudgeAgainst()`, relation set to
  enemy), and the live layer calls
  `AiFactionDirector::addGrudge($victim, $scammer, 40)` on a scam
  (25 on a detected attempt). A repeat scammer is never treated as
  unknown.
- **Trade penalties:** `AiProductionService::rememberPlayer()` records
  `scam` / `scam_attempt` / `broken` per player, so the existing
  multipliers apply — scammer pays ×1.5, broken ×1.25, trusted ×0.95 —
  and `willTradeWith()` refuses after 2+ scams.
- **Diplomacy damage:** the live layer wires a hook (see §8) —
  `FactionDiplomacyService` / director relation damage when a faction
  is scammed by another. This service only calls the hook; it does not
  edit diplomacy.
- **Bar from direct trades:** `isBarredFromDirectTrades()` — **24h**
  after a caught scam (upheld report), **12h** after a detected
  attempt. An undetected AI-AI scam does NOT bar (nobody caught the
  scammer in the act) — but the victim still received the lesser item,
  so reputation + grudge still land, and the 1h deception cooldown
  still applies.
- **Honouring rebuilds trust:** `recordHonoured()` records
  `trade_honoured` (+2) and AI player-memory `honoured`, so reputation
  recovers slowly through honoured trades (plus the existing 30-day
  decay). Reform is possible; it is just slow.

## 7. /report + evidence

`/report <player-or-AI-faction> <reason>` — `ReportService` +
`reports.json` (`ReportCommand` for the live command).

- **Evidence is real data or it is rejected.** The service accepts an
  evidence snapshot only when built from a recorded deal/trade: source
  in `escrow | trade | money_pay | auction_house | jackpot`, a deal or
  transaction id, offered AND actual values, and a timestamp.
  `buildEvidenceFromEscrowDeal()` / `buildEvidenceFromTrade()` build
  it. A report with only player-typed claims is rejected with an
  explicit error. The command attaches the reporter's most recent
  escrow deal with the target automatically; when no deal record
  exists the report is filed with **"weak"** evidence (labelled, so
  staff know it is unverified) and staff must investigate before
  upholding.
- **Staff:** `/report list [open|upheld|dismissed]`,
  `/report view <id>` (full snapshot), `/report resolve <id>
  upheld|dismissed [false]` — all `originalnetwork.admin`.
- **Upheld:** target takes `scam` (−20) + a 24h direct-trade bar.
- **Dismissed as false** (`resolve <id> dismissed false`): the
  REPORTER takes a reputation hit (`scam_attempt`, −8) so the system
  cannot be spammed to grief AI factions or players. A plain
  `dismissed` (not proven false) costs nobody anything.
- **Rate limit:** 10 minutes between reports per reporter, max 5/day.

## 8. Wiring the integrator still has to do (NOT done here — shared files untouched)

**Main.php — construction (in `onEnable`, next to the other chunk-2 services):**
```php
use Network\Core\Economy\DeceptionConfig;
use Network\Core\Economy\DeceptionService;
use Network\Core\Economy\ReportService;
use Network\Core\Commands\ReportCommand;

// after $this->unifiedReputation / $this->aiProduction / $this->escrow exist:
$this->deception = new DeceptionService(
    $this->getDataFolder() . "deception.json",
    DeceptionConfig::fromArray((array)$this->getConfig()->get("deception", [])),
    $this->unifiedReputation,
    $this->aiProduction,
    $this->escrow->store(),
    fn(string $factionId, int $amount) : bool => $this->factionCampaign->adjustFactionVault($factionId, -$amount),
    fn(string $factionId, int $amount) : bool => $this->factionCampaign->adjustFactionVault($factionId, $amount),
    fn(string $victim, string $scammer, int $amount) : void => $this->aiFactionDirector->addGrudge($victim, $scammer, $amount),
    // Diplomacy damage hook — replace with the real call once the diplomacy
    // service exposes one (it currently only handles player factions):
    // fn(string $victim, string $scammer) : void => $this->aiFactionDirector->addGrudge($victim, $scammer, 10),
    null,
    null, // middleman check — sibling middleman system wires its hook here
);
$this->reports = new ReportService(
    $this->getDataFolder() . "reports.json",
    $this->unifiedReputation,
    $this->deception,
);
```
Add fields + getters (follow the existing `getJackpot()` / `getAiProduction()` pattern):
```php
private ?DeceptionService $deception = null;
private ?ReportService $reports = null;
public function getDeception() : ?DeceptionService{ return $this->deception; }
public function getReports() : ?ReportService{ return $this->reports; }
```
Register the command (next to the other `register()` calls):
```php
$commandMap->register("originalnetwork", new ReportCommand($this));
```
**Main.php — minute tick (`tickChunk2()`, next to the spies/mercenaries prune calls):**
```php
$this->deception?->prune($now);
```

**plugin.yml.build — new command + permissions (append to `permissions:` and add a `commands:` section if the build keeps one; the file currently declares only permissions):**
```yaml
  originalnetwork.report:
    description: Allows use of /report to report scammers with evidence
    default: true
```
Command declaration for `/report` (name `report`, permission `originalnetwork.command`, staff subcommands gated in code by `originalnetwork.admin`).

**config.yml — optional section (all values are the defaults if absent):**
```yaml
deception:
  enabled: true
  max-severity: medium   # low | medium | high
  max-value-per-deception: 250000
  new-player-protection-seconds: 3600
```

**Rep display warning (NetworkCommand `/network rep` — NOT edited here):**
```php
$sender->sendMessage(DeceptionService::warningLine(
    $score,
    $this->plugin->getAiProduction()?->playerMemory($factionId, $target->getUniqueId()->toString()) ?? []
));
```
**Trade layer (no /trade command exists yet — when one is built):**
before presenting an AI offer, call
`$deception->decideDeception([...context...], $roll)` and, when it
deceives, `$deception->makeDeceptiveOffer(...)` + present promised vs
actual; before the player accepts, call
`DeceptionService::verifyOffer($promised, $actual)` as the verify step
and refuse the trade when the player walks away. New-player check:
`$deception->isProtectedPlayer($player->getFirstPlayed(), time(),
$completedTrades)` — `hasPlayedBefore()` / first-join time from
`PlayerListener` is the live source. Irreplaceable check:
`DeceptionService::mayTargetItem($isOnlyGodSet, $isIrreplaceable)`.

**Diplomacy hook (open item):** `FactionDiplomacyService` only handles
player factions today, so there is no AI-AI diplomacy-damage call to
wire yet. The hook parameter exists and is called; the integrator
should point it at the real AI-AI relation damage once that exists
(suggested interim: an extra `addGrudge($victim, $scammer, 10)` — see
the snippet above). Do NOT invent a diplomacy call in this service.

## 9. AI memory

Deception outcomes feed the memory that already exists — nothing new
is invented:

- `AiProductionService::rememberPlayer()` — honoured / broken / scam /
  scam_attempt per player, driving price multipliers and
  `willTradeWith()`.
- `BotMemory` — `recordScamInBotMemory()` raises the grudge and sets
  the relation to enemy, so a repeat scammer surfaces in
  `topGrudge()` and is never treated as unknown.
- `AiFactionDirector` grudges — via the injected `$addGrudge`
  callback (40 on scam, 25 on detected attempt).
- `UnifiedReputationService` events — the single audit trail, with
  30-day decay, so a reformed faction can recover.

## 10. What is NOT built here (and why)

- No `/trade` command and no AI direct-trade UI exist yet, so the
  live presentation of a deceptive offer (promised vs actual in a
  form) is a wiring task for whoever builds the trade layer — this
  service only produces the offer and the verify step.
- Middlemen are BUILT (sibling work, same run): `MiddlemanService` +
  `/middleman`, rep ladder, `hasVouchedMiddleman()` wired to the real
  middleman store — see `docs/MIDDLEMEN-2026-12-11.md`. A vouched
  middleman deal is the safe route even for AI-AI deals, and a
  middleman scam is a bigger unified-reputation hit (−35) than a
  normal scam (−20).
- No AI-AI diplomacy-damage call exists yet (see §8, open item).
- Live Bedrock verification: NOT DONE (needs Shaakir's Windows server
  + Bedrock client) — never claim it.

## 11. In-server behaviour test — 2026-12-11 18:39–18:47 GMT

Real Axolotl-PM 5.51.3 server (MC 1.26.60, protocol 2225, PHP 8.4.28),
plugin phar built from the fixed source, fresh world, no Bedrock client.

**Enable:** "Done (10.505s)" then "Done (10.625s)" and "Done (9.115s)" on
the crash-restart — plugin enabled cleanly every time, 20 sky vaults, 298
AI agents, 247 enchantment definitions (230 official, 230 live), End ready,
LMS arena built. **Zero CRITICAL/ERROR in server.log across all three runs.**
Clean shutdown exit 0 on the `stop` run.

**Console commands (before the fix):** `events` full schedule (KOTH 5 min
confirmed); `network history` shows SERVER HISTORY + the new HALL OF FAME
page; `jackpot status`, `report list`, `middleman list` all refused console
with "This command can only be used in-game." — a real gap, because staff
review needs console access.

**Console fix (18:43 GMT, 3 files):** `ReportCommand` (`list`/`view`/
`resolve` now take `CommandSender`, staff check unchanged — console has
admin), `MiddlemanCommand` (`list`/`info` from console, propose/accept/
status/progress stay player-only), `JackpotCommand` (`status`/`draw` from
console, `buy` stays player-only). Rebuilt phar (3,335,889 bytes), restarted,
re-tested in-server: `jackpot status` → "Pool $0 | tickets 0 | next draw in
00:00"; `report list` → "0 open (0 open total)"; `middleman list` → tier 1+
list, none online; `middleman info 1` → "Deal #1 has no middleman.";
`report view 1` → "No report #1." All correct. `php -l` clean on all three
files; deception/middleman/jackpot-cap test files still pass.

**TPS:** `status` at idle — Current TPS 20, warzone 0.33ms (25 entities)
then 16.47ms (50 entities, spawn terrain still settling), End 0.13ms.

**Crash test:** `kill -9` on the server process mid-run (exit 137 as
intended), restart on the same data — clean enable, all JSON stores loaded
intact, no corruption, no draw left half-settled (jackpot had no tickets,
so the draw-resume path itself could not be exercised — recorded honestly).

**AI activity — the important finding:** with zero players online and the
default `pause_when_empty: true` (`AdminControlService::isPaused()` —
offline protection + pause-when-empty + 0 players), the whole AI director
is frozen by design: after ~8 minutes, director stockpiles were all 0,
`ai_production` / `jackpot` / `deception` stores empty, faction vaults
unchanged (128,300 total). That is the offline-protection design, not a
bug — but it means **AI behaviour cannot be observed in-server without a
player online**. To observe it, the test server's `admin_controls.json`
was set to `pause_when_empty: false` (test-server config only, not source)
and the server restarted: the director immediately declared
"AI FACTION WAR NovaGuard has had enough of AstralWolves" and began
gathering. Observation of stockpile growth / production / AH listings
after the unpause is recorded in `docs/MISSING-LOGIC-2026-12-11.md`.

**What could NOT be tested without a Bedrock client:** filing a `/report`
(needs a player reporter), buying jackpot tickets (needs a player wallet),
proposing/accepting a middleman (needs two online parties), a deceptive
offer being shown to a player, disconnect-mid-trade, two deals at once,
a middleman dispute, a false report — all of these need real players.
The unit tests (`tests/deception.php` 82 PASS, `tests/middlemen.php`,
`tests/jackpot-cap.php` 44 PASS) cover the logic; the live-player paths
stay unverified until Shaakir's Windows server + client.
