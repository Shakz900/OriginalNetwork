<?php

declare(strict_types=1);

namespace Network\Core\Bots;

use Network\Core\Main;
use Network\Core\World\PracticeArenaBuilder;
use Network\Core\Practice\NoDebuffKit;
use Network\Core\Practice\PlayerStateSnapshot;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerRespawnEvent;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskHandler;
use pocketmine\world\Position;
use RuntimeException;
use Throwable;

final class BotMatchService{

    /** @var array<string, array{player: Player, snapshot: PlayerStateSnapshot, bot: Human, profile: BotProfile, nextAttack: int, nextHeal: int, brain: BotCombatBrain, tendencies: PlayerTendencyTracker}> */
    private array $matches = [];
    /** @var array<string, true> */
    private array $pendingStarts = [];
    private ?TaskHandler $task = null;
    private int $ticks = 0;
    private NoDebuffKit $kit;

    public function __construct(private Main $plugin){
        $this->kit = new NoDebuffKit();
    }

    public function start(Player $player, string $difficulty, bool $derp = false) : void{
        $uuid = $player->getUniqueId()->toString();
        if(isset($this->matches[$uuid]) || isset($this->pendingStarts[$uuid]) || $this->plugin->getBotTeamMatches()->isBusy($player) || $this->plugin->getPracticeMatches()->isInMatch($player) || $this->plugin->getFactionCampaign()->isRaiding($player)){
            $player->sendMessage("§cLeave your current match before starting a bot duel.");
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
            $spawn = $derp ? PracticeArenaBuilder::getDerpCenter($world) : $world->getSpawnLocation();
            $chunkX = $spawn->getFloorX() >> 4;
            $chunkZ = $spawn->getFloorZ() >> 4;

            if(!$world->isChunkPopulated($chunkX, $chunkZ)){
                $this->pendingStarts[$uuid] = true;
                $player->sendMessage("§ePreparing the bot arena terrain... your inventory has not been changed.");
                $world->orderChunkPopulation($chunkX, $chunkZ, null)->onCompletion(
                    function() use ($player, $profile, $snapshot, $world, $uuid, $derp) : void{
                        if(!isset($this->pendingStarts[$uuid])){
                            return;
                        }
                        unset($this->pendingStarts[$uuid]);
                        if($player->isConnected()){
                            $this->beginMatch($player, $profile, $snapshot, $world, $derp);
                        }
                    },
                    function() use ($player, $uuid) : void{
                        unset($this->pendingStarts[$uuid]);
                        if($player->isConnected()){
                            $player->sendMessage("§cBot arena terrain could not be generated. No items were changed.");
                        }
                    }
                );
                return;
            }
            $this->beginMatch($player, $profile, $snapshot, $world, $derp);
        }catch(Throwable $exception){
            unset($this->pendingStarts[$uuid]);
            $this->plugin->getLogger()->error("Could not prepare bot duel: " . $exception->getMessage());
            $player->sendMessage("§cBot duel could not start. Your inventory and position were left unchanged.");
        }
    }

    private function beginMatch(Player $player, BotProfile $profile, PlayerStateSnapshot $snapshot, \pocketmine\world\World $world, bool $derp = false) : void{
        $uuid = $player->getUniqueId()->toString();
        if(!$player->isConnected() || isset($this->matches[$uuid])){
            return;
        }
        $bot = null;
        try{
            if($derp){
                $center = $world->getSafeSpawn(PracticeArenaBuilder::getDerpCenter($world));
                $playerLocation = PracticeArenaBuilder::buildDerpArena($world, $center);
                $botLocation = new Location($playerLocation->x + 1.0, $playerLocation->y, $playerLocation->z, $world, -90.0, 0.0);
            }else{
                $spawn = PracticeArenaBuilder::buildPractice($world);
                $playerLocation = new Position($spawn->x + 4.0, $spawn->y, $spawn->z, $world);
                $botLocation = new Location($spawn->x - 4.0, $spawn->y, $spawn->z, $world, -90.0, 0.0);
            }
            $this->kit->apply($player);
            if(!$player->teleport($playerLocation, 90.0, 0.0)){
                throw new RuntimeException("Player could not be moved to the bot arena");
            }

            $bot = new BotHuman($botLocation, self::createBotSkin());
            $bot->setSprinting(true);
            $bot->setNameTag(($derp ? "§6DERP " : "§c") . strtoupper($profile->difficulty->value) . " BOT");
            $bot->setNameTagVisible(true);
            $bot->setNameTagAlwaysVisible(true);
            $bot->getInventory()->setItem(0, \pocketmine\item\VanillaItems::DIAMOND_SWORD());
            $bot->getInventory()->setItem(1, \pocketmine\item\VanillaItems::ENDER_PEARL()->setCount(16));
            for($slot = 2; $slot <= 5; ++$slot){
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
            $bot->setHealth((float) $bot->getMaxHealth());
            $bot->spawnToAll();

            $this->matches[$uuid] = [
                "player" => $player,
                "snapshot" => $snapshot,
                "bot" => $bot,
                "profile" => $profile,
                "nextAttack" => max(2, (int) ceil($profile->reactionMs / 50)),
                "nextHeal" => 0,
                "brain" => new BotCombatBrain(),
                "tendencies" => new PlayerTendencyTracker()
            ];
            $this->ensureTask();
            $player->sendMessage(($derp ? "§6DERP PVP" : "§bBOT DUEL") . " §7| §fYou are fighting a §e" . strtoupper($profile->difficulty->value) . "§f bot.");
            $player->sendMessage("§7Classic NoDebuff kit. Win the duel to claim your result. Use §f/practice bot stop §7to leave.");
        }catch(Throwable $exception){
            if($bot instanceof Human && !$bot->isClosed()){
                $bot->close();
            }
            $snapshot->restore($player);
            $this->plugin->getLogger()->error("Could not start bot duel: " . $exception->getMessage());
            $player->sendMessage("§cBot duel could not start. Your previous inventory and position were restored.");
        }
    }

    public static function createBotSkin() : Skin{
        $pixels = "";
        for($y = 0; $y < 64; ++$y){
            for($x = 0; $x < 64; ++$x){
                $isCloth = ($y >= 20 && $y < 48);
                $r = $isCloth ? 32 : 194;
                $g = $isCloth ? 105 : 151;
                $b = $isCloth ? 190 : 112;
                if(($x + $y) % 11 === 0){
                    $r = max(0, $r - 12);
                    $g = max(0, $g - 12);
                    $b = max(0, $b - 12);
                }
                $pixels .= chr($r) . chr($g) . chr($b) . chr(255);
            }
        }
        return new Skin("originalnetwork_bot", $pixels);
    }

    private function ensureTask() : void{
        if($this->task === null){
            $this->task = $this->plugin->getScheduler()->scheduleRepeatingTask(
                new ClosureTask(function() : void{ $this->tick(); }),
                2
            );
        }
    }

    private function tick() : void{
        $this->ticks += 2;
        foreach(array_keys($this->matches) as $uuid){
            $match = $this->matches[$uuid] ?? null;
            if($match === null){
                continue;
            }
            $player = $match["player"];
            $bot = $match["bot"];
            if(!$player->isConnected() || $bot->isClosed() || !$bot->isAlive()){
                if(!$bot->isClosed()){
                    $bot->close();
                }
                if($player->isConnected()){
                    $this->finish($uuid, false, "§cBot duel ended.");
                }else{
                    unset($this->matches[$uuid]);
                }
                continue;
            }
            $this->think($uuid, $match);
        }
        if($this->matches === [] && $this->task !== null){
            $this->task->cancel();
            $this->task = null;
        }
    }

    private function think(string $uuid, array $match) : void{
        $player = $match["player"];
        $bot = $match["bot"];
        $profile = $match["profile"];
        if(!$bot->isSprinting()){$bot->setSprinting(true);}
        if(!$player->isAlive() || $player->getWorld() !== $bot->getWorld()){return;}
        $dx = $player->getPosition()->x - $bot->getPosition()->x;
        $dz = $player->getPosition()->z - $bot->getPosition()->z;
        $distance = sqrt($dx * $dx + $dz * $dz);
        $length = max(0.001, $distance);
        $nx = $dx / $length;
        $nz = $dz / $length;
        $healthRatio = $bot->getHealth() / max(1.0, $bot->getMaxHealth());
        $playerHealthRatio = $player->getHealth() / max(1.0, $player->getMaxHealth());
        $lastOpponentHealth = (float) ($match["lastOpponentHealth"] ?? $player->getHealth());
        if($player->getHealth() > $lastOpponentHealth + 0.25){$match["tendencies"]->recordHeal();}
        $match["lastOpponentHealth"] = $player->getHealth();
        $lineOfSight = $this->hasLineOfSight($bot, $player);
        $hasPotion = $this->hasHealingPotion($bot);
        $snapshot = new CombatSnapshot($distance, $healthRatio, $playerHealthRatio, $hasPotion,
            $this->ticks >= (int) $match["nextHeal"], $lineOfSight);
        $action = $match["brain"]->decide($profile, $snapshot, $match["tendencies"]);
        $bot->setRotation(rad2deg(atan2(-$nx, $nz)), 0.0);
        if($action === BotAction::HEAL && $hasPotion && $this->ticks >= (int) $match["nextHeal"]){
            if($this->throwHealingPotion($bot)){
                $match["nextHeal"] = $this->ticks + 80;
            }
        }
        if($this->ticks > 0 && $this->ticks % 80 === ((int) $bot->getId() % 80)){
            $match["strafeSide"] = -((float) ($match["strafeSide"] ?? 1.0));
        }
        $side = (float) ($match["strafeSide"] ?? 1.0);
        $preferredDistance = 2.65;
        $verticalMotion = $bot->getMotion()->y;
        $movement = BotMovementPlanner::calculate($action, $distance, $profile->movementSkill, $nx, $nz, $side, $preferredDistance);
        $moveX = $movement["x"];
        $moveZ = $movement["z"];
        $world = $bot->getWorld();
        $feetX = (int) floor($bot->getPosition()->x + $moveX * 1.5);
        $feetY = (int) floor($bot->getPosition()->y);
        $feetZ = (int) floor($bot->getPosition()->z + $moveZ * 1.5);
        $blocked = $world->getBlockAt($feetX, $feetY, $feetZ)->isSolid()
            || $world->getBlockAt($feetX, $feetY + 1, $feetZ)->isSolid();
        if(!$lineOfSight || $blocked){
            if($this->ticks >= (int) ($match["nextPathTick"] ?? 0)){
                $goal = ($action === BotAction::RETREAT || $action === BotAction::HEAL)
                    ? new Vector3($bot->getPosition()->x - $nx * 6.0, $bot->getPosition()->y, $bot->getPosition()->z - $nz * 6.0)
                    : $player->getPosition();
                $path = BotPathfinder::findWorldPath($world, $bot->getPosition(), $goal, 8, 140);
                $match["pathWaypoint"] = $path[0] ?? null;
                $match["nextPathTick"] = $this->ticks + 10;
            }
            $waypoint = $match["pathWaypoint"] ?? null;
            if(is_array($waypoint)){
                $wx = $waypoint[0] + 0.5 - $bot->getPosition()->x;
                $wz = $waypoint[2] + 0.5 - $bot->getPosition()->z;
                $wd = sqrt($wx * $wx + $wz * $wz);
                if($wd > 0.45){
                    $speed = 0.38 + ($profile->movementSkill * 0.10);
                    $moveX = ($wx / $wd) * $speed;
                    $moveZ = ($wz / $wd) * $speed;
                    if($waypoint[1] > $bot->getPosition()->y + 0.45){$verticalMotion = max($verticalMotion, 0.42);}
                }else{$match["pathWaypoint"] = null;$match["nextPathTick"] = $this->ticks;}
            }elseif($blocked){$moveX = -$nz * $side * 0.30;$moveZ = $nx * $side * 0.30;}
        }
        $bot->setMotion(new Vector3($moveX, $verticalMotion, $moveZ));
        if($distance >= 10.0 && $distance <= 24.0 && $this->ticks >= (int) ($match["nextPearl"] ?? 0)){
            $pearl = $bot->getInventory()->getItem(1);
            if(!$pearl->isNull() && $pearl->getTypeId() === \pocketmine\item\VanillaItems::ENDER_PEARL()->getTypeId() && $pearl->getCount() > 0){
                $pearl->setCount($pearl->getCount() - 1);
                $bot->getInventory()->setItem(1, $pearl->getCount() > 0 ? $pearl : \pocketmine\item\VanillaItems::AIR());
                $from = $bot->getEyePos();$to = $player->getEyePos();
                $vx = $to->x - $from->x;$vy = $to->y - $from->y;$vz = $to->z - $from->z;
                $vl = max(0.001, sqrt($vx * $vx + $vy * $vy + $vz * $vz));
                $projectile = new \pocketmine\entity\projectile\EnderPearl(
                    new Location($from->x, $from->y, $from->z, $world, $bot->getLocation()->yaw, $bot->getLocation()->pitch), $bot);
                $projectile->setMotion(new Vector3(($vx / $vl) * 1.35, ($vy / $vl) * 1.35 + 0.16, ($vz / $vl) * 1.35));
                $projectile->spawnToAll();$match["nextPearl"] = $this->ticks + 100;
            }
        }
        if($lineOfSight && $distance <= $profile->rollReach() && $this->ticks >= (int) $match["nextAttack"]
            && in_array($action, [BotAction::ATTACK, BotAction::GUARD], true)){
            $match["nextAttack"] = $this->ticks + max(2, (int) ceil(20 / $profile->rollCps()));
            $damage = 3.0 + ($profile->aimAccuracy * 2.0);
            $event = new EntityDamageByEntityEvent($bot, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $damage, [], 0.34);
            $this->matches[$uuid] = $match;$player->attack($event);
        }
        $this->matches[$uuid] = $match;
    }

    private function hasHealingPotion(Human $bot) : bool{
        for($slot = 2; $slot <= 5; ++$slot){
            $item = $bot->getInventory()->getItem($slot);
            if(!$item->isNull() && $item instanceof \pocketmine\entity\projectile\SplashPotion
                && $item->getType() === \pocketmine\item\PotionType::STRONG_HEALING() && $item->getCount() > 0){return true;}
        }
        return false;
    }

    private function throwHealingPotion(Human $bot) : bool{
        for($slot = 2; $slot <= 5; ++$slot){
            $item = $bot->getInventory()->getItem($slot);
            if($item->isNull() || !$item instanceof \pocketmine\item\SplashPotion
                || $item->getType() !== \pocketmine\item\PotionType::STRONG_HEALING() || $item->getCount() <= 0){continue;}
            $item->setCount($item->getCount() - 1);
            $bot->getInventory()->setItem($slot, $item->getCount() > 0 ? $item : \pocketmine\item\VanillaItems::AIR());
            $from = $bot->getEyePos();
            $potion = new \pocketmine\entity\projectile\SplashPotion(
                new Location($from->x, $from->y, $from->z, $bot->getWorld(), $bot->getLocation()->yaw, $bot->getLocation()->pitch),
                $bot, \pocketmine\item\PotionType::STRONG_HEALING());
            $potion->setMotion(new Vector3(0.0, -0.45, 0.0));$potion->spawnToAll();return true;
        }
        return false;
    }

    private function hasLineOfSight(Human $from, Player $to) : bool{
        $a = $from->getEyePos();$b = $to->getEyePos();
        $dx = $b->x - $a->x;$dy = $b->y - $a->y;$dz = $b->z - $a->z;
        $steps = (int) ceil(sqrt($dx * $dx + $dy * $dy + $dz * $dz) * 2.0);
        for($i = 1; $i < $steps; ++$i){
            $t = $i / $steps;
            if($from->getWorld()->getBlockAt((int) floor($a->x + $dx * $t), (int) floor($a->y + $dy * $t), (int) floor($a->z + $dz * $t))->isSolid()){return false;}
        }
        return true;
    }
    public function smokeTest() : bool{
        $world = $this->plugin->getWorldRegistry()->ensureLoaded("bot-arena");
        $spawn = $world->getSpawnLocation();
        $chunkX = $spawn->getFloorX() >> 4;
        $chunkZ = $spawn->getFloorZ() >> 4;
        if(!$world->isChunkPopulated($chunkX, $chunkZ)){
            $this->plugin->getLogger()->info("Bot NPC smoke test queued while bot-arena spawn terrain generates.");
            $world->orderChunkPopulation($chunkX, $chunkZ, null)->onCompletion(
                function() use ($world) : void{
                    try{
                        $this->performNpcSmokeTest($world);
                    }catch(Throwable $exception){
                        $this->plugin->getLogger()->error("Bot NPC smoke test failed: " . $exception->getMessage());
                    }
                },
                function() : void{
                    $this->plugin->getLogger()->error("Bot NPC smoke test could not generate the arena spawn chunk.");
                }
            );
            return false;
        }
        $this->performNpcSmokeTest($world);
        return true;
    }

    private function performNpcSmokeTest(\pocketmine\world\World $world) : void{
        $spawn = $world->getSafeSpawn();
        $bot = new BotHuman(new Location($spawn->x, $spawn->y + 1.0, $spawn->z, $world, 0.0, 0.0), self::createBotSkin());
        try{
            $bot->setNameTag("§cNPC API TEST");
            $bot->setNameTagVisible(true);
            $bot->getInventory()->setItem(0, \pocketmine\item\VanillaItems::DIAMOND_SWORD());
            $bot->spawnToAll();
            if($bot->isClosed() || $bot->getWorld() !== $world){
                throw new RuntimeException("NPC entity failed its world registration check");
            }
        }finally{
            if(!$bot->isClosed()){
                $bot->close();
            }
        }
        $this->plugin->getLogger()->info("Bot NPC construction, skin, inventory, spawn and despawn smoke test passed.");
    }

    public function onDamage(EntityDamageByEntityEvent $event) : void{
        $victim = $event->getEntity();$attacker = $event->getDamager();
        foreach($this->matches as $match){
            if($victim === $match["bot"] && $attacker === $match["player"] && !$event->isCancelled()){
                $match["tendencies"]->recordAttack();return;
            }
        }
    }
    public function onEntityDamage(EntityDamageEvent $event) : void{
        if($event->getCause() !== EntityDamageEvent::CAUSE_FALL){
            return;
        }
        foreach($this->matches as $match){
            if($match["bot"] === $event->getEntity()){$event->cancel();return;}
        }
    }

    public function onBotDeath(EntityDeathEvent $event) : void{
        $entity = $event->getEntity();
        foreach($this->matches as $uuid => $match){
            if($match["bot"] === $entity){
                $event->setDrops([]);
                $event->setXpDropAmount(0);
                $this->finish($uuid, true, "§aYou defeated the " . strtoupper($match["profile"]->difficulty->value) . " bot!");
                return;
            }
        }
    }

    public function onPlayerDeath(PlayerDeathEvent $event) : void{
        $player = $event->getPlayer();
        $uuid = $player->getUniqueId()->toString();
        if(!isset($this->matches[$uuid])){
            return;
        }
        $event->setKeepInventory(true);
        $event->setDrops([]);
        $event->setXpDropAmount(0);
        $event->setDeathMessage("");
        $match = $this->matches[$uuid];
        $this->finish($uuid, false, "§cThe bot won this round. Queue up and run it back.");
        $this->pendingRestore[$uuid] = $match["snapshot"];
    }

    /** @var array<string, PlayerStateSnapshot> */
    private array $pendingRestore = [];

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
        unset($this->pendingStarts[$uuid]);
        if(isset($this->matches[$uuid])){
            $this->finish($uuid, false, "");
        }
        unset($this->pendingRestore[$uuid]);
    }

    public function isBusy(Player $player) : bool{
        $uuid = $player->getUniqueId()->toString();
        return isset($this->matches[$uuid]) || isset($this->pendingStarts[$uuid]);
    }

    public function stop(Player $player) : void{
        $uuid = $player->getUniqueId()->toString();
        if(isset($this->pendingStarts[$uuid])){
            unset($this->pendingStarts[$uuid]);
            $player->sendMessage("§eBot arena preparation cancelled.");
            return;
        }
        if(!isset($this->matches[$uuid])){
            $player->sendMessage("§cYou are not in a bot duel.");
            return;
        }
        $this->finish($uuid, false, "§eYou left the bot duel.");
    }

    private function finish(string $uuid, bool $won, string $message) : void{
        $match = $this->matches[$uuid] ?? null;
        if($match === null){
            return;
        }
        unset($this->matches[$uuid]);
        $bot = $match["bot"];
        if(!$bot->isClosed()){
            $bot->close();
        }
        $player = $match["player"];
        if($player->isConnected()){
            if($message !== ""){
                $player->sendMessage($message);
            }
            if($won){
                $player->sendMessage("§7Difficulty: §f" . strtoupper($match["profile"]->difficulty->value) . " §8| §7Use §f/practice bot <difficulty> §7to play again.");
            }
            if($player->isAlive()){
                $match["snapshot"]->restore($player);
            }
        }
    }

    public function restoreAll() : void{
        foreach(array_keys($this->matches) as $uuid){
            $this->finish($uuid, false, "");
        }
        $this->pendingRestore = [];
        $this->pendingStarts = [];
        if($this->task !== null){
            $this->task->cancel();
            $this->task = null;
        }
    }
}
