<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\player\Player;
use RuntimeException;

final class FactionTrustService implements Listener{

    /** @var array<array-key, mixed> */
    private array $state = ["version" => 1, "trusted" => [], "audit" => []];
    private string $path;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "faction_trust.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["trusted"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Faction trust save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $data);
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist FactionTrustService.php state.");}
    }

    private function faction(Player $player) : ?array{
        return $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
    }

    private int $lastBlockedAuditAt = 0;
    private function audit(string $factionId, string $actor, string $target, string $action) : void{
        // Blocked-access clicks can arrive many times a second; one
        // persisted audit row per 10s is evidence enough and stops a
        // click-spam disk-write DoS.
        if($action === "blocked_container_access"){
            if(time() - $this->lastBlockedAuditAt < 10){ return; }
            $this->lastBlockedAuditAt = time();
        }
        $this->state["audit"][] = ["time" => time(), "faction" => $factionId, "actor" => $actor, "target" => $target, "action" => $action];
        if(count($this->state["audit"]) > 300){ $this->state["audit"] = array_slice($this->state["audit"], -300); }
        $this->save();
    }

    public function trust(Player $actor, string $targetName, bool $allow, int $tier = FactionTrustRules::TIER_CHEST, int $expiryHours = 0) : void{
        $faction = $this->faction($actor);
        if($faction === null || !in_array($faction["role"], ["leader", "officer"], true)){
            $actor->sendMessage("§cOnly faction leaders and officers can manage trusted container access."); return;
        }
        $target = $this->plugin->getServer()->getPlayerExact($targetName);
        if($target === null){
            // Revoking must work offline (a griefer who logged out
            // keeps access otherwise); granting still needs the
            // online player so identity is certain.
            if(!$allow){
                $fid0 = (string)$faction["faction_id"];
                foreach($this->state["trusted"][$fid0] ?? [] as $uid => $grant){
                    if(strcasecmp((string)($grant["name"] ?? ""), $targetName) === 0){
                        unset($this->state["trusted"][$fid0][$uid]);
                        $this->audit($fid0, $actor->getName(), (string)$grant["name"], "trust_revoke_offline");
                        $actor->sendMessage("§e" . $grant["name"] . " no longer has faction container access (revoked while offline).");
                        return;
                    }
                }
                $actor->sendMessage("§cNo trusted user named " . $targetName . " in your faction.");
                return;
            }
            $actor->sendMessage("§cThat player must be online to be added to the trust list."); return;
        }
        $targetFaction = $this->faction($target);
        if(($targetFaction["faction_id"] ?? null) === $faction["faction_id"]){
            $actor->sendMessage("§eFaction members already have access to faction containers."); return;
        }
        $id = $target->getUniqueId()->toString();
        $fid = (string)$faction["faction_id"];
        $this->state["trusted"][$fid] ??= [];
        $tier = max(FactionTrustRules::TIER_CHEST, min(FactionTrustRules::TIER_VAULT, $tier));
        if($allow){
            $grant = ["name" => $target->getName(), "granted_by" => $actor->getName(), "time" => time(), "tier" => $tier];
            if($expiryHours > 0){ $grant["expires_at"] = time() + $expiryHours * 3600; }
            $this->state["trusted"][$fid][$id] = $grant;
        }
        else{ unset($this->state["trusted"][$fid][$id]); }
        $this->audit($fid, $actor->getName(), $target->getName(), $allow ? "trust_grant" : "trust_revoke");
        $actor->sendMessage($allow ? "§a" . $target->getName() . " can now open faction " . ($tier >= FactionTrustRules::TIER_VAULT ? "containers and vaults (tier 2" : "containers (tier 1; vaults stay locked") . ($expiryHours > 0 ? ", expires in " . $expiryHours . "h" : "") . ")." : "§e" . $target->getName() . " no longer has faction container access.");
        $target->sendMessage($allow ? "§aYou were granted tier " . $tier . " access to " . $faction["name"] . " faction containers." : "§cYour access to " . $faction["name"] . " faction containers was revoked.");
    }

    public function purgeFaction(string $factionId) : void{
        unset($this->state["trusted"][$factionId]);
        $this->state["audit"] = array_values(array_filter(
            $this->state["audit"],
            static fn(array $entry) : bool => ($entry["faction"] ?? "") !== $factionId
        ));
        $this->save();
    }

    public function onInteract(PlayerInteractEvent $event) : void{
        $block = $event->getBlock();
        if(!FactionTrustRules::isContainer($block->getName())){ return; }
        $player = $event->getPlayer();
        $worldName = $player->getWorld()->getFolderName();
        $allowedWorld = (string)$this->plugin->getConfig()->getNested("worlds.factions", "cosmic_warzone");
        if($worldName !== $allowedWorld){ return; }
        $pos = $block->getPosition();
        $owner = $this->plugin->getFactionTerritory()->getClaimOwner($worldName, $pos->getFloorX(), $pos->getFloorZ());
        if($owner === null){ return; }
        $faction = $this->faction($player);
        $member = ($faction["faction_id"] ?? null) === $owner;
        $grant = $this->state["trusted"][$owner][$player->getUniqueId()->toString()] ?? null;
        if($member || FactionTrustRules::canOpen(FactionTrustRules::tierOf(is_array($grant) ? $grant : null), $block->getName())){ return; }
        $event->cancel();
        $player->sendMessage(FactionTrustRules::requiredTier($block->getName()) === FactionTrustRules::TIER_VAULT
            ? "§cThis vault needs tier 2 trust. Ask its leader for /f trust <you> 2."
            : "§cThis faction container is locked. Ask its leader for access.");
        $this->audit($owner, $player->getName(), "", "blocked_container_access");
    }

    /** /f trust list — who holds what tier, and until when. */
    public function showTrustList(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null || !in_array($faction["role"], ["leader", "officer"], true)){
            $player->sendMessage("§cOnly faction leaders and officers can view the trust list."); return;
        }
        $fid = (string)$faction["faction_id"];
        $now = time();
        $player->sendMessage("§6§lFACTION TRUST LIST");
        $shown = 0;
        foreach($this->state["trusted"][$fid] ?? [] as $grant){
            $tier = FactionTrustRules::tierOf(is_array($grant) ? $grant : null, $now);
            $expires = (int)($grant["expires_at"] ?? 0);
            $player->sendMessage("§f" . ($grant["name"] ?? "?") . " §7— tier " . $tier
                . ($tier === 0 ? " §c(expired)" : "")
                . " §8granted by " . ($grant["granted_by"] ?? "?")
                . ($expires > 0 && $tier > 0 ? " §8expires " . date("d/m H:i", $expires) : ""));
            $shown++;
        }
        if($shown === 0){ $player->sendMessage("§7Nobody is trusted yet. /f trust <player> [1|2] [hours]"); }
    }

    public function showAudit(Player $player) : void{
        $faction = $this->faction($player);
        if($faction === null || !in_array($faction["role"], ["leader", "officer"], true)){
            $player->sendMessage("§cOnly faction leaders and officers can view the access audit."); return;
        }
        $fid = (string)$faction["faction_id"];
        $shown = 0;
        $player->sendMessage("§6§lFACTION ACCESS AUDIT");
        foreach(array_reverse($this->state["audit"]) as $entry){
            if(($entry["faction"] ?? "") !== $fid){ continue; }
            $player->sendMessage("§7" . date("d/m H:i", (int)$entry["time"]) . " §f" . $entry["actor"] . " §8» §e" . $entry["action"] . (empty($entry["target"]) ? "" : " §7(" . $entry["target"] . ")"));
            if(++$shown >= 12){ break; }
        }
        if($shown === 0){ $player->sendMessage("§7No access events recorded."); }
        $player->sendMessage("§7Trusted users: " . count($this->state["trusted"][$fid] ?? []));
    }
}
