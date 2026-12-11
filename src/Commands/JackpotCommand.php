<?php
declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Economy\JackpotService;
use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /jackpot — CosmicPE jackpot (chunk 2).
 * /jackpot shows the pool, your tickets and the next draw. /jackpot buy
 * <n> buys tickets at $500 each (PLUGIN DEFAULT — the wiki never publishes
 * a ticket price; see JackpotService). Money is deducted from your real
 * wallet before any ticket is minted; a failed debit never mints a ticket.
 * AI factions buy tickets from their real faction funds too, and can win.
 * /jackpot draw is admin-only and runs the draw immediately; the prize
 * settles atomically and crash-safely (see JackpotService).
 */
final class JackpotCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("jackpot", "CosmicPE jackpot", "/jackpot [buy <amount>|status|draw]");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("§cThis command can only be used in-game.");
            return true;
        }
        $jackpot = $this->plugin->getJackpot();
        if($jackpot === null){
            $sender->sendMessage("§cThe jackpot is not ready yet.");
            return true;
        }
        $sub = strtolower((string)($args[0] ?? "status"));
        $uuid = $sender->getUniqueId()->toString();
        if($sub === "buy"){
            $count = max(1, (int)($args[1] ?? 1));
            $tickets = $jackpot->buyPlayerTickets($uuid, $sender->getName(), $count);
            if($tickets === []){
                $sender->sendMessage("§6§lJACKPOT §8>> §cCould not buy tickets — check your balance (tickets are §f$" . number_format(JackpotService::TICKET_PRICE) . " §ceach).");
                return true;
            }
            // Frozen stronghold perk (wiki): +10% bonus /jackpot tickets.
            // Bonus tickets are a documented perk, not free money: they add
            // win chance, they do not add money to the pool.
            $bonus = 0;
            if($this->plugin->getFactionStrongholds()->hasPerkForPlayer($sender, "frozen_jackpot_bonus")){
                $bonus = (int)floor(count($tickets) * 0.10);
                if($bonus > 0){ $jackpot->grantBonusTickets("player:" . $uuid, $sender->getName(), "player", $bonus); }
            }
            $sender->sendMessage("§6§lJACKPOT §8>> §aBought §f" . count($tickets) . " §aticket(s) for §f$" . number_format(count($tickets) * JackpotService::TICKET_PRICE) . "§a" . ($bonus > 0 ? " §7(+ §f" . $bonus . " §7bonus tickets from your Frozen stronghold perk)" : "") . ". Pool is now §f$" . number_format($jackpot->pool()) . "§a.");
            return true;
        }
        if($sub === "draw"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cOnly admins can force a jackpot draw.");
                return true;
            }
            if($jackpot->ticketCount() === 0){
                $sender->sendMessage("§6§lJACKPOT §8>> §eNo tickets sold — nothing to draw.");
                return true;
            }
            $winner = $jackpot->draw(random_int(0, $jackpot->ticketCount() - 1), time());
            $draws = $jackpot->draws();
            $record = end($draws);
            if($winner === null || $record === false){
                $sender->sendMessage("§6§lJACKPOT §8>> §eThe draw did not complete.");
                return true;
            }
            $this->plugin->getServer()->broadcastMessage("§6§lJACKPOT §8>> §e" . $record["winnerName"] . " §ewon §f$" . number_format((int)$record["prize"]) . "§e!");
            return true;
        }
        $mine = $jackpot->ticketsFor("player:" . $uuid);
        $nextIn = max(0, JackpotService::DRAW_INTERVAL_SECONDS - (time() - $jackpot->lastDrawAt()));
        $sender->sendMessage("§6§lJACKPOT §8>> §ePool §f$" . number_format($jackpot->pool()) . " §e| tickets §f" . $jackpot->ticketCount() . " §e| your tickets §f" . $mine . " §e| next draw in §f" . gmdate("H:i", $nextIn));
        $sender->sendMessage("§7Tickets §f$" . number_format(JackpotService::TICKET_PRICE) . " §7each — §f/jackpot buy <amount>§7. AI factions buy in with real faction funds and can win too.");
        return true;
    }
}
