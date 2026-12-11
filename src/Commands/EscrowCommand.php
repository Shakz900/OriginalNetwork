<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /escrow — neutral third-party trades.
 *
 * /escrow                          — open the escrow menu
 * /escrow create <player|anyone> <your offer> <their offer>
 * /escrow view <id>                — deal detail + actions
 * /escrow accept <id>              — accept a pending deal
 * /escrow deposit <id>             — deposit your whole offer
 * /escrow confirm <id>             — confirm a fully-deposited deal
 * /escrow cancel <id>              — cancel (deposits refunded)
 * /escrow dispute <id> [reason]    — freeze a deal for staff
 * /escrow history                  — your escrow journal
 * /escrow stats                    — your reputation + server totals
 * /escrow listings                 — public deals anyone can accept
 * /escrow collect                  — collect items held for you (offline release / refunds)
 *
 * Staff (originalnetwork.admin):
 * /escrow admin                    — totals + disputed deals
 * /escrow inspect <id>             — same as view, for staff
 * /escrow resolve <id> <release|refund|middleman-fault>
 * /escrow journal                  — recent audit log
 *
 * Offer tokens (per side, comma-separated): money (5000, 5k, 1.5m),
 * "hand" for the item in your hand, "faction" for your faction, "none".
 * Account selling is not supported.
 */
final class EscrowCommand extends Command{
    public function __construct(private Main $plugin){
        parent::__construct("escrow", "Escrow: safe player-to-player trades held by a neutral third party", "/escrow [create|view|accept|deposit|confirm|cancel|dispute|history|stats|listings|collect|admin|inspect|resolve|journal]");
        $this->setAliases(["esc"]);
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){ return true; }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $escrow = $this->plugin->getEscrow();
        $action = strtolower((string)($args[0] ?? ""));
        if($action === "" || $action === "menu" || $action === "open"){
            $escrow->open($sender);
            return true;
        }
        if($action === "create"){
            $targetName = (string)($args[1] ?? "");
            $offer = (string)($args[2] ?? "");
            $request = (string)($args[3] ?? "");
            if($targetName === "" || $offer === "" || $request === ""){
                $sender->sendMessage("§cUsage: /escrow create <player|anyone> <your offer> <their offer>");
                $sender->sendMessage("§7Example: §f/escrow create Steve hand 5000 §7— your hand item for their $5,000.");
                $sender->sendMessage("§7Example: §f/escrow create anyone 10000 none §7— public listing, first acceptor gets $10,000.");
                $sender->sendMessage("§7Offers: money (5000 / 5k / 1.5m), §fhand§7, §ffaction§7, §fnone§7.");
                return true;
            }
            $isPublic = strtolower($targetName) === "anyone";
            $target = $isPublic ? null : $this->plugin->getServer()->getPlayerExact($targetName);
            if(!$isPublic && $target === null){
                $sender->sendMessage("§c" . $targetName . " is not online. Escrow deals need both players online to create; use §fanyone §cfor a public listing.");
                return true;
            }
            $escrow->create($sender, $target, $offer, $request, $isPublic);
            return true;
        }
        if($action === "view" || $action === "inspect"){
            $id = (int)($args[1] ?? 0);
            if($id <= 0){ $sender->sendMessage("§cUsage: /escrow view <id> — see ids in /escrow."); return true; }
            $escrow->view($sender, $id);
            return true;
        }
        if($action === "accept"){
            $id = (int)($args[1] ?? 0);
            if($id <= 0){ $sender->sendMessage("§cUsage: /escrow accept <id>"); return true; }
            $escrow->accept($sender, $id);
            return true;
        }
        if($action === "deposit"){
            $id = (int)($args[1] ?? 0);
            if($id <= 0){ $sender->sendMessage("§cUsage: /escrow deposit <id> — hold the item you offered in your hand."); return true; }
            $escrow->deposit($sender, $id);
            return true;
        }
        if($action === "confirm"){
            $id = (int)($args[1] ?? 0);
            if($id <= 0){ $sender->sendMessage("§cUsage: /escrow confirm <id>"); return true; }
            $escrow->confirm($sender, $id);
            return true;
        }
        if($action === "cancel"){
            $id = (int)($args[1] ?? 0);
            if($id <= 0){ $sender->sendMessage("§cUsage: /escrow cancel <id>"); return true; }
            $escrow->cancel($sender, $id);
            return true;
        }
        if($action === "dispute"){
            $id = (int)($args[1] ?? 0);
            if($id <= 0){ $sender->sendMessage("§cUsage: /escrow dispute <id> [reason]"); return true; }
            $reason = trim(implode(" ", array_slice($args, 2)));
            $escrow->dispute($sender, $id, $reason);
            return true;
        }
        if($action === "resolve"){
            if(!$sender->hasPermission("originalnetwork.admin")){
                $sender->sendMessage("§cOnly staff can resolve escrow disputes.");
                return true;
            }
            $id = (int)($args[1] ?? 0);
            $mode = strtolower((string)($args[2] ?? ""));
            if($id <= 0 || !in_array($mode, ["release", "refund"], true)){
                $sender->sendMessage("§cUsage: /escrow resolve <id> <release|refund|middleman-fault>");
                return true;
            }
            $escrow->resolve($sender, $id, $mode);
            return true;
        }
        if($action === "history"){
            $escrow->showHistory($sender);
            return true;
        }
        if($action === "stats"){
            $escrow->showStats($sender);
            return true;
        }
        if($action === "listings" || $action === "list" || $action === "browse"){
            $escrow->openListings($sender);
            return true;
        }
        if($action === "collect"){
            $escrow->collect($sender);
            return true;
        }
        if($action === "admin"){
            $escrow->showAdmin($sender);
            return true;
        }
        if($action === "journal"){
            $escrow->showJournal($sender);
            return true;
        }
        $sender->sendMessage("§cUsage: /escrow [create|view|accept|deposit|confirm|cancel|dispute|history|stats|listings|collect|admin|inspect|resolve|journal]");
        $sender->sendMessage("§7Or just run §f/escrow §7to open the menu.");
        return true;
    }
}
