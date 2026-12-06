<?php

declare(strict_types=1);

namespace Network\Core\Bots;

use Network\Core\Main;
use Network\Core\World\PracticeArenaBuilder;
use Network\Core\Practice\NoDebuffKit;
use Network\Core\Practice\PlayerStateSnapshot;
use pocketmine\entity\Human;
use pocketmine\entity\Living;
use pocketmine\entity\Location;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerRespawnEvent;
use pocketmine\entity\projectile\SplashPotion;
use pocketmine\entity\projectile\EnderPearl;
use pocketmine\entity\object\ItemEntity;
use pocketmine\item\PotionType;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskHandler;
use pocketmine\world\Position;
use pocketmine\world\World;
use RuntimeException;
use Throwable;

final class BotTeamMatchService{

    /** @var array<int, array{entity: Human, team: string, role: BotRole, profile: BotProfile, nextAttack: int, nextHeal: int, brain: BotCombatBrain, tendencies: PlayerTendencyTracker}> */
    private array $bots = [];
    /** @var array{player: Player, snapshot: PlayerStateSnapshot, world: World, difficulty: BotDifficulty}|null */
    private ?array $match = null;
    /** @var array<string, true> */
    private array $pendingStarts = [];
    /** @var array<string, PlayerStateSnapshot> */
    private array $pendingRestore = [];
    private ?TaskHandler $task = null;
    private int $ticks = 0;
    /** @var array<int, int> target entity ID => allied bots already assigned this tick */
    private array $tickTargetAssignments = [];
    private NoDebuffKit $kit;
    private const PVP_KNOCKBACK = 0.34;
    private const PVP_VERTICAL_LIMIT = 0.38;
    private const PVP_ATTACK_COOLDOWN = 3;

    public function __construct(private Main $plugin){
        $this->kit = new NoDebuffKit();
    }

    public function isBusy(Player $player) : bool{
        return $this->match !== null && $this->match["player"] === $player
            || isset($this->pendingStarts[$player->getUniqueId()->toString()]);
    }

    public function start(Player $player, string $difficulty) : void{
        $uuid = $player->getUniqueId()->toString();
        if($this->match !== null || $this->isBusy($player) || $this->plugin->getBotMatches()->isBusy($player) || $this->plugin->getPracticeMatches()->isInMatch($player) || $this->plugin->getFactionCampaign()->isRaiding($player)){
            $player->sendMessage("§cLeave your current match before starting a team battle.");
            return;
        }
        if(!(bool) $this->plugin->getConfig()->getNested("bots.enabled", true)){
            $player->sendMessage("§cBot matches are currently disabled.");
            return;
        }
        try{
            $profile = $this->plugin->getBotProfiles()->get($difficulty);
            $world = $this->plugin->getWorldRegistry()->ensureLoaded("bot-arena");
            $snapshot = PlayerStateSnapshot::capture($player);
            $spawn = $world->getSpawnLocation();
            $chunkX = $spawn->getFloorX() >> 4;
            $chunkZ = $spawn->getFloorZ() >> 4;
            if(!$world->isChunkPopulated($chunkX, $chunkZ)){
                $this->pendingStarts[$uuid] = true;
                $player->sendMessage("§ePreparing the 5v5 arena... your inventory has not been changed.");
                $world->orderChunkPopulation($chunkX, $chunkZ, null)->onCompletion(
                    function() use ($player, $profile, $snapshot, $world, $uuid) : void{
                        if(!isset($this->pendingStarts[$uuid])){
                            return;
                        }
                        unset($this->pendingStarts[$uuid]);
                        if($player->isConnected()){
                            $this->beginMatch($player, $profile, $snapshot, $world);
                        }
                    },
                    function() use ($player, $uuid) : void{
                        unset($this->pendingStarts[$uuid]);
                        if($player->isConnected()){
                            $player->sendMessage("§cTeam arena terrain could not be generated. No items were changed.");
                        }
                    }
                );
                return;
            }
            $this->beginMatch($player, $profile, $snapshot, $world);
        }catch(Throwable $exception){
            unset($this->pendingStarts[$uuid]);
            $this->plugin->getLogger()->error("Could not prepare bot team battle: " . $exception->getMessage());
            $player->sendMessage("§cTeam battle could not start. Your inventory and position were left unchanged.");
        }
    }

    public function startFactionWar(Player $player,string $enemyFaction,string $location,string $archetype):void{
        $uuid=$player->getUniqueId()->toString();
        if($this->match!==null||$this->isBusy($player)||$this->plugin->getBotMatches()->isBusy($player)||$this->plugin->getPracticeMatches()->isInMatch($player)||$this->plugin->getFactionCampaign()->isRaiding($player)){
            $player->sendMessage("§cFinish your current match or raid before starting a faction test war.");return;
        }
        $battlefield=$this->plugin->getFactionCampaign()->getTemporaryBattlefield($enemyFaction,$location);
        if($battlefield===null){
            $player->sendMessage("§cFaction map is not ready, or that enemy faction/location is invalid. Use /f testwar <AI faction> [warzone|base] [tank|attack|bow|runner].");return;
        }
        $archetype=strtolower($archetype);
        if(!in_array($archetype,["tank","attack","bow","runner","yeti","dragon","yijki","supreme","koth"],true)){$player->sendMessage("§cChoose tank, attack, bow or runner.");return;}
        $world=$battlefield["world"];
        $cx=(float)$battlefield["x"];$cy=(float)$battlefield["y"];$cz=(float)$battlefield["z"];
        $chunkX=((int)floor($cx))>>4;$chunkZ=((int)floor($cz))>>4;
        if(!$world->isChunkPopulated($chunkX,$chunkZ)){
            $player->sendMessage("§eThe battlefield chunk is not ready yet. Try again in a moment.");return;
        }
        $snapshot=PlayerStateSnapshot::capture($player);
        $profile=$this->plugin->getBotProfiles()->get("advanced");
        $created=[];
        try{
            if(!$player->teleport(new Position($cx+10.0,$cy,$cz,$world),90.0,0.0)){throw new RuntimeException("Could not move player to faction battlefield");}
            $player->getInventory()->clearAll();
            $player->getArmorInventory()->clearAll();
            $player->getOffHandInventory()->clearAll();
            $player->setMaxHealth(44);
            $player->setHealth(44.0);
            if(!\Network\Core\Gear\CosmicLoadoutService::giveLoadout($player,$archetype)){throw new RuntimeException("Could not equip player G-Set");}
            $inv=$player->getInventory();
            $inv->addItem(VanillaItems::ENDER_PEARL()->setCount(16));
            $inv->addItem(VanillaItems::GOLDEN_APPLE()->setCount(16));
            for($i=0;$i<4;++$i){$inv->addItem(VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));}
            $inv->addItem(\Network\Core\Enchantments\CosmicEnchantItemCodec::makeSoulGem(500));
            $this->match=["player"=>$player,"snapshot"=>$snapshot,"world"=>$world,"difficulty"=>$profile->difficulty,"nextPlayerHeal"=>0,"temporaryFactionWar"=>true,"allyName"=>$this->plugin->getDatabase()->getFactionForPlayer($uuid)["name"]??"Test Alliance","enemyName"=>$enemyFaction,"battlefield"=>$battlefield["label"],"center"=>new Vector3($cx,$cy,$cz)];
            $roles=[BotRole::TANK,BotRole::ATTACKER,BotRole::DEFENDER,BotRole::SUPPORT,BotRole::ATTACKER,BotRole::TANK,BotRole::DEFENDER,BotRole::SUPPORT,BotRole::ATTACKER];
            foreach($roles as $i=>$role){
                $z=$cz+(($i-4)*2.0);
                $bot=$this->spawnBot($world,$cx+6.0,$cy,$z,"§aALLY","blue",$role,$profile);
                $this->equipFactionWarBot($bot,["tank","attack","bow","runner","yeti","dragon","yijki","supreme","koth"][$i%9]);
                $created[]=$bot;
            }
            $enemyRoles=[BotRole::ATTACKER,BotRole::ATTACKER,BotRole::DEFENDER,BotRole::SUPPORT,BotRole::TANK,BotRole::ATTACKER,BotRole::DEFENDER,BotRole::SUPPORT,BotRole::TANK,BotRole::ATTACKER];
            foreach($enemyRoles as $i=>$role){
                $z=$cz+(($i-4.5)*2.0);
                $bot=$this->spawnBot($world,$cx-6.0,$cy,$z,"§c".strtoupper($enemyFaction),"red",$role,$profile);
                $this->equipFactionWarBot($bot,["koth","yeti","dragon","yijki","supreme","runner","bow","tank","attack"][$i%9]);
                $created[]=$bot;
            }
            if(count($created)!==19){throw new RuntimeException("10v10 roster did not spawn all 19 NPC combatants");}
            $this->ensureTask();
            $this->plugin->getServer()->broadcastMessage("§6[TEMP FACTION WAR] §a".$this->match["allyName"]." §fvs §c".$enemyFaction." §7at ".$battlefield["label"]." — 10v10. No stats, claims or season records will change.");
            $player->sendMessage("§eTemporary event only: eliminate all ten enemy fighters to win. Your inventory and position will be restored afterwards.");
        }catch(Throwable $exception){
            foreach($created as $bot){if(!$bot->isClosed()){$bot->close();}}
            $this->bots=[];
            $this->match=null;
            $snapshot->restore($player);
            $this->plugin->getLogger()->error("Temporary faction war could not start: ".$exception->getMessage());
            $player->sendMessage("§cFaction test war failed to start; your previous state was restored.");
        }
    }

    private function equipFactionWarBot(Human $bot,string $archetype):void{
        $loadout=\Network\Core\Gear\CosmicLoadoutService::createLoadout($archetype);
        if(count($loadout)<5){throw new RuntimeException("Invalid faction G-Set blueprint: ".$archetype);}
        $bot->getArmorInventory()->setContents([0=>$loadout[0],1=>$loadout[1],2=>$loadout[2],3=>$loadout[3]]);
        $bot->getInventory()->clearAll();
        $bot->getInventory()->setItem(0,$loadout[4]);
        if(isset($loadout[5])){$bot->getInventory()->setItem(1,$loadout[5]);}
        $bot->getInventory()->setItem(2,VanillaItems::ENDER_PEARL()->setCount(16));
        for($slot=3;$slot<=6;++$slot){$bot->getInventory()->setItem($slot,VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING()));}
        $bot->getInventory()->setItem(7,VanillaItems::GOLDEN_APPLE()->setCount(16));
        $bot->getInventory()->setItem(8,\Network\Core\Enchantments\CosmicEnchantItemCodec::makeSoulGem(500));
    }
    private function beginMatch(Player $player, BotProfile $profile, PlayerStateSnapshot $snapshot, World $world) : void{
        if(!$player->isConnected() || $this->match !== null){
            return;
        }
        $uuid = $player->getUniqueId()->toString();
        $created = [];
        try{
            $center = PracticeArenaBuilder::buildPractice($world);
            $this->kit->apply($player);
            if(!$player->teleport(new Position($center->x + 8.0, $center->y, $center->z, $world), 90.0, 0.0)){
                throw new RuntimeException("Could not move player into the team arena");
            }

            $allyRoles = [BotRole::ATTACKER, BotRole::DEFENDER, BotRole::SUPPORT, BotRole::TANK];
            foreach($allyRoles as $index => $role){
                $z = $center->z + (($index - 1.5) * 2.0);
                $created[] = $this->spawnBot($world, $center->x + 4.0, $center->y, $z, "§aALLY", "blue", $role, $profile);
            }
            $enemyRoles = [BotRole::ATTACKER, BotRole::ATTACKER, BotRole::DEFENDER, BotRole::SUPPORT, BotRole::TANK];
            foreach($enemyRoles as $index => $role){
                $z = $center->z + (($index - 2.0) * 2.0);
                $created[] = $this->spawnBot($world, $center->x - 4.0, $center->y, $z, "§cENEMY", "red", $role, $profile);
            }

            $this->match = [
                "player" => $player,
                "snapshot" => $snapshot,
                "world" => $world,
                "difficulty" => $profile->difficulty,
                "nextPlayerHeal" => 0
            ];
            $this->ensureTask();
            $player->sendMessage("§b5v5 TEAM BATTLE §7| §fYou + §a4 allies §fvs §c5 enemy bots§f.");
            $player->sendMessage("§7Your team has attacker, defender, support and tank roles. Win by eliminating the enemy squad.");
        }catch(Throwable $exception){
            foreach($created as $bot){
                if(!$bot->isClosed()){
                    $bot->close();
                }
            }
            $this->bots = [];
            $snapshot->restore($player);
            $this->plugin->getLogger()->error("Could not create bot team battle: " . $exception->getMessage());
            $player->sendMessage("§cTeam battle could not start. Your previous state was restored.");
        }
    }

    private function spawnBot(World $world, float $x, float $y, float $z, string $teamLabel, string $team, BotRole $role, BotProfile $profile) : Human{
        $yaw = $team === "blue" ? 90.0 : -90.0;
        $bot = new BotHuman(new Location($x, $y, $z, $world, $yaw, 0.0), BotMatchService::createBotSkin());
        $bot->setMaxHealth(44);
        $bot->setHealth(44.0);
        $bot->setSprinting(true);
        $bot->setNameTag($teamLabel . " §7" . strtoupper($role->value));
        $bot->setNameTagVisible(true);
        $bot->setNameTagAlwaysVisible(true);
        $bot->getInventory()->setItem(0, \pocketmine\item\VanillaItems::DIAMOND_SWORD());
        $bot->getInventory()->setItem(1, \pocketmine\item\VanillaItems::ENDER_PEARL()->setCount(16));
        for($slot = 2; $slot <= 6; ++$slot){
            $bot->getInventory()->setItem($slot, \pocketmine\item\VanillaItems::SPLASH_POTION()->setType(\pocketmine\item\PotionType::STRONG_HEALING()));
        }
        $bot->getInventory()->setItem(6, \pocketmine\item\VanillaItems::SPLASH_POTION()->setType(\pocketmine\item\PotionType::SWIFTNESS()));
        $bot->getInventory()->setItem(7, \pocketmine\item\VanillaItems::SPLASH_POTION()->setType(\pocketmine\item\PotionType::SWIFTNESS()));
        $bot->getInventory()->setItem(8, \pocketmine\item\VanillaItems::GOLDEN_APPLE()->setCount(4));
        $bot->getArmorInventory()->setContents([
            0 => \pocketmine\item\VanillaItems::DIAMOND_HELMET(),
            1 => \pocketmine\item\VanillaItems::DIAMOND_CHESTPLATE(),
            2 => \pocketmine\item\VanillaItems::DIAMOND_LEGGINGS(),
            3 => \pocketmine\item\VanillaItems::DIAMOND_BOOTS()
        ]);
        $bot->spawnToAll();
        $this->bots[$bot->getId()] = [
            "entity" => $bot,
            "team" => $team,
            "role" => $role,
            "profile" => $profile,
            "nextAttack" => $this->ticks + max(2, (int) ceil($profile->reactionMs / 50)),
            "nextHeal" => 0,
            "nextPearl" => 0,
            "nextSetSkill" => 0,
            "nextPathTick" => 0,
            "pathWaypoint" => null,
            "strafeSide" => ($bot->getId() % 2 === 0 ? 1.0 : -1.0),
            "brain" => new BotCombatBrain(),
            "tendencies" => new PlayerTendencyTracker()
        ];
        return $bot;
    }

    private function ensureTask() : void{
        if($this->task === null){
            $this->task = $this->plugin->getScheduler()->scheduleRepeatingTask(new ClosureTask(function() : void{ $this->tick(); }), 2);
        }
    }

    private function tick() : void{
        if($this->match === null){
            if($this->task !== null){
                $this->task->cancel();
                $this->task = null;
            }
            return;
        }
        $player = $this->match["player"];
        if(!$player->isConnected() || !$player->isAlive()){
            return;
        }
        $this->ticks += 2;
        $this->tickTargetAssignments = [];
        foreach(array_keys($this->bots) as $id){
            $meta = $this->bots[$id] ?? null;
            if($meta === null || $meta["entity"]->isClosed() || !$meta["entity"]->isAlive()){
                continue;
            }
            $this->think($id, $meta);
        }
    }

    private function think(int $id, array $meta) : void{
        /** @var Human $bot */
        $bot = $meta["entity"];
        $healthRatio = $bot->getHealth() / max(1, $bot->getMaxHealth());
        if(!$bot->isSprinting()){
            $bot->setSprinting(true);
        }
        if($this->ticks >= (int)($meta["nextSetSkill"] ?? 0) && $this->tryBotSetSkill($bot,$meta["team"])){
            $meta["nextSetSkill"] = $this->ticks + 900;
        }

        // Team members now use real splash potions. The player is a first-class blue-team ally.
        $healingTarget = $this->findHealingTarget($meta);
        $healingEscort = null;
        if($meta["role"] === BotRole::SUPPORT && $healingTarget instanceof Living && $healingTarget !== $bot){
            $healDistanceSquared = $bot->getPosition()->distanceSquared($healingTarget->getPosition());
            if($healDistanceSquared > 64.0 && $healDistanceSquared <= 576.0){
                $healingEscort = $healingTarget;
            }
        }
        if($healingTarget instanceof Living && $this->ticks >= $meta["nextHeal"]){
            $healDistanceSquared = $bot->getPosition()->distanceSquared($healingTarget->getPosition());
            $throwRangeSquared = $meta["role"] === BotRole::SUPPORT ? 64.0 : 196.0;
            if($healingTarget === $bot || $healDistanceSquared <= $throwRangeSquared){
                $healingProjectile = $this->throwHealingPotion($bot, $healingTarget);
                if($healingProjectile instanceof SplashPotion){
                    $meta["nextHeal"] = $this->ticks + 90;
                    if($healingTarget instanceof Player && $this->match !== null && $healingTarget === $this->match["player"]){
                        $this->match["nextPlayerHeal"] = $this->ticks + 50;
                        $healingTarget->sendTip("§aYour teammate threw you a splash healing potion!");
                    }
                }
            }
        }

        // Support bots escort a critical ally into splash range instead of chasing enemies.
        $isHealingEscort = $healingEscort instanceof Living;
        $target = $isHealingEscort ? $healingEscort : $this->findTarget($meta);
        if($target instanceof Living && $this->ticks >= (int)($meta["nextPearl"]??0)){
            $distanceToTarget=sqrt($bot->getPosition()->distanceSquared($target->getPosition()));
            $shouldPearl=($distanceToTarget>=11.0 && $distanceToTarget<=26.0) || ($healthRatio<=0.30 && $distanceToTarget>=5.0);
            $pearl=$bot->getInventory()->getItem(2);
            if($shouldPearl && !$pearl->isNull() && $pearl->getTypeId()===VanillaItems::ENDER_PEARL()->getTypeId() && $pearl->getCount()>0){
                if($pearl->getCount()===1){$bot->getInventory()->setItem(2,VanillaItems::AIR());}
                else{$pearl->setCount($pearl->getCount()-1);$bot->getInventory()->setItem(2,$pearl);}
                $from=$bot->getEyePos();$to=$target->getEyePos();
                $dx=$to->x-$from->x;$dy=$to->y-$from->y;$dz=$to->z-$from->z;
                $len=max(0.001,sqrt($dx*$dx+$dy*$dy+$dz*$dz));
                $projectile=new EnderPearl(new Location($from->x,$from->y,$from->z,$bot->getWorld(),$bot->getLocation()->yaw,$bot->getLocation()->pitch),$bot);
                $projectile->setMotion(new Vector3(($dx/$len)*1.35,($dy/$len)*1.35+0.16,($dz/$len)*1.35));
                $projectile->spawnToAll();
                $meta["nextPearl"]=$this->ticks+100;
            }
        }
        if(!$target instanceof Living){
            $this->bots[$id] = $meta;
            return;
        }
        $targetId = $target->getId();
        if(($meta["lastTargetId"] ?? null) === $targetId && $target->getHealth() > (float) ($meta["lastTargetHealth"] ?? $target->getHealth()) + 0.25){
            $meta["tendencies"]->recordHeal();
        }
        $meta["lastTargetId"] = $targetId;
        $meta["lastTargetHealth"] = $target->getHealth();
        $this->tickTargetAssignments[$target->getId()] = ($this->tickTargetAssignments[$target->getId()] ?? 0) + 1;
        $dx = $target->getPosition()->x - $bot->getPosition()->x;
        $dz = $target->getPosition()->z - $bot->getPosition()->z;
        $distance = sqrt($dx * $dx + $dz * $dz);
        $targetRatio = $target->getHealth() / max(1, $target->getMaxHealth());
        $criticalTeammate = $this->hasCriticalTeammateNearby($bot, $meta["team"]);
        $lineOfSight = $this->hasLineOfSight($bot, $target);
        $snapshot = new CombatSnapshot(
            $distance,
            $healthRatio,
            $targetRatio,
            $this->hasHealingPotion($bot),
            $this->ticks >= $meta["nextHeal"],
            $lineOfSight,
            $criticalTeammate
        );
        $action = $isHealingEscort ? BotAction::APPROACH : $meta["brain"]->decide($meta["profile"], $snapshot, $meta["tendencies"], $meta["role"]);
        $length = max(0.001, $distance);
        $nx = $dx / $length;
        $nz = $dz / $length;
        $bot->setRotation(rad2deg(atan2(-$nx, $nz)), 0.0);

        // Re-evaluate the orbit direction periodically so bots don't all strafe in one line.
        if($this->ticks > 0 && $this->ticks % 80 === ($id % 80)){
            $meta["strafeSide"] *= -1.0;
        }
        $side = (float) $meta["strafeSide"];
        $verticalMotion = $bot->getMotion()->y;

        $preferredDistance = match($meta["role"]){
            BotRole::SUPPORT => 3.40,
            BotRole::TANK => 2.30,
            BotRole::DEFENDER => 2.55,
            BotRole::ATTACKER => 2.70
        };
        $approachDistance = $preferredDistance + 0.45;
        if($action === BotAction::RETREAT || $action === BotAction::HEAL){
            // Low-health bots break contact instead of suiciding into the target.
            $speed = 0.54 + ($meta["profile"]->movementSkill * 0.14);
            $moveX = -$nx * $speed;
            $moveZ = -$nz * $speed;
            // Retreat diagonally rather than backpedalling on a predictable line.
            $escapeStrafe = 0.12 + ($meta["profile"]->movementSkill * 0.08);
            $moveX += -$nz * $side * $escapeStrafe;
            $moveZ += $nx * $side * $escapeStrafe;
        }elseif($distance > $approachDistance || $action === BotAction::APPROACH || $action === BotAction::REPOSITION){
            // Sprint into range while maintaining a lateral angle; don't run in a straight train.
            $speed = 0.54 + ($meta["profile"]->movementSkill * 0.14);
            $approachStrafe = 0.12 + ($meta["profile"]->movementSkill * 0.08);
            $moveX = ($nx * $speed) + (-$nz * $side * $approachStrafe);
            $moveZ = ($nz * $speed) + ($nx * $side * $approachStrafe);
        }else{
            // Role-specific orbit distance and strafe speed avoid a single identical bot movement pattern.
            $radial = max(-0.10, min(0.10, ($distance - $preferredDistance) * 0.09));
            $strafe = match($meta["role"]){
                BotRole::SUPPORT => 0.21 + ($meta["profile"]->movementSkill * 0.10),
                BotRole::TANK => 0.19 + ($meta["profile"]->movementSkill * 0.10),
                BotRole::DEFENDER => 0.23 + ($meta["profile"]->movementSkill * 0.10),
                BotRole::ATTACKER => 0.25 + ($meta["profile"]->movementSkill * 0.12)
            };
            $moveX = ($nx * $radial) + (-$nz * $side * $strafe);
            $moveZ = ($nz * $radial) + ($nx * $side * $strafe);
            if($distance < 1.85){
                $moveX -= $nx * 0.16;
                $moveZ -= $nz * 0.16;
            }
        }

        // Use bounded A* only when direct pursuit is obstructed; this keeps normal combat cheap.
        $world = $bot->getWorld();
        $feetX = (int) floor($bot->getPosition()->x + $moveX * 1.5);
        $feetY = (int) floor($bot->getPosition()->y);
        $feetZ = (int) floor($bot->getPosition()->z + $moveZ * 1.5);
        $directBlocked = $world->getBlockAt($feetX, $feetY, $feetZ)->isSolid()
            || $world->getBlockAt($feetX, $feetY + 1, $feetZ)->isSolid();
        if(!$lineOfSight || $directBlocked){
            if($this->ticks >= (int) $meta["nextPathTick"]){
                $pathGoal = $target->getPosition();
                if($action === BotAction::RETREAT || $action === BotAction::HEAL){
                    // A retreat route must lead away from danger, never path back toward the opponent.
                    $pathGoal = new Vector3(
                        $bot->getPosition()->x - ($nx * 6.0),
                        $bot->getPosition()->y,
                        $bot->getPosition()->z - ($nz * 6.0)
                    );
                }
                $path = BotPathfinder::findWorldPath($world, $bot->getPosition(), $pathGoal, 8, 140);
                $meta["pathWaypoint"] = $path[0] ?? null;
                $meta["nextPathTick"] = $this->ticks + 10;
            }
            $waypoint = $meta["pathWaypoint"];
            if(is_array($waypoint)){
                $waypointX = $waypoint[0] + 0.5;
                $waypointY = (float) $waypoint[1];
                $waypointZ = $waypoint[2] + 0.5;
                $pathX = $waypointX - $bot->getPosition()->x;
                $pathZ = $waypointZ - $bot->getPosition()->z;
                $pathDistance = sqrt($pathX * $pathX + $pathZ * $pathZ);
                if($pathDistance <= 0.45){
                    $meta["pathWaypoint"] = null;
                    $meta["nextPathTick"] = $this->ticks;
                }else{
                    $moveX = ($pathX / $pathDistance) * (0.48 + ($meta["profile"]->movementSkill * 0.12));
                    $moveZ = ($pathZ / $pathDistance) * (0.48 + ($meta["profile"]->movementSkill * 0.12));
                    if($waypointY > $bot->getPosition()->y + 0.45){
                        $verticalMotion = max($verticalMotion, 0.42);
                    }
                }
            }elseif($directBlocked || !$lineOfSight){
                $moveX = -$nz * $side * 0.30;
                $moveZ = $nx * $side * 0.30;
            }
        }
        $this->bots[$id] = $meta;
        $bot->setMotion(new Vector3($moveX, $verticalMotion, $moveZ));

        if(!$isHealingEscort && $lineOfSight && $distance <= $meta["profile"]->rollReach() && $this->ticks >= $meta["nextAttack"] && in_array($action, [BotAction::ATTACK, BotAction::GUARD, BotAction::PROTECT_TEAMMATE], true)){
            $meta["nextAttack"] = $this->ticks + max(3, (int) ceil(20 / $meta["profile"]->rollCps()));
            $this->bots[$id] = $meta;
            $damage = 3.0 + ($meta["profile"]->aimAccuracy * 2.0);
            $event = new EntityDamageByEntityEvent($bot, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $damage, [], self::PVP_KNOCKBACK);
            $this->applyPvPKnockback($event);
            $target->attack($event);
            if($this->match === null || !isset($this->bots[$id])){
                return;
            }
        }
        $this->bots[$id] = $meta;
    }

    private function hasHealingPotion(Human $bot) : bool{
        for($slot = 2; $slot <= 6; ++$slot){
            $item = $bot->getInventory()->getItem($slot);
            if(!$item->isNull() && $item instanceof \pocketmine\item\SplashPotion && $item->getType() === PotionType::STRONG_HEALING() && $item->getCount() > 0){
                return true;
            }
        }
        return false;
    }

    private function throwHealingPotion(Human $bot, Living $target) : ?SplashPotion{
        $slot = null;
        for($i = 2; $i <= 6; ++$i){
            $item = $bot->getInventory()->getItem($i);
            if(!$item->isNull() && $item instanceof \pocketmine\item\SplashPotion && $item->getType() === PotionType::STRONG_HEALING() && $item->getCount() > 0){
                $slot = $i;
                break;
            }
        }
        if($slot === null){
            return null;
        }
        $item = $bot->getInventory()->getItem($slot);
        if($item->getCount() <= 1){
            $bot->getInventory()->setItem($slot, VanillaItems::AIR());
        }else{
            $item->setCount($item->getCount() - 1);
            $bot->getInventory()->setItem($slot, $item);
        }

        $from = $bot->getEyePos();
        if($target === $bot){
            $motion = new Vector3(0.0, -0.45, 0.0);
        }else{
            $to = $target->getEyePos();
            $dx = $to->x - $from->x;
            $dy = $to->y - $from->y;
            $dz = $to->z - $from->z;
            $length = max(0.001, sqrt($dx * $dx + $dy * $dy + $dz * $dz));
            $motion = new Vector3(($dx / $length) * 0.62, ($dy / $length) * 0.62 + 0.12, ($dz / $length) * 0.62);
        }
        $potion = new SplashPotion(
            new Location($from->x, $from->y, $from->z, $bot->getWorld(), $bot->getLocation()->yaw, $bot->getLocation()->pitch),
            $bot,
            PotionType::STRONG_HEALING()
        );
        $potion->setMotion($motion);
        $potion->spawnToAll();
        return $potion;
    }

    private function findHealingTarget(array $meta) : ?Living{
        $bot = $meta["entity"];
        $role = $meta["role"];
        $ownRatio = $bot->getHealth() / max(1, $bot->getMaxHealth());
        if($ownRatio <= 0.48 && $this->hasHealingPotion($bot)){
            return $bot;
        }

        $candidates = [];
        if($meta["team"] === "blue" && $this->match !== null){
            $player = $this->match["player"];
            if($player->isAlive() && $player->getWorld() === $bot->getWorld() && $this->ticks >= (int)($this->match["nextPlayerHeal"] ?? 0)){
                $playerRatio = $player->getHealth() / max(1, $player->getMaxHealth());
                if($role === BotRole::SUPPORT && $playerRatio <= 0.76 && $this->hasHealingPotion($bot)){return $player;}
                $candidates[] = $player;
            }
        }
        foreach($this->bots as $other){
            if($other["team"] === $meta["team"] && $other["entity"] !== $bot && !$other["entity"]->isClosed() && $other["entity"]->isAlive()){
                $candidates[] = $other["entity"];
            }
        }

        $best = null;
        $bestScore = INF;
        foreach($candidates as $candidate){
            $ratio = $candidate->getHealth() / max(1, $candidate->getMaxHealth());
            $threshold = $role === BotRole::SUPPORT ? 0.82 : 0.40;
            if($ratio >= $threshold){
                continue;
            }
            $distanceSquared = $bot->getPosition()->distanceSquared($candidate->getPosition());
            if($distanceSquared > 14.0 * 14.0){
                continue;
            }
            $score = ($ratio * 10.0) + (sqrt($distanceSquared) * 0.12);
            if($score < $bestScore){
                $bestScore = $score;
                $best = $candidate;
            }
        }
        return $best;
    }

    private function findTarget(array $meta) : ?Living{
        if($this->match === null){
            return null;
        }
        $bot = $meta["entity"];
        $candidates = [];
        if($meta["team"] === "blue"){
            foreach($this->bots as $other){
                if($other["team"] === "red" && $other["entity"]->isAlive() && !$other["entity"]->isClosed() && $other["entity"]->getWorld() === $bot->getWorld()){
                    $candidates[] = $other["entity"];
                }
            }
        }else{
            $player = $this->match["player"];
            if($player->isAlive() && $player->getWorld() === $bot->getWorld()){
                $candidates[] = $player;
            }
            foreach($this->bots as $other){
                if($other["team"] === "blue" && $other["entity"]->isAlive() && !$other["entity"]->isClosed() && $other["entity"]->getWorld() === $bot->getWorld()){
                    $candidates[] = $other["entity"];
                }
            }
        }

        $best = null;
        $bestScore = INF;
        foreach($candidates as $candidate){
            $distanceSquared = $bot->getPosition()->distanceSquared($candidate->getPosition());
            $ratio = $candidate->getHealth() / max(1, $candidate->getMaxHealth());
            $nearestAllyDistance = $this->getNearestAllyDistance($candidate, $meta);
            $assignedAllies = $this->tickTargetAssignments[$candidate->getId()] ?? 0;
            $score = BotTargetScorer::score($meta["role"], $distanceSquared, $ratio, $nearestAllyDistance, $assignedAllies);
            if(count($candidates) > 2 && $assignedAllies >= 2){
                $score += 90.0;
            }
            if($score < $bestScore){
                $bestScore = $score;
                $best = $candidate;
            }
        }
        return $best;
    }

    private function getNearestAllyDistance(Living $candidate, array $meta) : float{
        $team = $meta["team"];
        $bot = $meta["entity"];
        $nearest = INF;
        if($team === "blue" && $this->match !== null){
            $player = $this->match["player"];
            if($player->isAlive() && $player->getWorld() === $candidate->getWorld()){
                $nearest = min($nearest, sqrt($candidate->getPosition()->distanceSquared($player->getPosition())));
            }
        }
        foreach($this->bots as $other){
            if($other["team"] !== $team || $other["entity"] === $bot || $other["entity"]->isClosed() || !$other["entity"]->isAlive()){
                continue;
            }
            $ally = $other["entity"];
            if($ally->getWorld() !== $candidate->getWorld()){
                continue;
            }
            $nearest = min($nearest, sqrt($candidate->getPosition()->distanceSquared($ally->getPosition())));
        }
        return is_finite($nearest) ? $nearest : 32.0;
    }

    private function hasLineOfSight(Living $from, Living $to) : bool{
        $a = $from->getEyePos();
        $b = $to->getEyePos();
        $dx = $b->x - $a->x;
        $dy = $b->y - $a->y;
        $dz = $b->z - $a->z;
        $distance = sqrt($dx * $dx + $dy * $dy + $dz * $dz);
        $steps = (int) ceil($distance * 2.0);
        for($i = 1; $i < $steps; ++$i){
            $t = $i / $steps;
            if($from->getWorld()->getBlockAt((int) floor($a->x + $dx * $t), (int) floor($a->y + $dy * $t), (int) floor($a->z + $dz * $t))->isSolid()){
                return false;
            }
        }
        return true;
    }

    private function hasCriticalTeammateNearby(Human $bot, string $team) : bool{
        $allies = [];
        if($team === "blue" && $this->match !== null){
            $allies[] = $this->match["player"];
        }
        foreach($this->bots as $other){
            if($other["team"] === $team && $other["entity"] !== $bot && !$other["entity"]->isClosed() && $other["entity"]->isAlive()){
                $allies[] = $other["entity"];
            }
        }
        foreach($allies as $ally){
            if(!$ally->isAlive() || $ally->getWorld() !== $bot->getWorld()){
                continue;
            }
            $ratio = $ally->getHealth() / max(1, $ally->getMaxHealth());
            if($ratio > 0.65){
                continue;
            }
            if($bot->getPosition()->distanceSquared($ally->getPosition()) <= 14.0 * 14.0){
                return true;
            }
        }
        return false;
    }

    private function tryBotSetSkill(Human $bot,string $team):bool{
        $set=\Network\Core\Gear\CosmicArmorSetService::getEquippedSet($bot);
        if($set===null){return false;}
        $targets=[];
        foreach($this->bots as $other){
            if($other["team"]!==$team && !$other["entity"]->isClosed() && $other["entity"]->isAlive() && $other["entity"]->getWorld()===$bot->getWorld() && $other["entity"]->getPosition()->distanceSquared($bot->getPosition())<=36.0){
                $targets[]=$other["entity"];
            }
        }
        if($team==="red" && $this->match!==null){
            $player=$this->match["player"];
            if($player->isAlive() && $player->getWorld()===$bot->getWorld() && $player->getPosition()->distanceSquared($bot->getPosition())<=36.0){$targets[]=$player;}
        }
        if($targets===[] && !in_array($set,["dimensional_traveler","supreme","koth","yeti"],true)){return false;}
        switch($set){
            case "phantom":
                foreach($targets as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,3.0));$target->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::SLOWNESS(),60,1));}
                break;
            case "yeti":
                $bot->setHealth(min($bot->getMaxHealth(),$bot->getHealth()+6.0));
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::SPEED(),100,1));
                foreach($targets as $target){$this->pushSkillTarget($bot,$target,0.9,0.35);}
                break;
            case "engineer":
                foreach($targets as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,3.5));$target->setOnFire(3);$this->pushSkillTarget($bot,$target,0.6,0.2);}
                break;
            case "dimensional_traveler":
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::SPEED(),120,2));
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::INVISIBILITY(),50,0));
                break;
            case "dragon_slayer":
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::FIRE_RESISTANCE(),160,0));
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::STRENGTH(),80,0));
                foreach($targets as $target){$target->setOnFire(4);$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,2.5));}
                break;
            case "ranger":
                foreach($targets as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,2.0));$target->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::GLOWING(),100,0));$target->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::SLOWNESS(),60,0));}
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::SPEED(),100,1));
                break;
            case "mother_of_yijki":
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::REGENERATION(),100,1));
                foreach($targets as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,4.0));$target->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::SLOWNESS(),80,1));$this->pushSkillTarget($bot,$target,1.0,0.4);}
                break;
            case "supreme":
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::STRENGTH(),120,1));
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::SPEED(),120,1));
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::REGENERATION(),100,1));
                break;
            case "koth":
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::RESISTANCE(),120,1));
                $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::STRENGTH(),100,0));
                foreach($targets as $target){$target->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::SLOWNESS(),100,1));}
                break;
        }
        return true;
    }

    private function pushSkillTarget(Human $source,Living $target,float $horizontal,float $vertical):void{
        $dx=$target->getPosition()->x-$source->getPosition()->x;
        $dz=$target->getPosition()->z-$source->getPosition()->z;
        $length=max(0.001,sqrt($dx*$dx+$dz*$dz));
        $target->setMotion(new Vector3(($dx/$length)*$horizontal,$vertical,($dz/$length)*$horizontal));
    }
    public function onEntityDamage(EntityDamageEvent $event) : void{
        if($event->getCause() === EntityDamageEvent::CAUSE_FALL && isset($this->bots[$event->getEntity()->getId()])){
            $event->cancel();
        }
    }

    private function applyPvPKnockback(EntityDamageByEntityEvent $event) : void{
        $event->setKnockBack(max(0.0, (float) $this->plugin->getConfig()->getNested("pvp.knockback.horizontal", self::PVP_KNOCKBACK)));
        $event->setVerticalKnockBackLimit(max(0.0, (float) $this->plugin->getConfig()->getNested("pvp.knockback.vertical-limit", self::PVP_VERTICAL_LIMIT)));
        $event->setAttackCooldown(max(1, (int) $this->plugin->getConfig()->getNested("pvp.knockback.attack-cooldown-ticks", self::PVP_ATTACK_COOLDOWN)));
    }

    public function onDamage(EntityDamageByEntityEvent $event) : void{
        $match = $this->match;
        if($match === null){
            return;
        }
        $damager = $event->getDamager();
        $victim = $event->getEntity();
        if($damager === $match["player"] && isset($this->bots[$victim->getId()])){
            $this->bots[$victim->getId()]["tendencies"]->recordAttack();
        }
        $damagerTeam = $damager instanceof Player && $damager === $match["player"] ? "blue" : ($this->bots[$damager?->getId()]["team"] ?? null);
        $victimTeam = $victim instanceof Player && $victim === $match["player"] ? "blue" : ($this->bots[$victim->getId()]["team"] ?? null);
        if($damagerTeam !== null && $victimTeam !== null && $damagerTeam === $victimTeam){
            $event->cancel();
            return;
        }
        if($damagerTeam !== null && $victimTeam !== null && $damagerTeam !== $victimTeam){
            $this->applyPvPKnockback($event);
        }
    }

    public function onBotDeath(EntityDeathEvent $event) : void{
        $entity = $event->getEntity();
        $id = $entity->getId();
        if(!isset($this->bots[$id])){
            return;
        }
        $event->setDrops([]);
        $event->setXpDropAmount(0);
        $team = $this->bots[$id]["team"];
        unset($this->bots[$id]);
        if($team === "red" && !$this->hasLivingTeam("red")){
            $this->finish(true, ($this->match["temporaryFactionWar"]??false) ? "§aFACTION WAR VICTORY! All ten enemy fighters were eliminated." : "§aVICTORY! Your squad eliminated all five enemy bots.");
        }
    }

    private function hasLivingTeam(string $team) : bool{
        foreach($this->bots as $meta){
            if($meta["team"] === $team && !$meta["entity"]->isClosed() && $meta["entity"]->isAlive()){
                return true;
            }
        }
        return false;
    }

    public function onPlayerDeath(PlayerDeathEvent $event) : void{
        if($this->match === null || $event->getPlayer() !== $this->match["player"]){
            return;
        }
        $player = $event->getPlayer();
        $uuid = $player->getUniqueId()->toString();
        $snapshot = $this->match["snapshot"];
        $event->setKeepInventory(true);
        $event->setDrops([]);
        $event->setXpDropAmount(0);
        $event->setDeathMessage("");
        $this->finish(false, "§cDEFEAT! Your squad was overrun.");
        $this->pendingRestore[$uuid] = $snapshot;
    }

    public function onPlayerRespawn(PlayerRespawnEvent $event) : void{
        $player = $event->getPlayer();
        $uuid = $player->getUniqueId()->toString();
        $snapshot = $this->pendingRestore[$uuid] ?? null;
        if(!$snapshot instanceof PlayerStateSnapshot){
            return;
        }
        unset($this->pendingRestore[$uuid]);
        $event->setRespawnPosition($snapshot->getPosition());
        $this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player, $snapshot) : void{
            if($player->isConnected()){
                $snapshot->restore($player);
            }
        }), 1);
    }

    public function onQuit(PlayerQuitEvent $event) : void{
        $uuid = $event->getPlayer()->getUniqueId()->toString();
        unset($this->pendingStarts[$uuid], $this->pendingRestore[$uuid]);
        if($this->match !== null && $this->match["player"] === $event->getPlayer()){
            $this->finish(false, "");
        }
    }

    public function stop(Player $player) : void{
        $uuid=$player->getUniqueId()->toString();
        if(isset($this->pendingStarts[$uuid])){unset($this->pendingStarts[$uuid]);$player->sendMessage("§eTeam arena preparation cancelled.");return;}
        if($this->match===null||$this->match["player"]!==$player){$player->sendMessage("§cYou are not in a team battle.");return;}
        $this->finish(false,"§eYou left the temporary battle. Your original inventory and location have been restored.");
    }

    public function stopTemporaryWar(Player $sender):void{
        if($this->match===null||!($this->match["temporaryFactionWar"]??false)){
            $sender->sendMessage("§cNo temporary faction war is running.");return;
        }
        $this->finish(false,"§eTemporary faction war stopped. Your inventory and location are restored.");
        $sender->sendMessage("§aTemporary fighters and battlefield loot cleaned up.");
    }

    public function isFriendlyTestWarEntityPair(\pocketmine\entity\Entity $attacker,\pocketmine\entity\Entity $victim):bool{
        if($this->match===null||!($this->match["temporaryFactionWar"]??false)){return false;}
        $teamOf=function(\pocketmine\entity\Entity $entity):?string{
            if($entity===$this->match["player"]){return "blue";}
            return $this->bots[$entity->getId()]["team"]??null;
        };
        $a=$teamOf($attacker);$b=$teamOf($victim);
        return $a!==null && $b!==null && $a===$b;
    }

    public function isFriendlyTestWarPlayerPair(Player $attacker,Player $victim):bool{
        return $this->isFriendlyTestWarEntityPair($attacker,$victim);
    }

    private function finish(bool $won,string $message):void{
        if($this->match===null){return;}
        $match=$this->match;
        $this->match=null;
        foreach($this->bots as $meta){
            $entity=$meta["entity"];
            if(!$entity->isClosed()){$entity->close();}
        }
        $this->bots=[];
        if(($match["temporaryFactionWar"]??false) && isset($match["center"]) && $match["center"] instanceof Vector3){
            foreach($match["world"]->getEntities() as $entity){
                if($entity instanceof ItemEntity && $entity->getPosition()->distanceSquared($match["center"])<=64.0*64.0){
                    $entity->close();
                }
            }
        }
        $player=$match["player"];
        if($player->isConnected()){
            if($message!==""){$player->sendMessage($message);}
            if($won && !($match["temporaryFactionWar"]??false)){
                $player->sendMessage("§7Difficulty: §f".strtoupper($match["difficulty"]->value)." §8| §7Run it back with §f/practice team ".$match["difficulty"]->value);
            }
            if($player->isAlive()){$match["snapshot"]->restore($player);}
            if($match["temporaryFactionWar"]??false){
                $this->plugin->getServer()->broadcastMessage("§6[TEMP FACTION WAR] §eEvent ended. No faction, season or economy records were changed.");
            }
        }
        if($this->task!==null){$this->task->cancel();$this->task=null;}
    }
    public function smokeTest() : bool{
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("bot-arena");
        $spawn = $world->getSpawnLocation();
        $chunkX = $spawn->getFloorX() >> 4;
        $chunkZ = $spawn->getFloorZ() >> 4;
        if(!$world->isChunkPopulated($chunkX, $chunkZ)){
            $world->orderChunkPopulation($chunkX, $chunkZ, null)->onCompletion(
                function() use ($world) : void{ $this->performTeamNpcSmokeTest($world); },
                function() : void{ $this->plugin->getLogger()->error("Team NPC smoke test could not generate arena terrain."); }
            );
            return false;
        }
        $this->performTeamNpcSmokeTest($world);
        return true;
    }

    private function performTeamNpcSmokeTest(World $world) : void{
        $center = PracticeArenaBuilder::buildPractice($world);
        $spawn = $world->getSafeSpawn($center);
        $profile = $this->plugin->getBotProfiles()->get("casual");
        $created = [];
        $roles = [
            ["blue", BotRole::ATTACKER],
            ["blue", BotRole::DEFENDER],
            ["blue", BotRole::SUPPORT],
            ["blue", BotRole::TANK],
            ["red", BotRole::ATTACKER],
            ["red", BotRole::ATTACKER],
            ["red", BotRole::DEFENDER],
            ["red", BotRole::SUPPORT],
            ["red", BotRole::TANK]
        ];
        try{
            foreach($roles as $index => [$team, $role]){
                $x = $spawn->x + ($team === "blue" ? 4.0 : -4.0);
                $z = $spawn->z + (($index % 5) - 2) * 2.0;
                $label = $team === "blue" ? "§aALLY" : "§cENEMY";
                $created[] = $this->spawnBot($world, $x, $spawn->y, $z, $label, $team, $role, $profile);
            }
            if(count($created) !== 9 || count(array_filter($this->bots, static fn(array $bot) : bool => $bot["team"] === "blue")) !== 4
                || count(array_filter($this->bots, static fn(array $bot) : bool => $bot["team"] === "red")) !== 5){
                throw new RuntimeException("Team roster did not contain four allies and five enemies");
            }
            $navigationPath = BotPathfinder::findWorldPath($world, $created[0]->getPosition(), $created[4]->getPosition(), 8, 140);
            if($navigationPath === []){
                throw new RuntimeException("World-backed A* pathfinder could not find a route across the practice arena");
            }

            $healer = $created[2];
            $healTarget = $created[1];
            $potion = $this->throwHealingPotion($healer, $healTarget);
            if(!$potion instanceof SplashPotion || $potion->isClosed() || $potion->getWorld() !== $world){
                throw new RuntimeException("Team healing routine failed to consume and spawn a splash healing potion");
            }
            $potion->close();

            $kbEvent = new EntityDamageByEntityEvent($created[0], $created[4], EntityDamageEvent::CAUSE_ENTITY_ATTACK, 4.0, [], 0.1);
            $this->applyPvPKnockback($kbEvent);
            $expectedKb = (float) $this->plugin->getConfig()->getNested("pvp.knockback.horizontal", self::PVP_KNOCKBACK);
            $expectedVertical = (float) $this->plugin->getConfig()->getNested("pvp.knockback.vertical-limit", self::PVP_VERTICAL_LIMIT);
            $expectedCooldown = (int) $this->plugin->getConfig()->getNested("pvp.knockback.attack-cooldown-ticks", self::PVP_ATTACK_COOLDOWN);
            if(abs($kbEvent->getKnockBack() - $expectedKb) > 0.0001
                || abs($kbEvent->getVerticalKnockBackLimit() - $expectedVertical) > 0.0001
                || $kbEvent->getAttackCooldown() !== $expectedCooldown){
                throw new RuntimeException("Team PvP knockback configuration did not apply to damage events");
            }
        }finally{
            foreach($created as $bot){
                if(!$bot->isClosed()){
                    $bot->close();
                }
            }
            $this->bots = [];
        }
        $this->plugin->getLogger()->info("Team NPC smoke test passed: four allied roles and five enemy roles spawned and despawned cleanly.");
    }

    public function restoreAll() : void{
        if($this->match !== null){
            $this->finish(false, "");
        }
        $this->pendingStarts = [];
        $this->pendingRestore = [];
        if($this->task !== null){
            $this->task->cancel();
            $this->task = null;
        }
    }
}
