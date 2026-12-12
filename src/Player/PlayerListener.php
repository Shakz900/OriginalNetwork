<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Commands\KitCommand;
use Network\Core\Commands\ReclaimCommand;
use Network\Core\Factions\FactionSpawnerService;
use Network\Core\Main;
use Network\Core\NPC\SpawnNpcService;
use pocketmine\entity\Human;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerEntityInteractEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;

final class PlayerListener implements Listener{

    public function __construct(private Main $plugin){}

    public function onPlayerJoin(PlayerJoinEvent $event) : void{
        $player = $event->getPlayer();
        // Wiki: every player starts with $1,000. Granted exactly once: the
        // check runs BEFORE load() creates the player record, so a returning
        // player (record exists, or a non-zero balance) never gets it again.
        $uuid = $player->getUniqueId()->toString();
        // load() returns true on first ever join and seeds the in-memory
        // profile; the $1,000 grant below is guarded by a zero balance so a
        // returning player can never be paid twice even if the row check races.
        $firstTime = $this->plugin->getPlayerData()->load($player)
            && $this->plugin->getEconomy()->balance($uuid) === 0;
        if($firstTime && $this->plugin->getEconomy()->adjustWallet($player, 1000, "Starting balance")){
            $player->sendMessage("§6§lWELCOME BONUS §r§a$1,000 §7has been added to your wallet. Claim your daily starter kit with §e/kit starter§7.");
        }
        $firstJoin = !$player->hasPlayedBefore();
        // Hoxton: seed the owner's main player faction (standing
        // diplomacy binds to the real record from first join).
        $this->plugin->ensureStandingPlayerFaction($player);
        // One-time owner grant: fully maxed every cosmic set + weapons
        // into PVs/inventory on the owner's next join (idempotent).
        $this->plugin->getOwnerGrant()?->grantOnJoin($player);

        // Teleport + titles run a few ticks after join, not inside the join
        // event itself: the player is not reliably spawned yet at event time.
        // Wiki (Getting Started): first join spawns you inside the spaceship
        // safezone; jump down to enter the warzone, /spawn returns you there.
        // sendToSpawn() is the existing spawn authority — no spawn logic is
        // duplicated here.
        $this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player, $firstJoin, $firstTime) : void{
            if(!$player->isOnline()){
                return;
            }
            $this->plugin->getFactionCampaign()->sendToSpawn($player);
            if($firstJoin){
                $player->sendTitle("§6§lWELCOME", "§7You joined §6Original Network §7— jump down into the Warzone!", 10, 60, 20);
            }else{
                $player->sendTitle("§6§lWELCOME BACK", "§7" . $player->getName() . " §7— back to the Warzone", 10, 60, 20);
            }
            // Fun layer: daily reward first (auto-claims once per UTC day,
            // no-op on repeat joins), then the guided first-session journey.
            // The $1,000 welcome bonus was already granted above, so step 0
            // is marked done without paying it a second time.
            if($firstTime){
                $this->plugin->getOnboarding()->markWelcomeGranted($player->getUniqueId()->toString());
            }
            $this->plugin->getDailyRewards()->claimDaily($player);
            $onboarding = $this->plugin->getOnboarding();
            if(!$onboarding->isComplete($player->getUniqueId()->toString())){
                $player->sendMessage("§b★ §lYOUR NEXT STEP §r§7— " . $onboarding->nextInstruction($player->getUniqueId()->toString()));
            }
            // Menu prompt + first steps. /kit starter is the wiki's daily kit.
            $player->sendMessage("§6§lORIGINAL NETWORK §r§7— space-age Factions. §e/menu §7opens the control panel, §e/spawn §7returns here, §e/wild §7drops you in the wilderness, §e/kit starter §7claims your daily kit.");
            $player->sendMessage("§7Make a faction with §e/f create <name>§7, invite friends with §e/f invite <player>§7, then claim land with §e/f claim§7. §e/events §7shows what's on next.");
            $this->plugin->getScoreboard()->start($player);
            // Hub hotbar: MENU compass (slot 8) + WARZONE pearl (slot 7),
            // only into empty slots, so it never overwrites gear.
            $this->plugin->getHubHotbar()->buildHotbar($player);
        }), 10);
    }

    public function onPlayerInteractEntity(PlayerEntityInteractEvent $event) : void{
        $entity = $event->getEntity();
        if(!$entity instanceof Human){
            return;
        }
        if(SpawnNpcService::getRole($entity) !== null){
            $event->cancel();
            $this->plugin->getSpawnNpcs()->handleInteract($event->getPlayer(), $entity);
        }
    }

    public function onPlayerItemUse(PlayerItemUseEvent $event) : void{
        $item = $event->getItem();
        // Warzone pearl (slot 7): reusable hub tool, never thrown/consumed.
        if($this->plugin->getHubHotbar()->handleUse($event->getPlayer(), $item)){
            $event->cancel();
            return;
        }
        if($item->getCustomName() === "§6§lMENU §r§7— tap to open"){
            $this->plugin->getMenus()->openMain($event->getPlayer());
            return;
        }
        if($this->redeemReclaimItem($event->getPlayer())){
            $event->cancel();
            return;
        }
        if($item->getCustomName() === KitCommand::SPECIAL_CHEST_NAME){
            $event->cancel();
            $this->openSpecialChest($event->getPlayer());
        }
    }

    /**
     * Right-click redemption for /reclaim items held in hand:
     * - mcMMO Credit Note -> vanilla XP (10 XP per credit).
     * - Faction Crystal -> +250 F Top points for the player's faction.
     * The crystal is NOT consumed when the player has no faction.
     * Returns true when the held item was one of these (handled).
     */
    private function redeemReclaimItem(Player $player) : bool{
        $inventory = $player->getInventory();
        $held = $inventory->getItemInHand();
        if($held->isNull()){
            return false;
        }
        $credit = ReclaimCommand::parseMcmmoCredit($held->getCustomName());
        if($credit !== null){
            $inventory->setItemInHand($held->getCount() <= 1 ? VanillaItems::AIR() : $held->setCount($held->getCount() - 1));
            $xp = ReclaimCommand::mcmmoXpForCredit($credit);
            $player->getXpManager()->addXp($xp);
            $player->sendMessage("§b§lMCMMO CREDIT §r§aRedeemed §f" . $credit . " credit §afor §b" . number_format($xp) . " XP§a.");
            return true;
        }
        if(ReclaimCommand::isFactionCrystal($held)){
            $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
            if($faction === null){
                $player->sendMessage("§cJoin a faction first — your Faction Crystal is kept until then.");
                return true;
            }
            $inventory->setItemInHand($held->getCount() <= 1 ? VanillaItems::AIR() : $held->setCount($held->getCount() - 1));
            $this->plugin->getFactionTerritory()->addPoints((string)$faction["faction_id"], ReclaimCommand::FACTION_CRYSTAL_POINTS, "Faction Crystal");
            $player->sendMessage("§d§lFACTION CRYSTAL §r§aYour faction §f" . (string)$faction["name"] . " §agained §6" . ReclaimCommand::FACTION_CRYSTAL_POINTS . " F Top points§a.");
            return true;
        }
        return false;
    }

    /**
     * Right-clicking a block while holding a Special Chest opens it instead
     * of placing/interacting with the block. Right-clicking air is handled
     * by onPlayerItemUse(); both funnel here.
     */
    public function onPlayerInteract(PlayerInteractEvent $event) : void{
        if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){
            return;
        }
        $player = $event->getPlayer();
        if($this->redeemReclaimItem($player)){
            $event->cancel();
            return;
        }
        if($player->getInventory()->getItemInHand()->getCustomName() !== KitCommand::SPECIAL_CHEST_NAME){
            return;
        }
        $event->cancel();
        $this->openSpecialChest($player);
    }

    /**
     * Consume one Special Chest from the player's hand and roll its reward:
     * 50% a random spawner item, else 8 diamonds + 4 golden apples.
     */
    private function openSpecialChest(Player $player) : void{
        $inventory = $player->getInventory();
        $held = $inventory->getItemInHand();
        if($held->isNull() || $held->getCustomName() !== KitCommand::SPECIAL_CHEST_NAME){
            return;
        }
        $inventory->setItemInHand($held->getCount() <= 1 ? VanillaItems::AIR() : $held->setCount($held->getCount() - 1));
        if(random_int(1, 100) <= 50){
            $keys = array_keys(FactionSpawnerService::MOB_TYPES);
            $type = $keys[array_rand($keys)];
            $reward = FactionSpawnerService::makeSpawnerItem($type);
            $player->sendMessage("§6§lSPECIAL CHEST §r§aYou found a §f" . FactionSpawnerService::displayName($type) . " Spawner§a!");
        }else{
            $player->sendMessage("§6§lSPECIAL CHEST §r§aYou found §f8 diamonds §aand §f4 golden apples§a!");
            foreach([VanillaItems::DIAMOND()->setCount(8), VanillaItems::GOLDEN_APPLE()->setCount(4)] as $item){
                foreach($inventory->addItem($item) as $leftover){
                    $player->getWorld()->dropItem($player->getPosition(), $leftover);
                }
            }
            return;
        }
        foreach($inventory->addItem($reward) as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }
    }

    public function onPlayerQuit(PlayerQuitEvent $event) : void{
        $player = $event->getPlayer();
        $this->plugin->getScoreboard()->remove($player);
        // A quitting spectator is forgotten, not restored (they are gone).
        $this->plugin->getPracticeMatches()->forgetSpectator($player);
        // Clear per-player enchantment proc/cooldown state so it cannot
        // leak into a later session (same UUID, stale cooldowns).
        $uuid = $player->getUniqueId()->toString();
        $this->plugin->getEnchantmentProcEngine()->clearPlayer($uuid);
        $this->plugin->getGSetProcListener()->clearPlayer($uuid);
        $this->plugin->getKillstreaks()->clearPlayer($uuid);
        $this->plugin->getPlayerData()->forget($uuid);
    }
}
