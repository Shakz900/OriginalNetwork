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
        'obsidian'=>['label'=>'Obsidian','buy'=>35,'sell'=>15]
    ];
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
            default=>null
        };
    }
    public static function findByTypeId(int $typeId):?string{
        foreach(array_keys(self::ITEMS) as $id){$item=self::item($id);if($item!==null&&$item->getTypeId()===$typeId){return $id;}}
        return null;
    }
}
