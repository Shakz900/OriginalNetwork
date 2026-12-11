<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;

/**
 * Join-time escrow notices: pending deals waiting on this player, and
 * items held in their escrow returns box (offline releases / refunds).
 * Deposits are already persisted, so a disconnect can never strand an
 * asset — this is only the nudge to come and collect / act on it.
 */
final class EscrowListener implements Listener{

    public function __construct(private Main $plugin){}

    public function onPlayerJoin(PlayerJoinEvent $event) : void{
        $player = $event->getPlayer();
        $escrow = $this->plugin->getEscrow();
        $uuid = $player->getUniqueId()->toString();
        $waiting = 0;
        foreach($escrow->store()->dealsFor($uuid) as $raw){
            $deal = new EscrowDeal($raw);
            if($deal->status() === EscrowDeal::STATUS_PENDING && $deal->counterpartyUuid() === $uuid){ ++$waiting; }
            elseif($deal->status() === EscrowDeal::STATUS_ACTIVE && !(bool)($deal->side($deal->sideOf($uuid))["deposited"] ?? false)){ ++$waiting; }
            elseif($deal->status() === EscrowDeal::STATUS_READY && (int)($deal->side($deal->sideOf($uuid))["confirms"] ?? 0) < $deal->requiredConfirms($escrow->highValueThreshold())){ ++$waiting; }
        }
        if($waiting > 0){
            $player->sendMessage("§6§lESCROW §r§eYou have " . $waiting . " deal(s) waiting on you. Check them with §f/escrow§e.");
        }
        $returns = $escrow->store()->returnsCount($uuid);
        if($returns > 0){
            $player->sendMessage("§6§lESCROW §r§aYou have " . $returns . " item(s) held for you. Collect them with §f/escrow collect§a.");
        }
    }
}
