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
        $jackpot = $this->plugin->getJackpot();
        if($jackpot === null){
            $sender->sendMessage("§cThe jackpot is not ready yet.");
            return true;
        }
        $sub = strtolower((string)($args[0] ?? "status"));
        // status + draw (admin) work from console so staff can watch
        // the pool and force a draw without joining in-game. Buying
        // tickets needs a player (wallet + per-player cap identity).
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
        if($sub === "status" || $sub === ""){
            $nextIn = max(0, JackpotService::DRAW_INTERVAL_SECONDS - (time() - $jackpot->lastDrawAt()));
            $mine = $sender instanceof Player ? $jackpot->ticketsFor("player:" . $sender->getUniqueId()->toString()) : null;
            $sender->sendMessage("§6§lJACKPOT §8>> §ePool §f$" . number_format($jackpot->pool()) . " §e| tickets §f" . $jackpot->ticketCount()
                . ($mine !== null ? " §e| your tickets §f" . $mine : "") . " §e| next draw in §f" . gmdate("H:i", $nextIn));
            $sender->sendMessage("§7Tickets §f$" . number_format(JackpotService::TICKET_PRICE) . " §7each — §f/jackpot buy <amount>§7. AI factions buy in with real faction funds and can win too.");
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("§cBuying jackpot tickets can only be done in-game. Console can use: /jackpot status|draw.");
            return true;
        }
        $uuid = $sender->getUniqueId()->toString();
        if($sub === "buy"){
            $count = max(1, (int)($args[1] ?? 1));
            $buyerKey = "player:" . $uuid;
            // Snapshot the cap state BEFORE buying, so a cap rejection
            // can be explained with the numbers as they were.
            $heldBefore = $jackpot->ticketsFor($buyerKey);
            $remainingBefore = $jackpot->remainingAllowance($buyerKey, JackpotService::TICKET_PRICE);
            $tickets = $jackpot->buyPlayerTickets($uuid, $sender->getName(), $count);
            if($tickets === []){
                if($count > $remainingBefore){
                    $sender->sendMessage("§6§lJACKPOT §8>> §cYou can only spend §f$" . number_format(JackpotService::MAX_SPEND_PER_BUYER_PER_DRAW) . " §con jackpot tickets per draw (§f" . JackpotService::maxTicketsPerDraw(JackpotService::TICKET_PRICE) . " §ctickets at §f$" . number_format(JackpotService::TICKET_PRICE) . " §ceach). You already hold §f" . $heldBefore . " §cticket(s) this draw and can still buy §f" . $remainingBefore . " §cmore.");
                    return true;
                }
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
            $remainingAfter = $jackpot->remainingAllowance($buyerKey, JackpotService::TICKET_PRICE);
            $sender->sendMessage("§6§lJACKPOT §8>> §aBought §f" . count($tickets) . " §aticket(s) for §f$" . number_format(count($tickets) * JackpotService::TICKET_PRICE) . "§a" . ($bonus > 0 ? " §7(+ §f" . $bonus . " §7bonus tickets from your Frozen stronghold perk)" : "") . ". Pool is now §f$" . number_format($jackpot->pool()) . "§a. You can still buy §f" . $remainingAfter . " §amore ticket(s) this draw.");
            return true;
        }
        // status + draw are handled at the top of execute() so console
        // can use them; anything else is an unknown subcommand.
        $sender->sendMessage("§cUsage: /jackpot [buy <amount>|status|draw]");
        return true;
    }
}
