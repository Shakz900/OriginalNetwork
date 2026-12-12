# Player-Faction AI — OriginalNetwork, 2026-12-11

Shaakir's brief (22:15–22:16 GMT): AI members in the PLAYER's faction — recruit them, they grind and make G-Sets for him, they call for help and answer his calls, /f banner is real.

## Recruitment (`src/Factions/PlayerFactionAiService.php`)

- **Free agents:** a 50-name pool of unattached AI (plus AI whose faction was wiped). `/f lff` shows them with role, gear tier and archetype/personality; `/f invite <ai-name>` invites a specific one you met in-world.
- **Accept/decline:** `acceptanceScore` 0–100. Base 50, + leader reputation/2, + wealthy faction (funds ≥ $100k: +10, ≥ $10k: +5), + wage ($1k+: +5 per $1k up to +15), + gear promise (+10, +20 for traders), + friendship/10 (up to +10). Opportunistic archetypes count wage double and rep half; defensive counts rep double. Then −25. `willAccept(score, roll)`: roll×100 < score.
- **No forced joining:** a decline starts a 1-hour cooldown before you can ask again.
- **Cap:** the faction member limit from the existing faction level system (default 15 + progression bonus). AI members count toward it — they are members, not extra.

## Grind for the leader

- `grindTick` (minute tick): each member earns XP (grinder 200, eventer 50, others 100) and `climbStep` buys ONE enchant book per tick (trader/spender try twice) of the highest affordable tier, same lottery as players (random enchant in tier, level 1..max, success 45–100, destroy 0–25 via `CosmicEnchantApplyOutcome::resolve`). Success writes the enchant onto the member's least-enchanted vault leather piece; destroy clears the slot; failure-survived records `lastClimb`.
- **They make G-Sets for the leader:** finished pieces go to the faction gear chest (`FactionGearChestService`) and the member announces the make in faction chat with the real enchants + fight record (`announceMadeSet`). The player takes the real item from the chest. They prioritise what the leader needs (missing G-Set pieces, better weapon); the rest they sell on /ah, proceeds to the faction bank.
- **Two-way:** members ask the leader for things too (better gear, money for materials, help in a fight) — `AiChatService::answerSpareAsk` and the spare-item flow.
- **Pacing:** members start with un-enchanted leather versions of all 11 special sets in their vault (`seedAiVault`, 44 items across vaults 1–2) and climb from there. See `docs/LIVING-WORLD-2026-12-11.md`.

## Help calls + /f banner

- **AI in trouble** (low HP, outnumbered, in the Warzone) calls in faction chat + a waypoint/marker (`callForHelp`).
- **Player calls:** `/f help` / `/f assist`. Free members answer — "free" = active, loyalty ≥ 40 (`LOYALTY_FREE_LINE`), not already responding, not refusing.
- **`/f banner` (2020-07-31 changelog, real now):** costs $100,000 + 500 souls, 1 active at a time, lasts 10s, `/f assist` teleports to it in 5s, cannot be placed/escaped in the End. Placing a banner in the Warzone IS the help beacon; free base members respond to it (`assistViaBanner`).
- **Explosive Snowball** is the same beacon for free: throwing one places a rift in the banner slot (10s, 5s travel, no End) instead of the $100k + 500 souls.

## Loyalty / leaving

- Loyalty starts 70. Paid +5/week, geared +8, unpaid −10/week, unanswered help −10.
- Below 30 (`LOYALTY_REFUSE_LINE`): refuses help calls and stops grinding. At 0: defects — recorded in unified reputation + grudges.
- `/f kick` / `/f promote` / `/f demote` / `/f invite` route AI names first in `FactionCommand`.

## Chat intents — members understand normal human chat (`src/Factions/AiChatService.php`)

Faction chat is how Shaakir talks to his members: short, slangy, typo'd messages, no commands. Parsed intents (in order): `gear_request` ("make me a god set" / "make me a bow" / "can someone make me a very strong attacking set, an Engineer set or a Dragon set" — `parseGearRequest` pulls the set alias + role damage/tank/ranger), `event_koth` / `event_lms` / `event_envoy` ("go get koth", "someone go claim LMS", "go grab the envoy"), `meet` / `drop_item` ("meet me at spawn and drop me the traveler set", "drop me X"), `help` ("come help me" → `assist`, free members come via the banner), `gank` ("go gank X" — each member decides via `shouldGo`, enemy tier 3 assumed for a named player target; up to 3 go, stayers are named with their reason), `status` ("what are you doing" / "where are you" / "wyd" — truthful lines from real task + location), `return_base` ("come back to base" / "come home"), then the older trade intents (`buy_request`, `claim`, `ask_enchants`, `ask_when`, `ask_price`, `decline`, `ask_spare`).

- **Errands** (`PlayerFactionAiService::assignErrand` / `errandTick`): best-placed free member volunteers (most resources for crafting, highest gearTier then loyalty for events); travel is real (KOTH/LMS/gank 120s, envoy 90s, meet 60s, help 30s, return 60s); arrival does the real thing (KOTH contender registered + hill held, LMS arena spawn, envoy looted, item handed over). Under-geared members are skipped and the refusal says why honestly. `answerStatus` reports real task + location per member.
- **Gear requests** (`requestGear` / `jobTick`): one open job per faction; volunteer = member with the most resources (banked XP + 2,000 per piece of the requested set already in their vault); completion = 4 pieces of one set, each with ≥1 custom enchant and ≥1 role enchant, delivered into the faction gear chest; faction-chat + direct notification when ready.

## Fairness

The player's faction gets no stat, gear or economy advantage: same jackpot cap (10,000 tickets/buyer/draw), same production recipes, same banner cost, same climb lottery. Every faction wants F Top 1, most money, best armour.

## Tests

`tests/player-faction-ai.php` (recruitment determinism, acceptance math, loyalty lines, banner cost/duration, claim picker, base build, fairness). Full suite: 2,292 checks PASS.
