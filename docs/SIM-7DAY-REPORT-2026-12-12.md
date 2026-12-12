# 7-Day Faction Lifecycle Simulation — 2026-12-12

Main named estate factions (Hoxton is the player faction; Homerton, HollyST, Pembury allied; LondonFields, Amhurst, BethnalGreen, RR, Kingsmead hostile) plus the 20 cosmic AI factions, driven through the real lifecycle systems (AiLifecycleService registry/provenance/distribution/combat, AiResourceLedger gathering, AiScheduleService pacing, personality/brain decisions, need-based Auction House). Pieces exist only after production jobs consumed inputs over craft time; kills only from modelled damage by equipped members; money conserved exactly.

Money: seed $1,134,000 = vaults+gear funds $106,965 + sinks $1,054,208 − player demand $27,173. Conservation: EXACT.
Battles 33, Hoxton raids 13 (ally help in 13), alliances formed 18, betrayals 0, espionage ops 0, intel shares 39, event participations 0.
Auction House: 514 listings over 7 days (3.1/hour average, cap is a maximum not a target), 348 sold, 153 expired and returned to storage, 13 still live.

## Firsts (exact chains)
- advanced_piece at 12.8h: LondonFields — enchanted helmet, enchants {"protection":4,"unbreaking":3} — inputs: {"resources":{"gold":4},"market":[],"money":500,"started_at":1700042900,"phase":3,"for_member":"londonfields-m1","base_piece":"piece-687"}
- gset_piece at 17.4h: SolarOrder — gset boots (Engineer), enchants {"overload":3,"enlighted":3,"gears":3,"springs":3} — inputs: {"resources":{"diamonds":4,"gold":6},"market":{"enchant_book_legendary":1},"money":7000,"started_at":1700051900,"phase":4,"for_member":"solarorder-m13","base_piece":"piece-816"}
- complete_gset at 23.8h: SolarOrder — Umar-SolarOrder — why: planned manufacture for leader Umar-SolarOrder (set-chain / frontline priority)
- god_piece at 29.2h: SolarOrder — god helmet (Engineer), enchants {"overload":3,"enlighted":3,"tank":4,"valor":5,"glowing":1,"smoke_bomb":8,"celestial":1,"unbreakable":3} — inputs: {"resources":{"diamonds":4,"gold":8},"market":{"netherite_ingot":2,"enchant_book_legendary":1},"money":16500,"started_at":1700090900,"phase":5,"for_member":"solarorder-m13","base_piece":"piece-1066"}
- god_set: none in 7 days
- ah_listing at 18.2h: SolarOrder — diamond_sword $547 — why: genuine surplus after member needs/reserves, phase divergence
- ah_sale at 18.2h: NebulaKings bought from SolarOrder — diamond_sword $547 — why: member slot upgrade (weapon)
- kill at 24.0h: HollyST killed BethnalGreen

## Checkpoints
| Checkpoint | Complete G-Sets | God Sets | Equipped pieces | Avg gear tier | Main-faction avg tier |
|---|---|---|---|---|---|
| SOTW | 0 | 0 | 0 | 0.40 | 0.40 |
| 1h | 0 | 0 | 0 | 0.40 | 0.40 |
| 3h | 0 | 0 | 68 | 0.40 | 0.40 |
| 6h | 0 | 0 | 274 | 0.44 | 0.45 |
| 12h | 0 | 0 | 714 | 0.53 | 0.53 |
| 24h | 1 | 0 | 1168 | 0.65 | 0.62 |
| Day 2 | 6 | 0 | 1405 | 0.76 | 0.64 |
| Day 3 | 9 | 0 | 1416 | 0.79 | 0.69 |
| Day 5 | 11 | 0 | 1369 | 0.83 | 0.73 |
| Day 7 | 13 | 0 | 1238 | 0.80 | 0.70 |

## Global comparison (Day 7, main factions first)
| Faction | Main | Vault | Net worth | Members | Infra | Territory | W/L | Avg tier | G-Sets | God Sets | Kills | Deaths | AH sales | AH revenue |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Homerton | MAIN | $4,047 | $350,164 | 24 | 4 | 2 | 0/2 | 0.55 | 1 | 0 | 7 | 12 | 33 | $57,939 |
| HollyST | MAIN | $5,803 | $313,623 | 24 | 4 | 2 | 1/4 | 0.53 | 1 | 0 | 16 | 30 | 34 | $57,309 |
| Pembury | MAIN | $5,688 | $76,039 | 18 | 2 | 1 | 0/4 | 0.96 | 0 | 0 | 3 | 12 | 11 | $22,064 |
| LondonFields | MAIN | $1,960 | $337,289 | 26 | 4 | 4 | 2/0 | 0.58 | 1 | 0 | 26 | 28 | 32 | $60,144 |
| Amhurst | MAIN | $2,551 | $360,188 | 22 | 4 | 5 | 4/0 | 0.75 | 1 | 0 | 27 | 17 | 32 | $57,511 |
| BethnalGreen | MAIN | $4,454 | $349,525 | 24 | 4 | 2 | 0/1 | 0.97 | 1 | 0 | 9 | 16 | 24 | $48,432 |
| RR | MAIN | $3,751 | $321,112 | 23 | 4 | 4 | 3/0 | 0.61 | 1 | 0 | 20 | 27 | 13 | $24,299 |
| Kingsmead | MAIN | $4,696 | $367,715 | 28 | 4 | 4 | 3/0 | 0.68 | 1 | 0 | 22 | 30 | 33 | $59,019 |
| VoidLegion |  | $10,907 | $355,039 | 30 | 4 | 2 | 0/1 | 0.90 | 1 | 0 | 1 | 6 | 24 | $49,264 |
| SolarOrder |  | $12,285 | $382,804 | 28 | 4 | 5 | 2/0 | 0.71 | 1 | 0 | 13 | 2 | 33 | $60,256 |
| NebulaKings |  | $3,685 | $342,368 | 26 | 4 | 4 | 1/0 | 0.66 | 1 | 0 | 7 | 3 | 14 | $25,514 |
| Eclipse |  | $10,999 | $336,665 | 24 | 4 | 3 | 1/0 | 0.65 | 1 | 0 | 6 | 4 | 20 | $34,658 |
| Starfall |  | $4,578 | $202,943 | 22 | 4 | 2 | 0/1 | 0.77 | 0 | 0 | 3 | 5 | 3 | $5,264 |
| IronComets |  | $1,917 | $284,005 | 20 | 4 | 3 | 0/0 | 0.88 | 1 | 0 | 0 | 0 | 0 | $0 |
| NightRaid |  | $2,347 | $194,656 | 18 | 3 | 2 | 0/1 | 1.09 | 0 | 0 | 2 | 4 | 0 | $0 |
| AstralWolves |  | $2,488 | $194,145 | 16 | 3 | 2 | 0/1 | 1.23 | 0 | 0 | 1 | 3 | 0 | $0 |
| NovaGuard |  | $2,696 | $333,650 | 22 | 4 | 4 | 1/0 | 0.86 | 1 | 0 | 3 | 1 | 8 | $6,360 |
| DarkMatter |  | $2,568 | $337,435 | 21 | 4 | 4 | 1/0 | 0.82 | 0 | 0 | 4 | 2 | 8 | $6,867 |
| SkyReapers |  | $1,514 | $226,175 | 19 | 4 | 3 | 0/0 | 1.05 | 0 | 0 | 0 | 0 | 0 | $0 |
| Obsidian |  | $2,140 | $296,372 | 21 | 4 | 3 | 0/0 | 0.92 | 0 | 0 | 0 | 0 | 8 | $6,885 |
| RiftWalkers |  | $2,112 | $289,963 | 23 | 4 | 4 | 1/0 | 0.82 | 0 | 0 | 5 | 3 | 8 | $6,659 |
| CosmicForge |  | $1,512 | $119,200 | 16 | 3 | 3 | 0/0 | 1.15 | 0 | 0 | 0 | 0 | 0 | $0 |
| Frostborn |  | $2,315 | $283,236 | 22 | 4 | 2 | 0/2 | 0.50 | 0 | 0 | 7 | 14 | 3 | $2,489 |
| CrimsonOrbit |  | $2,014 | $294,136 | 21 | 4 | 3 | 0/2 | 0.50 | 0 | 0 | 6 | 12 | 7 | $6,246 |
| PhantomCore |  | $2,014 | $245,141 | 23 | 4 | 2 | 0/1 | 0.54 | 0 | 0 | 1 | 7 | 0 | $0 |
| Celestial |  | $2,204 | $208,529 | 16 | 4 | 3 | 0/0 | 1.10 | 0 | 0 | 0 | 0 | 0 | $0 |
| RogueGalaxy |  | $1,798 | $222,891 | 19 | 4 | 3 | 0/0 | 0.82 | 0 | 0 | 0 | 0 | 0 | $0 |
| TitanForge |  | $1,922 | $221,867 | 18 | 4 | 3 | 0/0 | 0.86 | 0 | 0 | 0 | 0 | 0 | $0 |

## Top AI fighters
1. HoxtonScout (Hoxton, main) — 15 kills, 1 deaths, 66 assists, KD 15.00, damage 159
2. Raven-Homerton (Homerton, main) — 8 kills, 3 deaths, 55 assists, KD 2.67, damage 143
3. HoxtonTank (Hoxton, main) — 6 kills, 1 deaths, 75 assists, KD 6.00, damage 160
4. HoxtonArcher (Hoxton, main) — 6 kills, 4 deaths, 63 assists, KD 1.50, damage 134
5. Mira-Homerton (Homerton, main) — 6 kills, 2 deaths, 53 assists, KD 3.00, damage 136
6. Zola-Pembury (Pembury, main) — 6 kills, 0 deaths, 20 assists, KD 6.00, damage 85
7. Cyrus-LondonFields (LondonFields, main) — 6 kills, 1 deaths, 19 assists, KD 6.00, damage 223
8. Freya-LondonFields (LondonFields, main) — 6 kills, 2 deaths, 19 assists, KD 3.00, damage 156
9. Koda-Amhurst (Amhurst, main) — 6 kills, 2 deaths, 16 assists, KD 3.00, damage 104
10. Rhea-RR (RR, main) — 6 kills, 0 deaths, 14 assists, KD 6.00, damage 193
11. HoxtonGuard (Hoxton, main) — 5 kills, 3 deaths, 68 assists, KD 1.67, damage 142
12. Lena-HollyST (HollyST, main) — 5 kills, 4 deaths, 61 assists, KD 1.25, damage 168
13. Koda-Homerton (Homerton, main) — 5 kills, 7 deaths, 42 assists, KD 0.71, damage 96
14. Ivy-Amhurst (Amhurst, main) — 5 kills, 1 deaths, 17 assists, KD 5.00, damage 95
15. Mira-Kingsmead (Kingsmead, main) — 5 kills, 0 deaths, 12 assists, KD 5.00, damage 70
16. Idris-RR (RR, main) — 5 kills, 0 deaths, 8 assists, KD 5.00, damage 112
17. Jett-LondonFields (LondonFields, main) — 5 kills, 1 deaths, 7 assists, KD 5.00, damage 48
18. HoxtonEngineer (Hoxton, main) — 4 kills, 2 deaths, 71 assists, KD 2.00, damage 144
19. Umar-Pembury (Pembury, main) — 4 kills, 2 deaths, 62 assists, KD 2.00, damage 199
20. Tara-Pembury (Pembury, main) — 4 kills, 4 deaths, 47 assists, KD 1.00, damage 155
21. Silas-Amhurst (Amhurst, main) — 4 kills, 0 deaths, 19 assists, KD 4.00, damage 107
22. Sable-Kingsmead (Kingsmead, main) — 4 kills, 0 deaths, 13 assists, KD 4.00, damage 128
23. Dina-HollyST (HollyST, main) — 4 kills, 4 deaths, 11 assists, KD 1.00, damage 71
24. Jett-Homerton (Homerton, main) — 4 kills, 3 deaths, 11 assists, KD 1.33, damage 38
25. Kian-BethnalGreen (BethnalGreen, main) — 4 kills, 1 deaths, 5 assists, KD 4.00, damage 68

## Day 1
### Homerton (MAIN, ally of Hoxton)
- Overview: balance $51,000 → $49,161, net worth $79,734, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 319, stone 348, iron 375, gold 11, diamonds 13]; consumed [wood 232, stone 230, iron 285, gold 6, diamonds 6]; market purchases $0; remaining {"wood":87,"stone":118,"iron":90,"gold":5,"diamonds":7}
- Equipment: made 43 (iron 42, diamond 1, enchanted 0, G-Set 0, God 0), distributed 48, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 43
- Pieces made: iron helmet, iron weapon, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron leggings, iron boots, iron helmet, iron chestplate, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron helmet … (43 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.63, roster stages [iron 9, starter 15], infrastructure level 2
### HollyST (MAIN, ally of Hoxton)
- Overview: balance $45,000 → $25,835, net worth $73,973, members 24 (recruited 4, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 334, stone 380, iron 525, gold 39, diamonds 64]; consumed [wood 244, stone 240, iron 314, gold 34, diamonds 54]; market purchases $12,000; remaining {"wood":90,"stone":140,"iron":211,"gold":5,"diamonds":10}
- Equipment: made 53 (iron 44, diamond 7, enchanted 2, G-Set 0, God 0), distributed 59, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 48
- Pieces made: iron weapon, iron helmet, iron chestplate, iron weapon, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate … (53 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.71, roster stages [iron 10, starter 13, diamond 1], infrastructure level 2
### Pembury (MAIN, ally of Hoxton)
- Overview: balance $42,000 → $41,458, net worth $49,066, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 26, stone 50, iron 137, gold 0, diamonds 0]; consumed [wood 22, stone 2, iron 130, gold 0, diamonds 0]; market purchases $0; remaining {"wood":4,"stone":48,"iron":7,"gold":0,"diamonds":0}
- Equipment: made 19 (iron 19, diamond 0, enchanted 0, G-Set 0, God 0), distributed 19, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 19
- Pieces made: iron helmet, iron chestplate, iron boots, iron leggings, iron weapon, iron helmet, iron weapon, iron boots, iron chestplate, iron leggings, iron helmet, iron chestplate, iron boots, iron leggings, iron helmet, iron leggings, iron chestplate, iron boots, iron helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.53, roster stages [starter 14, iron 4], infrastructure level 0
### LondonFields (MAIN, enemy of Hoxton)
- Overview: balance $54,000 → $27,512, net worth $95,767, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 350, stone 571, iron 490, gold 57, diamonds 61]; consumed [wood 232, stone 243, iron 214, gold 52, diamonds 60]; market purchases $18,000; remaining {"wood":118,"stone":328,"iron":276,"gold":5,"diamonds":1}
- Equipment: made 41 (iron 29, diamond 6, enchanted 4, G-Set 2, God 0), distributed 47, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 34
- Pieces made: iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron boots, iron boots, iron helmet, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron helmet, iron chestplate, iron chestplate, iron weapon, iron helmet, iron leggings, iron boots, iron helmet … (41 total)
- Combat: 3 kills, 7 deaths, KD 0.43, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.65, roster stages [enchanted 1, starter 18, iron 7], infrastructure level 2
### Amhurst (MAIN, enemy of Hoxton)
- Overview: balance $48,000 → $46,255, net worth $75,517, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 243, stone 218, iron 426, gold 5, diamonds 10]; consumed [wood 156, stone 101, iron 347, gold 2, diamonds 6]; market purchases $0; remaining {"wood":87,"stone":117,"iron":79,"gold":3,"diamonds":4}
- Equipment: made 56 (iron 55, diamond 1, enchanted 0, G-Set 0, God 0), distributed 59, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 56
- Pieces made: iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron leggings, iron chestplate, iron boots, iron helmet, iron weapon, iron leggings, iron chestplate, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon … (56 total)
- Combat: 2 kills, 6 deaths, KD 0.33, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.70, roster stages [iron 11, starter 11], infrastructure level 1
### BethnalGreen (MAIN, enemy of Hoxton)
- Overview: balance $51,000 → $49,144, net worth $76,161, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 283, stone 326, iron 288, gold 10, diamonds 25]; consumed [wood 204, stone 217, iron 191, gold 8, diamonds 20]; market purchases $0; remaining {"wood":79,"stone":109,"iron":97,"gold":2,"diamonds":5}
- Equipment: made 30 (iron 27, diamond 3, enchanted 0, G-Set 0, God 0), distributed 30, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 30
- Pieces made: iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet … (30 total)
- Combat: 3 kills, 5 deaths, KD 0.60, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.58, roster stages [iron 7, starter 17], infrastructure level 2
### RR (MAIN, enemy of Hoxton)
- Overview: balance $39,000 → $34,941, net worth $74,811, members 23 (recruited 7, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 338, stone 390, iron 515, gold 31, diamonds 27]; consumed [wood 243, stone 244, iron 272, gold 12, diamonds 24]; market purchases $0; remaining {"wood":95,"stone":146,"iron":243,"gold":19,"diamonds":3}
- Equipment: made 42 (iron 39, diamond 3, enchanted 0, G-Set 0, God 0), distributed 56, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 42
- Pieces made: iron weapon, iron helmet, iron helmet, iron weapon, iron chestplate, iron leggings, iron boots, iron boots, iron leggings, iron chestplate, iron helmet, iron helmet, iron chestplate, iron helmet, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron boots, iron chestplate, iron chestplate, iron leggings … (42 total)
- Combat: 2 kills, 7 deaths, KD 0.29, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.63, roster stages [iron 9, starter 14], infrastructure level 2
### Kingsmead (MAIN, enemy of Hoxton)
- Overview: balance $57,000 → $53,416, net worth $113,936, members 28 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 467, stone 930, iron 536, gold 77, diamonds 95]; consumed [wood 254, stone 519, iron 242, gold 24, diamonds 91]; market purchases $0; remaining {"wood":213,"stone":411,"iron":294,"gold":53,"diamonds":4}
- Equipment: made 38 (iron 25, diamond 13, enchanted 0, G-Set 0, God 0), distributed 53, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 38
- Pieces made: iron helmet, iron helmet, iron helmet, iron chestplate, iron chestplate, iron chestplate, iron leggings, iron leggings, iron leggings, iron boots, iron boots, iron boots, iron helmet, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron boots, iron weapon, iron weapon, iron helmet, iron helmet … (38 total)
- Combat: 2 kills, 7 deaths, KD 0.29, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.62, roster stages [iron 8, starter 19, diamond 1], infrastructure level 3
### VoidLegion
- Overview: balance $60,000 → $57,107, net worth $90,754, members 30 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 303, stone 347, iron 385, gold 31, diamonds 34]; consumed [wood 212, stone 225, iron 197, gold 16, diamonds 34]; market purchases $0; remaining {"wood":91,"stone":122,"iron":188,"gold":15,"diamonds":0}
- Equipment: made 31 (iron 27, diamond 4, enchanted 0, G-Set 0, God 0), distributed 31, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 31
- Pieces made: iron helmet, iron weapon, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate … (31 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.57, roster stages [starter 23, iron 6, diamond 1], infrastructure level 2
### SolarOrder
- Overview: balance $57,000 → $22,569, net worth $143,170, members 28 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 430, stone 891, iron 590, gold 96, diamonds 130]; consumed [wood 261, stone 518, iron 307, gold 71, diamonds 129]; market purchases $24,000; remaining {"wood":169,"stone":373,"iron":283,"gold":25,"diamonds":1}
- Equipment: made 56 (iron 33, diamond 15, enchanted 4, G-Set 4, God 0), distributed 72, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 46
- Pieces made: iron helmet, iron helmet, iron weapon, iron chestplate, iron chestplate, iron leggings, iron leggings, iron leggings, iron boots, iron boots, iron boots, iron helmet, iron weapon, iron chestplate, iron chestplate, iron chestplate, iron helmet, iron leggings, iron leggings, iron boots, iron helmet, iron boots, iron helmet, iron chestplate … (56 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 1, sold 1, expired/returned 0, revenue $547, spend $0; items: diamond_sword $547
- Progression: avg gear tier 0.73, roster stages [iron 8, starter 18, diamond 1, gset 1], infrastructure level 2
### NebulaKings
- Overview: balance $54,000 → $26,997, net worth $86,304, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 437, stone 658, iron 507, gold 56, diamonds 76]; consumed [wood 256, stone 267, iron 218, gold 55, diamonds 72]; market purchases $18,000; remaining {"wood":181,"stone":391,"iron":289,"gold":1,"diamonds":4}
- Equipment: made 43 (iron 29, diamond 9, enchanted 4, G-Set 1, God 0), distributed 57, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 33
- Pieces made: iron helmet, iron chestplate, iron chestplate, iron chestplate, iron leggings, iron leggings, iron leggings, iron boots, iron boots, iron boots, iron weapon, iron helmet, iron helmet, iron weapon, iron weapon, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings … (43 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 1, sold 1, expired/returned 0, revenue $594, spend $547; items: diamond_sword $594
- Progression: avg gear tier 0.62, roster stages [iron 6, starter 19, enchanted 1], infrastructure level 2
### Eclipse
- Overview: balance $51,000 → $48,823, net worth $75,919, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 265, stone 301, iron 351, gold 10, diamonds 17]; consumed [wood 221, stone 221, iron 265, gold 8, diamonds 14]; market purchases $0; remaining {"wood":44,"stone":80,"iron":86,"gold":2,"diamonds":3}
- Equipment: made 43 (iron 40, diamond 2, enchanted 1, G-Set 0, God 0), distributed 43, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 40
- Pieces made: iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots … (43 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.63, roster stages [diamond 1, starter 16, iron 7], infrastructure level 1
### Starfall
- Overview: balance $48,000 → $46,909, net worth $62,880, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 96, stone 95, iron 279, gold 0, diamonds 0]; consumed [wood 64, stone 23, iron 261, gold 0, diamonds 0]; market purchases $0; remaining {"wood":32,"stone":72,"iron":18,"gold":0,"diamonds":0}
- Equipment: made 40 (iron 40, diamond 0, enchanted 0, G-Set 0, God 0), distributed 40, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 40
- Pieces made: iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron leggings, iron weapon, iron weapon, iron boots, iron chestplate, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet … (40 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.62, roster stages [iron 8, starter 14], infrastructure level 0
### IronComets
- Overview: balance $45,000 → $43,696, net worth $63,591, members 20 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 181, stone 173, iron 343, gold 0, diamonds 0]; consumed [wood 145, stone 96, iron 312, gold 0, diamonds 0]; market purchases $0; remaining {"wood":36,"stone":77,"iron":31,"gold":0,"diamonds":0}
- Equipment: made 49 (iron 49, diamond 0, enchanted 0, G-Set 0, God 0), distributed 51, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 49
- Pieces made: iron helmet, iron chestplate, iron weapon, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron weapon, iron leggings, iron boots, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots … (49 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.70, roster stages [iron 10, starter 10], infrastructure level 1
### NightRaid
- Overview: balance $42,000 → $41,032, net worth $55,373, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 93, stone 100, iron 250, gold 0, diamonds 0]; consumed [wood 61, stone 25, iron 232, gold 0, diamonds 0]; market purchases $0; remaining {"wood":32,"stone":75,"iron":18,"gold":0,"diamonds":0}
- Equipment: made 35 (iron 35, diamond 0, enchanted 0, G-Set 0, God 0), distributed 35, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 35
- Pieces made: iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron leggings, iron chestplate, iron weapon, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon … (35 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.63, roster stages [iron 7, starter 11], infrastructure level 0
### AstralWolves
- Overview: balance $39,000 → $38,065, net worth $52,109, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 68, stone 80, iron 240, gold 0, diamonds 0]; consumed [wood 52, stone 16, iron 223, gold 0, diamonds 0]; market purchases $0; remaining {"wood":16,"stone":64,"iron":17,"gold":0,"diamonds":0}
- Equipment: made 36 (iron 36, diamond 0, enchanted 0, G-Set 0, God 0), distributed 36, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 36
- Pieces made: iron helmet, iron leggings, iron boots, iron chestplate, iron helmet, iron chestplate, iron boots, iron leggings, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon … (36 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.66, roster stages [iron 7, starter 9], infrastructure level 0
### NovaGuard
- Overview: balance $37,500 → $34,164, net worth $63,947, members 22 (recruited 7, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 276, stone 294, iron 471, gold 5, diamonds 8]; consumed [wood 246, stone 225, iron 404, gold 2, diamonds 6]; market purchases $0; remaining {"wood":30,"stone":69,"iron":67,"gold":3,"diamonds":2}
- Equipment: made 62 (iron 61, diamond 1, enchanted 0, G-Set 0, God 0), distributed 86, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 61
- Pieces made: iron weapon, iron helmet, iron helmet, iron weapon, iron chestplate, iron leggings, iron boots, iron chestplate, iron weapon, iron leggings, iron boots, iron boots, iron helmet, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron boots, iron helmet, iron helmet, iron chestplate, iron chestplate … (62 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.75, roster stages [iron 13, starter 9], infrastructure level 1
### DarkMatter
- Overview: balance $36,000 → $32,453, net worth $64,436, members 21 (recruited 7, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 287, stone 308, iron 477, gold 6, diamonds 14]; consumed [wood 255, stone 237, iron 384, gold 4, diamonds 12]; market purchases $0; remaining {"wood":32,"stone":71,"iron":93,"gold":2,"diamonds":2}
- Equipment: made 60 (iron 58, diamond 2, enchanted 0, G-Set 0, God 0), distributed 72, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 60
- Pieces made: iron helmet, iron leggings, iron chestplate, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron weapon, iron helmet … (60 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.71, roster stages [iron 11, starter 10], infrastructure level 1
### SkyReapers
- Overview: balance $34,500 → $32,545, net worth $43,032, members 19 (recruited 6, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 33, stone 58, iron 180, gold 0, diamonds 0]; consumed [wood 33, stone 4, iron 180, gold 0, diamonds 0]; market purchases $0; remaining {"wood":0,"stone":54,"iron":0,"gold":0,"diamonds":0}
- Equipment: made 28 (iron 28, diamond 0, enchanted 0, G-Set 0, God 0), distributed 28, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 28
- Pieces made: iron helmet, iron weapon, iron weapon, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron leggings, iron chestplate, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet … (28 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.56, roster stages [starter 14, iron 5], infrastructure level 0
### Obsidian
- Overview: balance $33,000 → $29,077, net worth $59,256, members 21 (recruited 9, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 257, stone 262, iron 481, gold 7, diamonds 7]; consumed [wood 251, stone 230, iron 400, gold 4, diamonds 6]; market purchases $0; remaining {"wood":6,"stone":32,"iron":81,"gold":3,"diamonds":1}
- Equipment: made 62 (iron 61, diamond 1, enchanted 0, G-Set 0, God 0), distributed 69, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 62
- Pieces made: iron helmet, iron chestplate, iron weapon, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron leggings, iron boots … (62 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.74, roster stages [iron 12, starter 9], infrastructure level 1
### RiftWalkers
- Overview: balance $31,500 → $26,972, net worth $59,001, members 23 (recruited 12, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 299, stone 323, iron 455, gold 9, diamonds 10]; consumed [wood 244, stone 231, iron 354, gold 6, diamonds 6]; market purchases $0; remaining {"wood":55,"stone":92,"iron":101,"gold":3,"diamonds":4}
- Equipment: made 54 (iron 53, diamond 1, enchanted 0, G-Set 0, God 0), distributed 66, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 54
- Pieces made: iron helmet, iron chestplate, iron weapon, iron leggings, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron boots, iron helmet, iron leggings, iron leggings, iron boots, iron weapon, iron weapon, iron helmet, iron chestplate … (54 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.66, roster stages [iron 10, starter 13], infrastructure level 1
### CosmicForge
- Overview: balance $30,000 → $27,941, net worth $40,355, members 16 (recruited 6, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 50, stone 69, iron 211, gold 0, diamonds 0]; consumed [wood 50, stone 17, iron 205, gold 0, diamonds 0]; market purchases $0; remaining {"wood":0,"stone":52,"iron":6,"gold":0,"diamonds":0}
- Equipment: made 33 (iron 33, diamond 0, enchanted 0, G-Set 0, God 0), distributed 33, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 33
- Pieces made: iron helmet, iron chestplate, iron weapon, iron leggings, iron boots, iron helmet, iron weapon, iron chestplate, iron leggings, iron boots, iron helmet, iron weapon, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots … (33 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.63, roster stages [iron 6, starter 10], infrastructure level 0
### Frostborn
- Overview: balance $28,500 → $22,929, net worth $54,600, members 22 (recruited 13, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 318, stone 339, iron 440, gold 15, diamonds 16]; consumed [wood 231, stone 221, iron 343, gold 12, diamonds 12]; market purchases $0; remaining {"wood":87,"stone":118,"iron":97,"gold":3,"diamonds":4}
- Equipment: made 53 (iron 50, diamond 2, enchanted 1, G-Set 0, God 0), distributed 66, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 49
- Pieces made: iron helmet, iron helmet, iron boots, iron chestplate, iron leggings, iron leggings, iron weapon, iron chestplate, iron chestplate, iron boots, iron weapon, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron weapon, iron helmet … (53 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.68, roster stages [diamond 1, starter 13, iron 8], infrastructure level 1
### CrimsonOrbit
- Overview: balance $27,000 → $21,149, net worth $59,244, members 21 (recruited 13, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 326, stone 353, iron 466, gold 20, diamonds 23]; consumed [wood 235, stone 233, iron 286, gold 12, diamonds 18]; market purchases $0; remaining {"wood":91,"stone":120,"iron":180,"gold":8,"diamonds":5}
- Equipment: made 45 (iron 42, diamond 3, enchanted 0, G-Set 0, God 0), distributed 55, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 45
- Pieces made: iron weapon, iron helmet, iron helmet, iron chestplate, iron leggings, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron boots, iron weapon … (45 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 1, sold 0, expired/returned 0, revenue $0, spend $594; items: diamond_sword $725
- Progression: avg gear tier 0.63, roster stages [iron 8, starter 13], infrastructure level 2
### PhantomCore
- Overview: balance $25,500 → $19,766, net worth $54,817, members 23 (recruited 16, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 317, stone 376, iron 493, gold 25, diamonds 19]; consumed [wood 226, stone 228, iron 264, gold 12, diamonds 18]; market purchases $0; remaining {"wood":91,"stone":148,"iron":229,"gold":13,"diamonds":1}
- Equipment: made 40 (iron 38, diamond 2, enchanted 0, G-Set 0, God 0), distributed 45, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 40
- Pieces made: iron helmet, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron chestplate, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron leggings, iron boots, iron helmet, iron chestplate, iron chestplate, iron leggings … (40 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.61, roster stages [iron 8, starter 15], infrastructure level 2
### Celestial
- Overview: balance $24,000 → $20,830, net worth $38,503, members 16 (recruited 10, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 98, stone 102, iron 302, gold 0, diamonds 0]; consumed [wood 69, stone 24, iron 279, gold 0, diamonds 0]; market purchases $0; remaining {"wood":29,"stone":78,"iron":23,"gold":0,"diamonds":0}
- Equipment: made 45 (iron 45, diamond 0, enchanted 0, G-Set 0, God 0), distributed 45, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 45
- Pieces made: iron helmet, iron leggings, iron chestplate, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron leggings, iron boots, iron chestplate, iron helmet, iron weapon, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots … (45 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.74, roster stages [iron 9, starter 7], infrastructure level 0
### RogueGalaxy
- Overview: balance $22,500 → $18,541, net worth $38,694, members 19 (recruited 14, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 197, stone 184, iron 320, gold 0, diamonds 2]; consumed [wood 137, stone 93, iron 277, gold 0, diamonds 0]; market purchases $0; remaining {"wood":60,"stone":91,"iron":43,"gold":0,"diamonds":2}
- Equipment: made 44 (iron 44, diamond 0, enchanted 0, G-Set 0, God 0), distributed 44, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 44
- Pieces made: iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet … (44 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.68, roster stages [iron 9, starter 10], infrastructure level 1
### TitanForge
- Overview: balance $21,000 → $16,893, net worth $38,033, members 18 (recruited 14, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 139, stone 124, iron 357, gold 0, diamonds 1]; consumed [wood 80, stone 30, iron 312, gold 0, diamonds 0]; market purchases $0; remaining {"wood":59,"stone":94,"iron":45,"gold":0,"diamonds":1}
- Equipment: made 49 (iron 49, diamond 0, enchanted 0, G-Set 0, God 0), distributed 49, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 49
- Pieces made: iron helmet, iron chestplate, iron boots, iron leggings, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots … (49 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.73, roster stages [iron 10, starter 8], infrastructure level 0

## Day 2
### Homerton (MAIN, ally of Hoxton)
- Overview: balance $49,161 → $8,016, net worth $67,294, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 94, stone 509, iron 241, gold 60, diamonds 58]; consumed [wood 56, stone 306, iron 54, gold 59, diamonds 63]; market purchases $32,000; remaining {"wood":125,"stone":321,"iron":277,"gold":6,"diamonds":2}
- Equipment: made 12 (iron 0, diamond 7, enchanted 3, G-Set 2, God 0), distributed 12, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 47
- Pieces made: diamond leggings, diamond helmet, diamond leggings, diamond boots, diamond helmet, diamond leggings, enchanted boots, enchanted leggings, gset boots (Phantom), diamond helmet, enchanted helmet, gset leggings (Phantom)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.72, roster stages [iron 9, starter 14, enchanted 1], infrastructure level 3
### HollyST (MAIN, ally of Hoxton)
- Overview: balance $25,835 → $4,832, net worth $154,399, members 24 (recruited 0, casualties 9), wars 1W/1L, territory 3, objective gear_up
- Resources: gathered [wood 286, stone 799, iron 178, gold 103, diamonds 123]; consumed [wood 68, stone 818, iron 155, gold 78, diamonds 90]; market purchases $18,000; remaining {"wood":308,"stone":121,"iron":234,"gold":30,"diamonds":43}
- Equipment: made 16 (iron 0, diamond 7, enchanted 4, G-Set 5, God 0), distributed 16, stored 0, lost 38, complete G-Sets 1, God Sets 0, equipped pieces 17
- Pieces made: gset boots (Engineer), diamond chestplate, gset helmet (Engineer), enchanted chestplate, diamond leggings, enchanted leggings, diamond helmet, diamond leggings, gset chestplate (Engineer), diamond boots, enchanted helmet, gset leggings (Engineer), diamond weapon, gset helmet (Phantom), enchanted weapon, diamond chestplate
- Combat: 7 kills, 9 deaths, KD 0.78, potions used 7, kills vs BethnalGreen x5, Amhurst x2
- Auction House: listed 9, sold 1, expired/returned 0, revenue $641, spend $0; items: diamond_sword $641, diamond_sword $899, diamond_sword $899, diamond_sword $899, diamond_sword $899, diamond_sword $899, diamond_sword $899, diamond_sword $899, diamond_sword $899
- Progression: avg gear tier 0.58, roster stages [iron 2, starter 21, gset 1], infrastructure level 3
### Pembury (MAIN, ally of Hoxton)
- Overview: balance $41,458 → $38,322, net worth $50,296, members 18 (recruited 0, casualties 3), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 30, stone 9, iron 159, gold 0, diamonds 0]; consumed [wood 34, stone 7, iron 162, gold 0, diamonds 0]; market purchases $0; remaining {"wood":0,"stone":50,"iron":4,"gold":0,"diamonds":0}
- Equipment: made 28 (iron 28, diamond 0, enchanted 0, G-Set 0, God 0), distributed 28, stored 0, lost 15, complete G-Sets 0, God Sets 0, equipped pieces 32
- Pieces made: iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, iron weapon, iron weapon, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron leggings, iron helmet … (28 total)
- Combat: 1 kills, 3 deaths, KD 0.33, potions used 0, kills vs Kingsmead x1
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.60, roster stages [iron 6, starter 12], infrastructure level 0
### LondonFields (MAIN, enemy of Hoxton)
- Overview: balance $27,512 → $12,812, net worth $182,702, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 294, stone 1021, iron 188, gold 111, diamonds 114]; consumed [wood 73, stone 823, iron 148, gold 54, diamonds 66]; market purchases $12,000; remaining {"wood":339,"stone":526,"iron":316,"gold":62,"diamonds":49}
- Equipment: made 10 (iron 0, diamond 6, enchanted 1, G-Set 3, God 0), distributed 10, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 41
- Pieces made: diamond boots, diamond boots, gset chestplate (Engineer), diamond helmet, diamond chestplate, gset leggings (Engineer), diamond weapon, enchanted weapon, diamond boots, gset weapon (Engineer)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $1011, diamond_sword $1011, diamond_sword $1011, diamond_sword $1011, diamond_sword $1011, diamond_sword $1011, diamond_sword $1011, diamond_sword $1011
- Progression: avg gear tier 0.70, roster stages [gset 1, starter 17, iron 8], infrastructure level 3
### Amhurst (MAIN, enemy of Hoxton)
- Overview: balance $46,255 → $29,593, net worth $88,826, members 22 (recruited 0, casualties 2), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 154, stone 462, iron 230, gold 47, diamonds 52]; consumed [wood 131, stone 421, iron 64, gold 42, diamonds 54]; market purchases $12,000; remaining {"wood":110,"stone":158,"iron":245,"gold":8,"diamonds":2}
- Equipment: made 10 (iron 0, diamond 7, enchanted 2, G-Set 1, God 0), distributed 10, stored 0, lost 9, complete G-Sets 0, God Sets 0, equipped pieces 53
- Pieces made: diamond boots, diamond leggings, diamond helmet, diamond leggings, diamond boots, diamond helmet, enchanted helmet, gset helmet (Phantom), diamond leggings, enchanted leggings
- Combat: 7 kills, 2 deaths, KD 3.50, potions used 8, kills vs HollyST x7
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.73, roster stages [iron 12, starter 10], infrastructure level 2
### BethnalGreen (MAIN, enemy of Hoxton)
- Overview: balance $49,144 → $44,605, net worth $93,136, members 24 (recruited 0, casualties 5), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 74, stone 458, iron 234, gold 58, diamonds 70]; consumed [wood 42, stone 292, iron 64, gold 14, diamonds 72]; market purchases $0; remaining {"wood":111,"stone":275,"iron":267,"gold":46,"diamonds":3}
- Equipment: made 11 (iron 0, diamond 11, enchanted 0, G-Set 0, God 0), distributed 11, stored 0, lost 16, complete G-Sets 0, God Sets 0, equipped pieces 25
- Pieces made: diamond helmet, diamond helmet, diamond chestplate, diamond leggings, diamond helmet, diamond chestplate, diamond boots, diamond boots, diamond helmet, diamond leggings, diamond boots
- Combat: 2 kills, 5 deaths, KD 0.40, potions used 0, kills vs HollyST x2
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.58, roster stages [iron 5, starter 18, diamond 1], infrastructure level 3
### RR (MAIN, enemy of Hoxton)
- Overview: balance $34,941 → $18,651, net worth $108,304, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 350, stone 731, iron 134, gold 67, diamonds 54]; consumed [wood 67, stone 317, iron 54, gold 35, diamonds 51]; market purchases $12,000; remaining {"wood":378,"stone":560,"iron":323,"gold":51,"diamonds":6}
- Equipment: made 12 (iron 0, diamond 8, enchanted 2, G-Set 2, God 0), distributed 12, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 46
- Pieces made: diamond helmet, diamond helmet, diamond boots, diamond helmet, diamond boots, diamond helmet, enchanted helmet, diamond boots, enchanted boots, gset helmet (Engineer), gset boots (Engineer), diamond leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.73, roster stages [enchanted 1, starter 13, iron 9], infrastructure level 3
### Kingsmead (MAIN, enemy of Hoxton)
- Overview: balance $53,416 → $6,571, net worth $206,541, members 28 (recruited 0, casualties 1), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 521, stone 972, iron 187, gold 100, diamonds 124]; consumed [wood 76, stone 576, iron 111, gold 96, diamonds 88]; market purchases $38,000; remaining {"wood":658,"stone":807,"iron":370,"gold":57,"diamonds":40}
- Equipment: made 19 (iron 0, diamond 7, enchanted 7, G-Set 4, God 1), distributed 20, stored 0, lost 2, complete G-Sets 1, God Sets 0, equipped pieces 41
- Pieces made: diamond leggings, diamond helmet, diamond chestplate, diamond boots, enchanted leggings, enchanted boots, enchanted helmet, enchanted leggings, enchanted boots, enchanted chestplate, gset helmet (Engineer), gset boots (Engineer), diamond helmet, gset chestplate (Engineer), enchanted helmet, gset leggings (Engineer), diamond chestplate, diamond weapon, god helmet (Engineer)
- Combat: 3 kills, 1 deaths, KD 3.00, potions used 5, kills vs Pembury x3
- Auction House: listed 9, sold 1, expired/returned 0, revenue $754, spend $641; items: diamond_sword $754, diamond_sword $980, diamond_sword $980, diamond_sword $980, diamond_sword $980, diamond_sword $980, diamond_sword $980, diamond_sword $980, diamond_sword $980
- Progression: avg gear tier 0.76, roster stages [iron 6, starter 19, diamond 1, gset 1, enchanted 1], infrastructure level 4
### VoidLegion
- Overview: balance $57,107 → $52,442, net worth $114,921, members 30 (recruited 0, casualties 6), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 290, stone 693, iron 187, gold 69, diamonds 78]; consumed [wood 53, stone 303, iron 65, gold 10, diamonds 77]; market purchases $0; remaining {"wood":328,"stone":512,"iron":310,"gold":74,"diamonds":1}
- Equipment: made 12 (iron 0, diamond 12, enchanted 0, G-Set 0, God 0), distributed 12, stored 0, lost 17, complete G-Sets 0, God Sets 0, equipped pieces 26
- Pieces made: diamond leggings, diamond boots, diamond helmet, diamond boots, diamond helmet, diamond boots, diamond leggings, diamond helmet, diamond leggings, diamond boots, diamond helmet, diamond leggings
- Combat: 1 kills, 6 deaths, KD 0.17, potions used 0, kills vs SolarOrder x1
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.55, roster stages [iron 5, starter 24, diamond 1], infrastructure level 3
### SolarOrder
- Overview: balance $22,569 → $8,619, net worth $271,808, members 28 (recruited 0, casualties 1), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 550, stone 1000, iron 185, gold 120, diamonds 151]; consumed [wood 76, stone 576, iron 100, gold 44, diamonds 40]; market purchases $14,000; remaining {"wood":643,"stone":797,"iron":368,"gold":101,"diamonds":112}
- Equipment: made 6 (iron 0, diamond 3, enchanted 2, G-Set 0, God 1), distributed 10, stored 0, lost 5, complete G-Sets 1, God Sets 0, equipped pieces 44
- Pieces made: diamond chestplate, diamond weapon, diamond weapon, enchanted weapon, enchanted weapon, god helmet (Engineer)
- Combat: 6 kills, 1 deaths, KD 6.00, potions used 5, kills vs VoidLegion x6
- Auction House: listed 8, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $1005, diamond_sword $1005, diamond_sword $1005, diamond_sword $1005, diamond_sword $1005, diamond_sword $1005, diamond_sword $1005, diamond_sword $1005
- Progression: avg gear tier 0.71, roster stages [starter 19, iron 7, diamond 1, gset 1], infrastructure level 4
### NebulaKings
- Overview: balance $26,997 → $12,072, net worth $164,354, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 327, stone 899, iron 153, gold 73, diamonds 92]; consumed [wood 72, stone 822, iron 137, gold 53, diamonds 70]; market purchases $12,000; remaining {"wood":436,"stone":468,"iron":305,"gold":21,"diamonds":26}
- Equipment: made 13 (iron 0, diamond 8, enchanted 1, G-Set 4, God 0), distributed 13, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 42
- Pieces made: diamond leggings, gset chestplate (Engineer), gset leggings (Engineer), diamond boots, gset boots (Engineer), diamond weapon, enchanted weapon, diamond chestplate, gset weapon (Engineer), diamond leggings, diamond helmet, diamond chestplate, diamond leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.73, roster stages [iron 7, starter 17, diamond 1, gset 1], infrastructure level 3
### Eclipse
- Overview: balance $48,823 → $16,483, net worth $125,837, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 124, stone 345, iron 213, gold 61, diamonds 78]; consumed [wood 44, stone 294, iron 59, gold 62, diamonds 79]; market purchases $24,000; remaining {"wood":124,"stone":131,"iron":240,"gold":1,"diamonds":2}
- Equipment: made 18 (iron 0, diamond 10, enchanted 4, G-Set 4, God 0), distributed 18, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 47
- Pieces made: diamond leggings, diamond boots, gset helmet (Engineer), enchanted chestplate, diamond leggings, enchanted leggings, diamond boots, enchanted boots, diamond helmet, diamond boots, gset chestplate (Engineer), gset boots (Engineer), diamond leggings, diamond helmet, gset leggings (Engineer), diamond weapon, enchanted weapon, diamond boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.75, roster stages [gset 1, starter 14, iron 9], infrastructure level 2
### Starfall
- Overview: balance $46,909 → $45,240, net worth $72,787, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 247, stone 264, iron 181, gold 11, diamonds 19]; consumed [wood 191, stone 218, iron 101, gold 8, diamonds 19]; market purchases $0; remaining {"wood":88,"stone":118,"iron":98,"gold":3,"diamonds":0}
- Equipment: made 17 (iron 14, diamond 2, enchanted 1, G-Set 0, God 0), distributed 17, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 52
- Pieces made: iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, diamond helmet, enchanted helmet, diamond boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.74, roster stages [iron 10, starter 11, diamond 1], infrastructure level 2
### IronComets
- Overview: balance $43,696 → $26,341, net worth $81,714, members 20 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 174, stone 212, iron 210, gold 38, diamonds 49]; consumed [wood 118, stone 158, iron 22, gold 36, diamonds 47]; market purchases $12,000; remaining {"wood":92,"stone":131,"iron":219,"gold":2,"diamonds":2}
- Equipment: made 10 (iron 0, diamond 6, enchanted 3, G-Set 1, God 0), distributed 10, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 51
- Pieces made: diamond boots, diamond leggings, diamond helmet, enchanted helmet, diamond leggings, enchanted leggings, diamond boots, enchanted boots, gset helmet (Engineer), diamond helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.81, roster stages [enchanted 1, starter 9, iron 10], infrastructure level 2
### NightRaid
- Overview: balance $41,032 → $39,801, net worth $70,870, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 87, stone 45, iron 282, gold 0, diamonds 0]; consumed [wood 79, stone 31, iron 293, gold 0, diamonds 0]; market purchases $0; remaining {"wood":40,"stone":89,"iron":7,"gold":0,"diamonds":0}
- Equipment: made 48 (iron 48, diamond 0, enchanted 0, G-Set 0, God 0), distributed 48, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 83
- Pieces made: iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron weapon, iron weapon, iron weapon … (48 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.97, roster stages [iron 17, starter 1], infrastructure level 0
### AstralWolves
- Overview: balance $38,065 → $36,920, net worth $67,097, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 72, stone 29, iron 279, gold 0, diamonds 0]; consumed [wood 70, stone 26, iron 273, gold 0, diamonds 0]; market purchases $0; remaining {"wood":18,"stone":67,"iron":23,"gold":0,"diamonds":0}
- Equipment: made 44 (iron 44, diamond 0, enchanted 0, G-Set 0, God 0), distributed 44, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 80
- Pieces made: iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron boots, iron leggings, iron helmet, iron leggings, iron chestplate, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet … (44 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.00, roster stages [iron 16], infrastructure level 0
### NovaGuard
- Overview: balance $34,164 → $9,029, net worth $118,240, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 217, stone 540, iron 259, gold 70, diamonds 70]; consumed [wood 63, stone 313, iron 55, gold 57, diamonds 59]; market purchases $18,000; remaining {"wood":184,"stone":296,"iron":271,"gold":16,"diamonds":13}
- Equipment: made 14 (iron 0, diamond 7, enchanted 4, G-Set 3, God 0), distributed 14, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 65
- Pieces made: enchanted helmet, diamond boots, enchanted boots, diamond leggings, enchanted leggings, diamond helmet, diamond boots, gset helmet (Engineer), gset boots (Engineer), diamond chestplate, gset leggings (Engineer), enchanted chestplate, diamond helmet, diamond leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.89, roster stages [iron 13, starter 8, gset 1], infrastructure level 2
### DarkMatter
- Overview: balance $32,453 → $22,633, net worth $78,579, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 139, stone 560, iron 241, gold 54, diamonds 60]; consumed [wood 62, stone 312, iron 58, gold 33, diamonds 61]; market purchases $6,000; remaining {"wood":109,"stone":319,"iron":276,"gold":23,"diamonds":1}
- Equipment: made 10 (iron 0, diamond 9, enchanted 1, G-Set 0, God 0), distributed 10, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 65
- Pieces made: diamond helmet, diamond leggings, diamond leggings, diamond boots, diamond helmet, diamond boots, diamond helmet, diamond helmet, enchanted helmet, diamond leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.84, roster stages [diamond 1, iron 13, starter 7], infrastructure level 3
### SkyReapers
- Overview: balance $32,545 → $31,552, net worth $57,465, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 87, stone 39, iron 266, gold 0, diamonds 0]; consumed [wood 54, stone 17, iron 238, gold 0, diamonds 0]; market purchases $0; remaining {"wood":33,"stone":76,"iron":28,"gold":0,"diamonds":0}
- Equipment: made 38 (iron 38, diamond 0, enchanted 0, G-Set 0, God 0), distributed 38, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 66
- Pieces made: iron weapon, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron chestplate, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings … (38 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.84, roster stages [iron 14, starter 5], infrastructure level 0
### Obsidian
- Overview: balance $29,077 → $11,662, net worth $89,441, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 205, stone 503, iron 230, gold 56, diamonds 44]; consumed [wood 52, stone 302, iron 52, gold 46, diamonds 45]; market purchases $12,000; remaining {"wood":159,"stone":233,"iron":259,"gold":13,"diamonds":0}
- Equipment: made 11 (iron 0, diamond 6, enchanted 3, G-Set 2, God 0), distributed 11, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 63
- Pieces made: diamond boots, diamond leggings, diamond helmet, enchanted helmet, diamond boots, gset helmet (Phantom), enchanted boots, gset boots (Phantom), diamond helmet, enchanted helmet, diamond boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.85, roster stages [diamond 2, iron 11, starter 8], infrastructure level 3
### RiftWalkers
- Overview: balance $26,972 → $25,657, net worth $84,681, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 171, stone 574, iron 237, gold 57, diamonds 42]; consumed [wood 56, stone 306, iron 54, gold 16, diamonds 43]; market purchases $0; remaining {"wood":170,"stone":360,"iron":284,"gold":44,"diamonds":3}
- Equipment: made 7 (iron 0, diamond 7, enchanted 0, G-Set 0, God 0), distributed 7, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 61
- Pieces made: diamond boots, diamond helmet, diamond helmet, diamond boots, diamond leggings, diamond boots, diamond boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.74, roster stages [iron 13, starter 10], infrastructure level 3
### CosmicForge
- Overview: balance $27,941 → $26,904, net worth $53,374, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 71, stone 21, iron 247, gold 0, diamonds 0]; consumed [wood 59, stone 20, iron 248, gold 0, diamonds 0]; market purchases $0; remaining {"wood":12,"stone":53,"iron":5,"gold":0,"diamonds":0}
- Equipment: made 38 (iron 38, diamond 0, enchanted 0, G-Set 0, God 0), distributed 38, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 71
- Pieces made: iron chestplate, iron weapon, iron helmet, iron chestplate, iron weapon, iron leggings, iron boots, iron helmet, iron boots, iron weapon, iron chestplate, iron leggings, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate … (38 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.93, roster stages [iron 14, starter 2], infrastructure level 0
### Frostborn
- Overview: balance $22,929 → $6,749, net worth $103,035, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 145, stone 569, iron 259, gold 80, diamonds 76]; consumed [wood 48, stone 298, iron 71, gold 35, diamonds 68]; market purchases $12,000; remaining {"wood":184,"stone":389,"iron":285,"gold":48,"diamonds":12}
- Equipment: made 11 (iron 0, diamond 7, enchanted 2, G-Set 2, God 0), distributed 11, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 56
- Pieces made: enchanted boots, diamond helmet, diamond boots, gset helmet (Engineer), diamond boots, gset boots (Engineer), diamond helmet, diamond boots, diamond chestplate, diamond helmet, enchanted chestplate
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 7, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $935, diamond_sword $935, diamond_sword $935, diamond_sword $933, diamond_sword $929, diamond_sword $928, diamond_sword $927
- Progression: avg gear tier 0.77, roster stages [enchanted 1, starter 11, iron 10], infrastructure level 3
### CrimsonOrbit
- Overview: balance $21,149 → $5,519, net worth $86,582, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 286, stone 776, iron 188, gold 74, diamonds 61]; consumed [wood 63, stone 813, iron 136, gold 66, diamonds 61]; market purchases $12,000; remaining {"wood":314,"stone":83,"iron":232,"gold":16,"diamonds":5}
- Equipment: made 11 (iron 0, diamond 6, enchanted 3, G-Set 2, God 0), distributed 11, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 48
- Pieces made: diamond leggings, diamond helmet, diamond boots, diamond helmet, enchanted helmet, gset helmet (Engineer), diamond leggings, enchanted leggings, diamond boots, enchanted boots, gset leggings (Engineer)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 2, sold 1, expired/returned 0, revenue $725, spend $0; items: diamond_sword $1006, diamond_sword $1005
- Progression: avg gear tier 0.73, roster stages [enchanted 1, starter 12, iron 8], infrastructure level 3
### PhantomCore
- Overview: balance $19,766 → $19,051, net worth $80,112, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 307, stone 687, iron 143, gold 62, diamonds 43]; consumed [wood 48, stone 298, iron 54, gold 10, diamonds 43]; market purchases $0; remaining {"wood":350,"stone":537,"iron":318,"gold":65,"diamonds":1}
- Equipment: made 8 (iron 0, diamond 8, enchanted 0, G-Set 0, God 0), distributed 8, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 48
- Pieces made: diamond helmet, diamond boots, diamond helmet, diamond boots, diamond helmet, diamond boots, diamond helmet, diamond leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.66, roster stages [iron 10, starter 13], infrastructure level 3
### Celestial
- Overview: balance $20,830 → $19,874, net worth $54,561, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 178, stone 131, iron 249, gold 6, diamonds 9]; consumed [wood 200, stone 208, iron 217, gold 0, diamonds 6]; market purchases $0; remaining {"wood":7,"stone":1,"iron":55,"gold":6,"diamonds":3}
- Equipment: made 33 (iron 32, diamond 1, enchanted 0, G-Set 0, God 0), distributed 33, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 77
- Pieces made: iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots … (33 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.00, roster stages [iron 16], infrastructure level 1
### RogueGalaxy
- Overview: balance $18,541 → $15,336, net worth $63,319, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 148, stone 206, iron 210, gold 27, diamonds 39]; consumed [wood 115, stone 155, iron 22, gold 23, diamonds 38]; market purchases $0; remaining {"wood":93,"stone":142,"iron":231,"gold":4,"diamonds":3}
- Equipment: made 9 (iron 0, diamond 6, enchanted 3, G-Set 0, God 0), distributed 9, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 50
- Pieces made: diamond boots, diamond helmet, diamond leggings, diamond leggings, enchanted helmet, enchanted leggings, diamond boots, enchanted boots, diamond helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.79, roster stages [iron 10, starter 8, diamond 1], infrastructure level 2
### TitanForge
- Overview: balance $16,893 → $13,873, net worth $58,183, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 204, stone 235, iron 190, gold 26, diamonds 21]; consumed [wood 175, stone 210, iron 47, gold 23, diamonds 19]; market purchases $0; remaining {"wood":88,"stone":119,"iron":188,"gold":3,"diamonds":3}
- Equipment: made 12 (iron 6, diamond 3, enchanted 3, G-Set 0, God 0), distributed 12, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 55
- Pieces made: iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, diamond helmet, enchanted helmet, diamond leggings, enchanted leggings, diamond boots, enchanted boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.81, roster stages [diamond 1, starter 7, iron 10], infrastructure level 2

## Day 3
### Homerton (MAIN, ally of Hoxton)
- Overview: balance $8,016 → $7,136, net worth $141,942, members 24 (recruited 0, casualties 6), wars 0W/1L, territory 3, objective gear_up
- Resources: gathered [wood 227, stone 635, iron 111, gold 61, diamonds 46]; consumed [wood 52, stone 552, iron 97, gold 35, diamonds 36]; market purchases $0; remaining {"wood":300,"stone":404,"iron":291,"gold":32,"diamonds":12}
- Equipment: made 5 (iron 0, diamond 2, enchanted 1, G-Set 1, God 1), distributed 5, stored 0, lost 27, complete G-Sets 0, God Sets 0, equipped pieces 23
- Pieces made: gset helmet (Phantom), diamond chestplate, god leggings (Phantom), enchanted chestplate, diamond helmet
- Combat: 5 kills, 6 deaths, KD 0.83, potions used 11, kills vs LondonFields x5
- Auction House: listed 6, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $895, diamond_sword $895, diamond_sword $893, diamond_sword $890, diamond_sword $889, diamond_sword $886
- Progression: avg gear tier 0.60, roster stages [starter 20, iron 3, gset 1], infrastructure level 3
### HollyST (MAIN, ally of Hoxton)
- Overview: balance $4,832 → $4,832, net worth $248,109, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 516, stone 840, iron 154, gold 79, diamonds 87]; consumed [wood 68, stone 68, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":756,"stone":893,"iron":388,"gold":109,"diamonds":130}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 17
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $884, diamond_sword $862, diamond_sword $860, diamond_sword $859, diamond_sword $858, diamond_sword $857, diamond_sword $855, diamond_sword $855
- Progression: avg gear tier 0.58, roster stages [iron 2, starter 21, gset 1], infrastructure level 4
### Pembury (MAIN, ally of Hoxton)
- Overview: balance $38,322 → $35,459, net worth $49,802, members 18 (recruited 0, casualties 3), wars 0W/1L, territory 1, objective gear_up
- Resources: gathered [wood 21, stone 2, iron 133, gold 0, diamonds 0]; consumed [wood 21, stone 0, iron 137, gold 0, diamonds 0]; market purchases $0; remaining {"wood":0,"stone":52,"iron":0,"gold":0,"diamonds":0}
- Equipment: made 21 (iron 21, diamond 0, enchanted 0, G-Set 0, God 0), distributed 21, stored 0, lost 15, complete G-Sets 0, God Sets 0, equipped pieces 38
- Pieces made: iron helmet, iron chestplate, iron weapon, iron leggings, iron boots, iron helmet, iron chestplate, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings
- Combat: 1 kills, 3 deaths, KD 0.33, potions used 0, kills vs RR x1
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.63, roster stages [starter 11, iron 7], infrastructure level 0
### LondonFields (MAIN, enemy of Hoxton)
- Overview: balance $12,812 → $12,812, net worth $269,901, members 26 (recruited 0, casualties 5), wars 1W/0L, territory 3, objective gear_up
- Resources: gathered [wood 853, stone 766, iron 133, gold 70, diamonds 97]; consumed [wood 72, stone 72, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1120,"stone":1220,"iron":449,"gold":132,"diamonds":146}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 21, complete G-Sets 1, God Sets 0, equipped pieces 20
- Combat: 6 kills, 5 deaths, KD 1.20, potions used 0, kills vs Homerton x6
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $975, diamond_sword $974, diamond_sword $971, diamond_sword $970, diamond_sword $970, diamond_sword $962, diamond_sword $960, diamond_sword $959
- Progression: avg gear tier 0.58, roster stages [gset 1, starter 22, iron 3], infrastructure level 4
### Amhurst (MAIN, enemy of Hoxton)
- Overview: balance $29,593 → $4,513, net worth $131,721, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 306, stone 635, iron 117, gold 50, diamonds 56]; consumed [wood 55, stone 555, iron 103, gold 53, diamonds 58]; market purchases $20,000; remaining {"wood":361,"stone":238,"iron":259,"gold":5,"diamonds":0}
- Equipment: made 8 (iron 0, diamond 3, enchanted 2, G-Set 2, God 1), distributed 8, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 57
- Pieces made: diamond boots, gset leggings (Phantom), enchanted boots, gset boots (Phantom), god helmet (Phantom), diamond chestplate, enchanted chestplate, diamond helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 7, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $924, diamond_sword $922, diamond_sword $919, diamond_sword $918, diamond_sword $917, diamond_sword $915, diamond_sword $914
- Progression: avg gear tier 0.84, roster stages [iron 11, starter 10, gset 1], infrastructure level 3
### BethnalGreen (MAIN, enemy of Hoxton)
- Overview: balance $44,605 → $43,285, net worth $122,506, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 407, stone 413, iron 98, gold 43, diamonds 79]; consumed [wood 42, stone 42, iron 26, gold 0, diamonds 80]; market purchases $0; remaining {"wood":476,"stone":646,"iron":339,"gold":89,"diamonds":2}
- Equipment: made 12 (iron 0, diamond 12, enchanted 0, G-Set 0, God 0), distributed 12, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 37
- Pieces made: diamond helmet, diamond chestplate, diamond leggings, diamond leggings, diamond boots, diamond leggings, diamond boots, diamond chestplate, diamond helmet, diamond boots, diamond leggings, diamond helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.76, roster stages [iron 5, starter 15, diamond 4], infrastructure level 3
### RR (MAIN, enemy of Hoxton)
- Overview: balance $18,651 → $5,713, net worth $163,209, members 23 (recruited 0, casualties 1), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 294, stone 732, iron 115, gold 80, diamonds 60]; consumed [wood 66, stone 566, iron 83, gold 50, diamonds 28]; market purchases $12,000; remaining {"wood":606,"stone":726,"iron":355,"gold":81,"diamonds":38}
- Equipment: made 5 (iron 0, diamond 1, enchanted 2, G-Set 2, God 0), distributed 5, stored 0, lost 5, complete G-Sets 1, God Sets 0, equipped pieces 42
- Pieces made: enchanted leggings, diamond chestplate, gset leggings (Engineer), enchanted chestplate, gset chestplate (Engineer)
- Combat: 3 kills, 1 deaths, KD 3.00, potions used 5, kills vs Pembury x3
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.74, roster stages [gset 1, starter 14, iron 8], infrastructure level 3
### Kingsmead (MAIN, enemy of Hoxton)
- Overview: balance $6,571 → $6,571, net worth $333,306, members 28 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 866, stone 781, iron 136, gold 103, diamonds 123]; consumed [wood 76, stone 76, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1448,"stone":1512,"iron":506,"gold":160,"diamonds":163}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 41
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $940, diamond_sword $929, diamond_sword $928, diamond_sword $928, diamond_sword $926, diamond_sword $923, diamond_sword $923, diamond_sword $922
- Progression: avg gear tier 0.76, roster stages [iron 6, starter 19, diamond 1, gset 1, enchanted 1], infrastructure level 4
### VoidLegion
- Overview: balance $52,442 → $51,092, net worth $148,286, members 30 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 634, stone 569, iron 129, gold 46, diamonds 81]; consumed [wood 55, stone 55, iron 28, gold 0, diamonds 82]; market purchases $0; remaining {"wood":907,"stone":1026,"iron":411,"gold":120,"diamonds":0}
- Equipment: made 12 (iron 0, diamond 12, enchanted 0, G-Set 0, God 0), distributed 12, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 38
- Pieces made: diamond chestplate, diamond boots, diamond helmet, diamond leggings, diamond boots, diamond helmet, diamond boots, diamond helmet, diamond chestplate, diamond chestplate, diamond chestplate, diamond chestplate
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.71, roster stages [diamond 5, starter 21, iron 4], infrastructure level 3
### SolarOrder
- Overview: balance $8,619 → $8,619, net worth $351,373, members 28 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 1056, stone 945, iron 168, gold 72, diamonds 66]; consumed [wood 76, stone 76, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1623,"stone":1666,"iron":536,"gold":173,"diamonds":178}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 44
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $984, diamond_sword $983, diamond_sword $982, diamond_sword $976, diamond_sword $975, diamond_sword $974, diamond_sword $973, diamond_sword $971
- Progression: avg gear tier 0.71, roster stages [starter 19, iron 7, diamond 1, gset 1], infrastructure level 4
### NebulaKings
- Overview: balance $12,072 → $12,477, net worth $252,040, members 26 (recruited 0, casualties 3), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 627, stone 707, iron 123, gold 81, diamonds 89]; consumed [wood 73, stone 73, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":990,"stone":1102,"iron":428,"gold":102,"diamonds":115}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 12, complete G-Sets 1, God Sets 0, equipped pieces 30
- Combat: 7 kills, 3 deaths, KD 2.33, potions used 11, kills vs Frostborn x7
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.66, roster stages [iron 4, starter 20, diamond 1, gset 1], infrastructure level 4
### Eclipse
- Overview: balance $16,483 → $9,183, net worth $172,037, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 230, stone 446, iron 89, gold 64, diamonds 83]; consumed [wood 43, stone 543, iron 98, gold 38, diamonds 35]; market purchases $6,000; remaining {"wood":311,"stone":34,"iron":231,"gold":27,"diamonds":50}
- Equipment: made 3 (iron 0, diamond 1, enchanted 1, G-Set 1, God 0), distributed 3, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 47
- Pieces made: diamond helmet, gset weapon (Engineer), enchanted helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $890, diamond_sword $888, diamond_sword $887, diamond_sword $886, diamond_sword $885, diamond_sword $883, diamond_sword $882, diamond_sword $880
- Progression: avg gear tier 0.75, roster stages [gset 1, starter 14, iron 9], infrastructure level 3
### Starfall
- Overview: balance $45,240 → $29,065, net worth $100,402, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 55, stone 213, iron 179, gold 37, diamonds 32]; consumed [wood 37, stone 287, iron 48, gold 39, diamonds 32]; market purchases $12,000; remaining {"wood":106,"stone":44,"iron":229,"gold":1,"diamonds":0}
- Equipment: made 8 (iron 0, diamond 4, enchanted 2, G-Set 2, God 0), distributed 8, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 56
- Pieces made: enchanted boots, diamond leggings, enchanted leggings, diamond boots, diamond helmet, gset helmet (Engineer), gset boots (Engineer), diamond boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.80, roster stages [iron 11, starter 10, enchanted 1], infrastructure level 2
### IronComets
- Overview: balance $26,341 → $10,246, net worth $136,444, members 20 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 58, stone 480, iron 111, gold 51, diamonds 58]; consumed [wood 39, stone 289, iron 53, gold 33, diamonds 48]; market purchases $12,000; remaining {"wood":111,"stone":322,"iron":277,"gold":20,"diamonds":12}
- Equipment: made 11 (iron 0, diamond 6, enchanted 2, G-Set 3, God 0), distributed 11, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 56
- Pieces made: gset leggings (Engineer), diamond boots, gset boots (Engineer), diamond helmet, diamond chestplate, diamond boots, enchanted chestplate, diamond leggings, gset chestplate (Engineer), diamond helmet, enchanted helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.88, roster stages [gset 1, starter 8, iron 11], infrastructure level 3
### NightRaid
- Overview: balance $39,801 → $37,670, net worth $80,439, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 225, stone 243, iron 130, gold 16, diamonds 25]; consumed [wood 180, stone 214, iron 51, gold 13, diamonds 25]; market purchases $0; remaining {"wood":85,"stone":118,"iron":86,"gold":3,"diamonds":0}
- Equipment: made 12 (iron 7, diamond 3, enchanted 2, G-Set 0, God 0), distributed 12, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 88
- Pieces made: iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron weapon, iron weapon, diamond helmet, diamond leggings, enchanted helmet, diamond boots, enchanted leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.04, roster stages [iron 17, diamond 1], infrastructure level 1
### AstralWolves
- Overview: balance $36,920 → $31,777, net worth $74,931, members 16 (recruited 0, casualties 3), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 171, stone 203, iron 108, gold 20, diamonds 33]; consumed [wood 165, stone 205, iron 21, gold 20, diamonds 33]; market purchases $0; remaining {"wood":24,"stone":65,"iron":110,"gold":0,"diamonds":0}
- Equipment: made 9 (iron 0, diamond 5, enchanted 4, G-Set 0, God 0), distributed 9, stored 0, lost 15, complete G-Sets 0, God Sets 0, equipped pieces 66
- Pieces made: diamond helmet, diamond boots, enchanted helmet, enchanted boots, diamond chestplate, enchanted chestplate, diamond leggings, diamond helmet, enchanted leggings
- Combat: 1 kills, 3 deaths, KD 0.33, potions used 0, kills vs NovaGuard x1
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.99, roster stages [iron 12, starter 3, enchanted 1], infrastructure level 1
### NovaGuard
- Overview: balance $9,029 → $3,902, net worth $158,896, members 22 (recruited 0, casualties 1), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 220, stone 794, iron 142, gold 66, diamonds 61]; consumed [wood 61, stone 561, iron 96, gold 38, diamonds 31]; market purchases $6,000; remaining {"wood":343,"stone":529,"iron":317,"gold":44,"diamonds":43}
- Equipment: made 1 (iron 0, diamond 0, enchanted 0, G-Set 1, God 0), distributed 1, stored 0, lost 4, complete G-Sets 1, God Sets 0, equipped pieces 61
- Pieces made: gset chestplate (Engineer)
- Combat: 3 kills, 1 deaths, KD 3.00, potions used 5, kills vs AstralWolves x3
- Auction House: listed 8, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $887, diamond_sword $886, diamond_sword $881, diamond_sword $880, diamond_sword $879, diamond_sword $877, diamond_sword $876, diamond_sword $874
- Progression: avg gear tier 0.86, roster stages [iron 12, starter 9, gset 1], infrastructure level 3
### DarkMatter
- Overview: balance $22,633 → $6,133, net worth $133,279, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 277, stone 755, iron 134, gold 53, diamonds 53]; consumed [wood 63, stone 563, iron 98, gold 38, diamonds 32]; market purchases $14,000; remaining {"wood":323,"stone":511,"iron":312,"gold":38,"diamonds":22}
- Equipment: made 3 (iron 0, diamond 0, enchanted 1, G-Set 1, God 1), distributed 3, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 67
- Pieces made: gset helmet (Engineer), enchanted leggings, god helmet (Engineer)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $921, diamond_sword $918, diamond_sword $917, diamond_sword $897, diamond_sword $894, diamond_sword $893, diamond_sword $892, diamond_sword $891
- Progression: avg gear tier 0.84, roster stages [diamond 1, iron 13, starter 7], infrastructure level 3
### SkyReapers
- Overview: balance $31,552 → $21,703, net worth $77,896, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 241, stone 261, iron 188, gold 29, diamonds 25]; consumed [wood 185, stone 218, iron 53, gold 27, diamonds 23]; market purchases $6,000; remaining {"wood":89,"stone":119,"iron":163,"gold":2,"diamonds":2}
- Equipment: made 13 (iron 7, diamond 3, enchanted 2, G-Set 1, God 0), distributed 13, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 72
- Pieces made: iron weapon, iron weapon, iron weapon, iron weapon, iron helmet, iron chestplate, iron leggings, diamond helmet, enchanted helmet, diamond boots, enchanted boots, gset helmet (Engineer), diamond leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.88, roster stages [iron 13, starter 5, diamond 1], infrastructure level 2
### Obsidian
- Overview: balance $11,662 → $2,892, net worth $121,974, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 262, stone 666, iron 108, gold 67, diamonds 43]; consumed [wood 53, stone 553, iron 85, gold 48, diamonds 30]; market purchases $6,000; remaining {"wood":368,"stone":346,"iron":282,"gold":32,"diamonds":13}
- Equipment: made 6 (iron 0, diamond 2, enchanted 3, G-Set 1, God 0), distributed 6, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 64
- Pieces made: enchanted boots, diamond chestplate, enchanted chestplate, gset chestplate (Phantom), diamond leggings, enchanted leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.92, roster stages [diamond 1, iron 11, starter 8, gset 1], infrastructure level 3
### RiftWalkers
- Overview: balance $25,657 → $10,027, net worth $102,896, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 571, stone 528, iron 102, gold 48, diamonds 47]; consumed [wood 57, stone 57, iron 12, gold 20, diamonds 46]; market purchases $12,000; remaining {"wood":684,"stone":831,"iron":374,"gold":72,"diamonds":4}
- Equipment: made 9 (iron 0, diamond 6, enchanted 2, G-Set 1, God 0), distributed 9, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 64
- Pieces made: diamond leggings, diamond helmet, diamond boots, diamond leggings, diamond helmet, enchanted helmet, gset helmet (Phantom), diamond boots, enchanted boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.83, roster stages [iron 14, starter 8, diamond 1], infrastructure level 3
### CosmicForge
- Overview: balance $26,904 → $25,720, net worth $65,022, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 171, stone 202, iron 130, gold 9, diamonds 9]; consumed [wood 176, stone 208, iron 55, gold 8, diamonds 6]; market purchases $0; remaining {"wood":7,"stone":47,"iron":80,"gold":1,"diamonds":3}
- Equipment: made 11 (iron 9, diamond 1, enchanted 1, G-Set 0, God 0), distributed 11, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 80
- Pieces made: iron boots, iron weapon, iron weapon, iron helmet, iron chestplate, iron boots, iron leggings, iron weapon, iron weapon, diamond helmet, enchanted helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.00, roster stages [iron 16], infrastructure level 1
### Frostborn
- Overview: balance $6,749 → $6,344, net worth $148,601, members 22 (recruited 0, casualties 7), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 283, stone 753, iron 127, gold 54, diamonds 77]; consumed [wood 48, stone 548, iron 82, gold 30, diamonds 12]; market purchases $0; remaining {"wood":419,"stone":594,"iron":330,"gold":72,"diamonds":77}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 31, complete G-Sets 0, God Sets 0, equipped pieces 25
- Combat: 3 kills, 7 deaths, KD 0.43, potions used 0, kills vs NebulaKings x3
- Auction House: listed 5, sold 0, expired/returned 7, revenue $0, spend $0; items: diamond_sword $925, diamond_sword $878, diamond_sword $877, diamond_sword $877, diamond_sword $876
- Progression: avg gear tier 0.58, roster stages [enchanted 1, starter 18, iron 3], infrastructure level 4
### CrimsonOrbit
- Overview: balance $5,519 → $5,519, net worth $152,822, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 345, stone 735, iron 142, gold 77, diamonds 70]; consumed [wood 63, stone 63, iron 14, gold 0, diamonds 14]; market purchases $0; remaining {"wood":596,"stone":755,"iron":360,"gold":93,"diamonds":61}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 48
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 6, sold 0, expired/returned 2, revenue $0, spend $0; items: diamond_sword $991, diamond_sword $987, diamond_sword $986, diamond_sword $984, diamond_sword $983, diamond_sword $974
- Progression: avg gear tier 0.73, roster stages [enchanted 1, starter 12, iron 8], infrastructure level 4
### PhantomCore
- Overview: balance $19,051 → $3,111, net worth $102,392, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 585, stone 597, iron 95, gold 56, diamonds 33]; consumed [wood 48, stone 548, iron 84, gold 56, diamonds 32]; market purchases $12,000; remaining {"wood":887,"stone":586,"iron":329,"gold":65,"diamonds":2}
- Equipment: made 7 (iron 0, diamond 2, enchanted 3, G-Set 2, God 0), distributed 7, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 50
- Pieces made: diamond boots, diamond leggings, enchanted helmet, enchanted leggings, enchanted boots, gset helmet (Phantom), gset leggings (Phantom)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.72, roster stages [iron 10, starter 12, diamond 1], infrastructure level 3
### Celestial
- Overview: balance $19,874 → $2,204, net worth $69,384, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 112, stone 164, iron 170, gold 40, diamonds 33]; consumed [wood 28, stone 28, iron 7, gold 40, diamonds 30]; market purchases $12,000; remaining {"wood":91,"stone":137,"iron":218,"gold":6,"diamonds":6}
- Equipment: made 8 (iron 0, diamond 3, enchanted 4, G-Set 1, God 0), distributed 8, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 76
- Pieces made: enchanted helmet, diamond chestplate, enchanted chestplate, diamond leggings, enchanted leggings, gset helmet (Phantom), diamond boots, enchanted boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.10, roster stages [iron 15, enchanted 1], infrastructure level 2
### RogueGalaxy
- Overview: balance $15,336 → $8,121, net worth $92,659, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 100, stone 481, iron 99, gold 38, diamonds 42]; consumed [wood 37, stone 287, iron 50, gold 16, diamonds 23]; market purchases $6,000; remaining {"wood":156,"stone":336,"iron":280,"gold":26,"diamonds":22}
- Equipment: made 3 (iron 0, diamond 2, enchanted 0, G-Set 1, God 0), distributed 3, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 52
- Pieces made: gset helmet (Phantom), diamond leggings, diamond boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 1, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $883
- Progression: avg gear tier 0.82, roster stages [iron 11, starter 7, diamond 1], infrastructure level 3
### TitanForge
- Overview: balance $13,873 → $6,873, net worth $84,938, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 85, stone 456, iron 129, gold 48, diamonds 28]; consumed [wood 34, stone 284, iron 48, gold 16, diamonds 12]; market purchases $6,000; remaining {"wood":139,"stone":291,"iron":269,"gold":35,"diamonds":19}
- Equipment: made 1 (iron 0, diamond 0, enchanted 0, G-Set 1, God 0), distributed 1, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 55
- Pieces made: gset helmet (Engineer)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 2, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $926, diamond_sword $921
- Progression: avg gear tier 0.86, roster stages [enchanted 1, starter 7, iron 10], infrastructure level 3

## Day 4
### Homerton (MAIN, ally of Hoxton)
- Overview: balance $7,136 → $7,136, net worth $197,462, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 430, stone 478, iron 89, gold 60, diamonds 55]; consumed [wood 54, stone 54, iron 6, gold 0, diamonds 6]; market purchases $0; remaining {"wood":676,"stone":828,"iron":374,"gold":92,"diamonds":61}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 23
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 6, revenue $0, spend $0; items: diamond_sword $885, diamond_sword $884, diamond_sword $852, diamond_sword $851, diamond_sword $850, diamond_sword $848, diamond_sword $848, diamond_sword $844
- Progression: avg gear tier 0.60, roster stages [starter 20, iron 3, gset 1], infrastructure level 4
### HollyST (MAIN, ally of Hoxton)
- Overview: balance $4,832 → $4,832, net worth $293,547, members 24 (recruited 0, casualties 7), wars 0W/1L, territory 3, objective gear_up
- Resources: gathered [wood 823, stone 739, iron 128, gold 55, diamonds 42]; consumed [wood 68, stone 68, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1511,"stone":1564,"iron":516,"gold":164,"diamonds":172}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 9, complete G-Sets 1, God Sets 0, equipped pieces 8
- Combat: 3 kills, 7 deaths, KD 0.43, potions used 10, kills vs Kingsmead x3
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $836, diamond_sword $818, diamond_sword $817, diamond_sword $816, diamond_sword $815, diamond_sword $814, diamond_sword $814, diamond_sword $813
- Progression: avg gear tier 0.53, roster stages [starter 23, gset 1], infrastructure level 4
### Pembury (MAIN, ally of Hoxton)
- Overview: balance $35,459 → $34,672, net worth $60,745, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 1, objective gear_up
- Resources: gathered [wood 77, stone 38, iron 210, gold 0, diamonds 0]; consumed [wood 47, stone 16, iron 187, gold 0, diamonds 0]; market purchases $0; remaining {"wood":30,"stone":74,"iron":23,"gold":0,"diamonds":0}
- Equipment: made 30 (iron 30, diamond 0, enchanted 0, G-Set 0, God 0), distributed 30, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 68
- Pieces made: iron boots, iron weapon, iron weapon, iron weapon, iron chestplate, iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron weapon, iron boots, iron leggings, iron chestplate, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron helmet, iron chestplate, iron leggings, iron boots … (30 total)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.83, roster stages [iron 13, starter 5], infrastructure level 0
### LondonFields (MAIN, enemy of Hoxton)
- Overview: balance $12,812 → $12,812, net worth $334,116, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 917, stone 820, iron 146, gold 64, diamonds 51]; consumed [wood 71, stone 71, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1966,"stone":1969,"iron":595,"gold":196,"diamonds":197}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 20
- Combat: 5 kills, 7 deaths, KD 0.71, potions used 0
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $925, diamond_sword $923, diamond_sword $922, diamond_sword $921, diamond_sword $920, diamond_sword $914, diamond_sword $914, diamond_sword $913
- Progression: avg gear tier 0.58, roster stages [gset 1, starter 22, iron 3], infrastructure level 4
### Amhurst (MAIN, enemy of Hoxton)
- Overview: balance $4,513 → $4,513, net worth $189,486, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 345, stone 620, iron 115, gold 51, diamonds 54]; consumed [wood 55, stone 55, iron 4, gold 0, diamonds 4]; market purchases $0; remaining {"wood":651,"stone":803,"iron":370,"gold":56,"diamonds":50}
- Equipment: made 1 (iron 0, diamond 1, enchanted 0, G-Set 0, God 0), distributed 1, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 58
- Pieces made: diamond boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 7, revenue $0, spend $0; items: diamond_sword $894, diamond_sword $877, diamond_sword $876, diamond_sword $874, diamond_sword $874, diamond_sword $872, diamond_sword $870, diamond_sword $870
- Progression: avg gear tier 0.84, roster stages [iron 11, starter 10, gset 1], infrastructure level 4
### BethnalGreen (MAIN, enemy of Hoxton)
- Overview: balance $43,285 → $25,655, net worth $143,776, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 452, stone 408, iron 92, gold 34, diamonds 77]; consumed [wood 42, stone 42, iron 22, gold 32, diamonds 76]; market purchases $12,000; remaining {"wood":886,"stone":1012,"iron":409,"gold":91,"diamonds":3}
- Equipment: made 15 (iron 0, diamond 10, enchanted 4, G-Set 1, God 0), distributed 15, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 46
- Pieces made: diamond leggings, diamond boots, diamond helmet, diamond boots, diamond leggings, diamond chestplate, diamond chestplate, diamond helmet, diamond leggings, diamond boots, enchanted helmet, enchanted leggings, enchanted chestplate, enchanted boots, gset helmet (Phantom)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.93, roster stages [iron 6, starter 12, enchanted 1, diamond 5], infrastructure level 3
### RR (MAIN, enemy of Hoxton)
- Overview: balance $5,713 → $5,713, net worth $228,194, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 613, stone 584, iron 98, gold 57, diamonds 59]; consumed [wood 67, stone 67, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1152,"stone":1243,"iron":453,"gold":138,"diamonds":97}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 42
- Combat: 2 kills, 7 deaths, KD 0.29, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.74, roster stages [gset 1, starter 14, iron 8], infrastructure level 4
### Kingsmead (MAIN, enemy of Hoxton)
- Overview: balance $6,571 → $6,571, net worth $372,949, members 28 (recruited 0, casualties 3), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 598, stone 534, iron 94, gold 40, diamonds 37]; consumed [wood 46, stone 46, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 7, complete G-Sets 1, God Sets 0, equipped pieces 34
- Combat: 8 kills, 10 deaths, KD 0.80, potions used 0, kills vs HollyST x7
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $891, diamond_sword $884, diamond_sword $883, diamond_sword $883, diamond_sword $880, diamond_sword $879, diamond_sword $879, diamond_sword $878
- Progression: avg gear tier 0.72, roster stages [starter 21, diamond 1, iron 4, gset 1, enchanted 1], infrastructure level 4
### VoidLegion
- Overview: balance $51,092 → $49,932, net worth $179,341, members 30 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 637, stone 576, iron 122, gold 43, diamonds 70]; consumed [wood 54, stone 54, iron 22, gold 0, diamonds 70]; market purchases $0; remaining {"wood":1490,"stone":1548,"iron":511,"gold":163,"diamonds":0}
- Equipment: made 11 (iron 0, diamond 11, enchanted 0, G-Set 0, God 0), distributed 11, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 49
- Pieces made: diamond leggings, diamond boots, diamond helmet, diamond leggings, diamond leggings, diamond leggings, diamond boots, diamond helmet, diamond boots, diamond helmet, diamond boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.80, roster stages [diamond 6, starter 18, iron 6], infrastructure level 3
### SolarOrder
- Overview: balance $8,619 → $8,619, net worth $379,138, members 28 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 408, stone 365, iron 64, gold 27, diamonds 22]; consumed [wood 31, stone 31, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 44
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $931, diamond_sword $930, diamond_sword $930, diamond_sword $925, diamond_sword $924, diamond_sword $923, diamond_sword $921, diamond_sword $920
- Progression: avg gear tier 0.71, roster stages [starter 19, iron 7, diamond 1, gset 1], infrastructure level 4
### NebulaKings
- Overview: balance $12,477 → $12,477, net worth $328,205, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 778, stone 701, iron 120, gold 74, diamonds 67]; consumed [wood 73, stone 73, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1695,"stone":1730,"iron":548,"gold":176,"diamonds":182}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 30
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.66, roster stages [iron 4, starter 20, diamond 1, gset 1], infrastructure level 4
### Eclipse
- Overview: balance $9,183 → $9,183, net worth $224,254, members 24 (recruited 0, casualties 4), wars 1W/0L, territory 3, objective gear_up
- Resources: gathered [wood 186, stone 638, iron 106, gold 49, diamonds 57]; consumed [wood 45, stone 45, iron 2, gold 0, diamonds 2]; market purchases $0; remaining {"wood":452,"stone":627,"iron":335,"gold":76,"diamonds":105}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 19, complete G-Sets 1, God Sets 0, equipped pieces 28
- Combat: 6 kills, 4 deaths, KD 1.50, potions used 0, kills vs CrimsonOrbit x6
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $843, diamond_sword $842, diamond_sword $841, diamond_sword $839, diamond_sword $838, diamond_sword $837, diamond_sword $836, diamond_sword $835
- Progression: avg gear tier 0.65, roster stages [gset 1, starter 18, iron 5], infrastructure level 4
### Starfall
- Overview: balance $29,065 → $12,495, net worth $125,800, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 167, stone 430, iron 76, gold 31, diamonds 34]; consumed [wood 40, stone 40, iron 7, gold 30, diamonds 29]; market purchases $12,000; remaining {"wood":233,"stone":434,"iron":298,"gold":2,"diamonds":5}
- Equipment: made 9 (iron 0, diamond 4, enchanted 3, G-Set 2, God 0), distributed 9, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 56
- Pieces made: diamond helmet, enchanted helmet, diamond leggings, enchanted leggings, diamond boots, enchanted boots, gset helmet (Engineer), gset boots (Engineer), diamond chestplate
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.87, roster stages [enchanted 2, starter 10, iron 10], infrastructure level 3
### IronComets
- Overview: balance $10,246 → $10,246, net worth $181,174, members 20 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 230, stone 448, iron 61, gold 42, diamonds 64]; consumed [wood 40, stone 540, iron 80, gold 30, diamonds 10]; market purchases $0; remaining {"wood":301,"stone":230,"iron":258,"gold":32,"diamonds":66}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 56
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.88, roster stages [gset 1, starter 8, iron 11], infrastructure level 3
### NightRaid
- Overview: balance $37,670 → $25,720, net worth $112,842, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 42, stone 79, iron 172, gold 40, diamonds 43]; consumed [wood 31, stone 31, iron 12, gold 43, diamonds 39]; market purchases $6,000; remaining {"wood":96,"stone":166,"iron":246,"gold":0,"diamonds":4}
- Equipment: made 13 (iron 0, diamond 6, enchanted 6, G-Set 1, God 0), distributed 13, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 89
- Pieces made: enchanted boots, diamond helmet, enchanted helmet, diamond chestplate, enchanted chestplate, gset helmet (Engineer), diamond boots, diamond helmet, enchanted boots, enchanted helmet, diamond chestplate, diamond leggings, enchanted chestplate
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.18, roster stages [iron 16, enchanted 2], infrastructure level 2
### AstralWolves
- Overview: balance $31,777 → $14,507, net worth $90,751, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 103, stone 121, iron 145, gold 38, diamonds 37]; consumed [wood 26, stone 26, iron 9, gold 36, diamonds 35]; market purchases $12,000; remaining {"wood":101,"stone":160,"iron":246,"gold":2,"diamonds":2}
- Equipment: made 9 (iron 0, diamond 4, enchanted 4, G-Set 1, God 0), distributed 9, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 68
- Pieces made: diamond chestplate, enchanted helmet, diamond boots, enchanted chestplate, enchanted boots, diamond leggings, enchanted leggings, gset helmet (Engineer), diamond helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.13, roster stages [iron 12, enchanted 2, starter 2], infrastructure level 2
### NovaGuard
- Overview: balance $3,902 → $3,902, net worth $226,001, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 591, stone 532, iron 91, gold 65, diamonds 63]; consumed [wood 62, stone 62, iron 2, gold 0, diamonds 2]; market purchases $0; remaining {"wood":872,"stone":999,"iron":406,"gold":109,"diamonds":104}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 61
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $837, diamond_sword $837, diamond_sword $833, diamond_sword $832, diamond_sword $832, diamond_sword $831, diamond_sword $830, diamond_sword $828
- Progression: avg gear tier 0.86, roster stages [iron 12, starter 9, gset 1], infrastructure level 4
### DarkMatter
- Overview: balance $6,133 → $6,133, net worth $193,359, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 571, stone 517, iron 88, gold 57, diamonds 54]; consumed [wood 63, stone 63, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":831,"stone":965,"iron":400,"gold":95,"diamonds":76}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 67
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 7, sold 0, expired/returned 8, revenue $0, spend $0; items: diamond_sword $873, diamond_sword $871, diamond_sword $870, diamond_sword $854, diamond_sword $851, diamond_sword $851, diamond_sword $849
- Progression: avg gear tier 0.84, roster stages [diamond 1, iron 13, starter 7], infrastructure level 4
### SkyReapers
- Overview: balance $21,703 → $4,643, net worth $110,751, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 92, stone 379, iron 144, gold 45, diamonds 45]; consumed [wood 39, stone 289, iron 52, gold 42, diamonds 43]; market purchases $12,000; remaining {"wood":142,"stone":209,"iron":255,"gold":5,"diamonds":4}
- Equipment: made 12 (iron 0, diamond 5, enchanted 5, G-Set 2, God 0), distributed 12, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 73
- Pieces made: enchanted leggings, diamond helmet, gset boots (Engineer), enchanted helmet, diamond boots, enchanted boots, diamond helmet, gset leggings (Engineer), enchanted helmet, diamond chestplate, diamond chestplate, enchanted chestplate
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.01, roster stages [iron 12, starter 5, diamond 1, gset 1], infrastructure level 2
### Obsidian
- Overview: balance $2,892 → $2,892, net worth $158,224, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 386, stone 560, iron 114, gold 60, diamonds 42]; consumed [wood 52, stone 52, iron 18, gold 0, diamonds 18]; market purchases $0; remaining {"wood":702,"stone":854,"iron":378,"gold":92,"diamonds":37}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 64
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $897, diamond_sword $894, diamond_sword $891, diamond_sword $885, diamond_sword $884, diamond_sword $883, diamond_sword $877, diamond_sword $876
- Progression: avg gear tier 0.92, roster stages [diamond 1, iron 11, starter 8, gset 1], infrastructure level 4
### RiftWalkers
- Overview: balance $10,027 → $9,247, net worth $139,101, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 273, stone 749, iron 132, gold 54, diamonds 47]; consumed [wood 58, stone 558, iron 97, gold 35, diamonds 32]; market purchases $0; remaining {"wood":899,"stone":1022,"iron":409,"gold":91,"diamonds":19}
- Equipment: made 3 (iron 0, diamond 1, enchanted 1, G-Set 1, God 0), distributed 3, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 65
- Pieces made: gset boots (Phantom), diamond chestplate, enchanted chestplate
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 5, sold 0, expired/returned 0, revenue $0, spend $0; items: diamond_sword $844, diamond_sword $835, diamond_sword $833, diamond_sword $832, diamond_sword $831
- Progression: avg gear tier 0.86, roster stages [iron 14, starter 8, enchanted 1], infrastructure level 4
### CosmicForge
- Overview: balance $25,720 → $17,005, net worth $67,795, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 117, stone 133, iron 153, gold 19, diamonds 22]; consumed [wood 30, stone 30, iron 6, gold 18, diamonds 23]; market purchases $6,000; remaining {"wood":94,"stone":150,"iron":227,"gold":2,"diamonds":2}
- Equipment: made 5 (iron 0, diamond 3, enchanted 2, G-Set 0, God 0), distributed 5, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 79
- Pieces made: diamond boots, enchanted boots, diamond helmet, enchanted helmet, diamond leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.05, roster stages [diamond 1, iron 15], infrastructure level 2
### Frostborn
- Overview: balance $6,344 → $6,344, net worth $217,896, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 623, stone 558, iron 98, gold 53, diamonds 65]; consumed [wood 48, stone 48, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":994,"stone":1104,"iron":428,"gold":125,"diamonds":142}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 25
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 4, sold 0, expired/returned 5, revenue $0, spend $0; items: diamond_sword $872, diamond_sword $871, diamond_sword $870, diamond_sword $868
- Progression: avg gear tier 0.58, roster stages [enchanted 1, starter 18, iron 3], infrastructure level 4
### CrimsonOrbit
- Overview: balance $5,519 → $5,519, net worth $215,545, members 21 (recruited 0, casualties 6), wars 0W/1L, territory 3, objective gear_up
- Resources: gathered [wood 670, stone 600, iron 105, gold 49, diamonds 70]; consumed [wood 61, stone 61, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1205,"stone":1294,"iron":465,"gold":142,"diamonds":131}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 29, complete G-Sets 0, God Sets 0, equipped pieces 19
- Combat: 4 kills, 6 deaths, KD 0.67, potions used 10, kills vs Eclipse x4
- Auction House: listed 8, sold 0, expired/returned 6, revenue $0, spend $0; items: diamond_sword $941, diamond_sword $940, diamond_sword $922, diamond_sword $922, diamond_sword $921, diamond_sword $920, diamond_sword $919, diamond_sword $917
- Progression: avg gear tier 0.56, roster stages [enchanted 1, starter 18, iron 2], infrastructure level 4
### PhantomCore
- Overview: balance $3,111 → $3,111, net worth $147,227, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 348, stone 739, iron 136, gold 60, diamonds 36]; consumed [wood 48, stone 48, iron 4, gold 0, diamonds 4]; market purchases $0; remaining {"wood":1187,"stone":1277,"iron":461,"gold":125,"diamonds":34}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 50
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.72, roster stages [iron 10, starter 12, diamond 1], infrastructure level 4
### Celestial
- Overview: balance $2,204 → $2,204, net worth $123,179, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 72, stone 363, iron 84, gold 37, diamonds 39]; consumed [wood 28, stone 278, iron 44, gold 10, diamonds 4]; market purchases $0; remaining {"wood":135,"stone":222,"iron":258,"gold":33,"diamonds":41}
- Equipment: made 1 (iron 0, diamond 0, enchanted 0, G-Set 1, God 0), distributed 1, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 77
- Pieces made: gset chestplate (Phantom)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.10, roster stages [iron 15, enchanted 1], infrastructure level 3
### RogueGalaxy
- Overview: balance $8,121 → $8,121, net worth $113,214, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 191, stone 514, iron 75, gold 36, diamonds 34]; consumed [wood 37, stone 537, iron 80, gold 30, diamonds 10]; market purchases $0; remaining {"wood":310,"stone":313,"iron":275,"gold":32,"diamonds":46}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 52
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 1, revenue $0, spend $0
- Progression: avg gear tier 0.82, roster stages [iron 11, starter 7, diamond 1], infrastructure level 3
### TitanForge
- Overview: balance $6,873 → $6,873, net worth $106,463, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 190, stone 455, iron 67, gold 41, diamonds 35]; consumed [wood 33, stone 533, iron 80, gold 30, diamonds 10]; market purchases $0; remaining {"wood":296,"stone":213,"iron":256,"gold":46,"diamonds":44}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 55
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 2, revenue $0, spend $0
- Progression: avg gear tier 0.86, roster stages [enchanted 1, starter 7, iron 10], infrastructure level 3

## Day 5
### Homerton (MAIN, ally of Hoxton)
- Overview: balance $7,136 → $2,762, net worth $254,314, members 24 (recruited 0, casualties 6), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 559, stone 502, iron 93, gold 55, diamonds 62]; consumed [wood 60, stone 60, iron 8, gold 8, diamonds 13]; market purchases $6,000; remaining {"wood":1175,"stone":1270,"iron":459,"gold":139,"diamonds":110}
- Equipment: made 1 (iron 0, diamond 0, enchanted 0, G-Set 1, God 0), distributed 1, stored 0, lost 11, complete G-Sets 1, God Sets 0, equipped pieces 12
- Pieces made: gset chestplate (Phantom)
- Combat: 2 kills, 6 deaths, KD 0.33, potions used 0, kills vs LondonFields x2
- Auction House: listed 10, sold 8, expired/returned 2, revenue $6,778, spend $3,502; items: diamond_sword $843, diamond_sword $842, diamond_sword $1282, diamond_sword $1253, diamond_sword $1253, diamond_sword $1253, diamond_sword $1253, diamond_sword $1253, diamond_sword $1253, diamond_sword $1253
- Progression: avg gear tier 0.55, roster stages [starter 22, iron 1, gset 1], infrastructure level 4
### HollyST (MAIN, ally of Hoxton)
- Overview: balance $4,832 → $6,621, net worth $331,121, members 24 (recruited 0, casualties 7), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 535, stone 482, iron 90, gold 36, diamonds 34]; consumed [wood 46, stone 46, iron 6, gold 0, diamonds 6]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 8
- Combat: 1 kills, 7 deaths, KD 0.14, potions used 0, kills vs Amhurst x1
- Auction House: listed 9, sold 8, expired/returned 1, revenue $6,505, spend $4,217; items: diamond_sword $798, diamond_sword $1304, diamond_sword $1193, diamond_sword $1191, diamond_sword $1191, diamond_sword $1191, diamond_sword $1191, diamond_sword $1191, diamond_sword $1191
- Progression: avg gear tier 0.53, roster stages [starter 23, gset 1], infrastructure level 4
### Pembury (MAIN, ally of Hoxton)
- Overview: balance $34,672 → $30,181, net worth $65,835, members 18 (recruited 0, casualties 3), wars 0W/1L, territory 1, objective gear_up
- Resources: gathered [wood 154, stone 113, iron 213, gold 0, diamonds 3]; consumed [wood 123, stone 92, iron 190, gold 0, diamonds 0]; market purchases $0; remaining {"wood":61,"stone":95,"iron":46,"gold":0,"diamonds":3}
- Equipment: made 32 (iron 32, diamond 0, enchanted 0, G-Set 0, God 0), distributed 32, stored 0, lost 15, complete G-Sets 0, God Sets 0, equipped pieces 85
- Pieces made: iron boots, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron weapon, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate, iron leggings, iron boots, iron weapon, iron helmet, iron chestplate … (32 total)
- Combat: 1 kills, 3 deaths, KD 0.33, potions used 0, kills vs RR x1
- Auction House: listed 2, sold 0, expired/returned 0, revenue $0, spend $1,668; items: diamond_sword $1153, diamond_sword $1094
- Progression: avg gear tier 0.97, roster stages [iron 17, starter 1], infrastructure level 1
### LondonFields (MAIN, enemy of Hoxton)
- Overview: balance $12,812 → $15,840, net worth $340,669, members 26 (recruited 0, casualties 2), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 45, stone 42, iron 11, gold 4, diamonds 9]; consumed [wood 11, stone 11, iron 6, gold 0, diamonds 6]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 20
- Combat: 6 kills, 2 deaths, KD 3.00, potions used 5, kills vs Homerton x6
- Auction House: listed 8, sold 8, expired/returned 0, revenue $7,352, spend $4,288; items: diamond_sword $1338, diamond_sword $1338, diamond_sword $1338, diamond_sword $1338, diamond_sword $1338, diamond_sword $1338, diamond_sword $1338, diamond_sword $1338
- Progression: avg gear tier 0.58, roster stages [gset 1, starter 22, iron 3], infrastructure level 4
### Amhurst (MAIN, enemy of Hoxton)
- Overview: balance $4,513 → $8,132, net worth $246,768, members 22 (recruited 0, casualties 1), wars 1W/0L, territory 5, objective gear_up
- Resources: gathered [wood 528, stone 475, iron 88, gold 52, diamonds 58]; consumed [wood 55, stone 55, iron 8, gold 0, diamonds 8]; market purchases $0; remaining {"wood":1124,"stone":1223,"iron":450,"gold":108,"diamonds":100}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 5, complete G-Sets 0, God Sets 0, equipped pieces 53
- Combat: 9 kills, 7 deaths, KD 1.29, potions used 8, kills vs HollyST x7
- Auction House: listed 9, sold 8, expired/returned 1, revenue $6,967, spend $3,466; items: diamond_sword $854, diamond_sword $1281, diamond_sword $1281, diamond_sword $1281, diamond_sword $1281, diamond_sword $1281, diamond_sword $1281, diamond_sword $1281, diamond_sword $1281
- Progression: avg gear tier 0.81, roster stages [iron 10, starter 11, gset 1], infrastructure level 4
### BethnalGreen (MAIN, enemy of Hoxton)
- Overview: balance $25,655 → $8,756, net worth $219,532, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 147, stone 636, iron 110, gold 73, diamonds 83]; consumed [wood 45, stone 545, iron 92, gold 43, diamonds 31]; market purchases $12,000; remaining {"wood":988,"stone":1103,"iron":427,"gold":121,"diamonds":55}
- Equipment: made 3 (iron 0, diamond 0, enchanted 0, G-Set 3, God 0), distributed 3, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 47
- Pieces made: gset chestplate (Phantom), gset boots (Phantom), gset leggings (Phantom)
- Combat: 4 kills, 6 deaths, KD 0.67, potions used 0
- Auction House: listed 8, sold 0, expired/returned 0, revenue $0, spend $2,620; items: diamond_sword $1228, diamond_sword $1228, diamond_sword $1228, diamond_sword $1228, diamond_sword $1228, diamond_sword $1228, diamond_sword $1228, diamond_sword $1228
- Progression: avg gear tier 0.97, roster stages [iron 6, starter 12, gset 1, diamond 5], infrastructure level 4
### RR (MAIN, enemy of Hoxton)
- Overview: balance $5,713 → $4,003, net worth $286,322, members 23 (recruited 0, casualties 1), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 676, stone 611, iron 106, gold 44, diamonds 56]; consumed [wood 68, stone 68, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1760,"stone":1786,"iron":559,"gold":182,"diamonds":153}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 4, complete G-Sets 1, God Sets 0, equipped pieces 38
- Combat: 3 kills, 1 deaths, KD 3.00, potions used 4, kills vs Pembury x3
- Auction House: listed 4, sold 0, expired/returned 0, revenue $0, spend $3,481; items: diamond_sword $1142, diamond_sword $1142, diamond_sword $1142, diamond_sword $1142
- Progression: avg gear tier 0.71, roster stages [gset 1, starter 15, iron 7], infrastructure level 4
### Kingsmead (MAIN, enemy of Hoxton)
- Overview: balance $6,571 → $10,038, net worth $376,416, members 28 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 7, stone 7, iron 8, gold 0, diamonds 8]; consumed [wood 7, stone 7, iron 8, gold 0, diamonds 8]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 34
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 8, expired/returned 0, revenue $7,057, spend $3,421; items: diamond_sword $1298, diamond_sword $1298, diamond_sword $1298, diamond_sword $1298, diamond_sword $1298, diamond_sword $1298, diamond_sword $1298, diamond_sword $1298
- Progression: avg gear tier 0.72, roster stages [starter 21, diamond 1, iron 4, gset 1, enchanted 1], infrastructure level 4
### VoidLegion
- Overview: balance $49,932 → $6,055, net worth $228,122, members 30 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 514, stone 633, iron 109, gold 58, diamonds 71]; consumed [wood 53, stone 553, iron 93, gold 75, diamonds 58]; market purchases $32,000; remaining {"wood":1951,"stone":1628,"iron":527,"gold":146,"diamonds":13}
- Equipment: made 13 (iron 0, diamond 5, enchanted 4, G-Set 3, God 1), distributed 13, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 50
- Pieces made: diamond leggings, diamond helmet, enchanted helmet, diamond leggings, gset helmet (Engineer), enchanted leggings, gset leggings (Engineer), diamond boots, god helmet (Engineer), enchanted boots, gset boots (Engineer), diamond chestplate, enchanted chestplate
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 6, sold 0, expired/returned 0, revenue $0, spend $3,391; items: diamond_sword $1249, diamond_sword $1249, diamond_sword $1249, diamond_sword $1249, diamond_sword $1249, diamond_sword $1249
- Progression: avg gear tier 0.90, roster stages [diamond 6, starter 17, iron 6, gset 1], infrastructure level 3
### SolarOrder
- Overview: balance $8,619 → $12,370, net worth $381,209, members 28 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 4, stone 4, iron 4, gold 0, diamonds 4]; consumed [wood 4, stone 4, iron 6, gold 0, diamonds 6]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":598,"gold":200,"diamonds":198}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 44
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 9, sold 8, expired/returned 3, revenue $7,278, spend $3,362; items: diamond_sword $889, diamond_sword $888, diamond_sword $888, diamond_sword $1281, diamond_sword $1330, diamond_sword $1330, diamond_sword $1330, diamond_sword $1330, diamond_sword $1330
- Progression: avg gear tier 0.71, roster stages [starter 19, iron 7, diamond 1, gset 1], infrastructure level 4
### NebulaKings
- Overview: balance $12,477 → $8,839, net worth $347,522, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 335, stone 300, iron 52, gold 24, diamonds 18]; consumed [wood 30, stone 30, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 30
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 1, sold 0, expired/returned 0, revenue $0, spend $3,466; items: diamond_sword $1172
- Progression: avg gear tier 0.66, roster stages [iron 4, starter 20, diamond 1, gset 1], infrastructure level 4
### Eclipse
- Overview: balance $9,183 → $11,399, net worth $266,210, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 519, stone 463, iron 81, gold 43, diamonds 32]; consumed [wood 46, stone 46, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":925,"stone":1044,"iron":416,"gold":119,"diamonds":137}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 28
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 2, sold 7, expired/returned 3, revenue $5,794, spend $3,410; items: diamond_sword $805, diamond_sword $804
- Progression: avg gear tier 0.65, roster stages [gset 1, starter 18, iron 5], infrastructure level 4
### Starfall
- Overview: balance $12,495 → $8,548, net worth $146,103, members 22 (recruited 0, casualties 5), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 344, stone 305, iron 55, gold 24, diamonds 30]; consumed [wood 38, stone 38, iron 3, gold 5, diamonds 8]; market purchases $0; remaining {"wood":539,"stone":701,"iron":350,"gold":21,"diamonds":27}
- Equipment: made 3 (iron 0, diamond 1, enchanted 2, G-Set 0, God 0), distributed 3, stored 0, lost 25, complete G-Sets 0, God Sets 0, equipped pieces 32
- Pieces made: enchanted chestplate, diamond chestplate, enchanted chestplate
- Combat: 3 kills, 5 deaths, KD 0.60, potions used 0, kills vs RiftWalkers x3
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $2,498
- Progression: avg gear tier 0.74, roster stages [enchanted 2, starter 15, iron 5], infrastructure level 3
### IronComets
- Overview: balance $10,246 → $6,651, net worth $224,984, members 20 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 198, stone 449, iron 79, gold 52, diamonds 42]; consumed [wood 39, stone 39, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":460,"stone":640,"iron":337,"gold":84,"diamonds":108}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 56
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $3,426
- Progression: avg gear tier 0.88, roster stages [gset 1, starter 8, iron 11], infrastructure level 4
### NightRaid
- Overview: balance $25,720 → $2,497, net worth $147,862, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 131, stone 311, iron 53, gold 35, diamonds 49]; consumed [wood 33, stone 283, iron 47, gold 29, diamonds 34]; market purchases $18,000; remaining {"wood":194,"stone":194,"iron":252,"gold":6,"diamonds":19}
- Equipment: made 7 (iron 0, diamond 3, enchanted 1, G-Set 3, God 0), distributed 7, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 90
- Pieces made: enchanted leggings, diamond chestplate, gset leggings (Engineer), diamond leggings, gset boots (Engineer), diamond boots, gset helmet (Phantom)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $1,647
- Progression: avg gear tier 1.27, roster stages [diamond 1, iron 15, gset 1, enchanted 1], infrastructure level 2
### AstralWolves
- Overview: balance $14,507 → $3,687, net worth $132,134, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 30, stone 324, iron 56, gold 39, diamonds 42]; consumed [wood 26, stone 276, iron 47, gold 30, diamonds 25]; market purchases $6,000; remaining {"wood":105,"stone":208,"iron":255,"gold":11,"diamonds":19}
- Equipment: made 8 (iron 0, diamond 3, enchanted 3, G-Set 2, God 0), distributed 8, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 69
- Pieces made: gset boots (Engineer), gset helmet (Phantom), diamond boots, enchanted helmet, diamond leggings, diamond chestplate, enchanted chestplate, enchanted leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $1,668
- Progression: avg gear tier 1.23, roster stages [enchanted 3, iron 11, starter 2], infrastructure level 3
### NovaGuard
- Overview: balance $3,902 → $6,510, net worth $293,644, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 645, stone 580, iron 103, gold 50, diamonds 62]; consumed [wood 63, stone 63, iron 2, gold 0, diamonds 2]; market purchases $0; remaining {"wood":1454,"stone":1516,"iron":507,"gold":159,"diamonds":164}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 61
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 8, expired/returned 8, revenue $6,360, spend $3,575; items: diamond_sword $799, diamond_sword $798, diamond_sword $795, diamond_sword $795, diamond_sword $794, diamond_sword $794, diamond_sword $793, diamond_sword $792
- Progression: avg gear tier 0.86, roster stages [iron 12, starter 9, gset 1], infrastructure level 4
### DarkMatter
- Overview: balance $6,133 → $2,418, net worth $253,684, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 546, stone 487, iron 88, gold 58, diamonds 55]; consumed [wood 62, stone 62, iron 5, gold 12, diamonds 15]; market purchases $6,000; remaining {"wood":1315,"stone":1390,"iron":483,"gold":141,"diamonds":116}
- Equipment: made 3 (iron 0, diamond 1, enchanted 1, G-Set 1, God 0), distributed 3, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 67
- Pieces made: diamond chestplate, enchanted chestplate, gset leggings (Engineer)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 1, sold 8, expired/returned 0, revenue $6,867, spend $2,527; items: diamond_sword $848
- Progression: avg gear tier 0.88, roster stages [enchanted 1, iron 13, starter 7], infrastructure level 4
### SkyReapers
- Overview: balance $4,643 → $1,514, net worth $135,695, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 216, stone 447, iron 60, gold 38, diamonds 46]; consumed [wood 38, stone 538, iron 82, gold 40, diamonds 17]; market purchases $0; remaining {"wood":320,"stone":118,"iron":233,"gold":3,"diamonds":33}
- Equipment: made 3 (iron 0, diamond 1, enchanted 2, G-Set 0, God 0), distributed 3, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 73
- Pieces made: enchanted chestplate, diamond leggings, enchanted leggings
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $1,705
- Progression: avg gear tier 1.05, roster stages [iron 12, starter 5, enchanted 1, gset 1], infrastructure level 3
### Obsidian
- Overview: balance $2,892 → $6,141, net worth $209,923, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 573, stone 511, iron 91, gold 48, diamonds 43]; consumed [wood 53, stone 53, iron 2, gold 0, diamonds 2]; market purchases $0; remaining {"wood":1222,"stone":1312,"iron":467,"gold":140,"diamonds":78}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 64
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 5, sold 8, expired/returned 5, revenue $6,885, spend $3,465; items: diamond_sword $855, diamond_sword $852, diamond_sword $850, diamond_sword $846, diamond_sword $846
- Progression: avg gear tier 0.92, roster stages [diamond 1, iron 11, starter 8, gset 1], infrastructure level 4
### RiftWalkers
- Overview: balance $9,247 → $4,802, net worth $189,893, members 23 (recruited 0, casualties 3), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 583, stone 524, iron 99, gold 54, diamonds 50]; consumed [wood 58, stone 58, iron 6, gold 13, diamonds 16]; market purchases $6,000; remaining {"wood":1424,"stone":1488,"iron":502,"gold":132,"diamonds":53}
- Equipment: made 3 (iron 0, diamond 1, enchanted 1, G-Set 1, God 0), distributed 3, stored 0, lost 15, complete G-Sets 0, God Sets 0, equipped pieces 50
- Pieces made: diamond leggings, enchanted leggings, gset chestplate (Phantom)
- Combat: 5 kills, 3 deaths, KD 1.67, potions used 9, kills vs Starfall x5
- Auction House: listed 3, sold 8, expired/returned 0, revenue $6,659, spend $3,488; items: diamond_sword $829, diamond_sword $828, diamond_sword $827
- Progression: avg gear tier 0.82, roster stages [iron 11, starter 11, gset 1], infrastructure level 4
### CosmicForge
- Overview: balance $17,005 → $4,000, net worth $96,348, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 137, stone 277, iron 71, gold 25, diamonds 22]; consumed [wood 31, stone 31, iron 6, gold 24, diamonds 23]; market purchases $6,000; remaining {"wood":200,"stone":396,"iron":292,"gold":3,"diamonds":1}
- Equipment: made 9 (iron 0, diamond 3, enchanted 4, G-Set 2, God 0), distributed 9, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 80
- Pieces made: gset helmet (Engineer), enchanted leggings, diamond boots, enchanted boots, diamond leggings, enchanted leggings, gset boots (Engineer), diamond helmet, enchanted helmet
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $3,374
- Progression: avg gear tier 1.15, roster stages [enchanted 1, iron 14, diamond 1], infrastructure level 2
### Frostborn
- Overview: balance $6,344 → $5,088, net worth $263,865, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 684, stone 617, iron 110, gold 48, diamonds 37]; consumed [wood 48, stone 48, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1630,"stone":1673,"iron":538,"gold":173,"diamonds":179}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 25
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 3, sold 3, expired/returned 4, revenue $2,489, spend $3,568; items: diamond_sword $831, diamond_sword $830, diamond_sword $828
- Progression: avg gear tier 0.58, roster stages [enchanted 1, starter 18, iron 3], infrastructure level 4
### CrimsonOrbit
- Overview: balance $5,519 → $2,014, net worth $288,255, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 669, stone 603, iron 107, gold 51, diamonds 70]; consumed [wood 62, stone 62, iron 3, gold 6, diamonds 12]; market purchases $6,000; remaining {"wood":1812,"stone":1835,"iron":569,"gold":187,"diamonds":189}
- Equipment: made 2 (iron 0, diamond 1, enchanted 0, G-Set 1, God 0), distributed 2, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 19
- Pieces made: diamond chestplate, gset boots (Engineer)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 6, expired/returned 2, revenue $5,521, spend $1,806
- Progression: avg gear tier 0.56, roster stages [enchanted 1, starter 18, iron 2], infrastructure level 4
### PhantomCore
- Overview: balance $3,111 → $2,143, net worth $193,129, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 611, stone 551, iron 96, gold 54, diamonds 37]; consumed [wood 48, stone 48, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1750,"stone":1780,"iron":557,"gold":179,"diamonds":71}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 50
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $922
- Progression: avg gear tier 0.72, roster stages [iron 10, starter 12, diamond 1], infrastructure level 4
### Celestial
- Overview: balance $2,204 → $2,204, net worth $153,824, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 208, stone 317, iron 54, gold 29, diamonds 50]; consumed [wood 29, stone 529, iron 80, gold 30, diamonds 10]; market purchases $0; remaining {"wood":314,"stone":10,"iron":232,"gold":32,"diamonds":81}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 77
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.10, roster stages [iron 15, enchanted 1], infrastructure level 3
### RogueGalaxy
- Overview: balance $8,121 → $4,452, net worth $152,125, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 269, stone 427, iron 75, gold 46, diamonds 37]; consumed [wood 40, stone 40, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":539,"stone":700,"iron":350,"gold":78,"diamonds":83}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 52
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $3,496
- Progression: avg gear tier 0.82, roster stages [iron 11, starter 7, diamond 1], infrastructure level 4
### TitanForge
- Overview: balance $6,873 → $3,237, net worth $149,187, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 161, stone 427, iron 75, gold 37, diamonds 44]; consumed [wood 33, stone 33, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":424,"stone":607,"iron":331,"gold":83,"diamonds":88}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 55
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $3,464
- Progression: avg gear tier 0.86, roster stages [enchanted 1, starter 7, iron 10], infrastructure level 4

## Day 6
### Homerton (MAIN, ally of Hoxton)
- Overview: balance $2,762 → $11,954, net worth $316,811, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 581, stone 520, iron 95, gold 38, diamonds 57]; consumed [wood 58, stone 58, iron 8, gold 0, diamonds 8]; market purchases $0; remaining {"wood":1698,"stone":1732,"iron":546,"gold":177,"diamonds":159}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 12
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 9, sold 12, expired/returned 0, revenue $17,585, spend $7,997; items: diamond_sword $1740, diamond_sword $1893, diamond_sword $1960, diamond_sword $1939, diamond_sword $1939, diamond_sword $1939, diamond_sword $1939, diamond_sword $1939, diamond_sword $2220
- Progression: avg gear tier 0.55, roster stages [starter 22, iron 1, gset 1], infrastructure level 4
### HollyST (MAIN, ally of Hoxton)
- Overview: balance $6,621 → $12,925, net worth $337,425, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 4, stone 4, iron 6, gold 0, diamonds 6]; consumed [wood 4, stone 4, iron 6, gold 0, diamonds 6]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 8
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 11, expired/returned 0, revenue $15,144, spend $8,422; items: diamond_sword $1844, diamond_sword $1815, diamond_sword $1842, diamond_sword $1842, diamond_sword $1842, diamond_sword $1842, diamond_sword $1842, diamond_sword $1842
- Progression: avg gear tier 0.53, roster stages [starter 23, gset 1], infrastructure level 4
### Pembury (MAIN, ally of Hoxton)
- Overview: balance $30,181 → $31,840, net worth $81,317, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 1, objective gear_up
- Resources: gathered [wood 144, stone 177, iron 145, gold 19, diamonds 22]; consumed [wood 114, stone 154, iron 18, gold 17, diamonds 25]; market purchases $0; remaining {"wood":91,"stone":118,"iron":173,"gold":2,"diamonds":0}
- Equipment: made 6 (iron 0, diamond 3, enchanted 3, G-Set 0, God 0), distributed 6, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 85
- Pieces made: diamond helmet, enchanted helmet, diamond leggings, enchanted leggings, diamond boots, enchanted boots
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 4, sold 6, expired/returned 0, revenue $9,019, spend $4,735; items: diamond_sword $1693, diamond_sword $1693, diamond_sword $1693, diamond_sword $1693
- Progression: avg gear tier 1.01, roster stages [iron 16, starter 1, diamond 1], infrastructure level 2
### LondonFields (MAIN, enemy of Hoxton)
- Overview: balance $15,840 → $1,611, net worth $356,440, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 7, stone 7, iron 6, gold 8, diamonds 10]; consumed [wood 7, stone 7, iron 6, gold 8, diamonds 10]; market purchases $14,000; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 1 (iron 0, diamond 0, enchanted 0, G-Set 0, God 1), distributed 1, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 20
- Pieces made: god helmet (Engineer)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 8, expired/returned 0, revenue $10,704, spend $8,034; items: diamond_sword $2070, diamond_sword $2070, diamond_sword $2070, diamond_sword $2070, diamond_sword $2070, diamond_sword $2070, diamond_sword $2070, diamond_sword $2070
- Progression: avg gear tier 0.58, roster stages [gset 1, starter 22, iron 3], infrastructure level 4
### Amhurst (MAIN, enemy of Hoxton)
- Overview: balance $8,132 → $3,948, net worth $307,599, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 5, objective gear_up
- Resources: gathered [wood 540, stone 483, iron 91, gold 52, diamonds 57]; consumed [wood 56, stone 56, iron 8, gold 8, diamonds 13]; market purchases $6,000; remaining {"wood":1608,"stone":1650,"iron":533,"gold":152,"diamonds":144}
- Equipment: made 1 (iron 0, diamond 0, enchanted 0, G-Set 1, God 0), distributed 1, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 53
- Pieces made: gset chestplate (Phantom)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 8, expired/returned 0, revenue $10,248, spend $6,795; items: diamond_sword $1982, diamond_sword $1982, diamond_sword $1982, diamond_sword $1982, diamond_sword $1982, diamond_sword $1982, diamond_sword $1982, diamond_sword $1982
- Progression: avg gear tier 0.81, roster stages [iron 10, starter 11, gset 1], infrastructure level 4
### BethnalGreen (MAIN, enemy of Hoxton)
- Overview: balance $8,756 → $10,114, net worth $291,605, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 467, stone 416, iron 79, gold 36, diamonds 79]; consumed [wood 42, stone 42, iron 6, gold 0, diamonds 6]; market purchases $0; remaining {"wood":1413,"stone":1477,"iron":500,"gold":157,"diamonds":128}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 47
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 8, expired/returned 0, revenue $9,824, spend $8,067; items: diamond_sword $1899, diamond_sword $1899, diamond_sword $1899, diamond_sword $1899, diamond_sword $1899, diamond_sword $1899, diamond_sword $1899, diamond_sword $1899
- Progression: avg gear tier 0.97, roster stages [iron 6, starter 12, gset 1, diamond 5], infrastructure level 4
### RR (MAIN, enemy of Hoxton)
- Overview: balance $4,003 → $1,985, net worth $328,514, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 293, stone 267, iron 41, gold 18, diamonds 47]; consumed [wood 53, stone 53, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 38
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 5, sold 4, expired/returned 0, revenue $4,568, spend $6,275; items: diamond_sword $1767, diamond_sword $1767, diamond_sword $1767, diamond_sword $1767, diamond_sword $1767
- Progression: avg gear tier 0.71, roster stages [gset 1, starter 15, iron 7], infrastructure level 4
### Kingsmead (MAIN, enemy of Hoxton)
- Overview: balance $10,038 → $9,010, net worth $375,388, members 28 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 4, stone 4, iron 4, gold 0, diamonds 4]; consumed [wood 4, stone 4, iron 4, gold 0, diamonds 4]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 34
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 8, expired/returned 0, revenue $10,384, spend $10,872; items: diamond_sword $2008, diamond_sword $2008, diamond_sword $2008, diamond_sword $2008, diamond_sword $2008, diamond_sword $2008, diamond_sword $2008, diamond_sword $2008
- Progression: avg gear tier 0.72, roster stages [starter 21, diamond 1, iron 4, gset 1, enchanted 1], infrastructure level 4
### VoidLegion
- Overview: balance $6,055 → $3,270, net worth $295,902, members 30 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 104, stone 427, iron 87, gold 60, diamonds 72]; consumed [wood 55, stone 55, iron 14, gold 8, diamonds 19]; market purchases $6,000; remaining {"wood":2000,"stone":2000,"iron":600,"gold":198,"diamonds":66}
- Equipment: made 1 (iron 0, diamond 0, enchanted 0, G-Set 1, God 0), distributed 1, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 50
- Pieces made: gset chestplate (Engineer)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 10, sold 8, expired/returned 0, revenue $9,992, spend $5,219; items: diamond_sword $1249, diamond_sword $1249, diamond_sword $1932, diamond_sword $1932, diamond_sword $1932, diamond_sword $1932, diamond_sword $1932, diamond_sword $1932, diamond_sword $1932, diamond_sword $1932
- Progression: avg gear tier 0.90, roster stages [diamond 6, starter 17, iron 6, gset 1], infrastructure level 4
### SolarOrder
- Overview: balance $12,370 → $12,660, net worth $383,179, members 28 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 5, stone 5, iron 10, gold 0, diamonds 10]; consumed [wood 5, stone 5, iron 8, gold 0, diamonds 8]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 44
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 10, sold 8, expired/returned 0, revenue $10,591, spend $9,813; items: diamond_sword $1330, diamond_sword $1330, diamond_sword $2058, diamond_sword $2058, diamond_sword $2058, diamond_sword $2058, diamond_sword $2058, diamond_sword $2058, diamond_sword $2058, diamond_sword $2058
- Progression: avg gear tier 0.71, roster stages [starter 19, iron 7, diamond 1, gset 1], infrastructure level 4
### NebulaKings
- Overview: balance $8,839 → $3,199, net worth $341,882, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 0, stone 0, iron 0, gold 0, diamonds 0]; consumed [wood 0, stone 0, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 30
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 4, expired/returned 0, revenue $4,688, spend $9,839; items: diamond_sword $1172, diamond_sword $1172, diamond_sword $1172, diamond_sword $1812, diamond_sword $1812, diamond_sword $1812, diamond_sword $1812, diamond_sword $1812
- Progression: avg gear tier 0.66, roster stages [iron 4, starter 20, diamond 1, gset 1], infrastructure level 4
### Eclipse
- Overview: balance $11,399 → $6,714, net worth $297,415, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 523, stone 469, iron 82, gold 38, diamonds 28]; consumed [wood 45, stone 45, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1403,"stone":1468,"iron":498,"gold":157,"diamonds":165}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 28
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 2, expired/returned 0, revenue $2,596, spend $6,937; items: diamond_sword $1207, diamond_sword $1389, diamond_sword $1868, diamond_sword $1868, diamond_sword $1868, diamond_sword $1868, diamond_sword $1868, diamond_sword $2139
- Progression: avg gear tier 0.65, roster stages [gset 1, starter 18, iron 5], infrastructure level 4
### Starfall
- Overview: balance $8,548 → $3,967, net worth $166,292, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 248, stone 436, iron 60, gold 28, diamonds 29]; consumed [wood 39, stone 539, iron 80, gold 38, diamonds 15]; market purchases $6,000; remaining {"wood":748,"stone":598,"iron":330,"gold":11,"diamonds":41}
- Equipment: made 1 (iron 0, diamond 0, enchanted 0, G-Set 1, God 0), distributed 1, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 32
- Pieces made: gset chestplate (Engineer)
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 2, sold 2, expired/returned 0, revenue $2,719, spend $0; items: diamond_sword $1068, diamond_sword $1651
- Progression: avg gear tier 0.77, roster stages [enchanted 1, starter 15, iron 5, gset 1], infrastructure level 3
### IronComets
- Overview: balance $6,651 → $3,910, net worth $255,308, members 20 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 440, stone 391, iron 69, gold 33, diamonds 27]; consumed [wood 40, stone 40, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":860,"stone":991,"iron":406,"gold":117,"diamonds":135}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 56
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $2,611
- Progression: avg gear tier 0.88, roster stages [gset 1, starter 8, iron 11], infrastructure level 4
### NightRaid
- Overview: balance $2,497 → $2,497, net worth $191,542, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 93, stone 283, iron 49, gold 33, diamonds 44]; consumed [wood 31, stone 31, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":256,"stone":446,"iron":301,"gold":39,"diamonds":63}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 90
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.27, roster stages [diamond 1, iron 15, gset 1, enchanted 1], infrastructure level 3
### AstralWolves
- Overview: balance $3,687 → $2,488, net worth $186,975, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 150, stone 244, iron 42, gold 47, diamonds 57]; consumed [wood 26, stone 26, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":229,"stone":426,"iron":297,"gold":58,"diamonds":76}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 69
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $1,142
- Progression: avg gear tier 1.23, roster stages [enchanted 3, iron 11, starter 2], infrastructure level 3
### NovaGuard
- Overview: balance $6,510 → $2,696, net worth $333,650, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 600, stone 538, iron 93, gold 41, diamonds 36]; consumed [wood 54, stone 54, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 61
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $3,634
- Progression: avg gear tier 0.86, roster stages [iron 12, starter 9, gset 1], infrastructure level 4
### DarkMatter
- Overview: balance $2,418 → $2,418, net worth $312,774, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 574, stone 520, iron 87, gold 45, diamonds 55]; consumed [wood 61, stone 61, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1828,"stone":1849,"iron":570,"gold":186,"diamonds":171}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 67
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.88, roster stages [enchanted 1, iron 13, starter 7], infrastructure level 4
### SkyReapers
- Overview: balance $1,514 → $1,514, net worth $183,050, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 75, stone 464, iron 86, gold 48, diamonds 43]; consumed [wood 38, stone 38, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":357,"stone":544,"iron":319,"gold":51,"diamonds":76}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 73
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.05, roster stages [iron 12, starter 5, enchanted 1, gset 1], infrastructure level 4
### Obsidian
- Overview: balance $6,141 → $2,140, net worth $254,797, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 603, stone 538, iron 95, gold 42, diamonds 42]; consumed [wood 53, stone 53, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1772,"stone":1797,"iron":562,"gold":182,"diamonds":120}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 64
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $3,812
- Progression: avg gear tier 0.92, roster stages [diamond 1, iron 11, starter 8, gset 1], infrastructure level 4
### RiftWalkers
- Overview: balance $4,802 → $2,112, net worth $243,198, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 599, stone 540, iron 92, gold 48, diamonds 50]; consumed [wood 58, stone 58, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1965,"stone":1970,"iron":594,"gold":180,"diamonds":103}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 50
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $2,562
- Progression: avg gear tier 0.82, roster stages [iron 11, starter 11, gset 1], infrastructure level 4
### CosmicForge
- Overview: balance $4,000 → $1,512, net worth $115,175, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 135, stone 320, iron 46, gold 23, diamonds 23]; consumed [wood 30, stone 280, iron 40, gold 10, diamonds 0]; market purchases $0; remaining {"wood":305,"stone":436,"iron":298,"gold":16,"diamonds":24}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 80
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $2,370
- Progression: avg gear tier 1.15, roster stages [enchanted 1, iron 14, diamond 1], infrastructure level 3
### Frostborn
- Overview: balance $5,088 → $2,315, net worth $287,907, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 398, stone 355, iron 62, gold 27, diamonds 21]; consumed [wood 28, stone 28, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 25
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $2,642
- Progression: avg gear tier 0.58, roster stages [enchanted 1, starter 18, iron 3], infrastructure level 4
### CrimsonOrbit
- Overview: balance $2,014 → $2,014, net worth $302,010, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 206, stone 183, iron 31, gold 13, diamonds 11]; consumed [wood 18, stone 18, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 19
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.56, roster stages [enchanted 1, starter 18, iron 2], infrastructure level 4
### PhantomCore
- Overview: balance $2,143 → $2,143, net worth $227,549, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 298, stone 268, iron 43, gold 21, diamonds 34]; consumed [wood 48, stone 48, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":105}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 50
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.72, roster stages [iron 10, starter 12, diamond 1], infrastructure level 4
### Celestial
- Overview: balance $2,204 → $2,204, net worth $182,549, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 60, stone 503, iron 76, gold 37, diamonds 22]; consumed [wood 28, stone 28, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":346,"stone":485,"iron":308,"gold":69,"diamonds":103}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 77
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.10, roster stages [iron 15, enchanted 1], infrastructure level 4
### RogueGalaxy
- Overview: balance $4,452 → $1,798, net worth $187,131, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 378, stone 344, iron 59, gold 27, diamonds 35]; consumed [wood 36, stone 36, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":881,"stone":1008,"iron":409,"gold":105,"diamonds":118}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 52
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $2,529
- Progression: avg gear tier 0.82, roster stages [iron 11, starter 7, diamond 1], infrastructure level 4
### TitanForge
- Overview: balance $3,237 → $1,922, net worth $191,577, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 391, stone 348, iron 60, gold 29, diamonds 42]; consumed [wood 34, stone 34, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":781,"stone":921,"iron":391,"gold":112,"diamonds":130}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 55
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $1,253
- Progression: avg gear tier 0.86, roster stages [enchanted 1, starter 7, iron 10], infrastructure level 4

## Day 7
### Homerton (MAIN, ally of Hoxton)
- Overview: balance $11,954 → $4,047, net worth $350,164, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 340, stone 306, iron 54, gold 23, diamonds 41]; consumed [wood 38, stone 38, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 12
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 15, sold 13, expired/returned 0, revenue $33,576, spend $39,516; items: diamond_sword $2816, diamond_sword $2986, diamond_sword $3009, diamond_sword $2837, diamond_sword $2988, diamond_sword $2988, diamond_sword $2988, diamond_sword $2988, diamond_sword $4147, diamond_sword $4614, diamond_sword $4493, diamond_sword $4542
- Progression: avg gear tier 0.55, roster stages [starter 22, iron 1, gset 1], infrastructure level 4
### HollyST (MAIN, ally of Hoxton)
- Overview: balance $12,925 → $5,803, net worth $313,623, members 24 (recruited 0, casualties 7), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 6, stone 6, iron 6, gold 8, diamonds 10]; consumed [wood 6, stone 6, iron 8, gold 8, diamonds 12]; market purchases $14,000; remaining {"wood":2000,"stone":2000,"iron":598,"gold":200,"diamonds":198}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 7
- Combat: 5 kills, 7 deaths, KD 0.71, potions used 17, kills vs Kingsmead x5
- Auction House: listed 15, sold 14, expired/returned 0, revenue $35,019, spend $24,427; items: diamond_sword $2578, diamond_sword $2910, diamond_sword $2775, diamond_sword $2869, diamond_sword $2839, diamond_sword $2839, diamond_sword $2839, diamond_sword $2839, diamond_sword $3321, diamond_sword $4222, diamond_sword $4375, diamond_sword $4325
- Progression: avg gear tier 0.53, roster stages [starter 23, gset 1], infrastructure level 4
### Pembury (MAIN, ally of Hoxton)
- Overview: balance $31,840 → $5,688, net worth $76,039, members 18 (recruited 0, casualties 3), wars 0W/1L, territory 1, objective gear_up
- Resources: gathered [wood 37, stone 353, iron 123, gold 25, diamonds 26]; consumed [wood 36, stone 286, iron 46, gold 22, diamonds 23]; market purchases $6,000; remaining {"wood":92,"stone":185,"iron":250,"gold":5,"diamonds":3}
- Equipment: made 5 (iron 0, diamond 4, enchanted 0, G-Set 1, God 0), distributed 5, stored 0, lost 15, complete G-Sets 0, God Sets 0, equipped pieces 74
- Pieces made: diamond helmet, diamond leggings, gset helmet (Engineer), diamond helmet, diamond boots
- Combat: 0 kills, 3 deaths, KD 0.00, potions used 0
- Auction House: listed 5, sold 5, expired/returned 0, revenue $13,045, spend $28,966; items: diamond_sword $2609, diamond_sword $2609, diamond_sword $2609, diamond_sword $2609, diamond_sword $2609
- Progression: avg gear tier 0.96, roster stages [starter 4, iron 13, enchanted 1], infrastructure level 2
### LondonFields (MAIN, enemy of Hoxton)
- Overview: balance $1,611 → $1,960, net worth $337,289, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 9, stone 9, iron 2, gold 10, diamonds 7]; consumed [wood 9, stone 9, iron 2, gold 10, diamonds 7]; market purchases $14,000; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 19
- Combat: 6 kills, 7 deaths, KD 0.86, potions used 0
- Auction House: listed 8, sold 16, expired/returned 0, revenue $42,088, spend $23,327; items: diamond_sword $3191, diamond_sword $3191, diamond_sword $3191, diamond_sword $3191, diamond_sword $3191, diamond_sword $3191, diamond_sword $3191, diamond_sword $3191
- Progression: avg gear tier 0.58, roster stages [gset 1, starter 22, iron 3], infrastructure level 4
### Amhurst (MAIN, enemy of Hoxton)
- Overview: balance $3,948 → $2,551, net worth $360,188, members 22 (recruited 0, casualties 2), wars 2W/0L, territory 5, objective gear_up
- Resources: gathered [wood 447, stone 405, iron 67, gold 48, diamonds 55]; consumed [wood 55, stone 55, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":199}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 10, complete G-Sets 1, God Sets 0, equipped pieces 43
- Combat: 9 kills, 2 deaths, KD 4.50, potions used 5, kills vs Pembury x3, CrimsonOrbit x6
- Auction House: listed 8, sold 16, expired/returned 0, revenue $40,296, spend $40,549; items: diamond_sword $3055, diamond_sword $3055, diamond_sword $3055, diamond_sword $3055, diamond_sword $3055, diamond_sword $3055, diamond_sword $3055, diamond_sword $3055
- Progression: avg gear tier 0.75, roster stages [iron 8, starter 13, gset 1], infrastructure level 4
### BethnalGreen (MAIN, enemy of Hoxton)
- Overview: balance $10,114 → $4,454, net worth $349,525, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 496, stone 450, iron 78, gold 33, diamonds 64]; consumed [wood 42, stone 42, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1867,"stone":1885,"iron":578,"gold":190,"diamonds":192}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 47
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 16, expired/returned 0, revenue $38,608, spend $42,168; items: diamond_sword $2927, diamond_sword $2927, diamond_sword $2927, diamond_sword $2927, diamond_sword $2927, diamond_sword $2927, diamond_sword $2927, diamond_sword $2927
- Progression: avg gear tier 0.97, roster stages [iron 6, starter 12, gset 1, diamond 5], infrastructure level 4
### RR (MAIN, enemy of Hoxton)
- Overview: balance $1,985 → $3,751, net worth $321,112, members 23 (recruited 0, casualties 4), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 0, stone 0, iron 0, gold 0, diamonds 0]; consumed [wood 0, stone 0, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 16, complete G-Sets 1, God Sets 0, equipped pieces 22
- Combat: 10 kills, 11 deaths, KD 0.91, potions used 0, kills vs Frostborn x7
- Auction House: listed 4, sold 9, expired/returned 0, revenue $19,731, spend $17,114; items: diamond_sword $2724, diamond_sword $2724, diamond_sword $2724, diamond_sword $2724
- Progression: avg gear tier 0.61, roster stages [gset 1, starter 19, iron 3], infrastructure level 4
### Kingsmead (MAIN, enemy of Hoxton)
- Overview: balance $9,010 → $4,696, net worth $367,715, members 28 (recruited 0, casualties 5), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 0, stone 0, iron 0, gold 0, diamonds 0]; consumed [wood 0, stone 0, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 9, complete G-Sets 1, God Sets 0, equipped pieces 25
- Combat: 9 kills, 12 deaths, KD 0.75, potions used 0, kills vs HollyST x7
- Auction House: listed 8, sold 16, expired/returned 0, revenue $40,824, spend $42,999; items: diamond_sword $3095, diamond_sword $3095, diamond_sword $3095, diamond_sword $3095, diamond_sword $3095, diamond_sword $3095, diamond_sword $3095, diamond_sword $3095
- Progression: avg gear tier 0.68, roster stages [starter 23, diamond 1, gset 1, iron 2, enchanted 1], infrastructure level 4
### VoidLegion
- Overview: balance $3,270 → $10,907, net worth $355,039, members 30 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 55, stone 55, iron 10, gold 2, diamonds 74]; consumed [wood 55, stone 55, iron 10, gold 0, diamonds 10]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":130}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 50
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 8, sold 16, expired/returned 0, revenue $39,272, spend $30,135; items: diamond_sword $2977, diamond_sword $2977, diamond_sword $2977, diamond_sword $2977, diamond_sword $2977, diamond_sword $2977, diamond_sword $2977, diamond_sword $2977
- Progression: avg gear tier 0.90, roster stages [diamond 6, starter 17, iron 6, gset 1], infrastructure level 4
### SolarOrder
- Overview: balance $12,660 → $12,285, net worth $382,804, members 28 (recruited 0, casualties 1), wars 1W/0L, territory 5, objective gear_up
- Resources: gathered [wood 0, stone 0, iron 0, gold 0, diamonds 0]; consumed [wood 0, stone 0, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 44
- Combat: 7 kills, 1 deaths, KD 7.00, potions used 6, kills vs PhantomCore x7
- Auction House: listed 8, sold 16, expired/returned 0, revenue $41,840, spend $40,336; items: diamond_sword $3172, diamond_sword $3172, diamond_sword $3172, diamond_sword $3172, diamond_sword $3172, diamond_sword $3172, diamond_sword $3172, diamond_sword $3172
- Progression: avg gear tier 0.71, roster stages [starter 19, iron 7, diamond 1, gset 1], infrastructure level 4
### NebulaKings
- Overview: balance $3,199 → $3,685, net worth $342,368, members 26 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 0, stone 0, iron 0, gold 0, diamonds 0]; consumed [wood 0, stone 0, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 30
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 4, sold 9, expired/returned 0, revenue $20,232, spend $18,809; items: diamond_sword $2793, diamond_sword $2793, diamond_sword $2793, diamond_sword $2793
- Progression: avg gear tier 0.66, roster stages [iron 4, starter 20, diamond 1, gset 1], infrastructure level 4
### Eclipse
- Overview: balance $6,714 → $10,999, net worth $336,665, members 24 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 511, stone 462, iron 82, gold 33, diamonds 30]; consumed [wood 45, stone 45, iron 2, gold 0, diamonds 2]; market purchases $0; remaining {"wood":1869,"stone":1885,"iron":578,"gold":190,"diamonds":193}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 28
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 5, sold 11, expired/returned 0, revenue $26,268, spend $20,941; items: diamond_sword $2879, diamond_sword $2879, diamond_sword $2879, diamond_sword $2879, diamond_sword $3273
- Progression: avg gear tier 0.65, roster stages [gset 1, starter 18, iron 5], infrastructure level 4
### Starfall
- Overview: balance $3,967 → $4,578, net worth $202,943, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 157, stone 431, iron 76, gold 27, diamonds 33]; consumed [wood 39, stone 39, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":866,"stone":990,"iron":406,"gold":38,"diamonds":74}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 32
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 1, sold 1, expired/returned 0, revenue $2,545, spend $1,842; items: diamond_sword $2545
- Progression: avg gear tier 0.77, roster stages [enchanted 1, starter 15, iron 5, gset 1], infrastructure level 4
### IronComets
- Overview: balance $3,910 → $1,917, net worth $284,005, members 20 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 462, stone 412, iron 72, gold 31, diamonds 24]; consumed [wood 41, stone 41, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1281,"stone":1362,"iron":478,"gold":148,"diamonds":159}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 56
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $1,899
- Progression: avg gear tier 0.88, roster stages [gset 1, starter 8, iron 11], infrastructure level 4
### NightRaid
- Overview: balance $2,497 → $2,347, net worth $194,656, members 18 (recruited 0, casualties 4), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 71, stone 458, iron 64, gold 42, diamonds 30]; consumed [wood 36, stone 536, iron 80, gold 30, diamonds 10]; market purchases $0; remaining {"wood":291,"stone":368,"iron":285,"gold":51,"diamonds":83}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 20, complete G-Sets 0, God Sets 0, equipped pieces 70
- Combat: 2 kills, 4 deaths, KD 0.50, potions used 0, kills vs DarkMatter x2
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.09, roster stages [starter 4, iron 12, gset 1, enchanted 1], infrastructure level 3
### AstralWolves
- Overview: balance $2,488 → $2,488, net worth $194,145, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 2, objective gear_up
- Resources: gathered [wood 97, stone 353, iron 47, gold 26, diamonds 22]; consumed [wood 26, stone 526, iron 80, gold 30, diamonds 10]; market purchases $0; remaining {"wood":300,"stone":253,"iron":264,"gold":54,"diamonds":88}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 69
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.23, roster stages [enchanted 3, iron 11, starter 2], infrastructure level 3
### NovaGuard
- Overview: balance $2,696 → $2,696, net worth $333,650, members 22 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 0, stone 0, iron 0, gold 0, diamonds 0]; consumed [wood 0, stone 0, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 1, God Sets 0, equipped pieces 61
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.86, roster stages [iron 12, starter 9, gset 1], infrastructure level 4
### DarkMatter
- Overview: balance $2,418 → $2,568, net worth $337,435, members 21 (recruited 0, casualties 2), wars 1W/0L, territory 4, objective gear_up
- Resources: gathered [wood 205, stone 184, iron 30, gold 14, diamonds 29]; consumed [wood 33, stone 33, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 10, complete G-Sets 0, God Sets 0, equipped pieces 57
- Combat: 4 kills, 2 deaths, KD 2.00, potions used 7, kills vs NightRaid x4
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.82, roster stages [enchanted 1, iron 11, starter 9], infrastructure level 4
### SkyReapers
- Overview: balance $1,514 → $1,514, net worth $226,175, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 353, stone 314, iron 54, gold 40, diamonds 40]; consumed [wood 37, stone 37, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":673,"stone":821,"iron":373,"gold":91,"diamonds":116}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 73
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.05, roster stages [iron 12, starter 5, enchanted 1, gset 1], infrastructure level 4
### Obsidian
- Overview: balance $2,140 → $2,140, net worth $296,372, members 21 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 282, stone 257, iron 38, gold 18, diamonds 44]; consumed [wood 54, stone 54, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":164}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 64
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.92, roster stages [diamond 1, iron 11, starter 8, gset 1], infrastructure level 4
### RiftWalkers
- Overview: balance $2,112 → $2,112, net worth $289,963, members 23 (recruited 0, casualties 0), wars 0W/0L, territory 4, objective gear_up
- Resources: gathered [wood 94, stone 89, iron 6, gold 20, diamonds 54]; consumed [wood 59, stone 59, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":157}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 50
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.82, roster stages [iron 11, starter 11, gset 1], infrastructure level 4
### CosmicForge
- Overview: balance $1,512 → $1,512, net worth $119,200, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 115, stone 354, iron 47, gold 26, diamonds 18]; consumed [wood 30, stone 530, iron 80, gold 30, diamonds 10]; market purchases $0; remaining {"wood":390,"stone":260,"iron":265,"gold":12,"diamonds":32}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 80
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.15, roster stages [enchanted 1, iron 14, diamond 1], infrastructure level 3
### Frostborn
- Overview: balance $2,315 → $2,315, net worth $283,236, members 22 (recruited 0, casualties 7), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 0, stone 0, iron 0, gold 0, diamonds 0]; consumed [wood 0, stone 0, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 12, complete G-Sets 0, God Sets 0, equipped pieces 13
- Combat: 4 kills, 7 deaths, KD 0.57, potions used 16, kills vs RR x4
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.50, roster stages [enchanted 1, starter 21], infrastructure level 4
### CrimsonOrbit
- Overview: balance $2,014 → $2,014, net worth $294,136, members 21 (recruited 0, casualties 6), wars 0W/1L, territory 3, objective gear_up
- Resources: gathered [wood 0, stone 0, iron 0, gold 0, diamonds 0]; consumed [wood 0, stone 0, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":200}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 9, complete G-Sets 0, God Sets 0, equipped pieces 10
- Combat: 2 kills, 6 deaths, KD 0.33, potions used 9, kills vs Amhurst x2
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.50, roster stages [enchanted 1, starter 20], infrastructure level 4
### PhantomCore
- Overview: balance $2,143 → $2,014, net worth $245,141, members 23 (recruited 0, casualties 7), wars 0W/1L, territory 2, objective gear_up
- Resources: gathered [wood 48, stone 48, iron 0, gold 0, diamonds 37]; consumed [wood 48, stone 48, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":2000,"stone":2000,"iron":600,"gold":200,"diamonds":142}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 32, complete G-Sets 0, God Sets 0, equipped pieces 18
- Combat: 1 kills, 7 deaths, KD 0.14, potions used 0, kills vs SolarOrder x1
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.54, roster stages [iron 3, starter 19, diamond 1], infrastructure level 4
### Celestial
- Overview: balance $2,204 → $2,204, net worth $208,529, members 16 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 325, stone 337, iron 58, gold 31, diamonds 20]; consumed [wood 30, stone 30, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":641,"stone":792,"iron":366,"gold":100,"diamonds":123}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 77
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 1.10, roster stages [iron 15, enchanted 1], infrastructure level 4
### RogueGalaxy
- Overview: balance $1,798 → $1,798, net worth $222,891, members 19 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 416, stone 372, iron 65, gold 32, diamonds 31]; consumed [wood 38, stone 38, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1259,"stone":1342,"iron":474,"gold":137,"diamonds":149}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 52
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.82, roster stages [iron 11, starter 7, diamond 1], infrastructure level 4
### TitanForge
- Overview: balance $1,922 → $1,922, net worth $221,867, members 18 (recruited 0, casualties 0), wars 0W/0L, territory 3, objective gear_up
- Resources: gathered [wood 451, stone 401, iron 71, gold 29, diamonds 24]; consumed [wood 36, stone 36, iron 0, gold 0, diamonds 0]; market purchases $0; remaining {"wood":1196,"stone":1286,"iron":462,"gold":141,"diamonds":154}
- Equipment: made 0 (iron 0, diamond 0, enchanted 0, G-Set 0, God 0), distributed 0, stored 0, lost 0, complete G-Sets 0, God Sets 0, equipped pieces 55
- Combat: 0 kills, 0 deaths, KD 0.00, potions used 0
- Auction House: listed 0, sold 0, expired/returned 0, revenue $0, spend $0
- Progression: avg gear tier 0.86, roster stages [enchanted 1, starter 7, iron 10], infrastructure level 4

Simulation only — not Axolotl load proof and not live Bedrock verification (Shaakir's client test).
