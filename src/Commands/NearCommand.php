<?php
declare(strict_types=1);
namespace Network\Core\Commands;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use Network\Core\Enchantments\EnchantFinishRules;
use Network\Core\Player\NearRules;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /near [player] — wiki: Changelog 2020-07-31.
 * Without an argument: list players within 100 blocks, nearest first.
 * With a player name: look for that specific player (distance if near).
 * Players wearing Ghost / Ghostly Ghost / Discombobulate are hidden from
 * enemy and neutral lookups (NearRules), but still shown to their own
 * faction members. This is the Discombobulate/Ghost mechanic, not a
 * separate system.
 */
final class NearCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("near", "List nearby players, or look for a specific player", "/near [player]");
        $this->setPermission("originalnetwork.near");
    }

    public function execute(CommandSender $sender, string $label, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("§cOnly players can use /near.");
            return true;
        }
        $viewerFaction = $this->plugin->getDatabase()->getFactionForPlayer($sender->getUniqueId()->toString());
        $viewerFactionId = is_array($viewerFaction) ? (string)($viewerFaction["faction_id"] ?? "") : null;
        if($viewerFactionId === ""){ $viewerFactionId = null; }
        $entries = [];
        foreach($sender->getWorld()->getPlayers() as $other){
            if($other->getUniqueId()->toString() === $sender->getUniqueId()->toString()){ continue; }
            $otherFaction = $this->plugin->getDatabase()->getFactionForPlayer($other->getUniqueId()->toString());
            $otherFactionId = is_array($otherFaction) ? (string)($otherFaction["faction_id"] ?? "") : null;
            if($otherFactionId === ""){ $otherFactionId = null; }
            $armorEnchants = [];
            foreach($other->getArmorInventory()->getContents() as $piece){
                foreach(CosmicEnchantItemCodec::readItem($piece) as $id => $level){
                    $armorEnchants[$id] = max((int)($armorEnchants[$id] ?? 0), (int)$level);
                }
            }
            $distance = $sender->getPosition()->distance($other->getPosition());
            $pos = $other->getPosition();
            $claim = $this->plugin->getFactionTerritory()->claimAt($other->getWorld()->getFolderName(), ((int)floor($pos->x)) >> 4, ((int)floor($pos->z)) >> 4);
            $claimOwner = is_array($claim) ? (string)($claim["owner"] ?? "") : "";
            $inOwn = $otherFactionId !== null && $claimOwner === $otherFactionId;
            $inAlly = $otherFactionId !== null && $claimOwner !== "" && $this->plugin->getFactionDiplomacy()->relation($otherFactionId, $claimOwner) === "ally";
            $hidden = EnchantFinishRules::ghostHidden((int)($armorEnchants["ghost"] ?? 0), $inOwn, $inAlly)
                || EnchantFinishRules::ghostlyHidden((int)($armorEnchants["ghostly_ghost"] ?? 0), $distance)
                || (int)($armorEnchants["discombobulate"] ?? 0) > 0;
            $entries[] = [
                "uuid" => $other->getUniqueId()->toString(),
                "name" => $other->getName(),
                "distance" => $distance,
                "faction_id" => $otherFactionId,
                "hidden" => $hidden,
            ];
        }
        $visible = NearRules::visible($entries, $viewerFactionId);
        if(isset($args[0])){
            $wanted = strtolower((string)$args[0]);
            foreach($visible as $entry){
                if(strtolower($entry["name"]) === $wanted){
                    $sender->sendMessage("§a" . $entry["name"] . " §7is §f" . (int)round($entry["distance"]) . " §7blocks away.");
                    return true;
                }
            }
            $sender->sendMessage("§e" . $args[0] . " §7is not near you (or is hidden from /near).");
            return true;
        }
        if($visible === []){
            $sender->sendMessage("§7No players nearby.");
            return true;
        }
        $sender->sendMessage("§6Players nearby:");
        foreach($visible as $entry){
            $sender->sendMessage("§f" . $entry["name"] . " §7— §f" . (int)round($entry["distance"]) . " §7blocks");
        }
        return true;
    }
}
