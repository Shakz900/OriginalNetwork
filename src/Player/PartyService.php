<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * Parties (2026-12-11, Wishlist §9 BLOCKER).
 *
 * A party is a small group of players who queue for practice together.
 * Pure service over parties.json — no PocketMine dependency, so the
 * lifecycle is unit-testable without a server.
 *
 * PLUGIN DEFAULTS (Shaakir 2026-12-11 18:24 GMT: "fix it if u can" —
 * sensible defaults recorded as explicit plugin design decisions, NOT
 * wiki canon):
 * - Party cap is 5 members (matches the 5v5 team size).
 * - Invites expire after 60 seconds.
 * - Parties queue UNRANKED only. Ranked party queue is OFF: Elo is
 *   per-player/per-kit and a party's combined rating has no defined
 *   meaning, so ranked play stays solo-only.
 * - Only the leader can invite/kick/disband/queue. When the leader
 *   leaves, the longest-standing remaining member becomes leader.
 * - Leaving/disbanding mid-queue removes the whole party from the
 *   matchmaking queue (PracticeMatchService::removePartyFromQueue).
 */
final class PartyService{

    /** Maximum members in one party (matches 5v5). */
    public const MAX_MEMBERS = 5;

    /** Seconds an invite stays valid. */
    public const INVITE_EXPIRY_SECONDS = 60;

    /** @var array<string, array> party id => party record */
    private array $parties = [];

    /** @var array<string, string> member uuid => party id */
    private array $memberIndex = [];

    public function __construct(private string $path){
        $this->load();
    }

    private function load() : void{
        $default = ["version" => 1, "parties" => []];
        if(is_file($this->path)){
            $raw = json_decode((string) file_get_contents($this->path), true);
            if(is_array($raw) && ($raw["version"] ?? null) === 1 && is_array($raw["parties"] ?? null)){
                $this->parties = $raw["parties"];
                $this->rebuildIndex();
                return;
            }
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
        }
        $this->parties = [];
        $this->memberIndex = [];
        $this->save();
    }

    private function save() : void{
        $json = json_encode(["version" => 1, "parties" => $this->parties], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){
            throw new RuntimeException("Unable to persist PartyService state.");
        }
    }

    private function rebuildIndex() : void{
        $this->memberIndex = [];
        foreach($this->parties as $id => $party){
            foreach($party["members"] ?? [] as $member){
                $this->memberIndex[(string) $member["uuid"]] = (string) $id;
            }
        }
    }

    /** @return array{ok: bool, error: ?string, party: ?array} */
    public function create(string $leaderUuid, string $leaderName, ?int $now = null) : array{
        $now ??= time();
        if($leaderUuid === "" || $leaderName === ""){
            return ["ok" => false, "error" => "Invalid player.", "party" => null];
        }
        if(isset($this->memberIndex[$leaderUuid])){
            return ["ok" => false, "error" => "You are already in a party. Leave it first.", "party" => null];
        }
        $id = bin2hex(random_bytes(8));
        $party = [
            "id" => $id,
            "leaderUuid" => $leaderUuid,
            "leaderName" => $leaderName,
            "members" => [["uuid" => $leaderUuid, "name" => $leaderName, "joinedAt" => $now]],
            "invites" => [],
            "createdAt" => $now,
        ];
        $this->parties[$id] = $party;
        $this->memberIndex[$leaderUuid] = $id;
        $this->save();
        return ["ok" => true, "error" => null, "party" => $party];
    }

    /** @return array{ok: bool, error: ?string, party: ?array} */
    public function invite(string $partyId, string $inviterUuid, string $targetUuid, string $targetName, ?int $now = null) : array{
        $now ??= time();
        $party = $this->parties[$partyId] ?? null;
        if($party === null){
            return ["ok" => false, "error" => "That party no longer exists.", "party" => null];
        }
        if($party["leaderUuid"] !== $inviterUuid){
            return ["ok" => false, "error" => "Only the party leader can invite.", "party" => null];
        }
        if($targetUuid === "" || $targetName === ""){
            return ["ok" => false, "error" => "Invalid player.", "party" => null];
        }
        if(isset($this->memberIndex[$targetUuid])){
            return ["ok" => false, "error" => $targetName . " is already in a party.", "party" => null];
        }
        $this->pruneExpiredInvites($now);
        $party = $this->parties[$partyId];
        if(count($party["members"]) >= self::MAX_MEMBERS){
            return ["ok" => false, "error" => "Your party is full (" . self::MAX_MEMBERS . " members).", "party" => null];
        }
        foreach($party["invites"] as $invite){
            if($invite["uuid"] === $targetUuid && (int) $invite["expiresAt"] > $now){
                return ["ok" => false, "error" => $targetName . " has already been invited.", "party" => null];
            }
        }
        $party["invites"][] = [
            "uuid" => $targetUuid,
            "name" => $targetName,
            "invitedAt" => $now,
            "expiresAt" => $now + self::INVITE_EXPIRY_SECONDS,
        ];
        $this->parties[$partyId] = $party;
        $this->save();
        return ["ok" => true, "error" => null, "party" => $party];
    }

    /**
     * Accept a pending invite. $partyId may be null, in which case the
     * caller's single pending invite is used (an error when several are
     * pending and none is named).
     *
     * @return array{ok: bool, error: ?string, party: ?array}
     */
    public function accept(string $targetUuid, ?string $partyId = null, ?int $now = null) : array{
        $now ??= time();
        if(isset($this->memberIndex[$targetUuid])){
            return ["ok" => false, "error" => "You are already in a party. Leave it first.", "party" => null];
        }
        $candidates = [];
        foreach($this->parties as $id => $party){
            foreach($party["invites"] as $invite){
                if($invite["uuid"] === $targetUuid){
                    $candidates[] = [$id, $invite];
                }
            }
        }
        if($partyId !== null){
            $candidates = array_values(array_filter($candidates, static fn(array $c) : bool => $c[0] === $partyId));
        }
        if($candidates === []){
            return ["ok" => false, "error" => "You have no pending party invite" . ($partyId !== null ? " from that party." : "."), "party" => null];
        }
        if(count($candidates) > 1){
            return ["ok" => false, "error" => "You have invites from several parties — accept one by naming its leader.", "party" => null];
        }
        [$id, $invite] = $candidates[0];
        $party = $this->parties[$id];
        if((int) $invite["expiresAt"] <= $now){
            $this->removeInvite($id, $targetUuid);
            return ["ok" => false, "error" => "That invite has expired. Ask for a new one.", "party" => null];
        }
        if(count($party["members"]) >= self::MAX_MEMBERS){
            return ["ok" => false, "error" => "That party is now full.", "party" => null];
        }
        $party["members"][] = ["uuid" => $targetUuid, "name" => (string) $invite["name"], "joinedAt" => $now];
        $party["invites"] = array_values(array_filter(
            $party["invites"],
            static fn(array $i) : bool => $i["uuid"] !== $targetUuid
        ));
        $this->parties[$id] = $party;
        $this->memberIndex[$targetUuid] = $id;
        // Any other pending invites for this player are now stale: they
        // are in a party and could not accept them anyway.
        foreach($this->parties as $otherId => $other){
            if($otherId === $id){
                continue;
            }
            $filtered = array_values(array_filter(
                $other["invites"],
                static fn(array $i) : bool => $i["uuid"] !== $targetUuid
            ));
            if(count($filtered) !== count($other["invites"])){
                $other["invites"] = $filtered;
                $this->parties[$otherId] = $other;
            }
        }
        $this->save();
        return ["ok" => true, "error" => null, "party" => $party];
    }

    /** @return array{ok: bool, error: ?string, party: ?array} */
    public function decline(string $targetUuid, ?string $partyId = null) : array{
        $removed = false;
        foreach($this->parties as $id => $party){
            if($partyId !== null && $id !== $partyId){
                continue;
            }
            $before = count($party["invites"]);
            $party["invites"] = array_values(array_filter(
                $party["invites"],
                static fn(array $i) : bool => $i["uuid"] !== $targetUuid
            ));
            if(count($party["invites"]) !== $before){
                $removed = true;
                $this->parties[$id] = $party;
            }
        }
        if(!$removed){
            return ["ok" => false, "error" => "You have no pending party invite" . ($partyId !== null ? " from that party." : "."), "party" => null];
        }
        $this->save();
        return ["ok" => true, "error" => null, "party" => null];
    }

    /**
     * Leave a party. The leader's departure promotes the longest-standing
     * remaining member; the last member leaving disbands the party.
     *
     * @return array{ok: bool, error: ?string, party: ?array, disbanded: bool}
     */
    public function leave(string $uuid, ?int $now = null) : array{
        $now ??= time();
        $partyId = $this->memberIndex[$uuid] ?? null;
        if($partyId === null){
            return ["ok" => false, "error" => "You are not in a party.", "party" => null, "disbanded" => false];
        }
        $party = $this->parties[$partyId];
        $party["members"] = array_values(array_filter(
            $party["members"],
            static fn(array $m) : bool => $m["uuid"] !== $uuid
        ));
        unset($this->memberIndex[$uuid]);
        if($party["members"] === []){
            unset($this->parties[$partyId]);
            $this->save();
            return ["ok" => true, "error" => null, "party" => null, "disbanded" => true];
        }
        if($party["leaderUuid"] === $uuid){
            // Members are stored in join order, so the first remaining
            // member is the longest-standing one.
            $party["leaderUuid"] = (string) $party["members"][0]["uuid"];
            $party["leaderName"] = (string) $party["members"][0]["name"];
        }
        $this->parties[$partyId] = $party;
        $this->save();
        return ["ok" => true, "error" => null, "party" => $party, "disbanded" => false];
    }

    /** @return array{ok: bool, error: ?string, party: ?array} */
    public function kick(string $leaderUuid, string $targetUuid) : array{
        $partyId = $this->memberIndex[$leaderUuid] ?? null;
        if($partyId === null){
            return ["ok" => false, "error" => "You are not in a party.", "party" => null];
        }
        $party = $this->parties[$partyId];
        if($party["leaderUuid"] !== $leaderUuid){
            return ["ok" => false, "error" => "Only the party leader can kick.", "party" => null];
        }
        if($targetUuid === $leaderUuid){
            return ["ok" => false, "error" => "You cannot kick yourself — leave to pass leadership on.", "party" => null];
        }
        if(($this->memberIndex[$targetUuid] ?? null) !== $partyId){
            return ["ok" => false, "error" => "That player is not in your party.", "party" => null];
        }
        $party["members"] = array_values(array_filter(
            $party["members"],
            static fn(array $m) : bool => $m["uuid"] !== $targetUuid
        ));
        unset($this->memberIndex[$targetUuid]);
        $this->parties[$partyId] = $party;
        $this->save();
        return ["ok" => true, "error" => null, "party" => $party];
    }

    /** @return array{ok: bool, error: ?string, party: ?array} */
    public function disband(string $leaderUuid) : array{
        $partyId = $this->memberIndex[$leaderUuid] ?? null;
        if($partyId === null){
            return ["ok" => false, "error" => "You are not in a party.", "party" => null];
        }
        $party = $this->parties[$partyId];
        if($party["leaderUuid"] !== $leaderUuid){
            return ["ok" => false, "error" => "Only the party leader can disband the party.", "party" => null];
        }
        foreach($party["members"] as $member){
            unset($this->memberIndex[(string) $member["uuid"]]);
        }
        unset($this->parties[$partyId]);
        $this->save();
        return ["ok" => true, "error" => null, "party" => null];
    }

    public function getParty(string $partyId) : ?array{
        $this->pruneExpiredInvites();
        return $this->parties[$partyId] ?? null;
    }

    public function getPartyFor(string $uuid) : ?array{
        $partyId = $this->memberIndex[$uuid] ?? null;
        return $partyId === null ? null : $this->getParty($partyId);
    }

    /** @return array<string, array> party id => party record */
    public function allParties() : array{
        $this->pruneExpiredInvites();
        return $this->parties;
    }

    /** @return array<int, array> unexpired invites for a player: each has partyId + invite */
    public function pendingInvitesFor(string $uuid, ?int $now = null) : array{
        $now ??= time();
        $this->pruneExpiredInvites($now);
        $found = [];
        foreach($this->parties as $id => $party){
            foreach($party["invites"] as $invite){
                if($invite["uuid"] === $uuid){
                    $found[] = ["partyId" => $id, "leaderName" => (string) $party["leaderName"], "invite" => $invite];
                }
            }
        }
        return $found;
    }

    /** Drop expired invites; saves only when something changed. */
    public function pruneExpiredInvites(?int $now = null) : void{
        $now ??= time();
        $changed = false;
        foreach($this->parties as $id => $party){
            $kept = array_values(array_filter(
                $party["invites"],
                static fn(array $i) : bool => (int) $i["expiresAt"] > $now
            ));
            if(count($kept) !== count($party["invites"])){
                $party["invites"] = $kept;
                $this->parties[$id] = $party;
                $changed = true;
            }
        }
        if($changed){
            $this->save();
        }
    }

    private function removeInvite(string $partyId, string $targetUuid) : void{
        $party = $this->parties[$partyId] ?? null;
        if($party === null){
            return;
        }
        $party["invites"] = array_values(array_filter(
            $party["invites"],
            static fn(array $i) : bool => $i["uuid"] !== $targetUuid
        ));
        $this->parties[$partyId] = $party;
        $this->save();
    }
}
