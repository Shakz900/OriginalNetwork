# Vouched Middlemen — 2026-12-11

Shaakir, 2026-12-11 18:20 GMT: *"That's why we have vouched middlemen
they look for (ppl with higher rep) like me I wanna make it so I can
build my rep by doing small escrows then it gets bigger etc."*

This piece builds exactly that ladder. A middleman deal IS an escrow
deal with a middleman party attached — there is no second escrow and
no second reputation. Money/items stay locked in the real
`EscrowService` state machine (pending → active → ready → releasing →
completed / disputed / cancelled) and are released only by the agreed
outcome. The middleman is trust, not custody.

Live Bedrock verification: NOT DONE (needs Shaakir's Windows server +
Bedrock client) — never claim it.

## Files

| File | What |
|---|---|
| `src/Economy/MiddlemanService.php` | Pure rules: ladder, agreement, theft/tamper refusal, AI choice, status lines |
| `src/Economy/MiddlemanStore.php` | JSON persistence (`middlemen.json`): middleman records, deal links, journal |
| `src/Commands/MiddlemanCommand.php` | `/middleman` (list / status / progress / propose / accept / info) |
| `tests/middlemen.php` | Standalone tests: `php tests/middlemen.php` — all green (see §Tests) |

Nothing else was edited. `UnifiedReputationService`, `EscrowService`,
`EscrowStore`, `EscrowDeal`, `Main.php`, `plugin.yml`, `tests/run.php`
and `tests/chunk2.php` are untouched — the wiring below is for the
integrator.

## How a middleman deal works

1. A party to an escrow deal proposes a middleman:
   `/middleman propose <dealId> <player>` → `proposeDeal()`.
   Refused when the middleman is a party to the deal, cannot act
   (unified rep < 70, trust < 20, or suspended), or the deal value is
   above their current tier cap.
2. **Both** parties must accept: `/middleman accept <dealId>` →
   `acceptByParty()`. One-sided acceptance leaves the link
   `proposed`; it never activates. Only when both accept does the
   link become `active`.
3. The escrow deal proceeds exactly as normal (deposit → confirm →
   release). The middleman holds nothing; `EscrowService::release()`
   moves the assets to the right party.
4. On completion the integrator calls
   `completeDeal($dealId, "completed")` — trust +2, completed +1,
   volume += deal value. On a dispute resolved in the middleman's
   favour: `completeDeal($dealId, "fault_dismissed")` — same gain,
   plus a dismissed-dispute count. On a dispute upheld against the
   middleman: `completeDeal($dealId, "fault_upheld")` — trust −35,
   tier −1, possible suspension (see §Ladder).

## The middleman can never take held funds or alter the deal

There is no code path for it:

- `attemptTake($dealId, $actorId)` **always returns false**. Held
  assets live only in the escrow state machine, which has no
  "middleman withdraw" transition. When the actor IS the deal's
  middleman, the attempt is recorded (middleman journal + record,
  `theft_attempts` +1) and counts as a middleman-fault dispute:
  trust −35, tier −1, unified-reputation scam hit (see §Reputation
  hit). A non-middleman attempting the same is refused and journalled
  without a fault.
- `verifyDealTerms($dealId, $partyA, $partyB, $value, $actorId)`
  returns true only when parties and value still match exactly what
  both sides agreed to. A mismatch attempted by the middleman is
  refused and counts as a fault the same way.

## Contract for the AI deception service (sibling piece)

`hasVouchedMiddleman($dealId): bool` — true only when the deal has
an **active** middleman link whose middleman is currently vouched
(tier 2+, unified ≥ 70, trust ≥ 20, not suspended, using the unified
score recorded at proposal time). **The deception service must check
this BEFORE any scam/deception path and refuse it when true** — a
vouched middleman deal cannot be altered by an AI-AI escrow scam.
Route such deals through the normal escrow release instead. The
middleman link lives in `MiddlemanStore` keyed by escrow deal id
(`EscrowDeal` has no extras/metadata field and was not edited).

## The ladder (PLUGIN DEFAULTS — the wiki publishes no middleman values)

Shaakir's progression, as numbers. Every number below is a labelled
plugin default in `MiddlemanService` constants; Shaakir must confirm
or change them.

| Tier | Name | Cap | To reach |
|---|---|---|---|
| 0 | Unproven | $5,000 | — (starting tier) |
| 1 | Trusted | $25,000 | 5 completed middleman deals |
| 2 | Vouched | $100,000 | 15 completed middleman deals |
| 3 | Elite | $500,000 | 40 completed deals **and** $500,000 total value handled |

**Why these numbers:**

- **$5,000 start:** small enough that a brand-new middleman can
  only touch deals whose loss is survivable, large enough to be a
  real trade (a God Set piece, not a joke amount). This is the
  "small escrows" Shaakir described.
- **5 → 15 → 40 deals:** roughly ×3 each step, so each tier feels
  earned but reachable in a few weeks of active middlemanning, not
  a grind wall. 5 deals proves consistency; 15 proves it was not
  luck; 40 proves a career.
- **Tier 3 volume floor ($500,000):** stops farming Elite by
  middlemanning forty $1 deals. Elite must have handled serious
  money, not just many tiny deals.
- **Caps ×5 / ×4 / ×5:** each tier roughly quadruples/quintuples
  the last, so the cap jump always feels like a real promotion,
  while the top cap ($500,000) stays below the escrow high-value
  threshold's 2-confirmation world ($1,000,000) — Elite deals are
  big, but the very biggest deals still need the extra escrow
  confirmations on top of a middleman.
- **Trust +2 per completed deal (start 50, max 100):** a separate
  0–100 middleman trust score, so a middleman's *recent* conduct
  shows even before the tier moves. +2 means 25 clean deals to go
  from 50 to 100 — slow enough to matter, fast enough to feel.
- **Gate: unified reputation ≥ 70** (`UnifiedReputationService::
  TRUSTED_AT` / `canActAsMiddleman()`): vouched middlemanning is
  built on the ONE unified reputation, not a side score. Below 70
  you cannot middleman at all; below 20 trust you cannot either.

**Vouched** means tier 2+ (`isVouched()`), plus unified ≥ 70,
trust ≥ 20, not suspended. Tier 0/1 middlemen are real middlemen
building rep — they are just not called "vouched" yet. That word is
reserved for tier 2+, so players learn to trust it.

## Reputation hit for a middleman scam

A middleman scam is a **bigger** hit than a normal scam, because the
middleman was trusted by *both* sides:

- **Middleman trust: −35** per upheld fault (`TRUST_LOSS_PER_FAULT`).
- **Tier: −1** per upheld fault (`TIER_DROP_PER_FAULT`, as a penalty
  against the tier the deal count would otherwise give).
- **Unified reputation: −35** — `MIDDLEMAN_SCAM_UNIFIED_WEIGHT`
  (vs −20 for a normal `scam` in `UnifiedReputationService::
  EVENT_WEIGHTS`).
- **Suspension: 2 upheld faults** → suspended **7 days**
  (`SUSPENSION_SECONDS`), tier reset to Unproven, trust reset to 30.
  A suspended middleman cannot act and cannot take new deals; after
  the 7 days they re-earn from tier 0.

**Implementation note (honest):** `UnifiedReputationService` is
read-only for this piece and its `EVENT_WEIGHTS` has no
`"middleman_scam"` entry yet, so `recordEvent("middleman_scam")`
would silently do nothing today. Until the integrator adds the
one line in §Wiring (UnifiedReputationService), the service records
the fault as `"scam"` (−20, the largest existing weight, guaranteed
to land) **and** applies the full −35 to the middleman's own trust,
tier penalty and suspension counters. The −35 unified weight is the
design decision; −20 is what lands until the one-line addition.

## AI use

Same rules, caps and consequences as players. An AI middleman is a
subject id `"ai:<factionId>"` — no separate code path. An AI
middleman that scams pays the same price (unified `recordEvent`,
tier drop, suspension).

- `shouldUseMiddleman($value, $counterpartyReputation): bool` —
  true when **value ≥ $25,000** OR **counterparty unified rep < 40**
  (the direct-trade floor). Small deals with trusted counterparties
  do not need a middleman. Why $25,000: it is the Tier 1 cap — the
  point where a deal outgrows what a merely-Trusted middleman may
  touch, so a Vouched one is worth seeking. Why rep < 40: below the
  floor where AI will trade directly at all, so the middleman is the
  protection that makes the deal possible.
- `chooseMiddlemanForDeal($value, $candidates)` — best **vouched**
  (tier 2+) middleman whose cap covers the value: highest tier,
  then trust, then unified score. Returns null when nobody vouched
  can cover the value (e.g. $600,000 > $500,000 Elite cap).
- `findMiddlemen($candidates, $minTier = 1)` — listing for parties:
  tier desc, trust desc, completed desc; suspended/ineligible
  subjects excluded.

## Visibility

`/network rep` and the escrow UI must show middleman status. Do NOT
edit the rep command — the integrator adds the two lines in §Wiring.
Provided:

- `middlemanStatusLine($subjectId, $unifiedScore = null): string` —
  e.g. `MIDDLEMAN » Shaakir | VOUCHED | Tier 2 Vouched | cap
  $100,000 | 15 completed | trust 80 | 0 faults upheld | 0 dismissed`
  (or `SUSPENDED until …` while suspended).
- `middlemanProgressLine($subjectId): string` — current tier/cap
  and exactly what the next tier needs, e.g. `… 3 more deal(s) to
  Tier 2 Vouched (cap $100,000)`; Elite shows "top tier reached".
- `/middleman status [player]` and `/middleman progress` show the
  same lines in-game; `/middleman list [minTier]` lists online
  middlemen best first.

## Wiring snippets for the integrator (Main.php / plugin.yml / rep + escrow UI)

### 1. `src/Player/UnifiedReputationService.php` — one line (enables the −35 weight)

```php
// In EVENT_WEIGHTS, alongside "scam" => -20:
"middleman_scam" => -35,
```

Then in `MiddlemanService::recordFault()`, change the
`recordEvent("scam", …)` call to
`recordEvent(MiddlemanService::MIDDLEMAN_SCAM_EVENT_TYPE, …)`.
Until then the service deliberately records `"scam"` (−20) — do not
"fix" it by calling the unknown type, it would silently no-op.

### 2. `src/Main.php` — property, construction, getter, command registration

```php
use Network\Core\Commands\MiddlemanCommand;
use Network\Core\Economy\MiddlemanService;
use Network\Core\Economy\MiddlemanStore;

// Property (near $escrow / $unifiedReputation):
private ?MiddlemanService $middlemen = null;

// Construction (in onEnable, after $this->unifiedReputation is created):
$this->middlemen = new MiddlemanService(
    new MiddlemanStore($this->getDataFolder() . "middlemen.json"),
    $this->unifiedReputation
);

// Getter (near getUnifiedReputation()):
public function getMiddlemen() : ?MiddlemanService{ return $this->middlemen; }

// Command registration (near the other $commandMap->register(...) calls):
$commandMap->register("originalnetwork", new MiddlemanCommand($this));
```

### 3. `plugin.yml.build` — command + permission (no new permission needed)

```yaml
commands:
  middleman:
    description: Vouched middlemen for escrow deals
    usage: /middleman [list|status|progress|propose|accept|info]
    permission: originalnetwork.command
```

`originalnetwork.command` already exists (default true) — the
command reuses it, following `JackpotCommand`.

### 4. `/network rep` hook — `src/Commands/NetworkCommand.php`, in the `"rep"` branch after the existing score line

```php
$middlemen = $this->plugin->getMiddlemen();
if($middlemen !== null){
    $sender->sendMessage($middlemen->middlemanStatusLine($target->getUniqueId()->toString(), $score));
    $sender->sendMessage($middlemen->middlemanProgressLine($target->getUniqueId()->toString()));
}
```

### 5. Escrow UI hooks — `src/Economy/EscrowService.php`

```php
// In release(): after the deal is marked STATUS_COMPLETED, tell the
// middleman service so the middleman's record grows:
$middlemen = $this->plugin->getMiddlemen();
if($middlemen !== null && $middlemen->dealLink($deal->id()) !== null){
    $middlemen->completeDeal($deal->id(), "completed");
}

// In resolve(): "refund" branch (dispute resolved — staff decide fault):
//   fault upheld against the middleman:
//     $middlemen->completeDeal($id, "fault_upheld");
//   dispute resolved in the middleman's favour:
//     $middlemen->completeDeal($id, "fault_dismissed");

// In view(): after the $content is built, append the middleman line:
//   $middlemen = $this->plugin->getMiddlemen();
//   if($middlemen !== null && ($link = $middlemen->dealLink($id)) !== null){
//       $content .= "\n\n§6Middleman: §f" . $link["middleman_name"]
//           . " §8(" . $link["status"] . ", "
//           . ($middlemen->hasVouchedMiddleman($id) ? "§avouched" : "§enot vouched yet") . "§8)";
//   }
```

Note: `EscrowService::release()` already records unified
`escrow_completed` for both parties; the middleman completion is
additional (it is the middleman's record, not the parties').

## Tests

`php tests/middlemen.php` — all checks pass (run 2026-12-11,
PHP 8.3.6 CLI). Coverage:

- Ladder: Tier 0 $5,000 → 5 deals Tier 1 $25,000 → 15 deals Tier 2
  $100,000 → 40 deals + $575,000 Tier 3 Elite $500,000; trust +2/deal.
- Cap: $6,000 deal refused for Tier 0; no link left behind.
- Both parties must agree: one-sided acceptance leaves the link
  proposed; `hasVouchedMiddleman()` false until both accept.
- Hold/release: completion records the middleman outcome (the
  escrow release itself moves the assets — that is `EscrowService`'s
  job, tested in `tests/run.php`).
- Theft: `attemptTake()` always false; attempt recorded, fault
  counted, trust −35 (80 → 45), tier 2 → 1, cap $100,000 →
  $25,000, unified `scam` event recorded, non-middleman also refused.
- Tamper: changed value/party fails `verifyDealTerms()`.
- Dispute: 2nd upheld fault suspends 7 days, tier → 0, trust → 30,
  cannot act or take new deals. Dispute dismissed in the middleman's
  favour counts as a completion.
- AI: seeks a middleman at $50,000 or rep 20, skips at $1,000/rep 80
  and at $24,999/rep 40; `chooseMiddlemanForDeal` picks the Elite
  for $100,000 and null for $600,000; AI middleman earns Vouched
  after 15 deals and pays the same tier price for a fault.
- Visibility: status line (tier/cap/completed/SUSPENDED), progress
  line (deals to next tier / top tier reached).

Not run: the full suite (`tests/run.php`) — out of scope for this
piece; the integrator runs it. No live Bedrock verification.
