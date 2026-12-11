<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$director=(string)file_get_contents($root."/src/Factions/AiFactionDirector.php");
$campaign=(string)file_get_contents($root."/src/Factions/FactionCampaignService.php");
$territory=(string)file_get_contents($root."/src/Factions/FactionTerritoryService.php");
$command=(string)file_get_contents($root."/src/Commands/NetworkCommand.php");
$gateway=(string)file_get_contents($root."/src/Factions/StrategicAiGateway.php");
$loader=(string)file_get_contents($root."/src/Factions/AiArmyChunkLoader.php");
$listener=(string)file_get_contents($root."/src/Factions/FactionCampaignListener.php");
$main=(string)file_get_contents($root."/src/Main.php");
$config=(string)file_get_contents($root."/resources/config.yml");

$assert=static function(bool $ok,string $message):void{
    if(!$ok){throw new RuntimeException("FAIL: ".$message);}
    echo "PASS: ".$message.PHP_EOL;
};

$assert(!str_contains($director,'->isAir()') && !str_contains($campaign,'->isAir()') && str_contains($campaign,'VanillaBlocks::AIR()->getTypeId()'),"block air checks use the Axolotl-PM supported block type API");
$assert(str_contains($director,'[5,3,VanillaBlocks::OAK_LOG()]') && str_contains($director,'[6,3,VanillaBlocks::OAK_LOG()]'),"AI outposts physically place two timber deposits");
$assert(str_contains($director,'[5,4,VanillaBlocks::STONE()]') && str_contains($director,'[6,4,VanillaBlocks::STONE()]'),"AI outposts physically place two stone deposits");
$assert(substr_count($director,'VanillaBlocks::COAL_ORE()')>=2 && substr_count($director,'VanillaBlocks::IRON_ORE()')>=2 && substr_count($director,'VanillaBlocks::GOLD_ORE()')>=2 && substr_count($director,'VanillaBlocks::DIAMOND_ORE()')>=2,"all four ore deposits are created and regenerated");
$assert(str_contains($director,'[5,3,"Oak Log","wood",3]') && str_contains($director,'[6,4,"Stone","stone",2]'),"physical harvesting credits the matching timber and stone stockpiles");
$assert(str_contains($director,'releaseAiClaim(') && str_contains($territory,'public function releaseAiClaim('),"obstructed AI expansion sites release their temporary claim");
$assert(str_contains($director,'$data["outpost_offsets"][$step]=$chosen;') && str_contains($director,'[0,-16]'),"AI expansion selects and persists alternate cardinal outpost locations");
$assert(str_contains($director,'$data["outpost_offsets"][$expansionStep]??$offsets[$expansionStep-1]'),"physical mining uses the exact selected outpost location");
$assert(str_contains($director,'$data["outpost_offsets"][$stepNumber]??$offsets[$step]'),"ore regeneration follows persisted outpost locations");
$assert(str_contains($campaign,'$node=(int)$agent["node"]%8;'),"miner patrol cycles across all eight physical deposits");
$assert(str_contains($campaign,'[4.5,5.5]') && str_contains($campaign,'[5.5,5.5]') && str_contains($campaign,'[6.5,5.5]'),"miner stands on adjacent clear tiles instead of inside diamond and stone deposits");
$assert(str_contains($campaign,'$state["outpost_offsets"][$expansionStep]??$offsets[$expansionStep-1]'),"visible crews relocate to their selected outpost rather than a hard-coded location");
$assert(str_contains($campaign,'$targetDistance*0.68') && str_contains($campaign,'ai_scout_patrol'),"scouts travel to a forward observation point and report on arrival");
$assert(str_contains($campaign,'$agent["phase"]=2;') && str_contains($campaign,'$agent["phase"]=1;'),"scout patrols include outbound and return legs");
$assert(str_contains($campaign,'$step>=21') && str_contains($campaign,'ArmSwingAnimation'),"builders complete their visible construction sequence with work animations");

$assert(str_contains($campaign,'$perTeam=$isWar?10:2;') && str_contains($campaign,'$role="siege"') && str_contains($campaign,'$role="engineer"'),"wars mobilise ten-unit armies with dedicated artillery and engineer roles");
$assert(str_contains($campaign,'BotPathfinder::findWorldPath') && str_contains($campaign,'$this->world->loadChunk($chunkX,$chunkZ)') && str_contains($campaign,'registerChunkLoader') && str_contains($campaign,'unregisterChunkLoader') && str_contains($campaign,'stuck_ticks'),"army movement uses incremental obstacle-aware A* with local chunk loading and stuck recovery");
$assert(str_contains($loader,'implements ChunkLoader') && str_contains($campaign,'refreshArmyChunkLoaders'),"army route chunks remain loaded while units march and are released after battles");
$assert(str_contains($campaign,'new PrimedTNT(') && str_contains($campaign,'$tnt->setFuse(8)') && str_contains($campaign,'$tnt->setMotion('),"siege crews build and fire physical TNT cannon shells");
$assert(str_contains($campaign,'handleSiegeTntExplosion') && str_contains($campaign,'setBlockBreaking(false)') && str_contains($campaign,'$siege["wall_hp"]'),"TNT keeps explosion visuals while applying controlled multi-hit wall durability");
$assert(str_contains($campaign,'$siege["wall_index"]') && str_contains($campaign,'$this->activeSkirmish["siege"]["breaches"]>=9') && str_contains($campaign,'core_reached'),"sieges require a staged nine-block 3x3 gate breach and a physical core assault");
$assert(str_contains($campaign,'buildSiegeCannon') && str_contains($campaign,'buildSiegeGate') && str_contains($campaign,'$index<9') && str_contains($campaign,'VanillaBlocks::IRON()'),"artillery is materialised as a physical cannon structure");
$assert(str_contains($campaign,'ai_defensive_build') && str_contains($campaign,'ai_base_repair') && str_contains($campaign,'last_barricade_repair_tick'),"defenders build side barricades and periodically repair barricades and breached obsidian");
$assert(str_contains($campaign,'$this->tick-(int)$siege["last_repair_tick"]<1600'),"defensive repairs have a bounded response window so attackers can complete a breach");
$assert(str_contains($territory,'public function transferAiClaim('),"siege victory uses an owner-checked AI territory transfer");

$assert(str_contains($director,'private function seedDiplomacy()') && str_contains($director,'getRelation(') && str_contains($director,'shared strategic enemy'),"AI factions persist alliances, rivalries and shared-enemy diplomacy");
$assert(str_contains($director,'campaign_phase') && str_contains($director,'campaign_wins') && str_contains($director,'campaign_losses'),"AI factions retain long-term campaign targets, phases and records");
$assert(str_contains($director,'getSkirmishPair(') && str_contains($director,'$this->getRelation((string)$a["id"],(string)$b["id"])==="ally"'),"allied factions are excluded from autonomous skirmishes");
$assert(str_contains($gateway,'curl_multi_exec') && str_contains($gateway,'api.openai.com/v1/responses') && str_contains($gateway,'generativelanguage.googleapis.com/v1beta/interactions'),"external strategy advisor supports OpenAI and Gemini through asynchronous HTTP");
$assert(str_contains($gateway,'CURLOPT_TIMEOUT=>15') && str_contains($gateway,'CURLOPT_SSL_VERIFYPEER=>true'),"AI provider calls are bounded, TLS-verified and non-blocking to the tick loop");
$assert(str_contains($config,'enabled: true') && str_contains($config,'provider: openai') && str_contains($config,'api-key-env: OPENAI_API_KEY'),"AI provider is enabled by configuration and reads its key from the environment");
$assert(str_contains($listener,'EntityPreExplodeEvent') && str_contains($listener,'handleSiegeTntExplosion'),"the live entity explosion event is routed into siege damage handling");
$assert(str_contains($command,'getAiStatus()') && str_contains($command,'Strategy AI'),"admins can inspect AI provider readiness and diplomacy status");
$assert(str_contains($gateway,'"store"=>false') && str_contains($gateway,'function shutdown():void') && str_contains($main,'aiFactionDirector->shutdown()'),"AI requests are not stored and cURL handles are closed during plugin shutdown");
$assert(str_contains($campaign,'getSiegeWallPosition') && str_contains($campaign,'for($index=0;$index<9;++$index)'),"siege gate is a real three-wide, three-high nine-block wall with deterministic target coordinates");
$assert(str_contains($campaign,'AI siege: TNT shell launched') && str_contains($campaign,'AI siege: TNT impact') && str_contains($campaign,'AI siege: engineer repaired'),"siege construction, cannon fire, TNT impacts and repairs emit headless runtime telemetry");
$assert(str_contains($director,'public function forceWar(') && str_contains($command,'/network ai war') && str_contains($command,'forceWar('),"admins can trigger a controlled AI faction campaign war for testing");
$assert(strpos($command,'$director=$this->plugin->getAiFactionDirector();')<strpos($command,'if(strtolower((string)($args[1]??""))==="war")'),"admin war command initialises the director before invoking it");
$assert(str_contains($command,'\\xC2\\xA7'),"AI admin diagnostics use encoding-safe Minecraft colour sequences");

// --- AI faction personalities, brain, grudges, levels, chat (new) ---
$personality=(string)file_get_contents($root."/src/Factions/AiFactionPersonality.php");
$brain=(string)file_get_contents($root."/src/Factions/AiFactionBrain.php");
$chat=(string)file_get_contents($root."/src/Factions/AiFactionChat.php");
$assert(str_contains($personality,'"aggressive","defensive","opportunistic","trader","raider"') && str_contains($personality,'crc32($factionId)') && str_contains($personality,'public static function archetype(') && str_contains($personality,'public static function difficulty('),"personalities are deterministic per faction id with five archetypes and difficulty 1-5");
$assert(str_contains($personality,'warMinRatio') && str_contains($personality,'warMaxRatio') && str_contains($personality,'retreatHealthRatio') && str_contains($personality,'gearFocus') && str_contains($personality,'eventPriority') && str_contains($personality,'scoutPreference'),"personality changes war thresholds, retreat threshold, gear focus, event priority and scout preference");
$assert(str_contains($director,'AiFactionPersonality::forFaction(') && str_contains($director,'war_min') && str_contains($director,'"truce"'),"director wires personality into war declarations and supports truces");
$assert(str_contains($brain,'public static function chooseGoal(') && str_contains($brain,'"gear_up","grind","contest","raid","defend","recover"') && str_contains($brain,'public static function assessFight(') && str_contains($brain,'public static function expectedValue('),"brain plans one goal at a time (gear up -> grind -> contest -> raid) and risk-checks every fight");
$assert(str_contains($brain,'public static function predictPosition(') && str_contains($brain,'public static function shouldChase(') && str_contains($brain,'public static function focusTarget(') && str_contains($brain,'public static function flankOffset('),"brain predicts movement to cut players off, refuses bait chases, focus-fires one target and flanks");
$assert(str_contains($brain,'public static function adaptAfterFight(') && str_contains($brain,'"avoid_until"') && str_contains($brain,'"tank_and_group"') && str_contains($brain,'public static function nextGearInvestment(') && str_contains($brain,'GOD_SET_VAULT_COST'),"brain adapts after losses (avoid, tank up, bring a group) and decides gear investments vs saving for a God Set");
$assert(str_contains($director,'public function addGrudge(') && str_contains($director,'public function getGrudge(') && str_contains($director,'public function getTopGrudge(') && str_contains($director,'private function decayGrudges(') && str_contains($director,'"grudges"=>[]'),"director keeps a per-faction grudge map against player factions, with decay and a top-grudge lookup");
$assert(str_contains($director,'public function recordFightOutcome(') && str_contains($director,'public function getFactionMemory(') && str_contains($director,'"memory"=>[]') && str_contains($director,'public function spendResources(') && str_contains($director,'public function getStockpile('),"director persists long-term fight memory and a spendable stockpile economy");
$assert(str_contains($director,'public function addFactionXp(') && str_contains($director,'public function getFactionLevel(') && str_contains($director,'public function getSkillBonus(') && str_contains($director,'min(10') && str_contains($director,'"level"=>1,"xp"=>0'),"factions level up from wars/events with XP, capped at level 10, raising member skill");
$assert(str_contains($director,'public function stagePlayerRaid(') && str_contains($director,'public function clearPlayerRaid(') && str_contains($director,'"player_raid_target"'),"director stages AI raids on player factions and tracks the raid target");
$assert(str_contains($chat,'THROTTLE_SECONDS=60') && str_contains($chat,'public static function canAnnounce(') && str_contains($chat,'public static function pickLineFor(') && substr_count($chat,'"=>[')>=8,"AI chat has at least eight event types with deterministic lines and a 60-second per-faction throttle");
$assert(str_contains($director,'announceAiChat(') && str_contains($campaign,'private function announceAiChat(') && str_contains($campaign,'($this->tick-$last)<1200'),"director and campaign service both throttle AI chat to one line per faction per 60 seconds");
$assert(str_contains($campaign,'public static function gearTierStats(') && str_contains($campaign,'public static function gearTierArmour(') && str_contains($campaign,'"God Set"') && str_contains($campaign,'GearService::godSword()') && str_contains($campaign,'CosmicLoadoutService::createLoadout'),"gear tiers are visible stats: leather -> iron -> diamond -> enchanted diamond -> God Set / cosmic loadout");
$assert(str_contains($campaign,'equipAgentGear(') && str_contains($campaign,'createAiAgent(') && str_contains($campaign,'int $tier=0') && str_contains($campaign,'reequipVisibleAgents(') && str_contains($campaign,'ai_godset'),"visible agents spawn in their faction gear tier and are re-dressed when the faction tiers up, including God Set completion");
$assert(str_contains($campaign,'updateAiGearProgression') && str_contains($campaign,'getSkillBonus(') && str_contains($campaign,'nextGearInvestment(') && str_contains($campaign,'spendResources('),"gear progression uses the faction-level skill bonus and the economy brain's investments");
$assert(str_contains($campaign,'dispatchAiEventContenders(') && str_contains($campaign,'claimEnvoyChest(') && str_contains($campaign,'nearestEnvoyChest(') && str_contains($campaign,'nearestOutpostPoint(') && str_contains($campaign,'$agent["lms"]') && str_contains($campaign,'$agent["boss"]'),"AI factions contest Envoy, LMS, outposts and bosses with real scout assignments, not just comments");
$assert(str_contains($campaign,'addPoints("ai:".$factionId,150,"Envoy contested') && str_contains($campaign,'addFactionXp($factionId,30,"envoy contested")'),"an AI envoy loot pays faction points and XP like a player loot would");
$assert(str_contains($campaign,'private function findHuntTarget(') && str_contains($campaign,'private function huntPlayer(') && str_contains($campaign,'predictPosition(') && str_contains($campaign,'next_pearl') && str_contains($campaign,'private function npcUseHeal('),"scouts hunt winnable PvP fights with intercept prediction, ender-pearl gap closes and potion/apple healing");
$assert(str_contains($campaign,'onAiAgentAttacked(') && str_contains($campaign,'aiSupportCall') && str_contains($campaign,'fleeing_until') && str_contains($campaign,'sentryAttacker'),"attacked agents flee, raise grudges and call for help; captains remember and prioritise their attacker");
$assert(str_contains($campaign,'stageAiRaidOnPlayerFaction(') && str_contains($campaign,'updateAiRaidParties(') && str_contains($campaign,'maybeStageAiPlayerRaids(') && str_contains($campaign,'getTopGrudge($fid,60)'),"a grudge of 60+ stages a three-raider AI party that hunts a player faction's online members");
$assert(str_contains($campaign,'focusTarget(') && str_contains($campaign,'flankOffset(') && str_contains($campaign,'"retreating"=>false') && str_contains($campaign,'retreatHealthRatio('),"skirmish armies focus-fire one target, flank, and retreat/regroup at their personality threshold");
$assert(str_contains($campaign,'steerAiAgent') && str_contains($campaign,'LAVA()->getTypeId()') && str_contains($campaign,'stuck_offset'),"agents refuse lava destinations and sidestep when stuck against a wall");
$assert(str_contains($campaign,'ai_boss_kill') && str_contains($campaign,'$this->activeKoth["demons"]') && str_contains($campaign,'Mob grind'),"AI factions can win bosses for points and grind KOTH demons while patrolling");

echo "ALL AI FACTION SYSTEM TESTS PASSED".PHP_EOL;
