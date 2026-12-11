<?php
declare(strict_types=1);
namespace Network\Core\Economy;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\block\VanillaBlocks;
final class ShopCatalog{
    private const ITEMS=[
        'cobblestone'=>['label'=>'Cobblestone','buy'=>3,'sell'=>1],
        'stone'=>['label'=>'Stone','buy'=>3,'sell'=>1],
        'dirt'=>['label'=>'Dirt','buy'=>3,'sell'=>1],
        'sand'=>['label'=>'Sand','buy'=>4,'sell'=>1],
        'gravel'=>['label'=>'Gravel','buy'=>4,'sell'=>1],
        'netherrack'=>['label'=>'Netherrack','buy'=>4,'sell'=>1],
        'oak_log'=>['label'=>'Oak Log','buy'=>12,'sell'=>5],
        'coal'=>['label'=>'Coal','buy'=>18,'sell'=>8],
        'redstone_dust'=>['label'=>'Redstone Dust','buy'=>12,'sell'=>4],
        'lapis_lazuli'=>['label'=>'Lapis Lazuli','buy'=>15,'sell'=>5],
        'nether_quartz'=>['label'=>'Nether Quartz','buy'=>18,'sell'=>6],
        'flint'=>['label'=>'Flint','buy'=>8,'sell'=>3],
        'clay'=>['label'=>'Clay','buy'=>10,'sell'=>3],
        'gunpowder'=>['label'=>'Gunpowder','buy'=>12,'sell'=>4],
        'iron_ingot'=>['label'=>'Iron Ingot','buy'=>45,'sell'=>20],
        'gold_ingot'=>['label'=>'Gold Ingot','buy'=>65,'sell'=>30],
        'emerald'=>['label'=>'Emerald','buy'=>180,'sell'=>80],
        'diamond'=>['label'=>'Diamond','buy'=>225,'sell'=>100],
        'obsidian'=>['label'=>'Obsidian','buy'=>35,'sell'=>15],
        // TNT: buy-only. $50 each is a PLUGIN DEFAULT — the wiki gives no TNT price.
        'tnt'=>['label'=>'TNT','buy'=>50,'sell'=>null],
        // Spawner loot: sell-only. Only "snowman_soul" ($3,600) is a wiki
        // price; every other sell price below is a PLUGIN DEFAULT — the wiki
        // gives no per-item sell price for these drops.
        'blaze_rod'=>['label'=>'Blaze Rod','buy'=>null,'sell'=>25],
        'ender_pearl'=>['label'=>'Ender Pearl','buy'=>null,'sell'=>30],
        'string'=>['label'=>'String','buy'=>null,'sell'=>2],
        'spider_eye'=>['label'=>'Spider Eye','buy'=>null,'sell'=>5],
        'bone'=>['label'=>'Bone','buy'=>null,'sell'=>3],
        'arrow'=>['label'=>'Arrow','buy'=>null,'sell'=>2],
        'rotten_flesh'=>['label'=>'Rotten Flesh','buy'=>null,'sell'=>1],
        'leather'=>['label'=>'Leather','buy'=>null,'sell'=>4],
        'feather'=>['label'=>'Feather','buy'=>null,'sell'=>2],
        'wool'=>['label'=>'Wool','buy'=>null,'sell'=>3],
        'slimeball'=>['label'=>'Slimeball','buy'=>null,'sell'=>5],
        'snowman_soul'=>['label'=>'Snowman Soul','buy'=>null,'sell'=>3600,'custom_name'=>'§bSnowman Soul'],
        'raw_beef'=>['label'=>'Raw Beef','buy'=>null,'sell'=>3],
        'raw_porkchop'=>['label'=>'Raw Porkchop','buy'=>null,'sell'=>3],
        'raw_mutton'=>['label'=>'Raw Mutton','buy'=>null,'sell'=>3],
        'raw_chicken'=>['label'=>'Raw Chicken','buy'=>null,'sell'=>3],
        'cooked_beef'=>['label'=>'Cooked Beef','buy'=>null,'sell'=>5],
        'cooked_porkchop'=>['label'=>'Cooked Porkchop','buy'=>null,'sell'=>5],
        'cooked_mutton'=>['label'=>'Cooked Mutton','buy'=>null,'sell'=>5],
        'cooked_chicken'=>['label'=>'Cooked Chicken','buy'=>null,'sell'=>5],
        'gold_nugget'=>['label'=>'Gold Nugget','buy'=>null,'sell'=>5],
    ];
    /**
     * Buyable spawners (wiki values for the cheap types; Mystery $3,000,000
     * is the wiki price for a random spawner). Sold one at a time via
     * ShopService::buySpawner(), NOT through the generic 16/64 buy list.
     * Keys are FactionSpawnerService::MOB_TYPES keys, plus "mystery".
     */
    public const SPAWNER_BUY = [
        'mystery' => 3000000,
        'chicken' => 65000,
        'pig' => 65000,
        'sheep' => 95000,
        'spider' => 95000,
        'wolf' => 95000,
        'skeleton' => 115000,
        'zombie' => 115000,
        'cow' => 162000,
    ];
    public static function spawnerPrice(string $type) : ?int{
        return self::SPAWNER_BUY[strtolower(trim($type))] ?? null;
    }
    public static function all():array{return self::ITEMS;}
    public static function get(string $id):?array{return self::ITEMS[$id]??null;}
    public static function item(string $id):?Item{
        return match($id){
            'cobblestone'=>VanillaBlocks::COBBLESTONE()->asItem(),
            'stone'=>VanillaBlocks::STONE()->asItem(),
            'dirt'=>VanillaBlocks::DIRT()->asItem(),
            'sand'=>VanillaBlocks::SAND()->asItem(),
            'gravel'=>VanillaBlocks::GRAVEL()->asItem(),
            'netherrack'=>VanillaBlocks::NETHERRACK()->asItem(),
            'oak_log'=>VanillaBlocks::OAK_LOG()->asItem(),
            'coal'=>VanillaItems::COAL(),
            'redstone_dust'=>VanillaItems::REDSTONE_DUST(),
            'lapis_lazuli'=>VanillaItems::LAPIS_LAZULI(),
            'nether_quartz'=>VanillaItems::NETHER_QUARTZ(),
            'flint'=>VanillaItems::FLINT(),
            'clay'=>VanillaItems::CLAY(),
            'gunpowder'=>VanillaItems::GUNPOWDER(),
            'iron_ingot'=>VanillaItems::IRON_INGOT(),
            'gold_ingot'=>VanillaItems::GOLD_INGOT(),
            'emerald'=>VanillaItems::EMERALD(),
            'diamond'=>VanillaItems::DIAMOND(),
            'obsidian'=>VanillaBlocks::OBSIDIAN()->asItem(),
            'tnt'=>VanillaBlocks::TNT()->asItem(),
            'blaze_rod'=>VanillaItems::BLAZE_ROD(),
            'ender_pearl'=>VanillaItems::ENDER_PEARL(),
            'string'=>VanillaItems::STRING(),
            'spider_eye'=>VanillaItems::SPIDER_EYE(),
            'bone'=>VanillaItems::BONE(),
            'arrow'=>VanillaItems::ARROW(),
            'rotten_flesh'=>VanillaItems::ROTTEN_FLESH(),
            'leather'=>VanillaItems::LEATHER(),
            'feather'=>VanillaItems::FEATHER(),
            'wool'=>VanillaBlocks::WOOL()->asItem(),
            'slimeball'=>VanillaItems::SLIMEBALL(),
            'snowman_soul'=>VanillaItems::SNOWBALL()->setCustomName('§bSnowman Soul'),
            'raw_beef'=>VanillaItems::RAW_BEEF(),
            'raw_porkchop'=>VanillaItems::RAW_PORKCHOP(),
            'raw_mutton'=>VanillaItems::RAW_MUTTON(),
            'raw_chicken'=>VanillaItems::RAW_CHICKEN(),
            'cooked_beef'=>VanillaItems::STEAK(),
            'cooked_porkchop'=>VanillaItems::COOKED_PORKCHOP(),
            'cooked_mutton'=>VanillaItems::COOKED_MUTTON(),
            'cooked_chicken'=>VanillaItems::COOKED_CHICKEN(),
            'gold_nugget'=>VanillaItems::GOLD_NUGGET(),
            default=>null
        };
    }
    public static function findByTypeId(int $typeId):?string{
        foreach(array_keys(self::ITEMS) as $id){$item=self::item($id);if($item!==null&&$item->getTypeId()===$typeId){return $id;}}
        return null;
    }
    /**
     * Match a held/inventory item to a catalog id. Unlike findByTypeId(),
     * entries with a 'custom_name' (e.g. Snowman Soul, a named snowball)
     * only match an item carrying that exact custom name, so plain
     * snowballs cannot be sold as Snowman Souls.
     */
    public static function find(Item $item):?string{
        if($item->isNull()){return null;}
        foreach(self::ITEMS as $id=>$entry){
            $catalogItem=self::item($id);
            if($catalogItem===null||$catalogItem->getTypeId()!==$item->getTypeId()){continue;}
            if(isset($entry['custom_name']) && $item->getCustomName() !== $entry['custom_name']){continue;}
            return $id;
        }
        return null;
    }
}
