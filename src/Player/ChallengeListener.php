<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use pocketmine\block\inventory\BlockInventory;
use pocketmine\block\tile\Chest;
use pocketmine\entity\Human;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\entity\EntityItemPickupEvent;
use pocketmine\event\inventory\InventoryOpenEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerExperienceChangeEvent;
use pocketmine\event\player\PlayerInteractEntityEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Observes gameplay for Daily Challenges, Fallen Heroes and the
 * newly-wired daily quests.
 *
 * - Envoy chests (warzone / End / LMS) open: first open of each chest per
 *   day counts once (opening the same chest repeatedly would farm the
 *   Envoy Looter quests otherwise).
 * - Warzone boss damage: feeds the top-damage ledger for Saver of Worlds /
 *   Spider Slayer, and the last attacker per player for the "knocked into
 *   the End void" challenge.
 * - End monster deaths, Timeless Dragon kills, Fallen Hero deaths.
 * - Player-head pickups (Headless enchant drops), Item Nametag use,
 *   vanilla XP gains (batched, doubled while an XP Booster is active),
 *   Fallen Hero spawn items / kit gems / boosters used from the hand.
 */
final class ChallengeListener implements Listener{

    /** Chest keys (world:x:y:z) already looted today, so one chest counts once. */
    private array $lootedEnvoyChests = [];
    private string $lootedDay = "";

    /** Last player attacker per victim uuid: [attacker uuid, attacker name, unix time]. */
    private array $lastAttacker = [];

    public function __construct(private Main $plugin){}

    // -- Envoy chests ----------------------------------------------------------

    public function onInventoryOpen(InventoryOpenEvent $event) : void{
        $inventory = $event->getInventory();
        if(!$inventory instanceof BlockInventory){
            return;
        }
        $player = $event->getPlayer();
        $holder = $inventory->getHolder();
        $world = $holder->getWorld();
        $tile = $world->getTileAt($holder->getFloorX(), $holder->getFloorY(), $holder->getFloorZ());
        if(!$tile instanceof Chest){
            return;
        }
        $name = $tile->getName();
        $envoy = null;
        $challenge = null;
        if(str_contains($name, "Warzone Envoy Drop")){
            $envoy = true;
            $challenge = DailyChallengeRules::ENVOYS_BROKEN;
        }elseif(str_contains($name, "End Envoy Drop")){
            $envoy = true;
            $challenge = DailyChallengeRules::END_ENVOYS_BROKEN;
        }elseif(str_contains($name, "LMS Reward Chest")){
            $envoy = true;
            $challenge = DailyChallengeRules::LMS_ENVOYS_BROKEN;
        }
        if($envoy !== true || $challenge === null){
            return;
        }
        $day = DailyChallengeService::today();
        if($this->lootedDay !== $day){
            $this->lootedDay = $day;
            $this->lootedEnvoyChests = [];
        }
        $key = $world->getFolderName() . ":" . $holder->getFloorX() . ":" . $holder->getFloorY() . ":" . $holder->getFloorZ();
        if(isset($this->lootedEnvoyChests[$key])){
            return;
        }
        $this->lootedEnvoyChests[$key] = true;
        $uuid = $player->getUniqueId()->toString();
        $this->plugin->getQuests()->recordEvent($uuid, QuestService::EVENT_ENVOY_LOOT, 1);
        $this->plugin->getDailyChallenges()->record($uuid, $player->getName(), $challenge, 1);
    }

    // -- Damage: boss ledger + void-knock attacker tracking --------------------

    public function onEntityDamage(EntityDamageByEntityEvent $event) : void{
        $damager = $event->getDamager();
        if(!$damager instanceof Player){
            return;
        }
        $entity = $event->getEntity();
        if($entity instanceof Human){
            $campaign = $this->plugin->getFactionCampaign();
            if($campaign->isBoss($entity)){
                $bossName = $campaign->getActiveBossName();
                if($bossName !== null){
                    $this->plugin->getQuests()->recordBossDamage($bossName, $damager->getUniqueId()->toString(), $event->getFinalDamage());
                }
            }
        }
        if($entity instanceof Player && !$damager->getUniqueId()->equals($entity->getUniqueId())){
            $this->lastAttacker[$entity->getUniqueId()->toString()] = [$damager->getUniqueId()->toString(), $damager->getName(), time()];
        }
    }

    // -- Deaths: heroes, dragon, End monsters, void knocks, unique kills ------

    public function onEntityDeath(EntityDeathEvent $event) : void{
        $entity = $event->getEntity();
        $killer = $this->lastDamager($entity);
        if($entity instanceof Human && FallenHeroRules::isHeroNameTag($entity->getNameTag())){
            $this->plugin->getFallenHeroes()->handleHeroDeath($entity, $killer);
            return;
        }
        $endWorld = null;
        try{
            $endWorld = $this->plugin->getEndService()->getEndWorld();
        }catch(\Throwable){
            $endWorld = null;
        }
        if($endWorld === null || $entity->getWorld() !== $endWorld){
            return;
        }
        if($entity instanceof Player){
            return;
        }
        if($killer === null){
            return;
        }
        if($entity instanceof Human && str_contains($entity->getNameTag(), "Timeless Dragon")){
            // The dragon is a boss, not an End monster.
            $this->plugin->getDailyChallenges()->record($killer->getUniqueId()->toString(), $killer->getName(), DailyChallengeRules::BOSSES_KILLED, 1);
            return;
        }
        $this->plugin->getDailyChallenges()->record($killer->getUniqueId()->toString(), $killer->getName(), DailyChallengeRules::END_MONSTERS_KILLED, 1);
    }

    public function onPlayerDeath(PlayerDeathEvent $event) : void{
        $victim = $event->getPlayer();
        $victimUuid = $victim->getUniqueId()->toString();
        $killer = $this->lastDamager($victim);
        if($killer !== null){
            $this->plugin->getDailyChallenges()->recordUniqueKill($killer->getUniqueId()->toString(), $killer->getName(), $victimUuid);
        }
        // Knocked into the End void: the death cause is void and a player
        // hit the victim shortly before the fall.
        $endWorld = null;
        try{
            $endWorld = $this->plugin->getEndService()->getEndWorld();
        }catch(\Throwable){
            $endWorld = null;
        }
        if($endWorld === null || $victim->getWorld() !== $endWorld){
            return;
        }
        $cause = $victim->getLastDamageCause();
        if(!$cause instanceof EntityDamageEvent || $cause->getCause() !== EntityDamageEvent::CAUSE_VOID){
            return;
        }
        $last = $this->lastAttacker[$victimUuid] ?? null;
        if($last === null || time() - (int)$last[2] > 15 || (string)$last[0] === $victimUuid){
            return;
        }
        $this->plugin->getDailyChallenges()->recordKnockedInEnd((string)$last[0], (string)$last[1], $victimUuid);
    }

    private function lastDamager(\pocketmine\entity\Entity $entity) : ?Player{
        $cause = $entity->getLastDamageCause();
        if(!$cause instanceof EntityDamageByEntityEvent){
            return null;
        }
        $damager = $cause->getDamager();
        return $damager instanceof Player ? $damager : null;
    }

    // -- Player heads, nametags, XP, hand-held items ---------------------------

    public function onItemPickup(EntityItemPickupEvent $event) : void{
        $picker = $event->getEntity();
        if(!$picker instanceof Player){
            return;
        }
        if(!method_exists(VanillaItems::class, "PLAYER_HEAD")){
            return;
        }
        $item = $event->getItem()->getItem();
        if($item->getTypeId() !== VanillaItems::PLAYER_HEAD()->getTypeId()){
            return;
        }
        $this->plugin->getDailyChallenges()->record($picker->getUniqueId()->toString(), $picker->getName(), DailyChallengeRules::PLAYER_HEADS_COLLECTED, 1);
    }

    public function onInteractEntity(PlayerInteractEntityEvent $event) : void{
        $player = $event->getPlayer();
        $held = $player->getInventory()->getItemInHand();
        if($held->getCustomName() !== "§eItem Nametag"){
            return;
        }
        $this->plugin->getQuests()->recordEvent($player->getUniqueId()->toString(), QuestService::EVENT_NAMETAG, 1);
    }

    public function onExperienceChange(PlayerExperienceChangeEvent $event) : void{
        // Method names guarded: the XP-change event API is used defensively
        // so a runtime without these accessors degrades to "no XP quests"
        // instead of breaking every XP gain on the server.
        if(!method_exists($event, "getOldExperience") || !method_exists($event, "getNewExperience")){
            return;
        }
        $old = $event->getOldExperience();
        $new = $event->getNewExperience();
        $gain = $new - $old;
        if($gain <= 0){
            return;
        }
        $player = $event->getPlayer();
        $uuid = $player->getUniqueId()->toString();
        if($this->plugin->getBoosters()->isXpBoosted($uuid) && method_exists($event, "setNewExperience")){
            $event->setNewExperience($old + $gain * 2);
            $gain *= 2;
        }
        $this->plugin->getQuests()->addPendingXp($uuid, $gain);
    }

    public function onItemUse(PlayerItemUseEvent $event) : void{
        $player = $event->getPlayer();
        if($this->plugin->getFallenHeroes()->trySpawnFromHeldItem($player)){
            $event->cancel();
            return;
        }
        if($this->plugin->getFallenHeroes()->redeemHeldGem($player)){
            $event->cancel();
            return;
        }
        if($this->plugin->getBoosters()->useHeldBooster($player)){
            $event->cancel();
        }
    }

    // -- Join / quit ------------------------------------------------------------

    public function onPlayerJoin(PlayerJoinEvent $event) : void{
        $player = $event->getPlayer();
        $unclaimed = $this->plugin->getDailyChallenges()->unclaimedRewards($player->getUniqueId()->toString());
        if($unclaimed !== []){
            $player->sendMessage("§6§lDAILY CHALLENGES §r§aYou have " . count($unclaimed) . " unclaimed top-3 reward(s)! §e/daily claim");
        }
    }

    public function onPlayerQuit(PlayerQuitEvent $event) : void{
        $uuid = $event->getPlayer()->getUniqueId()->toString();
        $this->plugin->getQuests()->flushPendingXp($uuid);
        $this->plugin->getDailyChallenges()->flushTimeScores();
    }
}
