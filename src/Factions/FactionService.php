<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\player\Player;
use Throwable;

final class FactionService{

    /** Single default member cap: config has no factions.maximum-members key, so both join paths must agree. Wiki gives no max-member number. */
    private const DEFAULT_MAX_MEMBERS = 15;

    /** @var array<array-key, mixed> */
    private array $pendingInvites = [];

    public function __construct(private Main $plugin){}

    public function create(Player $player, string $name) : bool{
        $name = trim($name);
        if(!preg_match('/^[A-Za-z0-9_]{3,16}$/', $name)){
            $player->sendMessage("§cFaction names must be 3-16 characters using letters, numbers or underscores.");
            return false;
        }

        $uuid = $player->getUniqueId()->toString();
        if($this->plugin->getDatabase()->getFactionForPlayer($uuid) !== null){
            $player->sendMessage("§cYou are already in a faction.");
            return false;
        }
        if($this->plugin->getDatabase()->isFactionNameTaken($name)){
            $player->sendMessage("§cThat faction name is already taken.");
            return false;
        }

        try{
            $this->plugin->getDatabase()->createFaction(bin2hex(random_bytes(8)), $name, $uuid, time());
        }catch(Throwable $exception){
            $this->plugin->getLogger()->error("Faction creation failed: " . $exception->getMessage());
            $player->sendMessage("§cFaction creation failed. Try another name.");
            return false;
        }

        $player->sendMessage("§aFaction §f" . $name . " §acreated. You are its leader.");
        $this->plugin->getOnboarding()->recordFactionJoined($uuid);
        return true;
    }

    public function join(Player $player, string $name) : bool{
        $uuid = $player->getUniqueId()->toString();
        if($this->plugin->getDatabase()->getFactionForPlayer($uuid) !== null){
            $player->sendMessage("§cLeave your current faction before joining another.");
            return false;
        }

        $faction = $this->plugin->getDatabase()->getFactionByName(trim($name));
        if($faction === null){
            $player->sendMessage("§cFaction not found.");
            return false;
        }

        $maximumMembers = max(2, (int) $this->plugin->getConfig()->getNested("factions.maximum-members", self::DEFAULT_MAX_MEMBERS)) + $this->plugin->getFactionProgression()->memberLimitBonus((string)$faction["faction_id"]);
        if(count($this->plugin->getDatabase()->getFactionMembers($faction["faction_id"])) >= $maximumMembers){
            $player->sendMessage("§cThat faction is full.");
            return false;
        }

        try{
            $this->plugin->getDatabase()->addFactionMember($faction["faction_id"], $uuid, time());
        }catch(Throwable $exception){
            $this->plugin->getLogger()->warning("Faction join rejected: " . $exception->getMessage());
            $player->sendMessage("§cYou could not join that faction. You may already belong to one.");
            return false;
        }

        $player->sendMessage("§aYou joined faction §f" . $faction["name"] . "§a.");
        $this->plugin->getOnboarding()->recordFactionJoined($uuid);
        return true;
    }

    public function invite(Player $inviter, string $targetName) : bool{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($inviter->getUniqueId()->toString());
        if($faction === null || !in_array($faction["role"], ["leader", "officer"], true)){
            $inviter->sendMessage("§cOnly faction leaders and officers can invite players.");
            return false;
        }
        $target = $this->plugin->getServer()->getPlayerExact($targetName);
        if($target === null || !$target->isConnected()){
            $inviter->sendMessage("§cThat player is not online.");
            return false;
        }
        if($this->plugin->getDatabase()->getFactionForPlayer($target->getUniqueId()->toString()) !== null){
            $inviter->sendMessage("§cThat player already belongs to a faction.");
            return false;
        }
        $maximumMembers = max(2, (int)$this->plugin->getConfig()->getNested("factions.maximum-members", self::DEFAULT_MAX_MEMBERS)) + $this->plugin->getFactionProgression()->memberLimitBonus((string)$faction["faction_id"]);
        if(count($this->plugin->getDatabase()->getFactionMembers($faction["faction_id"])) >= $maximumMembers){
            $inviter->sendMessage("§cYour faction is full.");
            return false;
        }
        $targetId = $target->getUniqueId()->toString();
        $this->pendingInvites[$targetId] = ["faction_id" => $faction["faction_id"], "expires" => time() + 120];
        $target->sendMessage("§6FACTION INVITE §7— §f".$faction["name"]." §7invited you. Use §f/f accept §7within 2 minutes.");
        $inviter->sendMessage("§aInvite sent to §f".$target->getName()."§a.");
        return true;
    }

    public function acceptInvite(Player $player) : bool{
        $uuid = $player->getUniqueId()->toString();
        $invite = $this->pendingInvites[$uuid] ?? null;
        if(!is_array($invite) || (int)$invite["expires"] < time()){
            unset($this->pendingInvites[$uuid]);
            $player->sendMessage("§cYou have no active faction invitation.");
            return false;
        }
        if($this->plugin->getDatabase()->getFactionForPlayer($uuid) !== null){
            unset($this->pendingInvites[$uuid]);
            $player->sendMessage("§cLeave your current faction before accepting another invitation.");
            return false;
        }
        $faction = $this->plugin->getDatabase()->getFactionById((string)$invite["faction_id"]);
        unset($this->pendingInvites[$uuid]);
        if($faction === null){
            $player->sendMessage("§cThat faction no longer exists.");
            return false;
        }
        return $this->join($player, (string)$faction["name"]);
    }

    public function leave(Player $player) : bool{
        $uuid = $player->getUniqueId()->toString();
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($uuid);
        if($faction === null){
            $player->sendMessage("§cYou are not in a faction.");
            return false;
        }
        if($faction["role"] === "leader"){
            $player->sendMessage("§cYou are the leader. Use /faction disband to remove the faction.");
            return false;
        }

        $this->plugin->getDatabase()->removeFactionMember($uuid);
        $player->sendMessage("§eYou left faction §f" . $faction["name"] . "§e.");
        return true;
    }

    public function disband(Player $player) : bool{
        $uuid = $player->getUniqueId()->toString();
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($uuid);
        if($faction === null || $faction["role"] !== "leader"){
            $player->sendMessage("§cOnly a faction leader can disband a faction.");
            return false;
        }

        $factionId = (string)$faction["faction_id"];
        $this->plugin->getDatabase()->deleteFaction($factionId);
        $this->plugin->getFactionTerritory()->releaseFaction($factionId);
        $this->plugin->getFactionTrust()->purgeFaction($factionId);
        $this->plugin->getFactionRecruitment()->purgeFaction($factionId);
        $this->plugin->getEconomy()->purgeFaction($factionId);
        $this->plugin->getFactionDiplomacy()->purgeFaction($factionId);
        $this->plugin->getFactionOutposts()->purgeFaction($factionId);
        $this->plugin->getFactionSpawners()->purgeFaction($factionId);
        $this->plugin->getFactionProgression()->purgeFaction($factionId);
        $this->plugin->getFactionWars()->purgeFaction($factionId);
        $player->sendMessage("§cFaction §f" . $faction["name"] . " §cwas disbanded.");
        return true;
    }

    public function promote(Player $actor, string $targetName, bool $promote) : bool{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($actor->getUniqueId()->toString());
        if($faction === null || $faction["role"] !== "leader"){
            $actor->sendMessage("§cOnly the faction leader can change officer ranks.");
            return false;
        }
        $target = $this->plugin->getServer()->getPlayerExact($targetName);
        if(!$target instanceof Player){
            $actor->sendMessage("§cThat member must be online.");
            return false;
        }
        $targetFaction = $this->plugin->getDatabase()->getFactionForPlayer($target->getUniqueId()->toString());
        if($targetFaction === null || $targetFaction["faction_id"] !== $faction["faction_id"] || $targetFaction["role"] === "leader"){
            $actor->sendMessage("§cChoose a non-leader member of your faction.");
            return false;
        }
        $newRole = $promote ? "officer" : "member";
        if($targetFaction["role"] === $newRole){
            $actor->sendMessage("§eThat player already has the " . $newRole . " role.");
            return false;
        }
        if(!$this->plugin->getDatabase()->setFactionMemberRole($faction["faction_id"], $target->getUniqueId()->toString(), $newRole)){
            $actor->sendMessage("§cThe role could not be changed.");
            return false;
        }
        $actor->sendMessage("§a" . $target->getName() . " is now a " . $newRole . ".");
        $target->sendMessage("§aYour faction role is now " . $newRole . ".");
        $this->plugin->getHistory()->record("faction_role", $actor->getName(), $target->getName(), $faction["name"], "Faction role changed to " . $newRole, 2);
        return true;
    }

    public function transferLeadership(Player $actor, string $targetName) : bool{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($actor->getUniqueId()->toString());
        if($faction === null || $faction["role"] !== "leader"){
            $actor->sendMessage("§cOnly the current faction leader can transfer leadership.");
            return false;
        }
        $target = $this->plugin->getServer()->getPlayerExact($targetName);
        if(!$target instanceof Player){
            $actor->sendMessage("§cThe new leader must be online.");
            return false;
        }
        $targetFaction = $this->plugin->getDatabase()->getFactionForPlayer($target->getUniqueId()->toString());
        if($targetFaction === null || $targetFaction["faction_id"] !== $faction["faction_id"]){
            $actor->sendMessage("§cThe new leader must already belong to your faction.");
            return false;
        }
        if(!$this->plugin->getDatabase()->transferFactionLeadership($faction["faction_id"], $actor->getUniqueId()->toString(), $target->getUniqueId()->toString())){
            $actor->sendMessage("§cLeadership transfer failed; no changes were made.");
            return false;
        }
        $actor->sendMessage("§eLeadership transferred to " . $target->getName() . ".");
        $target->sendMessage("§aYou are now the leader of " . $faction["name"] . ".");
        $this->plugin->getHistory()->record("faction_leadership", $actor->getName(), $target->getName(), $faction["name"], "Faction leadership transferred", 4);
        return true;
    }

    public function showInfo(Player $player) : void{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){
            $player->sendMessage("§cYou are not in a faction.");
            return;
        }

        $members = $this->plugin->getDatabase()->getFactionMembers($faction["faction_id"]);
        $leaderName = "Unknown";
        foreach($members as $member){
            if($member["uuid"] === $faction["leader_uuid"]){
                $leaderName = $member["last_name"];
                break;
            }
        }
        $player->sendMessage("§6Faction: §f" . $faction["name"]);
        $player->sendMessage("§7Role: §f" . ucfirst($faction["role"]) . " §8| §7Members: §f" . count($members));
        $player->sendMessage("§7Leader: §f" . $leaderName);
        foreach($members as $member){
            $player->sendMessage("§8- §f" . $member["last_name"] . " §7(" . $member["role"] . ")");
        }
        // Wiki (Factions Overview): run /f info to view power of your faction.
        $this->plugin->getFactionTerritory()->showPower($player);
    }
}
