# Autonomous AI Faction Systems

## Strategic simulation

The Factions world runs a persistent director for 20 AI factions. The director evaluates economy, scouting, expansion, diplomacy and war decisions on its campaign tick. AI roster records are not all spawned at once; active workers and battle units are materialised only where their task requires them.

### Resource collection and outposts

- Each expanded outpost has eight physical resource deposits: coal, iron, gold, diamond, two oak logs and two stone blocks.
- Visible miners patrol the deposit yard, perform work animations, remove a validated deposit block and credit the matching faction stockpile.
- Depleted nodes regenerate on a five-minute cycle.
- Miners stand on adjacent clear tiles, not inside their resource block.
- Factions evaluate four cardinal outpost sites, bias selection toward their current scouting target, skip claimed/blocked sites, roll back failed claims and persist each chosen offset.
- Visible builders assemble the watchtower; mining, building and regeneration all use the selected offset.

### Scouting and long-term campaigns

- Scouts physically travel to a forward observation point, return to their faction and record a persistent intelligence report.
- Each faction stores a campaign target, phase, start time, wins and losses.
- The director selects targets using distance, faction strength and diplomatic stance. Allies are excluded from hostile target selection.
- War declaration sets an active enemy relationship; completed wars convert that relationship to a long-term rivalry. Draws become stalemates/rivalries rather than leaving a permanent active-war flag.
- Initial diplomacy is seeded deterministically. Factions can form alliances, maintain rivalries and develop alliances when they share a strategic enemy. Relations persist across restarts.

## Army movement and combat

- Each declared war mobilises ten active NPCs per side (20 combatants total): infantry, archers, two attacking siege operators and two defending engineers.
- Armies start at their own bases and move toward strategic objectives rather than spawning at the battlefield.
- Repeated local A* searches use actual loaded world blocks, load the nearby terrain needed for each search, cache waypoints, step around obstacles, jump one-block obstructions and re-path when stuck.
- Units stage at the enemy approach; defenders hold the base until attackers enter engagement range. Combatants pursue, strafe, retreat at close range when using bows and consume golden apples at low health.
- This is receding-horizon local A*, not a single precomputed path across the entire world. It can re-plan as the army moves and terrain changes.

## Destructible base siege

- The defending faction closes its three-wide base entrance with a physical 3×3 obsidian gate when the war is staged.
- Two siege operators navigate to the attacker's artillery position and assemble a visible iron-block cannon on a stone-brick platform.
- The cannon launches real PrimedTNT entities. Their fuse, motion, explosion and nearby entity damage are handled by the server.
- Siege TNT has controlled block damage: vanilla explosion block-breaking is disabled for these registered shells, and each impact damages only the next designated gate block. Each of the nine obsidian gate blocks takes two shell impacts. This prevents artillery from randomly destroying unrelated map or player-built structures.
- After the 3×3 gate is breached, infantry advance through the opening toward the defender's core. A capture requires the full gate breach, an attacker reaching the core area and the defenders being reduced to two or fewer surviving units.
- Defenders build physical side barricades when the army approaches. Engineers periodically repair damaged barricades and can rebuild a breached obsidian gate block while the gate is not fully open.
- Gate repairs are deliberately slower than a coordinated cannon barrage: a full gate requires 18 shell impacts, with a bounded repair window so a sustained assault can make progress.
- Only a successful core assault transfers the AI territory claim. Winning a fight without breaching and reaching the core does not capture the base.

## External strategy AI

The strategy adapter supports either provider:

- OpenAI Responses API (https://api.openai.com/v1/responses).
- Google Gemini Interactions API (https://generativelanguage.googleapis.com/v1beta/interactions).

Configuration is in resources/config.yml under ai.strategy:
- enabled: true
- provider: openai or gemini
- model: gpt-6.2-astra or gemini-3.8-flash
- api-key-env: OPENAI_API_KEY or GEMINI_API_KEY
- interval-seconds: 600

The API key is read from the server process environment, never stored in the plugin config or sent to players. Both providers are sent with storage disabled. If you switch provider, the default model and key environment variable automatically switch too unless you explicitly override them. The gateway uses cURL multi polling, a 3-second connection timeout and a 15-second request timeout; it does not wait synchronously in the game tick. The model receives a compact faction-only snapshot and may suggest campaign targets or diplomatic stances. Every returned faction ID and order is validated by the server; the model cannot execute commands, edit blocks, deal damage or bypass faction rules. If the provider is unavailable or no key is configured, the deterministic in-server director continues operating.

A ChatGPT subscription does not automatically provide an OpenAI API key. To activate OpenAI, set OPENAI_API_KEY in the Windows environment before starting the server. For Gemini, set provider: gemini and provide GEMINI_API_KEY in the Windows environment; the gateway selects gemini-3.8-flash and GEMINI_API_KEY automatically unless you explicitly override them. API usage may be billable by the provider.

## Admin diagnostics

- Admin-only /network ai lists the 20 AI factions, current war, strategy provider readiness, alliance/rivalry counts, campaign phases, scouting targets, outposts, war scores and stockpiles.
- /network ai <faction> filters the faction diagnostics.
- Admins can use /network ai war <attacker-id> <defender-id> to force a controlled campaign battle; allied pairs and concurrent wars are rejected.

## Verification and limits

- tests/ai-faction-systems.php checks the resource catalogue, physical mining, expansion rollback, scout and builder behavior, ten-unit army setup, A* movement hooks, TNT gate progression, defensive building/repairs, diplomacy, provider adapters and admin diagnostics.
- The full and incremental development pipelines run the AI faction regression suite and build a staging PHAR.
- Source-level and headless server checks do not prove what a connected Bedrock client sees. A live Bedrock client session is still required to verify the visible cannon projectile, gate block changes, NPC pathing around real player-built obstructions, and combat presentation. The runtime plugin has not been replaced and the live server has not been restarted as part of this source-only batch.
