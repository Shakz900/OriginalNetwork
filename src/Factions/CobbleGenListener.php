<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use pocketmine\block\VanillaBlocks;
use pocketmine\event\block\BlockFormEvent;
use pocketmine\event\Listener;

/**
 * Cancels vanilla cobblestone/stone generation from lava + water (wiki:
 * Base Building Guide — cobblestone generation is disabled on CosmicPE).
 * Obsidian formation is left alone.
 */
final class CobbleGenListener implements Listener{
    public function onBlockForm(BlockFormEvent $event) : void{
        $new = $event->getNewState();
        if(CobbleGenRules::isDisabledFormation($new->getTypeId(), VanillaBlocks::COBBLESTONE()->getTypeId(), VanillaBlocks::STONE()->getTypeId())){
            $event->cancel();
        }
    }
}
