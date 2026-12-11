<?php
declare(strict_types=1);

namespace Network\Core\World;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\server\CommandEvent;
use pocketmine\player\Player;

/**
 * End live rules (wiki End page, EndRules):
 * - About 50 commands are blocked in the End (/ah, /alchemist, /f home,
 *   /home, /warp, /trade, ... — see EndRules::BLOCKED_COMMANDS).
 * - The pet limit (max 5 carried in) is enforced in EndService::sendToEnd.
 * - Disabled enchantments/tiers in the End are enforced where procs fire
 *   (CosmicEnchantService consults EndRules before applying Soul/Heroic/
 *   Mastery and Obliterate/Ragdoll/Rocket Escape effects in the End).
 *
 * Axolotl 5.51.3 removed PlayerCommandPreprocessEvent: player commands
 * now fire pocketmine\event\server\CommandEvent (getCommand() has no
 * leading slash; getSender() is the CommandSender). The wiki blocks these
 * commands by name in the End, so the name check is the enforcement.
 */
final class EndRulesListener implements Listener{
    public function onCommand(CommandEvent $event) : void{
        $sender = $event->getSender();
        if(!$sender instanceof Player){ return; }
        $player = $sender;
        if($player->getWorld()->getFolderName() !== "end"){ return; }
        $parts = preg_split('/\s+/', strtolower($event->getCommand())) ?: [];
        if($parts === []){ return; }
        $one = (string)$parts[0];
        $two = $one . " " . (string)($parts[1] ?? "");
        if(EndRules::commandBlocked($two) || EndRules::commandBlocked($one)){
            $event->cancel();
            $player->sendMessage("§5The End §8>> §cThat command is blocked in the End.");
        }
    }
}
