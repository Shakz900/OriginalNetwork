<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * EscrowStore — JSON persistence for escrow deals, journal, returns box
 * and reputation. Same JsonFileStore pattern as AuctionHouseService:
 * atomic tmp-file + rename, corrupt file backed up and reset.
 *
 * The store knows nothing about Players or the economy; the service
 * translates live actions into store mutations. Every mutation saves
 * immediately, so a crash can only lose the single in-flight operation —
 * and the deal record itself is what crash recovery replays from.
 *
 * State shape:
 *   version, deals[id => deal array], journal[], returns[uuid => [encoded items]],
 *   reputation[uuid => {completed, cancelled, disputed, volume, name}]
 */
final class EscrowStore{

    /** @var array{version: int, deals: array<int, array<string, mixed>>, journal: array<int, array<string, mixed>>, returns: array<string, array<int, array<string, mixed>>>, reputation: array<string, array<string, mixed>>} */
    private array $state = ["version" => 1, "deals" => [], "journal" => [], "returns" => [], "reputation" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1
            || !is_array($decoded["deals"] ?? null) || !is_array($decoded["journal"] ?? null)
            || !is_array($decoded["returns"] ?? null) || !is_array($decoded["reputation"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->save();
            return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    public function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist escrow data."); }
    }

    /** @return array<int, array<string, mixed>> */
    public function deals() : array{ return $this->state["deals"]; }

    public function getDeal(int $id) : ?array{
        $deal = $this->state["deals"][$id] ?? null;
        return is_array($deal) ? $deal : null;
    }

    public function putDeal(array $deal) : void{
        $this->state["deals"][(int)($deal["id"] ?? 0)] = $deal;
        $this->save();
    }

    public function nextId() : int{
        $id = (int)(time() . random_int(100, 999));
        while(isset($this->state["deals"][$id])){ ++$id; }
        return $id;
    }

    /** @return array<int, array<string, mixed>> deals involving this uuid, newest first. */
    public function dealsFor(string $uuid) : array{
        $found = [];
        foreach($this->state["deals"] as $deal){
            if((string)($deal["creator_uuid"] ?? "") === $uuid || (string)($deal["counterparty_uuid"] ?? "") === $uuid){
                $found[] = $deal;
            }
        }
        usort($found, static fn(array $a, array $b) : int => (int)($b["created_at"] ?? 0) <=> (int)($a["created_at"] ?? 0));
        return $found;
    }

    public function openDealCount(string $uuid) : int{
        $count = 0;
        foreach($this->state["deals"] as $deal){
            if(!in_array((string)($deal["status"] ?? ""), [EscrowDeal::STATUS_PENDING, EscrowDeal::STATUS_ACTIVE, EscrowDeal::STATUS_READY, EscrowDeal::STATUS_DISPUTED], true)){
                continue;
            }
            if((string)($deal["creator_uuid"] ?? "") === $uuid || (string)($deal["counterparty_uuid"] ?? "") === $uuid){ ++$count; }
        }
        return $count;
    }

    /** @return array<int, array<string, mixed>> public pending deals, oldest first. */
    public function publicListings() : array{
        $found = [];
        foreach($this->state["deals"] as $deal){
            if(!empty($deal["public"]) && (string)($deal["status"] ?? "") === EscrowDeal::STATUS_PENDING){
                $found[] = $deal;
            }
        }
        usort($found, static fn(array $a, array $b) : int => (int)($a["created_at"] ?? 0) <=> (int)($b["created_at"] ?? 0));
        return $found;
    }

    public function journalAdd(string $actorUuid, string $actorName, string $action, int $dealId, string $detail) : void{
        $this->state["journal"][] = [
            "time" => time(),
            "actor_uuid" => $actorUuid,
            "actor_name" => $actorName,
            "action" => $action,
            "deal_id" => $dealId,
            "detail" => $detail,
        ];
        if(count($this->state["journal"]) > 2000){
            $this->state["journal"] = array_slice($this->state["journal"], -2000);
        }
        $this->save();
    }

    /** @return array<int, array<string, mixed>> journal entries for a uuid, newest first. */
    public function historyFor(string $uuid, int $limit = 20) : array{
        $found = [];
        foreach(array_reverse($this->state["journal"]) as $entry){
            if((string)($entry["actor_uuid"] ?? "") === $uuid){ $found[] = $entry; }
            if(count($found) >= $limit){ break; }
        }
        return $found;
    }

    /** @return array<int, array<string, mixed>> all journal entries, newest first. */
    public function journal(int $limit = 50) : array{
        return array_slice(array_reverse($this->state["journal"]), 0, $limit);
    }

    /** @param array<string, mixed> $encodedItem */
    public function addReturn(string $uuid, array $encodedItem) : void{
        $this->state["returns"][$uuid][] = $encodedItem;
        $this->save();
    }

    /** @return array<int, array<string, mixed>> */
    public function returnsFor(string $uuid) : array{
        return $this->state["returns"][$uuid] ?? [];
    }

    public function setReturns(string $uuid, array $items) : void{
        if($items === []){ unset($this->state["returns"][$uuid]); }
        else{ $this->state["returns"][$uuid] = $items; }
        $this->save();
    }

    public function returnsCount(string $uuid) : int{
        return count($this->state["returns"][$uuid] ?? []);
    }

    /** @return array<string, mixed> */
    public function reputationFor(string $uuid) : array{
        return $this->state["reputation"][$uuid] ?? ["completed" => 0, "cancelled" => 0, "disputed" => 0, "volume" => 0, "name" => ""];
    }

    public function recordReputation(string $uuid, string $name, string $field, int $volumeDelta = 0) : void{
        // Scamming-audit fix (2026-12-11): no reputation record can ever exist
        // for an empty uuid (e.g. the never-accepted counterparty of a public
        // listing). Callers also skip empty uuids; this is defence in depth.
        if($uuid === ""){ return; }
        $record = $this->reputationFor($uuid);
        $record["name"] = $name;
        if(in_array($field, ["completed", "cancelled", "disputed"], true)){
            $record[$field] = (int)($record[$field] ?? 0) + 1;
        }
        $record["volume"] = (int)($record["volume"] ?? 0) + $volumeDelta;
        $this->state["reputation"][$uuid] = $record;
        $this->save();
    }

    /** @return array<string, mixed> totals across all deals. */
    public function stats() : array{
        $completed = 0;
        $volume = 0;
        $open = 0;
        foreach($this->state["deals"] as $deal){
            $status = (string)($deal["status"] ?? "");
            if($status === EscrowDeal::STATUS_COMPLETED){
                ++$completed;
                $volume += EscrowDeal::moneyOf(EscrowDeal::assetsOf($deal["creator"] ?? []))
                    + EscrowDeal::moneyOf(EscrowDeal::assetsOf($deal["counterparty"] ?? []));
            }elseif(in_array($status, [EscrowDeal::STATUS_PENDING, EscrowDeal::STATUS_ACTIVE, EscrowDeal::STATUS_READY, EscrowDeal::STATUS_DISPUTED], true)){
                ++$open;
            }
        }
        return ["completed" => $completed, "volume" => $volume, "open" => $open, "total" => count($this->state["deals"])];
    }
}
