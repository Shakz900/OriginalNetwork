<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;
use Network\Core\Main;
use Network\Core\Economy\ShopCatalog;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Pickaxe;
use pocketmine\item\VanillaItems;
final class CosmicMiningListener implements Listener{
    public function __construct(private Main $plugin){}
    private static function smeltItem(string $name):?\pocketmine\item\Item{
        return match($name){
            'Iron Ingot'=>VanillaItems::IRON_INGOT(),
            'Gold Ingot'=>VanillaItems::GOLD_INGOT(),
            'Copper Ingot'=>VanillaItems::COPPER_INGOT(),
            default=>null
        };
    }
    /** Obsidian Destroyer (wiki): instantly break obsidian blocks. */
    public function onObsidianClick(PlayerInteractEvent $event):void{
        if($event->getAction() !== PlayerInteractEvent::LEFT_CLICK_BLOCK){ return; }
        $block = $event->getBlock();
        if($block->getTypeId() !== BlockTypeIds::OBSIDIAN){ return; }
        $player = $event->getPlayer();
        $enchants = CosmicEnchantItemCodec::readItem($player->getInventory()->getItemInHand());
        if((int)($enchants['obsidian_destroyer'] ?? 0) <= 0){ return; }
        $pos = $block->getPosition();
        $player->getWorld()->setBlockAt((int)$pos->x, (int)$pos->y, (int)$pos->z, VanillaBlocks::AIR());
        $player->getWorld()->dropItem($pos->add(0.5, 0.5, 0.5), VanillaBlocks::OBSIDIAN()->asItem());
        $event->cancel();
    }
    public function onBlockBreak(BlockBreakEvent $event):void{
        if($event->isCancelled()){return;}
        $player=$event->getPlayer();$tool=$player->getInventory()->getItemInHand();
        // Onboarding: mining a block counts as a grind action (step 3).
        $this->plugin->getOnboarding()->recordGrind($player->getUniqueId()->toString());
        $enchants=CosmicEnchantItemCodec::readItem($tool);
        // Data-driven tool procs (Detonate / Atomic Detonate / Obsidian
        // Destroyer / XP-bonus mining enchants) run for any tool, not just
        // pickaxes, so they are rolled before the pickaxe-only early return.
        CosmicEnchantDispatcher::applyMineProc($player,$event,$enchants,$this->plugin);
        // Item Mods on the tool: Bone Grinder carries Telepathy / Auto Sell /
        // Auto Smelt (wiki: Item Mods); Rubber Chicken carries Auto Sell.
        // They behave exactly like the matching enchants in the checks below.
        foreach(CosmicEnchantItemCodec::readItemMods($tool) as $modId){
            if($modId==="bone_grinder"){
                $enchants["telepathy"]=$enchants["telepathy"]??4;
                $enchants["auto_smelt"]=$enchants["auto_smelt"]??3;
                $enchants["auto_sell"]=$enchants["auto_sell"]??1;
            }
            if($modId==="rubber_chicken"){
                $enchants["auto_sell"]=$enchants["auto_sell"]??1;
            }
        }
        $isPickaxe=$tool instanceof Pickaxe;
        if(!$isPickaxe&&!isset($enchants['telepathy'])){return;}
        if($isPickaxe&&isset($enchants['auto_smelt'])){
            $drops=$event->getDrops();$changed=false;
            foreach($drops as $index=>$drop){
                $name=CosmicMiningRules::smeltResultName($drop->getName());
                if($name===null){continue;}
                $result=self::smeltItem($name);
                if($result===null){continue;}
                $result->setCount($drop->getCount());$drops[$index]=$result;$changed=true;
            }
            if($changed){$event->setDrops($drops);$player->sendTip('§6Auto Smelt');}
        }
        if($isPickaxe&&isset($enchants['auto_sell'])){
            $payout=0;$supported=true;
            foreach($event->getDrops() as $drop){
                $id=ShopCatalog::findByTypeId($drop->getTypeId());$entry=$id!==null?ShopCatalog::get($id):null;
                if($entry===null){$supported=false;break;}
                $payout+=(int)$entry['sell']*$drop->getCount();
            }
            if($supported&&$payout>0&&$this->plugin->getEconomy()->adjustWallet($player,$payout,'Auto Sell mining drops')){
                $event->setDrops([]);$player->sendTip('§aAuto Sell +$'.number_format($payout));
            }
        }
        if(isset($enchants['telepathy'])&&$event->getDrops()!==[]){
            $inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=[];
            foreach($event->getDrops() as $drop){foreach($inventory->addItem($drop) as $leftover){$leftovers[]=$leftover;}}
            if($leftovers===[]){$event->setDrops([]);$player->sendTip('§bTelepathy');}
            else{$inventory->setContents($before);}
        }
        $haste=(int)($enchants['haste']??0);
        if($haste>0){$player->getEffects()->add(new EffectInstance(VanillaEffects::HASTE(),40,min(2,intdiv($haste,2)),false));}
        // Skilling: real Gathering skill XP (mcMMO channel), multiplied by enchant.
        SkillXpService::grant($player->getUniqueId()->toString(), 'gathering', 5, (int)($enchants['skilling'] ?? 0));
        $level=(int)($enchants['experience']??0);
        if($isPickaxe&&$level>0){$event->setXpDropAmount(CosmicMiningRules::experienceDrop($event->getXpDropAmount(),$level));}
        // Pilgrim mask: +25% XP/Drops (wiki: Masks).
        $maskXp=\Network\Core\Gear\CosmicGearCombat::xpMultiplier(CosmicEnchantItemCodec::readMasks($player->getArmorInventory()->getHelmet()));
        if($isPickaxe&&$maskXp!==1.0){$event->setXpDropAmount((int)ceil($event->getXpDropAmount()*$maskXp));}
        // Tier XP/mcMMO buffs (wiki: Outpost, Player Ranks): the outpost XP
        // multiplier of the player's faction (1.25/1.5/1.75 when it owns
        // the tiered outpost) and the rank mcMMO multiplier (mining is a
        // mcMMO gathering skill; its XP drops are this plugin's mcMMO-XP
        // channel). Both multiply the final drop above.
        if($event->getXpDropAmount()>0){
            $uuid=$player->getUniqueId()->toString();
            $faction=$this->plugin->getDatabase()->getFactionForPlayer($uuid);
            $factionId=$faction===null?"":(string)$faction["faction_id"];
            $event->setXpDropAmount(\Network\Core\Gear\CosmicBuffResolver::miningXp(
                $event->getXpDropAmount(),
                $this->plugin->getFactionOutposts()->xpMultiplierForFaction($factionId),
                \Network\Core\Player\RankService::mcmmoMultiplier($this->plugin->getRanks()->getRank($uuid)),
                1.0
            ));
        }
    }
}
