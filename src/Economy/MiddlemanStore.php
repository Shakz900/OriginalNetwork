<?php

declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Storage\JsonFileStore;
use RuntimeException;

/**
 * MiddlemanStore — JSON persistence for vouched middlemen.
 *
 * Same JsonFileStore pattern as EscrowStore: atomic tmp-file + rename,
 * corrupt file backed up and reset. The store knows nothing about
 * Players, the economy or escrow deals; MiddlemanService owns the rules.
 *
 * State shape:
 *   version,
 *   middlemen[id => {name, is_ai, completed, volume, disputes_upheld,
 *       disputes_dismissed, theft_attempts, trust, tier_penalty,
 *       suspended_until, unified_score}],
 *   deals[dealId => {middleman_id, middleman_name, party_a, party_b,
 *       value, status, accepted: {partyA: bool, partyB: bool},
 *       created_at, unified_score}],
 *   journal[] (every propose/accept/complete/fault/theft-attempt).
 *
 * Deal links live HERE, keyed by escrow deal id — EscrowDeal has no
 * extras/metadata field and must not be edited, so the middleman link
 * is never stored on the deal itself. hasVouchedMiddleman(dealId) is
 * the lookup the AI deception service uses.
 */
final class MiddlemanStore{

    /** @var array{version: int, middlemen: array<string, array<string, mixed>>, deals: array<int, array<string, mixed>>, journal: array<int, array<string, mixed>>} */
    private array $state = ["version" => 1, "middlemen" => [], "deals" => [], "journal" => []];
    private string $path;

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1
            || !is_array($decoded["middlemen"] ?? null) || !is_array($decoded["deals"] ?? null)
            || !is_array($decoded["journal"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->state = ["version" => 1, "middlemen" => [], "deals" => [], "journal" => []];
            $this->save(); return;
        }
        $this->state = array_replace($this->state, $decoded);
    }

    public function save() : void{
        $json = json_encode($this->state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new RuntimeException("Unable to persist middleman data."); }
    }

    /** @return array<string, mixed> */
    public function middlemanFor(string $id) : array{
        return $this->state["middlemen"][$id] ?? [
            "name" => $id, "is_ai" => false, "completed" => 0, "volume" => 0,
            "disputes_upheld" => 0, "disputes_dismissed" => 0, "theft_attempts" => 0,
            "trust" => MiddlemanService::TRUST_START, "tier_penalty" => 0,
            "suspended_until" => 0, "unified_score" => 50,
        ];
    }

    /** @param array<string, mixed> $record */
    public function putMiddleman(string $id, array $record) : void{
        $this->state["middlemen"][$id] = $record;
        $this->save();
    }

    /** @return array<string, array<string, mixed>> */
    public function allMiddlemen() : array{ return $this->state["middlemen"]; }

    /** @return array<string, mixed>|null */
    public function dealLink(int $dealId) : ?array{
        $link = $this->state["deals"][$dealId] ?? null;
        return is_array($link) ? $link : null;
    }

    /** @param array<string, mixed> $link */
    public function putDealLink(int $dealId, array $link) : void{
        $this->state["deals"][$dealId] = $link;
        $this->save();
    }

    public function journalAdd(string $actorId, string $actorName, string $action, int $dealId, string $detail) : void{
        $this->state["journal"][] = [
            "time" => time(), "actor_id" => $actorId, "actor_name" => $actorName,
            "action" => $action, "deal_id" => $dealId, "detail" => $detail,
        ];
        if(count($this->state["journal"]) > 2000){
            $this->state["journal"] = array_slice($this->state["journal"], -2000);
        }
        $this->save();
    }

    /** @return array<int, array<string, mixed>> journal entries for one subject, newest first. */
    public function journalFor(string $actorId, int $limit = 20) : array{
        $found = [];
        foreach(array_reverse($this->state["journal"]) as $entry){
            if((string)($entry["actor_id"] ?? "") === $actorId){ $found[] = $entry; }
            if(count($found) >= $limit){ break; }
        }
        return $found;
    }

    /** @return array<int, array<string, mixed>> all journal entries, newest first. */
    public function journal(int $limit = 50) : array{
        return array_slice(array_reverse($this->state["journal"]), 0, $limit);
    }
}
