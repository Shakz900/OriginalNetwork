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

    /**
     * Single consumable-slot layout shared by 1v1 duels, team battles and
     * faction-war bots. Slot 0 weapon, 1 pearls, 2-5 healing splash,
     * 6-7 swiftness splash, 8 golden apples, 9 arrows / soul gem.
     * Every healing/pearl/speed/gapple helper must use these constants: the
     * old faction-war kit used a different layout (pearls 2, healing 3-6,
     * gapple 7, soul gem 8), so hasPearl/hasGapple/speed checks silently
     * never fired and the healing scan could touch the swiftness slot.
     */
    public const PEARL_SLOT = 1;
    /** @var list<int> */
    public const HEAL_SLOTS = [2, 3, 4, 5];
    /** @var list<int> */
    public const SPEED_SLOTS = [6, 7];
    public const GAPPLE_SLOT = 8;
    public const ARROW_SLOT = 9;

    /** @var array<string, array{player: Player, snapshot: PlayerStateSnapshot, bot: Human, profile: BotProfile, nextAttack: int, nextHeal: int, brain: BotCombatBrain, tendencies: PlayerTendencyTracker, personality: BotPersonality, nextPearl: int, nextSpeed: int, nextGapple: int, comboHits: int, lastComboTick: int, strafeSide: float, lastStrafeFlip: int, lowHealthTaunted: bool, opponentHealingUntil: int, opponentPearledUntil: int}> */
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
            self::applyDifficultyKit($bot, $profile);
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
                "tendencies" => new PlayerTendencyTracker(),
                // Reach/CPS are rolled once per match (re-rolled after each
                // swing), not every tick — per-tick re-rolls made the bot's
                // range and attack rate jitter chaotically.
                "reach" => $profile->rollReach(),
                "cps" => $profile->rollCps(),
                "lastAction" => null,
                "lastDistance" => null,
                "personality" => BotPersonality::forBot($profile->difficulty, $bot->getId()),
                "nextPearl" => 0,
                "nextSpeed" => 0,
                "nextGapple" => 0,
                "comboHits" => 0,
                "lastComboTick" => -1000,
                "strafeSide" => 1.0,
                "lastStrafeFlip" => 0,
                "lowHealthTaunted" => false,
                "opponentHealingUntil" => 0,
                "opponentPearledUntil" => 0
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

    // Distinct generated-skin roles. Every NPC previously shared the single
    // tan/blue bot skin from createBotSkin(); the palettes below are colour
    // and pattern variants of that same generated-skin approach (no copied
    // textures, no external skin files). FactionCampaignService and other
    // spawners can switch to createRoleSkin() per role when they are ready;
    // createBotSkin() still returns the original bot skin unchanged.
    public const ROLE_BOT = "bot";
    public const ROLE_CAPTAIN = "captain";
    public const ROLE_COMPANION = "companion"; // VoidLegion squad member
    public const ROLE_BOSS = "boss";
    public const ROLE_DEMON = "demon"; // Space Demon (KOTH / warzone)
    public const ROLE_MINER = "miner";
    public const ROLE_SCOUT = "scout";
    public const ROLE_TINKERER = "tinkerer";
    public const ROLE_ENCHANTER = "enchanter";
    public const ROLE_SHOPKEEPER = "shopkeeper";
    public const ROLE_SWEEPER = "sweeper"; // Ragkii, the spaceship sweeper

    public static function createBotSkin() : Skin{
        return self::createRoleSkin(self::ROLE_BOT);
    }

    /**
     * Distinct generated skin per NPC role. Unknown roles fall back to the
     * original bot skin so a typo can never break a spawn.
     */
    public static function createRoleSkin(string $role) : Skin{
        // [skin R,G,B, cloth R,G,B, shade modulus, shade amount,
        //  accent band [yStart, yEnd, R,G,B] | null,
        //  speckle [modulus, R,G,B] | null]
        $palettes = [
            self::ROLE_BOT => [[194, 151, 112], [32, 105, 190], 11, 12, null, null],
            // Crimson coat, gold trim — faction captains.
            self::ROLE_CAPTAIN => [[188, 142, 104], [168, 32, 42], 11, 12, [20, 23, 212, 175, 55], null],
            // Void purple robe, dark trim — VoidLegion companions.
            self::ROLE_COMPANION => [[210, 182, 150], [96, 44, 168], 7, 10, [20, 22, 60, 20, 110], null],
            // Dark obsidian cloth with ember speckles — warzone bosses
            // (wiki: Brood Mother, King Slime, Undead Assassin,
            // Plague Bloater, Yijki World Destroyer).
            self::ROLE_BOSS => [[110, 80, 60], [35, 35, 45], 7, 10, null, [13, 210, 30, 30]],
            // Void-purple skin, dark robe, arcane speckles — Space Demons
            // (wiki: buffed KOTH Space Demon zombies).
            self::ROLE_DEMON => [[148, 60, 180], [55, 18, 90], 9, 10, null, [17, 200, 40, 220]],
            // Bronze work apron, brass band, yellow hard-hat band.
            self::ROLE_MINER => [[194, 151, 112], [150, 95, 30], 11, 12, [8, 12, 230, 200, 60], null],
            // Green scout fatigues.
            self::ROLE_SCOUT => [[194, 151, 112], [45, 125, 55], 13, 12, null, null],
            // Bronze apron with brass trim — the Tinkerer.
            self::ROLE_TINKERER => [[194, 151, 112], [120, 72, 20], 11, 12, [20, 24, 200, 160, 60], null],
            // Arcane purple robe, gold trim, cyan star speckles — Enchanter.
            self::ROLE_ENCHANTER => [[205, 170, 140], [88, 40, 160], 9, 10, [20, 22, 220, 180, 60], [23, 150, 220, 255]],
            // Emerald trader's coat — the Shopkeeper.
            self::ROLE_SHOPKEEPER => [[190, 150, 110], [30, 140, 70], 13, 12, null, null],
            // Grey overalls, pale band — Ragkii the sweeper.
            self::ROLE_SWEEPER => [[180, 140, 105], [90, 90, 100], 11, 12, [20, 22, 200, 200, 200], null],
            // White robe, gold trim — the Cosmic Agent (screenshot:
            // big white name, "20 HP" in red below). Role id lives in
            // SpawnNpcService::ROLE_AGENT ("agent").
            "agent" => [[205, 175, 145], [235, 235, 235], 11, 12, [20, 22, 220, 180, 60], null],
        ];
        $palette = $palettes[$role] ?? $palettes[self::ROLE_BOT];
        return self::buildSkin($palette[0], $palette[1], $palette[2], $palette[3], $palette[4], $palette[5], $role);
    }

    /**
     * @param array{0: int, 1: int, 2: int} $skin   skin-tone RGB
     * @param array{0: int, 1: int, 2: int} $cloth  clothing RGB (rows y 20-47)
     * @param array{0: int, 1: int, 2: int, 3: int, 4: int}|null $band    [yStart, yEnd, R, G, B]
     * @param array{0: int, 1: int, 2: int, 3: int}|null $speckle [modulus, R, G, B]
     */
    private static function buildSkin(array $skin, array $cloth, int $shadeMod, int $shade, ?array $band, ?array $speckle, string $role) : Skin{
        $pixels = "";
        for($y = 0; $y < 64; ++$y){
            for($x = 0; $x < 64; ++$x){
                $isCloth = ($y >= 20 && $y < 48);
                $r = $isCloth ? $cloth[0] : $skin[0];
                $g = $isCloth ? $cloth[1] : $skin[1];
                $b = $isCloth ? $cloth[2] : $skin[2];
                if($band !== null && $y >= $band[0] && $y <= $band[1]){
                    $r = $band[2];
                    $g = $band[3];
                    $b = $band[4];
                }elseif($speckle !== null && ($x + 2 * $y) % $speckle[0] === 0){
                    $r = $speckle[1];
                    $g = $speckle[2];
                    $b = $speckle[3];
                }elseif(($x + $y) % $shadeMod === 0){
                    $r = max(0, $r - $shade);
                    $g = max(0, $g - $shade);
                    $b = max(0, $b - $shade);
                }
                $pixels .= chr($r) . chr($g) . chr($b) . chr(255);
            }
        }
        return new Skin("originalnetwork_" . $role, $pixels);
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
        if($player->getHealth() > $lastOpponentHealth + 0.25){
            $match["tendencies"]->recordHeal();
            $match["opponentHealingUntil"] = $this->ticks + 60;
        }
        $match["lastOpponentHealth"] = $player->getHealth();
        // Opponent movement tells: pulling away while hurt is a retreat, a
        // sudden >8 block jump is a pearl, closing fast while ahead is a rush.
        $lastDistance = $match["lastDistance"] ?? null;
        $opponentMovingAway = false;
        if($lastDistance !== null){
            if($distance > $lastDistance + 0.75 && $playerHealthRatio < 0.55){
                $match["tendencies"]->recordRetreat();
            }
            if($distance > $lastDistance + 8.0){
                $match["tendencies"]->recordPearl();
                $match["opponentPearledUntil"] = $this->ticks + 40;
            }
            if($distance < $lastDistance - 1.5 && $playerHealthRatio > $healthRatio){
                $match["tendencies"]->recordRush();
            }
            $opponentMovingAway = $distance > $lastDistance + 0.5;
        }
        $match["lastDistance"] = $distance;
        if($this->ticks - (int) ($match["lastComboTick"] ?? -1000) > 40){
            $match["comboHits"] = 0;
        }
        $lineOfSight = $this->hasLineOfSight($bot, $player);
        $hasPotion = $this->hasHealingPotion($bot);
        $snapshot = new CombatSnapshot($distance, $healthRatio, $playerHealthRatio, $hasPotion,
            $this->ticks >= (int) $match["nextHeal"], $lineOfSight, false,
            $this->ticks < (int) ($match["opponentHealingUntil"] ?? 0),
            $this->ticks < (int) ($match["opponentPearledUntil"] ?? 0),
            (int) ($match["comboHits"] ?? 0),
            self::hasPearl($bot), $this->ticks >= (int) ($match["nextPearl"] ?? 0),
            self::hasSpeedPotion($bot), $this->ticks >= (int) ($match["nextSpeed"] ?? 0),
            self::hasGapple($bot), $this->ticks >= (int) ($match["nextGapple"] ?? 0),
            $opponentMovingAway);
        $action = $match["brain"]->decide($profile, $snapshot, $match["tendencies"], BotRole::ATTACKER, $match["lastAction"] ?? null, $match["personality"] ?? null);
        $match["lastAction"] = $action;
        if($healthRatio < 0.25 && !($match["lowHealthTaunted"] ?? false)){
            $player->sendMessage("§c[BOT] " . BotTaunts::lowHealthLine());
            $match["lowHealthTaunted"] = true;
        }elseif($healthRatio > 0.5){
            $match["lowHealthTaunted"] = false;
        }
        $bot->setRotation(rad2deg(atan2(-$nx, $nz)), 0.0);
        if($action === BotAction::HEAL && $hasPotion && $this->ticks >= (int) $match["nextHeal"]){
            if($this->throwHealingPotion($bot)){
                $match["nextHeal"] = $this->ticks + 80;
            }
        }
        if($action === BotAction::SPEED && $this->ticks >= (int) ($match["nextSpeed"] ?? 0)){
            if(self::throwSpeedPotion($bot)){
                $match["nextSpeed"] = $this->ticks + 200;
            }
        }
        if($action === BotAction::GAPPLE && $this->ticks >= (int) ($match["nextGapple"] ?? 0)){
            if(self::eatGapple($bot)){
                $match["nextGapple"] = $this->ticks + 400;
            }
        }
        // Strafe direction is fight-reactive (flips on a whiff or when hit,
        // holds while landing shots); the timer is only a slow fallback so
        // a bot never circle-strafes one way for a whole fight.
        if($this->ticks - (int) ($match["lastStrafeFlip"] ?? 0) >= 200){
            $match["strafeSide"] = -((float) ($match["strafeSide"] ?? 1.0));
            $match["lastStrafeFlip"] = $this->ticks;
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
                $path = BotPathfinder::findWorldPath($world, $bot->getPosition(), $goal, 8, 1500);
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
        if($action === BotAction::PEARL && $this->ticks >= (int) ($match["nextPearl"] ?? 0)){
            // Escape pearl: blink away from the player. Gap-close pearl:
            // blink onto the player. The brain already gated range/health.
            if($healthRatio <= 0.30){
                $away = new Vector3($bot->getPosition()->x - $nx * 10.0, $bot->getPosition()->y + 1.0, $bot->getPosition()->z - $nz * 10.0);
                $thrown = self::throwPearl($bot, $away);
            }else{
                $thrown = self::throwPearl($bot, $player->getEyePos());
            }
            if($thrown){
                $match["nextPearl"] = $this->ticks + 100;
            }
        }
        if($lineOfSight && $distance <= (float) ($match["reach"] ?? $profile->rollReach()) && $this->ticks >= (int) $match["nextAttack"]
            && in_array($action, [BotAction::ATTACK, BotAction::GUARD, BotAction::PUNISH, BotAction::COMBO], true)){
            $interval = max(2, (int) ceil(20 / (int) ($match["cps"] ?? $profile->rollCps())));
            // A live combo attacks slightly faster — pressure while it lasts.
            if((int) ($match["comboHits"] ?? 0) >= 3){
                $interval = max(2, (int) ceil($interval * 0.85));
            }
            $match["nextAttack"] = $this->ticks + $interval;
            $match["reach"] = $profile->rollReach();
            $match["cps"] = $profile->rollCps();
            // Damage variance plus a crit roll scaled by aim: no two swings
            // hit for exactly the same flat number any more.
            $damage = 3.0 + ($profile->aimAccuracy * 2.0);
            $damage *= 0.9 + (random_int(0, 20) / 100.0);
            if(random_int(1, 100) <= (int) round($profile->aimAccuracy * 25.0)){
                $damage *= 1.5;
            }
            $event = new EntityDamageByEntityEvent($bot, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $damage, [], 0.34);
            $this->matches[$uuid] = $match;
            $player->attack($event);
            if(!isset($this->matches[$uuid])){
                return;
            }
            $match = $this->matches[$uuid];
            if(!$event->isCancelled()){
                ++$match["comboHits"];
                $match["lastComboTick"] = $this->ticks;
            }else{
                // Whiffed or blocked swing: combo over, switch strafe side.
                $match["comboHits"] = 0;
                $match["strafeSide"] = -((float) ($match["strafeSide"] ?? 1.0));
                $match["lastStrafeFlip"] = $this->ticks;
            }
        }
        if(isset($this->matches[$uuid])){
            $this->matches[$uuid] = $match;
        }
    }

    /**
     * Difficulty-scaled duel kit. Easy bots fight in iron with fewer
     * consumables; hard bots get full diamond and a stocked hotbar.
     */
    public static function applyDifficultyKit(Human $bot, BotProfile $profile) : void{
        $ironArmor = [
            0 => \pocketmine\item\VanillaItems::IRON_HELMET(),
            1 => \pocketmine\item\VanillaItems::IRON_CHESTPLATE(),
            2 => \pocketmine\item\VanillaItems::IRON_LEGGINGS(),
            3 => \pocketmine\item\VanillaItems::IRON_BOOTS()
        ];
        $diamondArmor = [
            0 => \pocketmine\item\VanillaItems::DIAMOND_HELMET(),
            1 => \pocketmine\item\VanillaItems::DIAMOND_CHESTPLATE(),
            2 => \pocketmine\item\VanillaItems::DIAMOND_LEGGINGS(),
            3 => \pocketmine\item\VanillaItems::DIAMOND_BOOTS()
        ];
        switch($profile->difficulty){
            case BotDifficulty::BEGINNER:
                $bot->getInventory()->setItem(0, \pocketmine\item\VanillaItems::IRON_SWORD());
                $bot->getArmorInventory()->setContents($ironArmor);
                self::stockConsumables($bot, 8, 2, 1, 2);
                break;
            case BotDifficulty::CASUAL:
                $bot->getInventory()->setItem(0, \pocketmine\item\VanillaItems::DIAMOND_SWORD());
                $bot->getArmorInventory()->setContents($ironArmor);
                self::stockConsumables($bot, 12, 3, 1, 3);
                break;
            case BotDifficulty::COMPETITIVE:
                $bot->getInventory()->setItem(0, \pocketmine\item\VanillaItems::DIAMOND_SWORD());
                $bot->getArmorInventory()->setContents($diamondArmor);
                self::stockConsumables($bot, 16, 4, 2, 4);
                break;
            case BotDifficulty::ADVANCED:
                $bot->getInventory()->setItem(0, \pocketmine\item\VanillaItems::DIAMOND_SWORD());
                $bot->getArmorInventory()->setContents($diamondArmor);
                self::stockConsumables($bot, 16, 5, 2, 6);
                break;
            case BotDifficulty::ELITE:
                $bot->getInventory()->setItem(0, \pocketmine\item\VanillaItems::DIAMOND_SWORD());
                $bot->getArmorInventory()->setContents($diamondArmor);
                self::stockConsumables($bot, 16, 6, 3, 8);
                break;
        }
    }

    /**
     * Hotbar consumables, shared by duel kits, team kits and gear
     * progression. Slot 1 pearls, slots 2-5 healing splash (counts spread
     * across the slots), slots 6-7 swiftness, slot 8 gapples.
     */
    public static function stockConsumables(Human $bot, int $pearls, int $heal, int $speed, int $gapple) : void{
        $bot->getInventory()->setItem(self::PEARL_SLOT, \pocketmine\item\VanillaItems::ENDER_PEARL()->setCount(max(1, $pearls)));
        $remaining = max(0, $heal);
        foreach(self::HEAL_SLOTS as $slot){
            if($remaining <= 0){
                $bot->getInventory()->setItem($slot, \pocketmine\item\VanillaItems::AIR());
                continue;
            }
            $count = (int) ceil($remaining / max(1, count(self::HEAL_SLOTS) - array_search($slot, self::HEAL_SLOTS, true)));
            $bot->getInventory()->setItem($slot, \pocketmine\item\VanillaItems::SPLASH_POTION()->setType(\pocketmine\item\PotionType::STRONG_HEALING())->setCount($count));
            $remaining -= $count;
        }
        $remaining = max(0, $speed);
        foreach(self::SPEED_SLOTS as $slot){
            if($remaining <= 0){
                $bot->getInventory()->setItem($slot, \pocketmine\item\VanillaItems::AIR());
                continue;
            }
            $count = (int) ceil($remaining / max(1, count(self::SPEED_SLOTS) - array_search($slot, self::SPEED_SLOTS, true)));
            $bot->getInventory()->setItem($slot, \pocketmine\item\VanillaItems::SPLASH_POTION()->setType(\pocketmine\item\PotionType::SWIFTNESS())->setCount($count));
            $remaining -= $count;
        }
        $bot->getInventory()->setItem(self::GAPPLE_SLOT, \pocketmine\item\VanillaItems::GOLDEN_APPLE()->setCount(max(1, $gapple)));
    }

    public static function hasPearl(Human $bot) : bool{
        $pearl = $bot->getInventory()->getItem(self::PEARL_SLOT);
        return !$pearl->isNull() && $pearl->getTypeId() === \pocketmine\item\VanillaItems::ENDER_PEARL()->getTypeId() && $pearl->getCount() > 0;
    }

    /** Throw an ender pearl from slot 1 toward $aimPoint. */
    public static function throwPearl(Human $bot, Vector3 $aimPoint) : bool{
        if(!self::hasPearl($bot)){
            return false;
        }
        $pearl = $bot->getInventory()->getItem(self::PEARL_SLOT);
        $pearl->setCount($pearl->getCount() - 1);
        $bot->getInventory()->setItem(self::PEARL_SLOT, $pearl->getCount() > 0 ? $pearl : \pocketmine\item\VanillaItems::AIR());
        $from = $bot->getEyePos();
        $vx = $aimPoint->x - $from->x;
        $vy = $aimPoint->y - $from->y;
        $vz = $aimPoint->z - $from->z;
        $length = max(0.001, sqrt($vx * $vx + $vy * $vy + $vz * $vz));
        $world = $bot->getWorld();
        $projectile = new \pocketmine\entity\projectile\EnderPearl(
            new Location($from->x, $from->y, $from->z, $world, $bot->getLocation()->yaw, $bot->getLocation()->pitch), $bot);
        $projectile->setMotion(new Vector3(($vx / $length) * 1.35, ($vy / $length) * 1.35 + 0.16, ($vz / $length) * 1.35));
        $projectile->spawnToAll();
        return true;
    }

    public static function hasSpeedPotion(Human $bot) : bool{
        foreach(self::SPEED_SLOTS as $slot){
            $item = $bot->getInventory()->getItem($slot);
            if(!$item->isNull() && $item instanceof \pocketmine\item\SplashPotion
                && $item->getType() === \pocketmine\item\PotionType::SWIFTNESS() && $item->getCount() > 0){return true;}
        }
        return false;
    }

    /** Throw a swiftness splash at the bot's own feet. */
    public static function throwSpeedPotion(Human $bot) : bool{
        foreach(self::SPEED_SLOTS as $slot){
            $item = $bot->getInventory()->getItem($slot);
            if($item->isNull() || !$item instanceof \pocketmine\item\SplashPotion
                || $item->getType() !== \pocketmine\item\PotionType::SWIFTNESS() || $item->getCount() <= 0){continue;}
            $item->setCount($item->getCount() - 1);
            $bot->getInventory()->setItem($slot, $item->getCount() > 0 ? $item : \pocketmine\item\VanillaItems::AIR());
            $from = $bot->getEyePos();
            $potion = new \pocketmine\entity\projectile\SplashPotion(
                new Location($from->x, $from->y, $from->z, $bot->getWorld(), $bot->getLocation()->yaw, $bot->getLocation()->pitch),
                $bot, \pocketmine\item\PotionType::SWIFTNESS());
            $potion->setMotion(new Vector3(0.0, -0.45, 0.0));
            $potion->spawnToAll();
            return true;
        }
        return false;
    }

    public static function hasGapple(Human $bot) : bool{
        $item = $bot->getInventory()->getItem(self::GAPPLE_SLOT);
        return !$item->isNull() && $item->getTypeId() === \pocketmine\item\VanillaItems::GOLDEN_APPLE()->getTypeId() && $item->getCount() > 0;
    }

    /** Eat a golden apple from slot 8: consume it and apply its effects. */
    public static function eatGapple(Human $bot) : bool{
        if(!self::hasGapple($bot)){
            return false;
        }
        $item = $bot->getInventory()->getItem(self::GAPPLE_SLOT);
        $item->setCount($item->getCount() - 1);
        $bot->getInventory()->setItem(self::GAPPLE_SLOT, $item->getCount() > 0 ? $item : \pocketmine\item\VanillaItems::AIR());
        $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::ABSORPTION(), 2400, 1));
        $bot->getEffects()->add(new \pocketmine\entity\effect\EffectInstance(\pocketmine\entity\effect\VanillaEffects::REGENERATION(), 100, 1));
        return true;
    }

    private function hasHealingPotion(Human $bot) : bool{
        foreach(self::HEAL_SLOTS as $slot){
            $item = $bot->getInventory()->getItem($slot);
            if(!$item->isNull() && $item instanceof \pocketmine\item\SplashPotion
                && $item->getType() === \pocketmine\item\PotionType::STRONG_HEALING() && $item->getCount() > 0){return true;}
        }
        return false;
    }

    private function throwHealingPotion(Human $bot) : bool{
        foreach(self::HEAL_SLOTS as $slot){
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
        foreach($this->matches as $uuid => $match){
            if($victim === $match["bot"] && $attacker === $match["player"] && !$event->isCancelled()){
                $match["tendencies"]->recordAttack();
                // Getting hit breaks the bot's combo and makes it switch
                // strafe side — the fight reacts to the player, not a timer.
                $match["comboHits"] = 0;
                $match["strafeSide"] = -((float) ($match["strafeSide"] ?? 1.0));
                $match["lastStrafeFlip"] = $this->ticks;
                $this->matches[$uuid] = $match;
                return;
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
                $match["player"]->sendMessage("§c[BOT] " . BotTaunts::deathLine());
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
        $player->sendMessage("§c[BOT] " . BotTaunts::killLine());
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
