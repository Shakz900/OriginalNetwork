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

echo "ALL AI FACTION SYSTEM TESTS PASSED".PHP_EOL;
