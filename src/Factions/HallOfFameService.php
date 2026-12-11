<?php

declare(strict_types=1);

namespace Network\Core\Factions;

/**
 * Hall of Fame (2026-12-11, Wishlist §9 BLOCKER).
 *
 * Reads ServerHistory season archives (season-<n>-archive.json, written
 * by ServerHistoryService::archiveSeason) plus the live season's events
 * and reputation when the caller passes them in. Pure over the archive
 * files — no PocketMine dependency, so the page is unit-testable.
 *
 * ONLY fields that actually exist in the archives are used:
 * - events: [{id, type, actor, target, faction, detail, severity, time}]
 * - reputation: {actor => score}
 * - season: {state, number, started}
 *
 * Categories derived from those fields:
 * - Most war score — "faction_war_score" events; the amount is parsed
 *   from the detail suffix "(+N war score)" written by
 *   FactionWarService::addScore. Keyed by the event's faction field.
 * - Most KOTH captures — "koth" events, counted per actor (the actor
 *   is a player UUID or a faction id, exactly as recorded).
 * - Most faction-war kills — "faction_war_kill" + "kill" events,
 *   counted per faction field (falling back to the actor).
 * - Most AI war victories — "ai_war_result" events, counted per actor
 *   (the winning faction id).
 * - Highest reputation — the archive reputation map, top scores.
 *
 * OMITTED (recorded, not invented): Top F Top / richest faction.
 * Season archives record NO faction wealth or balance. The
 * "faction_top_payout" / "faction_top_weekly_payout" events name no
 * faction at all (actor "system", generic detail), so no richest-
 * faction ranking can be derived from the archives without inventing
 * data. That category stays omitted until season archives record
 * per-faction wealth (a ServerHistoryService change, out of scope).
 */
final class HallOfFameService{

    public function __construct(private string $dataFolder){
    }

    /** @return list<array{season: array, events: array, reputation: array}> oldest season first */
    public function loadArchives() : array{
        $folder = rtrim($this->dataFolder, "/\\") . "/";
        $files = glob($folder . "season-*-archive.json") ?: [];
        sort($files);
        $archives = [];
        foreach($files as $file){
            $raw = json_decode((string) file_get_contents($file), true);
            if(!is_array($raw) || !is_array($raw["events"] ?? null)){
                continue;
            }
            $archives[] = [
                "season" => is_array($raw["season"] ?? null) ? $raw["season"] : ["number" => 0, "state" => "ARCHIVED"],
                "events" => $raw["events"],
                "reputation" => is_array($raw["reputation"] ?? null) ? $raw["reputation"] : [],
            ];
        }
        return $archives;
    }

    /**
     * Build the Hall of Fame page. $liveEvents / $liveReputation are
     * the current (unarchived) season's data, e.g. from
     * ServerHistoryService::getEvents() / getReputation() via the
     * history command — pass [] and the page covers archived seasons
     * only. Returns a structured page the history command renders.
     *
     * @param list<array> $liveEvents
     * @param array<string, int> $liveReputation
     * @return array{title: string, seasons: list<int>, categories: list<array{key: string, label: string, rows: list<array{name: string, value: int, detail: string}>}>, omitted: list<string>}
     */
    public function hallOfFamePage(array $liveEvents = [], array $liveReputation = []) : array{
        $archives = $this->loadArchives();
        $events = $liveEvents;
        $reputation = $liveReputation;
        $seasons = [];
        foreach($archives as $archive){
            $seasons[] = (int) ($archive["season"]["number"] ?? 0);
            foreach($archive["events"] as $event){
                $events[] = $event;
            }
            foreach($archive["reputation"] as $actor => $score){
                $reputation[(string) $actor] = (int) ($reputation[(string) $actor] ?? 0) + (int) $score;
            }
        }
        sort($seasons);

        $categories = [];
        $warScore = $this->warScoreByFaction($events);
        if($warScore !== []){
            $categories[] = $this->category("war_score", "Most war score", $warScore, "war score");
        }
        $koth = $this->countBy($events, ["koth"], "actor");
        if($koth !== []){
            $categories[] = $this->category("koth", "Most KOTH captures", $koth, "captures");
        }
        $warKills = $this->countBy($events, ["faction_war_kill", "kill"], "faction", "actor");
        if($warKills !== []){
            $categories[] = $this->category("war_kills", "Most faction-war kills", $warKills, "kills");
        }
        $aiWins = $this->countBy($events, ["ai_war_result"], "actor");
        if($aiWins !== []){
            $categories[] = $this->category("ai_war_wins", "Most AI war victories", $aiWins, "wins");
        }
        $rep = [];
        foreach($reputation as $actor => $score){
            $rep[(string) $actor] = (int) $score;
        }
        if($rep !== []){
            $categories[] = $this->category("reputation", "Highest reputation", $rep, "reputation");
        }

        return [
            "title" => "HALL OF FAME",
            "seasons" => $seasons,
            "categories" => $categories,
            "omitted" => [
                "Top F Top / richest faction — season archives record no faction wealth or balance, and the faction_top_payout events name no faction, so this ranking cannot be derived without inventing data.",
            ],
        ];
    }

    /** Chat lines for /network history rendering of a page from hallOfFamePage(). */
    public function formatPage(array $page) : array{
        $lines = ["§6§l" . (string) ($page["title"] ?? "HALL OF FAME")];
        $seasons = $page["seasons"] ?? [];
        $lines[] = $seasons === []
            ? "§7No archived seasons yet — records appear here once a season is archived."
            : "§7Seasons archived: §f" . implode(", ", array_map(static fn(int $n) : string => "#" . $n, $seasons));
        foreach($page["categories"] ?? [] as $category){
            $lines[] = "§e§l" . (string) $category["label"];
            foreach(array_slice($category["rows"] ?? [], 0, 5) as $place => $row){
                $lines[] = "§e#" . ($place + 1) . " §f" . (string) $row["name"] . " §7— §b" . (int) $row["value"] . " " . (string) $row["detail"];
            }
        }
        if(($page["categories"] ?? []) === []){
            $lines[] = "§7No records yet — play a season and archive it to fill the Hall of Fame.";
        }
        foreach($page["omitted"] ?? [] as $note){
            $lines[] = "§8Not ranked: " . $note;
        }
        return $lines;
    }

    /** @param list<array> $events @return array<string, int> faction => total war score */
    private function warScoreByFaction(array $events) : array{
        $totals = [];
        foreach($events as $event){
            if(($event["type"] ?? "") !== "faction_war_score"){
                continue;
            }
            if(!preg_match('/\(\+(\d+) war score\)/', (string) ($event["detail"] ?? ""), $m)){
                continue;
            }
            $faction = (string) ($event["faction"] ?? $event["actor"] ?? "");
            if($faction === ""){
                continue;
            }
            $totals[$faction] = ($totals[$faction] ?? 0) + (int) $m[1];
        }
        return $totals;
    }

    /**
     * Count events of the given types, keyed by $keyField (falling back
     * to $fallbackField when the first is empty).
     *
     * @param list<array> $events
     * @param list<string> $types
     * @return array<string, int>
     */
    private function countBy(array $events, array $types, string $keyField, ?string $fallbackField = null) : array{
        $totals = [];
        foreach($events as $event){
            if(!in_array($event["type"] ?? "", $types, true)){
                continue;
            }
            $key = (string) ($event[$keyField] ?? "");
            if($key === "" && $fallbackField !== null){
                $key = (string) ($event[$fallbackField] ?? "");
            }
            if($key === ""){
                continue;
            }
            $totals[$key] = ($totals[$key] ?? 0) + 1;
        }
        return $totals;
    }

    /** @param array<string, int> $totals */
    private function category(string $key, string $label, array $totals, string $unit) : array{
        arsort($totals, SORT_NUMERIC);
        $rows = [];
        foreach(array_slice($totals, 0, 5, true) as $name => $value){
            $rows[] = ["name" => (string) $name, "value" => (int) $value, "detail" => $unit];
        }
        // Deterministic order for ties: value desc, then name asc.
        usort($rows, static fn(array $a, array $b) : int => $b["value"] <=> $a["value"] ?: strcmp($a["name"], $b["name"]));
        return ["key" => $key, "label" => $label, "rows" => $rows];
    }
}
