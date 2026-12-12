<?php
declare(strict_types=1);
namespace Network\Core\Economy;
use Network\Core\Factions\FactionSpawnerService;
use Network\Core\Main;
use Network\Core\UI\VirtualMenu;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
final class ShopService{
    public function __construct(private Main $plugin){
        foreach(array_keys(ShopCatalog::all()) as $id){
            if(ShopCatalog::item($id)===null){throw new \RuntimeException("Shop item is not supported by this server API: ".$id);}
        }
    }
    /**
     * The shop is an inventory GUI now (VirtualMenu), not a form: the
     * player sees real items in a chest window, with their own
     * inventory along the bottom, and clicks an item to buy it.
     * Prices and behaviour are unchanged — only the presentation.
     */
    public function open(Player $player):void{
        $balance = $this->plugin->getEconomy()->balance($player->getUniqueId()->toString());
        $entries = [
            ["item" => $this->named(VanillaItems::EMERALD()->setCount(16), "§aBuy 16 items", ["§7Buy supplies in stacks of 16."]), "action" => fn(Player $p) => $this->openBuy($p, 16)],
            ["item" => $this->named(VanillaItems::EMERALD()->setCount(64), "§aBuy 64 items", ["§7Buy supplies in stacks of 64."]), "action" => fn(Player $p) => $this->openBuy($p, 64)],
            ["item" => $this->named(VanillaItems::GOLD_INGOT(), "§cSell held stack", ["§7Sell the item stack in your hand.", "§7Wallet: §a$" . number_format($balance)]), "action" => fn(Player $p) => $this->sellHeld($p)],
            ["item" => $this->named(VanillaBlocks::MONSTER_SPAWNER()->asItem(), "§eBuy spawner", ["§7Spawners for your base grinder."]), "action" => fn(Player $p) => $this->openSpawnerBuy($p)],
            ["item" => $this->named(VanillaBlocks::TNT()->asItem(), "§cBuy TNT", ["§7TNT costs §a$50 §7each."]), "action" => fn(Player $p) => $this->openTntBuy($p)],
            ["item" => $this->named(VanillaItems::BUCKET(), "§bGen Buckets", ["§7Generate blocks in a direction.", "§78 blocks/second, in your own claims."]), "action" => fn(Player $p) => $this->openGenBucketBuy($p)],
            ["item" => $this->named(VanillaBlocks::BEDROCK()->asItem(), "§cBase Grind", ["§7Chunk Busters clear a whole chunk.", "§f$" . number_format(self::CHUNK_BUSTER_PRICE) . " §7each."]), "action" => fn(Player $p) => $this->openBaseGrindBuy($p)],
        ];
        VirtualMenu::open($player, "§l§6NETWORK SHOP — §a$" . number_format($balance), $entries);
    }

    /** Name + lore a display item (the item itself is the button). */
    private function named(Item $item, string $name, array $lore = []) : Item{
        $item->setCustomName($name);
        if($lore !== []){ $item->setLore($lore); }
        return $item;
    }
    /**
     * Gen Buckets section (wiki: Base Building Guide — "Gen Buckets" in
     * /shop). Prices are plugin defaults: the wiki gives no Gen Bucket
     * price. Each bucket generates its block in its direction at 8
     * blocks/second until the tip is broken or blocked.
     */
    public const GEN_BUCKET_PRICES = ["obsidian" => 5000, "stone" => 2500, "cobblestone" => 1000];
    /** Chunk Buster price (plugin default — the wiki gives no price). */
    public const CHUNK_BUSTER_PRICE = 150000;

    private function openGenBucketBuy(Player $player):void{
        $entries = [];
        foreach(self::GEN_BUCKET_PRICES as $block => $price){
            $icon = match($block){
                "obsidian" => VanillaBlocks::OBSIDIAN()->asItem(),
                "stone" => VanillaBlocks::STONE()->asItem(),
                default => VanillaBlocks::COBBLESTONE()->asItem(),
            };
            $entries[] = ["item" => $this->named($icon, "§f" . ucfirst($block) . " Gen Bucket", ["§7Generates 8 blocks/second.", "§7Right-click a block to start generating.", "§f$" . number_format($price)]), "action" => fn(Player $p) => $this->openGenBucketDirection($p, $block)];
        }
        VirtualMenu::open($player, "§l§6GEN BUCKETS", $entries, fn(Player $p) => $this->open($p), "§7Back");
    }

    private function openGenBucketDirection(Player $player,string $block):void{
        $directions=["up","down","north","south","east","west"];
        $entries = [];
        foreach($directions as $d){
            $entries[] = ["item" => $this->named(VanillaItems::COMPASS(), "§f" . ucfirst($d), ["§7Generate " . $d . ".", "§f$" . number_format(self::GEN_BUCKET_PRICES[$block])]), "action" => fn(Player $p) => $this->buyGenBucket($p, $block, $d)];
        }
        VirtualMenu::open($player, "§l§6GEN BUCKET — " . strtoupper($block), $entries, fn(Player $p) => $this->openGenBucketBuy($p), "§7Back");
    }

    /** Buy one Gen Bucket. Returns false if unaffordable or no inventory room. */
    public function buyGenBucket(Player $player,string $block,string $direction):bool{
        $block=strtolower(trim($block));$direction=strtolower(trim($direction));
        $price=self::GEN_BUCKET_PRICES[$block] ?? null;
        if($price===null || \Network\Core\Factions\GenBucketRules::directionVector($direction)===null){$player->sendMessage('§cUnknown Gen Bucket type or direction.');return false;}
        $uuid=$player->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($uuid)<$price){$player->sendMessage('§cNot enough money. That Gen Bucket costs $'.number_format($price).'.');return false;}
        $item=\Network\Core\Factions\GenBucketItems::makeGenBucket($block,$direction);
        $inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=$inventory->addItem($item);
        if($leftovers!==[]){$inventory->setContents($before);$player->sendMessage('§cMake room for the Gen Bucket before buying. No money was taken.');return false;}
        if(!$this->plugin->getEconomy()->adjustWallet($player,-$price,'Shop purchase: '.ucfirst($block).' Gen Bucket ('.$direction.')')){$inventory->setContents($before);$player->sendMessage('§cPurchase could not be saved. The bucket was returned and no charge was made.');return false;}
        $player->sendMessage('§aPurchased a '.ucfirst($block).' Gen Bucket ('.$direction.') for $'.number_format($price).'. Right-click a block to place it.');
        return true;
    }

    /**
     * Base Grind section (wiki: Base Building Guide — Chunk Busters are
     * found on /shop -> "Base Grind"). Price is a plugin default.
     */
    private function openBaseGrindBuy(Player $player):void{
        $entries = [[
            "item" => $this->named(\Network\Core\Factions\ChunkBusterItems::makeChunkBuster(), "§f1x Chunk Buster", ["§7Clears a whole chunk of land (Y:0 to Y:256).", "§7Only in your own faction's claims in the Warzone.", "§f$" . number_format(self::CHUNK_BUSTER_PRICE)]),
            "action" => fn(Player $p) => $this->buyChunkBuster($p),
        ]];
        VirtualMenu::open($player, "§l§6BASE GRIND", $entries, fn(Player $p) => $this->open($p), "§7Back");
    }

    /** Buy one Chunk Buster. Returns false if unaffordable or no inventory room. */
    public function buyChunkBuster(Player $player):bool{
        $uuid=$player->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($uuid)<self::CHUNK_BUSTER_PRICE){$player->sendMessage('§cNot enough money. A Chunk Buster costs $'.number_format(self::CHUNK_BUSTER_PRICE).'.');return false;}
        $item=\Network\Core\Factions\ChunkBusterItems::makeChunkBuster();
        $inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=$inventory->addItem($item);
        if($leftovers!==[]){$inventory->setContents($before);$player->sendMessage('§cMake room for the Chunk Buster before buying. No money was taken.');return false;}
        if(!$this->plugin->getEconomy()->adjustWallet($player,-self::CHUNK_BUSTER_PRICE,'Shop purchase: Chunk Buster')){$inventory->setContents($before);$player->sendMessage('§cPurchase could not be saved. The buster was returned and no charge was made.');return false;}
        $player->sendMessage('§aPurchased a Chunk Buster for $'.number_format(self::CHUNK_BUSTER_PRICE).'. Right-click to bust a chunk in your own claims.');
        return true;
    }
    private function openBuy(Player $player,int $amount):void{
        $entries = [];
        foreach(ShopCatalog::all() as $id=>$entry){
            if(($entry['buy'] ?? null) === null){ continue; }
            $item = ShopCatalog::item($id);
            if($item === null){ continue; }
            $item->setCount($amount);
            $entries[] = ["item" => $this->named($item, "§f" . $amount . "x " . $entry['label'], ["§7Items are only charged if your inventory", "§7can receive the full purchase.", "§f$" . number_format($entry['buy'] * $amount)]), "action" => fn(Player $p) => $this->buy($p, $id, $amount)];
        }
        VirtualMenu::open($player, "§l§6BUY SUPPLIES", $entries, fn(Player $p) => $this->open($p), "§7Back");
    }
    private function buy(Player $player,string $id,int $amount):void{
        $entry=ShopCatalog::get($id);$item=ShopCatalog::item($id);
        if($entry===null||$item===null||($entry['buy'] ?? null)===null||!in_array($amount,[16,64],true)){return;}
        $cost=(int)$entry['buy']*$amount;$uuid=$player->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($uuid)<$cost){$player->sendMessage('§cNot enough money. Purchase costs $'.number_format($cost).'.');return;}
        $item->setCount($amount);$inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=$inventory->addItem($item);
        if($leftovers!==[]){$inventory->setContents($before);$player->sendMessage('§cMake room for the complete stack before buying. No money was taken.');return;}
        if(!$this->plugin->getEconomy()->adjustWallet($player,-$cost,'Shop purchase: '.$entry['label'].' x'.$amount)){$inventory->setContents($before);$player->sendMessage('§cPurchase could not be saved. Items were returned and no charge was made.');return;}
        $player->sendMessage('§aPurchased '.$amount.'x '.$entry['label'].' for $'.number_format($cost).'.');
    }
    private function openSpawnerBuy(Player $player):void{
        $entries = [];
        foreach(ShopCatalog::SPAWNER_BUY as $type=>$price){
            $label=$type==='mystery' ? 'Mystery Monster Spawner' : FactionSpawnerService::displayName($type).' Spawner';
            $entries[] = ["item" => $this->named(FactionSpawnerService::makeSpawnerItem($type), "§f" . $label, ["§7Place it in claimed land, then §f/f spawner register§7.", "§f$" . number_format($price)]), "action" => fn(Player $p) => $this->buySpawner($p, $type)];
        }
        VirtualMenu::open($player, "§l§6BUY SPAWNER", $entries, fn(Player $p) => $this->open($p), "§7Back");
    }
    /**
     * Buy one spawner. $type is a MOB_TYPES key or "mystery" (random type,
     * $3,000,000 wiki price). Returns false if the type is unknown, the
     * player cannot afford it, or there is no inventory room.
     */
    public function buySpawner(Player $player,string $type):bool{
        $type=strtolower(trim($type));
        $price=ShopCatalog::spawnerPrice($type);
        if($price===null){$player->sendMessage('§cUnknown spawner type.');return false;}
        $wasMystery=$type==='mystery';
        if($wasMystery){
            $keys=array_keys(FactionSpawnerService::MOB_TYPES);
            $type=$keys[array_rand($keys)];
        }
        $uuid=$player->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($uuid)<$price){$player->sendMessage('§cNot enough money. That spawner costs $'.number_format($price).'.');return false;}
        $item=FactionSpawnerService::makeSpawnerItem($type);
        $inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=$inventory->addItem($item);
        if($leftovers!==[]){$inventory->setContents($before);$player->sendMessage('§cMake room for the spawner before buying. No money was taken.');return false;}
        if(!$this->plugin->getEconomy()->adjustWallet($player,-$price,'Shop purchase: '.FactionSpawnerService::displayName($type).' Spawner')){$inventory->setContents($before);$player->sendMessage('§cPurchase could not be saved. The spawner was returned and no charge was made.');return false;}
        // Quest: Mob Examiner — opening a Mystery Mob Spawner means buying
        // the mystery (random-type) spawner from the shop.
        if($wasMystery){
            $this->plugin->getQuests()->recordEvent($uuid, \Network\Core\Player\QuestService::EVENT_MYSTERY_SPAWNER, 1);
        }
        $player->sendMessage('§aPurchased a '.FactionSpawnerService::displayName($type).' Spawner for $'.number_format($price).'.');
        return true;
    }
    private function openTntBuy(Player $player):void{
        $entries = [];
        foreach([1, 16, 64] as $count){
            $entries[] = ["item" => $this->named(VanillaBlocks::TNT()->asItem()->setCount($count), "§f" . $count . "x TNT", ["§7TNT costs §a$50 §7each.", "§f$" . number_format(50 * $count)]), "action" => fn(Player $p) => $this->buyTnt($p, $count)];
        }
        VirtualMenu::open($player, "§l§6BUY TNT", $entries, fn(Player $p) => $this->open($p), "§7Back");
    }
    /**
     * Buy TNT at $50 each (plugin default price — the wiki gives no TNT
     * price). $count is clamped to 1-64. Returns false if the player cannot
     * afford it or there is no inventory room.
     */
    public function buyTnt(Player $player,int $count):bool{
        $count=max(1,min(64,$count));
        $cost=50*$count;$uuid=$player->getUniqueId()->toString();
        if($this->plugin->getEconomy()->balance($uuid)<$cost){$player->sendMessage('§cNot enough money. That TNT costs $'.number_format($cost).'.');return false;}
        $item=VanillaBlocks::TNT()->asItem()->setCount($count);
        $inventory=$player->getInventory();$before=$inventory->getContents();$leftovers=$inventory->addItem($item);
        if($leftovers!==[]){$inventory->setContents($before);$player->sendMessage('§cMake room for the TNT before buying. No money was taken.');return false;}
        if(!$this->plugin->getEconomy()->adjustWallet($player,-$cost,'Shop purchase: TNT x'.$count)){$inventory->setContents($before);$player->sendMessage('§cPurchase could not be saved. The TNT was returned and no charge was made.');return false;}
        $player->sendMessage('§aPurchased '.$count.'x TNT for $'.number_format($cost).'.');
        return true;
    }
    private function sellHeld(Player $player):void{
        $held=$player->getInventory()->getItemInHand();$id=ShopCatalog::find($held);
        $entry=$id!==null?ShopCatalog::get($id):null;
        if($held->isNull()||$id===null||$entry===null||(int)($entry['sell']??0)<=0){$player->sendMessage('§cHold a supported shop item to sell it.');return;}
        $count=$held->getCount();
        // Frozen sell boost (wiki: Stronghold) and Heroic +5% (wiki: Player
        // Ranks) apply here too. This path never had the /sell +5% wiki
        // buff, so its base multiplier stays 1.0.
        $rank=$this->plugin->getRanks()->getRank($player->getUniqueId()->toString());
        $unit=\Network\Core\Gear\CosmicBuffResolver::sellUnitPrice((int)$entry['sell'],1.0,
            $this->plugin->getFactionStrongholds()->sellBoostPercent($player,(string)$id)>0,
            \Network\Core\Player\RankService::sellMultiplier($rank)>1.0);
        $payout=$unit*$count;
        $player->getInventory()->setItemInHand(VanillaItems::AIR());
        if(!$this->plugin->getEconomy()->adjustWallet($player,$payout,'Shop sale: '.$entry['label'].' x'.$count)){$player->getInventory()->setItemInHand($held);$player->sendMessage('§cSale could not be saved. Your items were returned.');return;}
        $player->sendMessage('§aSold '.$count.'x '.$entry['label'].' for $'.number_format($payout).'.');
    }
}
