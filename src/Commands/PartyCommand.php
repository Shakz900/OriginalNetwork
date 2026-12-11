<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * /party — parties (2026-12-11, Wishlist §9 BLOCKER).
 * /party create | invite <player> | accept [leader] | decline [leader]
 *   | leave | kick <player> | disband | list | queue | unqueue
 *
 * Party cap is 5 (PLUGIN DEFAULT, matches 5v5), invites expire after
 * 60 seconds, and parties queue UNRANKED only — see PartyService.
 * Queueing needs an opposing party of the same size; the queue never
 * splits a party across matches. Leaving, kicking or disbanding
 * mid-queue removes the whole party from the queue cleanly.
 * Also reachable as /practice party <subcommand...> (PracticeCommand
 * forwards to this command).
 */
final class PartyCommand extends Command{

    public function __construct(private Main $plugin){
        parent::__construct("party", "Create and manage a practice party", "/party <create|invite|accept|decline|leave|kick|disband|list|queue|unqueue>");
        $this->setPermission("originalnetwork.command");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command can only be used in-game.");
            return true;
        }
        $parties = $this->plugin->getPartyService();
        if($parties === null){
            $sender->sendMessage("§cParties are not ready yet.");
            return true;
        }
        $uuid = $sender->getUniqueId()->toString();
        $sub = strtolower($args[0] ?? "list");

        switch($sub){
            case "create":{
                $result = $parties->create($uuid, $sender->getName());
                if(!$result["ok"]){
                    $sender->sendMessage("§c" . (string) $result["error"]);
                    return true;
                }
                $sender->sendMessage("§a§lPARTY §r§aParty created — you are the leader. Invite with §f/party invite <player>§a.");
                return true;
            }
            case "invite":{
                $targetName = (string) ($args[1] ?? "");
                if($targetName === ""){
                    $sender->sendMessage("§eUsage: /party invite <player>");
                    return true;
                }
                $party = $parties->getPartyFor($uuid);
                if($party === null){
                    $sender->sendMessage("§cYou are not in a party. Create one with §f/party create§c.");
                    return true;
                }
                $target = $this->plugin->getServer()->getPlayerExact($targetName);
                if(!$target instanceof Player){
                    $sender->sendMessage("§c" . $targetName . " is not online.");
                    return true;
                }
                $result = $parties->invite((string) $party["id"], $uuid, $target->getUniqueId()->toString(), $target->getName());
                if(!$result["ok"]){
                    $sender->sendMessage("§c" . (string) $result["error"]);
                    return true;
                }
                $sender->sendMessage("§aInvited §f" . $target->getName() . " §ato your party (invite expires in 60s).");
                $target->sendMessage("§b§lPARTY INVITE §r§f" . $sender->getName() . " §7invited you to their party. §f/party accept " . $sender->getName() . " §7to join.");
                return true;
            }
            case "accept":{
                $leaderName = (string) ($args[1] ?? "");
                $partyId = null;
                if($leaderName !== ""){
                    foreach($parties->pendingInvitesFor($uuid) as $pending){
                        if(strcasecmp((string) $pending["leaderName"], $leaderName) === 0){
                            $partyId = (string) $pending["partyId"];
                            break;
                        }
                    }
                    if($partyId === null){
                        $sender->sendMessage("§cYou have no pending invite from " . $leaderName . ".");
                        return true;
                    }
                }
                $result = $parties->accept($uuid, $partyId);
                if(!$result["ok"]){
                    $sender->sendMessage("§c" . (string) $result["error"]);
                    return true;
                }
                $party = $result["party"];
                $sender->sendMessage("§aYou joined §f" . (string) $party["leaderName"] . "§a's party (" . count($party["members"]) . "/5).");
                $this->announce($party, "§a" . $sender->getName() . " §7joined the party.", $uuid);
                return true;
            }
            case "decline":{
                $leaderName = (string) ($args[1] ?? "");
                $partyId = null;
                if($leaderName !== ""){
                    foreach($parties->pendingInvitesFor($uuid) as $pending){
                        if(strcasecmp((string) $pending["leaderName"], $leaderName) === 0){
                            $partyId = (string) $pending["partyId"];
                            break;
                        }
                    }
                }
                $result = $parties->decline($uuid, $partyId);
                if(!$result["ok"]){
                    $sender->sendMessage("§c" . (string) $result["error"]);
                    return true;
                }
                $sender->sendMessage("§eParty invite declined.");
                return true;
            }
            case "leave":{
                $party = $parties->getPartyFor($uuid);
                $wasQueued = $party !== null && $this->plugin->getPracticeMatches()->isPartyQueued((string) $party["id"]);
                $result = $parties->leave($uuid);
                if(!$result["ok"]){
                    $sender->sendMessage("§c" . (string) $result["error"]);
                    return true;
                }
                if($wasQueued){
                    $this->plugin->getPracticeMatches()->removePartyFromQueue((string) $party["id"]);
                }
                if($result["disbanded"] ?? false){
                    $sender->sendMessage("§eYou left — the party disbanded (you were the last member).");
                    return true;
                }
                $sender->sendMessage("§eYou left the party.");
                $this->announce($result["party"], "§e" . $sender->getName() . " §7left the party.", $uuid);
                return true;
            }
            case "kick":{
                $targetName = (string) ($args[1] ?? "");
                if($targetName === ""){
                    $sender->sendMessage("§eUsage: /party kick <player>");
                    return true;
                }
                $party = $parties->getPartyFor($uuid);
                if($party === null){
                    $sender->sendMessage("§cYou are not in a party.");
                    return true;
                }
                $target = $this->plugin->getServer()->getPlayerExact($targetName);
                $targetUuid = $target instanceof Player ? $target->getUniqueId()->toString() : null;
                if($targetUuid === null){
                    foreach($party["members"] as $member){
                        if(strcasecmp((string) $member["name"], $targetName) === 0){
                            $targetUuid = (string) $member["uuid"];
                            break;
                        }
                    }
                }
                if($targetUuid === null){
                    $sender->sendMessage("§c" . $targetName . " is not in your party.");
                    return true;
                }
                $wasQueued = $this->plugin->getPracticeMatches()->isPartyQueued((string) $party["id"]);
                $result = $parties->kick($uuid, $targetUuid);
                if(!$result["ok"]){
                    $sender->sendMessage("§c" . (string) $result["error"]);
                    return true;
                }
                if($wasQueued){
                    $this->plugin->getPracticeMatches()->removePartyFromQueue((string) $party["id"]);
                }
                $sender->sendMessage("§eKicked §f" . $targetName . " §efrom the party.");
                if($target instanceof Player){
                    $target->sendMessage("§cYou were kicked from " . $sender->getName() . "'s party.");
                }
                return true;
            }
            case "disband":{
                $party = $parties->getPartyFor($uuid);
                $wasQueued = $party !== null && $this->plugin->getPracticeMatches()->isPartyQueued((string) $party["id"]);
                $result = $parties->disband($uuid);
                if(!$result["ok"]){
                    $sender->sendMessage("§c" . (string) $result["error"]);
                    return true;
                }
                if($wasQueued && $party !== null){
                    $this->plugin->getPracticeMatches()->removePartyFromQueue((string) $party["id"]);
                }
                $sender->sendMessage("§eYour party was disbanded.");
                return true;
            }
            case "queue":{
                $party = $parties->getPartyFor($uuid);
                if($party === null){
                    $sender->sendMessage("§cYou are not in a party. Create one with §f/party create§c.");
                    return true;
                }
                if((string) $party["leaderUuid"] !== $uuid){
                    $sender->sendMessage("§cOnly the party leader can queue the party.");
                    return true;
                }
                if(count($party["members"]) < 2){
                    $sender->sendMessage("§cInvite someone first — a party needs at least 2 members to queue.");
                    return true;
                }
                $players = [];
                foreach($party["members"] as $member){
                    $online = $this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString((string) $member["uuid"]));
                    if(!$online instanceof Player || !$online->isConnected()){
                        $sender->sendMessage("§c" . (string) $member["name"] . " is offline — the whole party must be online to queue.");
                        return true;
                    }
                    $players[] = $online;
                }
                $this->plugin->getPracticeMatches()->queueParty((string) $party["id"], $players);
                return true;
            }
            case "unqueue":{
                $party = $parties->getPartyFor($uuid);
                if($party === null){
                    $sender->sendMessage("§cYou are not in a party.");
                    return true;
                }
                $this->plugin->getPracticeMatches()->removePartyFromQueue((string) $party["id"]);
                $sender->sendMessage("§eYour party left the matchmaking queue.");
                return true;
            }
            case "list":
            default:{
                $party = $parties->getPartyFor($uuid);
                if($party === null){
                    $pending = $parties->pendingInvitesFor($uuid);
                    if($pending !== []){
                        $sender->sendMessage("§b§lPARTY §7| §fYou have pending invites:");
                        foreach($pending as $invite){
                            $sender->sendMessage("§7- §f" . (string) $invite["leaderName"] . " §7— accept with §f/party accept " . (string) $invite["leaderName"]);
                        }
                        return true;
                    }
                    $sender->sendMessage("§7You are not in a party. Create one with §f/party create§7.");
                    return true;
                }
                $sender->sendMessage("§b§lPARTY §r§7— leader §f" . (string) $party["leaderName"] . " §7(" . count($party["members"]) . "/5)");
                foreach($party["members"] as $member){
                    $sender->sendMessage("§7- §f" . (string) $member["name"] . ((string) $member["uuid"] === (string) $party["leaderUuid"] ? " §e[LEADER]" : ""));
                }
                foreach($party["invites"] as $invite){
                    $sender->sendMessage("§7- §8" . (string) $invite["name"] . " §7(invited, expires soon)");
                }
                return true;
            }
        }
    }

    /** Message every online party member except $exceptUuid. */
    private function announce(?array $party, string $message, ?string $exceptUuid = null) : void{
        if($party === null){
            return;
        }
        foreach($party["members"] as $member){
            if($exceptUuid !== null && (string) $member["uuid"] === $exceptUuid){
                continue;
            }
            $online = $this->plugin->getServer()->getPlayerByUUID(\Ramsey\Uuid\Uuid::fromString((string) $member["uuid"]));
            if($online instanceof Player){
                $online->sendMessage($message);
            }
        }
    }
}
