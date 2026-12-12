<?php

declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Gear\CosmicArmorSetService;
use Network\Core\Main;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * The conversational layer between the player and the AI (2026-12-11,
 * "how is this going to be fun" walkthrough + pacing/trading steers).
 *
 * Channels (there is no separate faction-chat channel in this codebase —
 * "faction chat" means a message delivered to online faction members
 * only, "public chat" means a server broadcast):
 * - faction business (made-set offers, help calls, spare-item asks) goes
 *   to faction members only, via PlayerFactionAiService::factionChat().
 * - callouts, trash-talk and trading with other factions go public.
 *
 * The AI parses the player's short natural messages — it is NOT a fixed
 * script: every answer is built from the real item, its real enchant
 * list, its real fight record and the real market price.
 *
 * Intents handled (parseIntent is pure, so tests can drive it):
 * - buy_request: "yo anyone got a traveler set for sale", "anyone got
 *   a ranger", "anyone got a god bow for sale", "wtb <item>".
 * - claim: "yeah me", "i'll take it", "me", "i want it" (needs a
 *   pending offer in the player's faction).
 * - ask_enchants: "what enchants are on it", "what's on it".
 * - ask_when: "when did you get it", "when was it made".
 * - ask_price: "how much", "what's the price".
 * - decline: "nah", "no thanks", "pass".
 * - ask_spare: "anyone got a spare white scroll", "need a book".
 * - offer_money: "i'll give you 50k for it", "i'll pay 100k".
 *
 * Trade valuation (evaluateTradeOffer, pure): the AI checks the offer
 * against the RECORDED market price (living-world graph) and the
 * relationship — a friend may get up to 10% under market; a stranger
 * who does not trust the buyer holds firm or refuses. The same
 * function values AI-AI trades, so the player gets no special deal.
 *
 * Research note (docs/ATTRIBUTION-2026-12-11.md): the chat shape is
 * inspired by PureChat (AxolotlBucketLabs, GPL-3.0 — NOT reused, idea
 * only) and by the in-repo SocialSimulationService; this service is
 * our own implementation, wired into the existing chat listener.
 */
final class AiChatService{
    /** @var array<string, int> factionId => unix time of the last patrol call */
    private array $lastPatrolCall = [];
    /** @var array<string, int> factionId => unix time of the last chatter line */
    private array $lastChatter = [];
    /** @var array<string, array<string, mixed>> factionId => pending trade (item offered by an AI, price asked) */
    private array $pendingTrades = [];

    // ---- Pure intent parsing ----

    /** Parse a player chat message into an intent, or null when it is not one we answer. */
    public static function parseIntent(string $message) : ?array{
        $lower = strtolower(trim(preg_replace('/\s+/', ' ', $message) ?? ""));
        if($lower === ""){ return null; }
        // Spare asks first: "anyone got a spare white scroll" is a
        // teammate-sharing ask, not a market buy request.
        if(str_contains($lower, "spare") || str_contains($lower, "extra") || str_starts_with($lower, "need ")){
            if(preg_match('/\b(?:spare|extra)\b\s*(?:a|an|the)?\s*(.+)$/', $lower, $m) === 1){
                $item = trim((string)($m[1] ?? ""));
                if($item !== ""){ return ["intent" => "ask_spare", "item" => $item]; }
            }
            if(str_starts_with($lower, "need ")){
                $item = trim(substr($lower, 5));
                $item = (string)preg_replace('/^(a|an|the)\s+/', "", $item);
                if($item !== ""){ return ["intent" => "ask_spare", "item" => $item]; }
            }
        }
        // Gear requests first: "can someone make me a strong attacking
        // set, engineer or dragon" is a build job, not a market buy.
        if(preg_match('/\b(make me|can (?:someone|anyone) make|make us|could you make|can you make|build me)\b(.+)$/', $lower, $m) === 1){
            $detail = trim((string)($m[2] ?? ""));
            if($detail !== ""){ return ["intent" => "gear_request", "detail" => $detail]; }
        }
        // Chat errands (Shaakir 2026-12-11 23:30 GMT): plain human chat,
        // not commands. Short, slangy, typo-tolerant — the words carry
        // the intent + the target, never an exact command.
        $goVerb = preg_match('/\b(go|get|claim|take|hold|cap|grab|join|do|play|collect)\b/', $lower) === 1;
        if($goVerb && (str_contains($lower, "koth") || str_contains($lower, "king of the hill"))){ return ["intent" => "event_koth"]; }
        if($goVerb && str_contains($lower, "lms")){ return ["intent" => "event_lms"]; }
        if($goVerb && str_contains($lower, "envoy")){ return ["intent" => "event_envoy"]; }
        if(str_contains($lower, "meet me")){
            $item = "";
            if(preg_match('/\bdrop me\b\s*(?:a|an|the)?\s*(.+)$/', $lower, $m) === 1){ $item = trim((string)$m[1]); }
            return ["intent" => "meet", "item" => $item];
        }
        if(preg_match('/\bdrop me\b\s*(?:a|an|the)?\s*(.+)$/', $lower, $m) === 1){
            return ["intent" => "drop_item", "item" => trim((string)$m[1])];
        }
        if(preg_match('/\b(come help|help me|need help|i need help|help pls|help please|come help me)\b/', $lower) === 1){ return ["intent" => "help"]; }
        if(preg_match('/\b(go gank|gank|jump|kill)\b\s+([a-z0-9_ ]+)$/', $lower, $m) === 1){
            $target = trim((string)$m[2]);
            if($target !== "" && !in_array($target, ["it", "them", "him", "her"], true)){ return ["intent" => "gank", "target" => $target]; }
        }
        if(preg_match('/\b(what are you doing|what r u doing|wyd|where are you|where r u|where are u|what are u doing|whats everyone doing|what is everyone doing|what are you all doing)\b/', $lower) === 1){ return ["intent" => "status"]; }
        if(preg_match('/\b(come back to base|come home|come to base|come to f home|back to base|come back home)\b/', $lower) === 1){ return ["intent" => "return_base"]; }
        if(preg_match('/\b(anyone got|anybody got|anyone have|anyone selling|anyone got a|got a|got an)\b(.+?)\s*(for sale|to sell|fs)?$/', $lower, $m) === 1){
            $item = trim((string)($m[2] ?? ""));
            if($item !== "" && !in_array($item, ["spare", "extra"], true)){
                return ["intent" => "buy_request", "item" => $item];
            }
        }
        if(preg_match('/^(wtb|buying|looking for|lf)\s+(.+)$/', $lower, $m) === 1){
            return ["intent" => "buy_request", "item" => trim((string)$m[2])];
        }
        if(preg_match('/\b(what enchants|what\'s on it|whats on it|enchants\?|what is on it)\b/', $lower) === 1){
            return ["intent" => "ask_enchants"];
        }
        if(preg_match('/\b(when did you get it|when was it made|when did you make it|how old is it)\b/', $lower) === 1){
            return ["intent" => "ask_when"];
        }
        if(preg_match('/\b(how much|what\'s the price|whats the price|how much for it|price\?)\b/', $lower) === 1){
            return ["intent" => "ask_price"];
        }
        if(preg_match('/\b(i\'ll give you|i will give you|i\'ll pay|i will pay|ill give you)\b\s*([0-9]+(?:\.[0-9]+)?\s*[km]?)\s*(for it|for that|for the)?/', $lower, $m) === 1){
            return ["intent" => "offer_money", "amount" => self::parseAmount((string)$m[2])];
        }
        if(preg_match('/^(yeah me|yeah i\'ll take it|i\'ll take it|ill take it|i want it|give it to me|me|yeah|yes|i\'ll have it|ill have it)$/', $lower) === 1){
            return ["intent" => "claim"];
        }
        if(preg_match('/^(nah|no thanks|no thx|pass|don\'t want it|dont want it|not interested|nvm)$/', $lower) === 1){
            return ["intent" => "decline"];
        }
        return null;
    }

    /** "50k" / "1.5m" / "250000" -> int dollars. Pure. */
    public static function parseAmount(string $raw) : int{
        $raw = strtolower(trim($raw));
        $mult = 1;
        if(str_ends_with($raw, "k")){ $mult = 1000; $raw = substr($raw, 0, -1); }
        elseif(str_ends_with($raw, "m")){ $mult = 1000000; $raw = substr($raw, 0, -1); }
        return (int)round((float)$raw * $mult);
    }

    /**
     * Parse a gear-request detail ("a very strong attacking set,
     * engineer or dragon") into ["set" => set id or "", "role" =>
     * "damage"|"tank"|"ranger"]. Set aliases: dragon => dragon_slayer,
     * traveler => dimensional_traveler, yijki => mother_of_yijki. Pure.
     */
    public static function parseGearRequest(string $detail) : array{
        $lower = strtolower(trim($detail));
        $set = "";
        $aliases = [
            "dimensional_traveler" => ["dimensional", "traveler", "traveller"],
            "dragon_slayer" => ["dragon"],
            "mother_of_yijki" => ["yijki", "mother"],
            "engineer" => ["engineer"],
            "phantom" => ["phantom"],
            "yeti" => ["yeti"],
            "ranger" => ["ranger"],
            "supreme" => ["supreme"],
            "koth" => ["koth"],
            "ancient" => ["ancient"],
            "mutant" => ["mutant"],
        ];
        foreach($aliases as $setId => $words){
            foreach($words as $word){
                if(str_contains($lower, $word)){ $set = $setId; break 2; }
            }
        }
        $role = "damage";
        if(str_contains($lower, "tank") || str_contains($lower, "surviv") || str_contains($lower, "stay alive")){ $role = "tank"; }
        elseif(str_contains($lower, "ranger") || str_contains($lower, "bow") || str_contains($lower, "archer")){ $role = "ranger"; }
        return ["set" => $set, "role" => $role];
    }

    /** A gear request in faction chat: hand it to the AI members as a build job. */
    private function answerGearRequest(Main $plugin, Player $player, string $detail) : bool{
        $parsed = self::parseGearRequest($detail);
        return $plugin->getPlayerFactionAi()?->requestGear($plugin, $player, (string)$parsed["set"], (string)$parsed["role"]) ?? false;
    }

    /**
     * "Go gank X": every member decides for themselves (shouldGo —
     * gear vs the target, loyalty, busy, playstyle). Goers travel to
     * the Warzone; stayers are named in faction chat with the honest
     * reason. Enemy gear tier is assumed 3 for a named player target
     * (a gank target is assumed geared — plugin decision, recorded).
     */
    private function answerGank(Main $plugin, Player $player, string $target, int $now) : bool{
        $ai = $plugin->getPlayerFactionAi();
        if($ai === null){ return false; }
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ $player->sendMessage("§cYou must belong to a faction."); return false; }
        $factionId = (string)$faction["faction_id"];
        $went = 0;
        $stayed = [];
        foreach($ai->membersOf($factionId) as $member){
            [$go, $reason] = self::shouldGo($member, 3, $ai->hasOpenErrandPublic((string)($member["uuid"] ?? "")), true);
            if(!$go){ $stayed[] = (string)($member["name"] ?? "AI") . " (" . $reason . ")"; continue; }
            if($went >= 3){ $stayed[] = (string)($member["name"] ?? "AI") . " (staying — enough of us are going)"; continue; }
            $result = $ai->assignErrand($plugin, $player, "gank", $target, $now);
            if((bool)($result["ok"] ?? false)){ $went++; }
            else{ $stayed[] = (string)($member["name"] ?? "AI") . " (" . (string)($result["reason"] ?? "can't go") . ")"; }
        }
        if($went === 0){
            $ai->factionChat($plugin, $factionId, "§b[FACTION] §7» nobody's going after §f" . $target . "§7 — " . ($stayed !== [] ? implode(", ", $stayed) : "nobody's free") . ".");
        }elseif($stayed !== []){
            $ai->factionChat($plugin, $factionId, "§b[FACTION] §7» staying back: " . implode(", ", $stayed) . ".");
        }
        return true;
    }

    /**
     * Normalise a buy-request phrase to something searchable: a special
     * set key ("dimensional_traveler"), "godset", "god bow", "white
     * scroll", "orb", "book", or the raw phrase lowercased.
     */
    public static function matchItemKind(string $phrase) : string{
        $p = strtolower(trim($phrase));
        $p = (string)preg_replace('/^(a|an|the)\s+/', "", $p);
        $p = (string)preg_replace('/\s+(for sale|to sell|fs)$/', "", $p);
        $p = str_replace(["set for sale", " set"], ["", ""], $p);
        $p = trim($p);
        foreach(CosmicArmorSetService::allSetNames() as $id => $name){
            $lname = strtolower($name);
            if($p === $lname || $p === str_replace("dimensional traveler", "traveler", $lname) || $p === $id){
                return $id;
            }
        }
        if($p === "traveler" || $p === "dimensional traveler"){ return "dimensional_traveler"; }
        if($p === "god set" || $p === "godset" || $p === "gset" || $p === "god armour" || $p === "god armor"){ return "godset"; }
        if($p === "god bow" || $p === "godbow"){ return "god_bow"; }
        if(str_contains($p, "white scroll")){ return "white_scroll"; }
        if(str_contains($p, "orb")){ return "orb"; }
        if(str_contains($p, "book")){ return "book"; }
        if(str_contains($p, "bow")){ return "bow"; }
        return $p;
    }

    /**
     * Trade valuation, pure and shared by player and AI-AI trades.
     * $friendship 0-100, $trust 0-100 (unified reputation trust).
     * Friends get up to 10% under market; below half of market, or
     * with trust under 20 and any under-market offer, the seller
     * refuses. Returns [verdict => accept|counter|decline, price => int].
     */
    public static function evaluateTradeOffer(int $marketPrice, int $offered, int $friendship, int $trust) : array{
        $marketPrice = max(1, $marketPrice);
        $discount = min(10, (int)floor($friendship / 10));
        $floor = (int)round($marketPrice * (100 - $discount) / 100);
        if($offered >= $floor){ return ["verdict" => "accept", "price" => $offered]; }
        if($trust < 20 && $offered < $marketPrice){ return ["verdict" => "decline", "price" => $marketPrice]; }
        if($offered >= (int)($marketPrice / 2)){ return ["verdict" => "counter", "price" => $marketPrice]; }
        return ["verdict" => "decline", "price" => $marketPrice];
    }

    /**
     * Patrol go / no-go decision, pure. A member goes only when its own
     * state says the fight is winnable and worth it: gear within one
     * tier of the enemy, loyal enough to care, not busy, healthy, and
     * not a playstyle that never PvPs (savers stay home; gamblers and
     * grinders go). Nobody is force-teleported — staying members keep
     * doing what they were doing.
     */
    public static function shouldGo(array $member, int $enemyGearTier, bool $busy, bool $healthy) : array{
        if(($member["status"] ?? "active") !== "active"){ return [false, "not active"]; }
        if((int)($member["loyalty"] ?? 70) < 40){ return [false, "loyalty too low (" . (int)($member["loyalty"] ?? 70) . ")"]; }
        if($busy){ return [false, "busy"]; }
        if(!$healthy){ return [false, "low health"]; }
        $gear = (int)($member["gearTier"] ?? 1);
        if($gear < $enemyGearTier - 1){ return [false, "gear T" . $gear . " vs enemy T" . $enemyGearTier]; }
        if((string)($member["playstyle"] ?? "") === "saver"){ return [false, "saver — stays home"]; }
        if((string)($member["playstyle"] ?? "") === "eventer" && $enemyGearTier >= 4){ return [false, "eventer — not that fight"]; }
        return [true, "going (gear T" . $gear . ", loyalty " . (int)($member["loyalty"] ?? 70) . ")"];
    }

    // ---- Live chat handling (called from SocialSimulationListener, before the ambient reply) ----

    /**
     * Handle one player chat line. Returns true when the AI answered
     * with real data (the ambient simulation then stays quiet).
     */
    public function onPlayerChat(Main $plugin, Player $player, string $message) : bool{
        $parsed = self::parseIntent($message);
        if($parsed === null){ return false; }
        $intent = (string)$parsed["intent"];
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        $factionId = $faction !== null ? (string)$faction["faction_id"] : "";
        $ai = $plugin->getPlayerFactionAi();
        if($ai === null){ return false; }
        $now = time();
        if($intent === "buy_request"){
            return $this->answerBuyRequest($plugin, $player, $factionId, (string)$parsed["item"], $now);
        }
        if($intent === "gear_request"){
            return $this->answerGearRequest($plugin, $player, (string)$parsed["detail"]);
        }
        // Chat errands: a real member is assigned and really goes.
        if(in_array($intent, ["event_koth", "event_lms", "event_envoy"], true)){
            $kind = ["event_koth" => "koth", "event_lms" => "lms", "event_envoy" => "envoy"][$intent];
            $result = $ai->assignErrand($plugin, $player, $kind, "", $now);
            if(!(bool)($result["ok"] ?? false)){ $ai->factionChat($plugin, $factionId, "§b[FACTION] §7» " . (string)($result["reason"] ?? "Nobody can go right now.")); }
            return true;
        }
        if($intent === "meet" || $intent === "drop_item"){
            $result = $ai->assignErrand($plugin, $player, "meet", (string)($parsed["item"] ?? ""), $now);
            if(!(bool)($result["ok"] ?? false)){ $ai->factionChat($plugin, $factionId, "§b[FACTION] §7» " . (string)($result["reason"] ?? "Nobody can meet you right now.")); }
            return true;
        }
        if($intent === "help"){
            $responders = $ai->assist($plugin, $player, $now);
            if($responders === 0){ $ai->factionChat($plugin, $factionId, "§b[FACTION] §7» nobody free to come right now — everyone's busy or too low loyalty."); }
            return true;
        }
        if($intent === "gank"){
            return $this->answerGank($plugin, $player, (string)($parsed["target"] ?? ""), $now);
        }
        if($intent === "status"){
            $lines = $ai->answerStatus($plugin, $factionId, null);
            if($lines === []){ $ai->factionChat($plugin, $factionId, "§b[FACTION] §7» nobody's here right now."); }
            foreach($lines as $line){ $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $line); }
            return true;
        }
        if($intent === "return_base"){
            $result = $ai->assignErrand($plugin, $player, "return", "", $now);
            if(!(bool)($result["ok"] ?? false)){ $ai->factionChat($plugin, $factionId, "§b[FACTION] §7» " . (string)($result["reason"] ?? "Nobody can come back right now.")); }
            return true;
        }
        if($factionId === ""){ return false; }
        $offers = $ai->pendingOffers($factionId);
        if($intent === "ask_spare"){
            return $this->answerSpareAsk($plugin, $player, $factionId, (string)$parsed["item"], $now);
        }
        if($offers === [] && $intent !== "offer_money"){ return false; }
        $offer = $offers[count($offers) - 1] ?? null;
        if($offer === null){ return false; }
        $maker = (string)($offer["maker"] ?? "AI");
        $itemName = (string)($offer["item"] ?? "");
        $role = (string)($offer["role"] ?? "damage");
        $productionId = (string)($offer["productionId"] ?? "");
        $enchants = (array)($offer["enchants"] ?? []);
        $memory = $plugin->getGearMemory();
        $stats = $memory !== null && $productionId !== "" ? $memory->roleStats($productionId, $role) : null;
        $fightLine = $stats !== null
            ? (int)$stats["fights"] . " fight(s), " . (int)round($stats["winRate"] * 100) . "% win rate, avg " . (int)$stats["avgDamageDealt"] . " dmg"
            : "untested in a fight yet";
        $when = gmdate("Y-m-d H:i", (int)($offer["at"] ?? $now)) . " UTC";
        switch($intent){
            case "ask_enchants":
                $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $maker . " §7» enchants on the §f" . $itemName . "§7: §b" . implode(", ", $enchants) . " §7— " . $fightLine . ".");
                return true;
            case "ask_when":
                $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $maker . " §7» made it §f" . $when . " §7— " . $fightLine . ".");
                return true;
            case "ask_price":
                $price = $this->marketPriceFor($plugin, $itemName);
                $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $maker . " §7» faction first — it's yours free, or §f$" . number_format($price) . " §7on the market. Say §fyeah me §7and it's yours.");
                return true;
            case "decline":
                $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $maker . " §7» no worries, I'll list it on /ah then.");
                return true;
            case "claim":
                return $this->settleClaim($plugin, $player, $factionId, $offer, count($offers) - 1);
            case "offer_money": {
                $amount = (int)($parsed["amount"] ?? 0);
                return $this->answerMoneyOffer($plugin, $player, $factionId, $offer, $amount, $now);
            }
        }
        return false;
    }

    /** Market price for an item name: recorded price, else the AH list price, else 0. */
    private function marketPriceFor(Main $plugin, string $itemName) : int{
        $graph = $plugin->getSocialGraph();
        $recorded = $graph !== null ? $graph->recordedPrice($itemName) : null;
        if($recorded !== null){ return $recorded; }
        return 0;
    }

    /**
     * "yeah me" — the real item moves from the faction gear chest to
     * the leader (or from the delivery queue when the chest is empty).
     * Free to faction members first; if a price was agreed in chat,
     * the money moves too (wallet -> faction bank).
     */
    private function settleClaim(Main $plugin, Player $player, string $factionId, array $offer, int $offerIndex) : bool{
        $ai = $plugin->getPlayerFactionAi();
        $chest = $plugin->getFactionGearChest();
        if($ai === null || $chest === null){ return false; }
        $itemName = (string)($offer["item"] ?? "");
        $productionId = (string)($offer["productionId"] ?? "");
        $contents = $chest->contents($factionId);
        $foundSlot = null;
        foreach($contents as $slot => $item){
            $tag = $item->getNamedTag()->getString("gearSetId", "");
            if(($productionId !== "" && $tag === $productionId) || $item->getName() === $itemName){ $foundSlot = $slot; break; }
        }
        $item = null;
        if($foundSlot !== null){ $item = $chest->withdraw($factionId, $foundSlot); }
        if($item === null){
            $item = PlayerFactionAiService::itemForProduced($itemName, 1);
        }
        if($item === null){ return false; }
        $leftovers = $player->getInventory()->addItem($item);
        foreach($leftovers as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        $ai->takeOffer($factionId, $offerIndex);
        $price = (int)($offer["price"] ?? 0);
        if($price > 0){
            $plugin->getEconomy()->adjustWallet($player, -$price, "Bought " . $itemName . " from " . ($offer["maker"] ?? "AI"));
            $plugin->getEconomy()->creditFactionBank($factionId, $price, "Sale of " . $itemName . " to " . $player->getName());
        }
        $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . ($offer["maker"] ?? "AI") . " §7» §f" . $itemName . " §7is yours now, " . $player->getName() . ($price > 0 ? " — §f$" . number_format($price) . " §7to the faction bank." : " — enjoy it!"));
        return true;
    }

    /** "i'll give you 50k for it" — valued against market + friendship, settled for real or countered. */
    private function answerMoneyOffer(Main $plugin, Player $player, string $factionId, array $offer, int $amount, int $now) : bool{
        $ai = $plugin->getPlayerFactionAi();
        $graph = $plugin->getSocialGraph();
        if($ai === null || $amount <= 0){ return false; }
        $itemName = (string)($offer["item"] ?? "");
        $market = $this->marketPriceFor($plugin, $itemName);
        if($market <= 0){ $market = 15000; }
        $friendship = $graph !== null ? $graph->friendship($player->getUniqueId()->toString(), (string)($offer["maker"] ?? "")) : 0;
        $trust = 50;
        $rep = $plugin->getUnifiedReputation();
        if($rep !== null){
            $trust = (int)($rep->trustFor($player->getUniqueId()->toString()) ?? 50);
        }
        // Contextual memory terms (2.2): a faction that remembers being
        // scammed by this player refuses direct trade / demands escrow or
        // upfront / raises price; proven allies get trusted pricing.
        $terms = $graph !== null ? $graph->tradeTerms($factionId, $player->getUniqueId()->toString(), $now) : ["mode"=>"normal","price_multiplier"=>1.0];
        if(($terms["mode"] ?? "normal") === "refuse_direct"){
            $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . (string)($offer["maker"] ?? "AI") . " §7» nah, we remember what you did. Escrow with a vouched middleman or nothing.");
            return true;
        }
        $market = (int)round($market * (float)($terms["price_multiplier"] ?? 1.0));
        $result = self::evaluateTradeOffer($market, $amount, $friendship, $trust);
        $maker = (string)($offer["maker"] ?? "AI");
        if($result["verdict"] === "accept"){
            // Take the money first (wallet, or a money note in hand),
            // then hand over the item — never the other way round.
            $notes = $plugin->getMoneyNotes();
            $paid = false;
            if($notes !== null){
                $held = $player->getInventory()->getItemInHand();
                if(($notes->value($held) ?? 0) >= $amount && $notes->redeemForFaction($plugin, $player, $factionId, $held)){
                    $paid = true;
                }
            }
            if(!$paid && !$plugin->getEconomy()->adjustWallet($player, -$amount, "Bought " . $itemName . " from " . $maker)){
                $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $maker . " §7» you don't have §f$" . number_format($amount) . " §7— come back when you do.");
                return true;
            }
            if(!$paid){ $plugin->getEconomy()->creditFactionBank($factionId, $amount, "Sale of " . $itemName . " to " . $player->getName()); }
            $offer["price"] = $amount;
            $offers = $ai->pendingOffers($factionId);
            $this->settleClaim($plugin, $player, $factionId, $offer, count($offers) - 1);
            return true;
        }
        if($result["verdict"] === "counter"){
            $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $maker . " §7» §f$" . number_format($amount) . " §7is under market (§f$" . number_format($market) . "§7) — meet me at §f$" . number_format((int)$result["price"]) . " §7and it's yours.");
            return true;
        }
        $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $maker . " §7» no — §f$" . number_format($amount) . " §7for a §f" . $itemName . " §7worth §f$" . number_format($market) . "§7? Not happening.");
        return true;
    }

    /**
     * "yo anyone got a traveler set for sale" — AI who HAVE it reply
     * with the real item. Checks the faction gear chest first, then
     * /ah listings. Early on nobody HAS a God Bow — the honest answer
     * is "nobody has one yet", plus what they DO have.
     */
    private function answerBuyRequest(Main $plugin, Player $player, string $factionId, string $phrase, int $now) : bool{
        $kind = self::matchItemKind($phrase);
        $ai = $plugin->getPlayerFactionAi();
        $chest = $plugin->getFactionGearChest();
        $ah = $plugin->getAuctionHouse();
        if($ai === null){ return false; }
        // 1. Own faction's gear chest.
        if($factionId !== "" && $chest !== null){
            foreach($chest->contents($factionId) as $slot => $item){
                if($this->itemMatchesKind($item, $kind)){
                    $price = $this->marketPriceFor($plugin, $item->getName());
                    $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $this->chestMaker($plugin, $factionId) . " §7» yeah, we've got a §f" . $item->getName() . " §7in the faction chest" . ($price > 0 ? " — market's §f$" . number_format($price) . "§7" : "") . ". Say §fyeah me §7and it's yours.");
                    return true;
                }
            }
        }
        // 2. /ah listings (any faction, AI or player).
        if($ah !== null){
            foreach($ah->listings() as $listing){
                $item = \Network\Core\Economy\ItemCodec::decode($listing["item"] ?? null);
                if($item !== null && $this->itemMatchesKind($item, $kind)){
                    $plugin->getServer()->broadcastMessage("§d[" . (string)($listing["seller_name"] ?? "seller") . "] §fI've got a " . $item->getName() . " on /ah for $" . number_format((int)($listing["price"] ?? 0)) . " (id " . (int)($listing["id"] ?? 0) . ") — buy it with /ah buy " . (int)($listing["id"] ?? 0) . ".");
                    return true;
                }
            }
        }
        // 3. Nobody has it — say so honestly, and offer what IS there.
        $have = "";
        if($factionId !== "" && $chest !== null){
            $contents = $chest->contents($factionId);
            if($contents !== []){
                $first = array_values($contents)[0];
                $have = " We've got a " . $first->getName() . " in the chest though.";
            }
        }
        if($factionId !== ""){
            $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $this->chestMaker($plugin, $factionId) . " §7» nobody has a §f" . $phrase . " §7yet — it's early, nobody's got God gear to sell." . $have);
        }else{
            $plugin->getServer()->broadcastMessage("§d[AI] §fnobody's selling a " . $phrase . " right now — check /ah later.");
        }
        return true;
    }

    private function chestMaker(Main $plugin, string $factionId) : string{
        $ai = $plugin->getPlayerFactionAi();
        $members = $ai !== null ? $ai->membersOf($factionId) : [];
        if($members === []){ return "AI"; }
        $first = array_values($members)[0];
        return (string)($first["name"] ?? "AI");
    }

    /** Does a real item match a buy-request kind (set NBT, name, or godset output name)? */
    private function itemMatchesKind(\pocketmine\item\Item $item, string $kind) : bool{
        $name = strtolower($item->getName());
        $setId = \Network\Core\Enchantments\CosmicEnchantItemCodec::readSetId($item);
        if($setId !== null && $setId === $kind){ return true; }
        if($kind === "godset" && str_contains($name, "godset")){ return true; }
        if($kind === "god_bow" && str_contains($name, "bow") && (str_contains($name, "god") || str_contains($name, "netherite"))){ return true; }
        if($kind === "god_bow" && str_contains($name, "bow")){ return false; }
        if($kind === "white_scroll" && str_contains($name, "white scroll")){ return true; }
        if($kind === "orb" && str_contains($name, "orb")){ return true; }
        if($kind === "book" && str_contains($name, "book")){ return true; }
        if($kind === "bow" && str_contains($name, "bow")){ return true; }
        return $kind !== "" && str_contains($name, $kind);
    }

    /**
     * "anyone got a spare white scroll" — a teammate who HAS a spare
     * provides it (real transfer, recorded). No hoarding while a
     * teammate goes naked into a fight. Searches the faction gear
     * chest first, then members' vaults.
     */
    private function answerSpareAsk(Main $plugin, Player $player, string $factionId, string $item, int $now) : bool{
        $ai = $plugin->getPlayerFactionAi();
        $chest = $plugin->getFactionGearChest();
        $vaults = $plugin->getPlayerVaults();
        if($ai === null){ return false; }
        $kind = self::matchItemKind($item);
        $giver = null;
        $given = null;
        if($chest !== null){
            foreach($chest->contents($factionId) as $slot => $candidate){
                if($this->itemMatchesKind($candidate, $kind)){
                    $given = $chest->withdraw($factionId, $slot);
                    $giver = $this->chestMaker($plugin, $factionId);
                    break;
                }
            }
        }
        if($given === null && $vaults !== null){
            foreach($ai->membersOf($factionId) as $member){
                $uuid = (string)($member["uuid"] ?? "");
                for($v = 1; $v <= 2; $v++){
                    foreach($vaults->contents($uuid, $v) as $slot => $candidate){
                        if($this->itemMatchesKind($candidate, $kind)){
                            $given = $vaults->takeItem($uuid, $v, $slot);
                            $giver = (string)($member["name"] ?? "AI");
                            break 3;
                        }
                    }
                }
            }
        }
        if($given === null){
            $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $this->chestMaker($plugin, $factionId) . " §7» sorry " . $player->getName() . ", nobody has a spare §f" . $item . " §7right now.");
            return true;
        }
        $leftovers = $player->getInventory()->addItem($given);
        foreach($leftovers as $leftover){ $player->getWorld()->dropItem($player->getPosition(), $leftover); }
        $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . $giver . " §7» here " . $player->getName() . " — take my spare §f" . $given->getName() . "§7. Go get 'em.");
        $graph = $plugin->getSocialGraph();
        if($graph !== null){
            $graph->recordInteraction($giver ?? "AI", $player->getUniqueId()->toString(), "help", $now);
            $graph->addFriendship($giver ?? "AI", $player->getUniqueId()->toString(), 5, $now);
            $graph->recordMemory($giver ?? "AI", $player->getUniqueId()->toString(), "help", "Gave a spare " . $given->getName(), $now);
        }
        $plugin->getHistory()->record("ai_share", $giver ?? "AI", $player->getName(), $factionId, "Shared a spare " . $given->getName() . " with a factionmate", 1);
        return true;
    }

    // ---- Ambient life: chatter + Warzone patrols (minute tick, from Main) ----

    /** One real status line per minute at most, only when players are online. */
    public function chatterTick(Main $plugin, int $now) : void{
        if(count($plugin->getServer()->getOnlinePlayers()) === 0){ return; }
        $ai = $plugin->getPlayerFactionAi();
        if($ai === null){ return; }
        $key = "global";
        if(($this->lastChatter[$key] ?? 0) > $now - 60){ return; }
        $this->lastChatter[$key] = $now;
        // A random member of a random online player's faction talks
        // about what it is actually doing / needs right now.
        $online = $plugin->getServer()->getOnlinePlayers();
        $player = $online[array_rand($online)];
        $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){ return; }
        $factionId = (string)$faction["faction_id"];
        $members = $ai->membersOf($factionId);
        if($members === []){ return; }
        $member = array_values($members)[array_rand(array_values($members))];
        $activity = PlayerFactionAiService::activityFor($member, $now);
        $requests = (array)($member["requests"] ?? []);
        $need = $requests !== [] ? " — I need " . (string)($requests[0]["detail"] ?? "") : "";
        $ai->factionChat($plugin, $factionId, "§b[FACTION] §e" . ($member["name"] ?? "AI") . " §7» " . $this->chatterLine($activity) . $need);
    }

    private function chatterLine(string $activity) : string{
        return match($activity){
            "grinding spawners" => "spawner room's paying off, XP's stacking up",
            "building a G-Set" => "nearly done with this G-Set, it's looking nasty",
            "enchanting" => "burning books on this set, wish me luck",
            "trading" => "watching /ah, prices are moving today",
            "scouting" => "out scouting the Warzone, will shout if I see anyone",
            "repairing" => "patching the walls up, base is taking shape",
            "helping allies" => "helping our allies out, they owe us one",
            default => "on the grind",
        };
    }

    /**
     * Warzone patrols (minute tick): one free member per player faction
     * "flies over" the derps. When an ENEMY derp is in an active
     * skirmish, the spotter calls it in faction chat with REAL info —
     * who, where (coords), what gear they look to be in, how many —
     * and each member decides for itself whether to go. The call is
     * recorded (coords + who is going); the fight itself uses the
     * existing derp / help-call / banner systems.
     */
    public function patrolTick(Main $plugin, int $now) : void{
        $ai = $plugin->getPlayerFactionAi();
        $derps = $plugin->getDerps();
        $diplomacy = $plugin->getFactionDiplomacy();
        if($ai === null || $derps === null || $diplomacy === null){ return; }
        foreach($plugin->getServer()->getOnlinePlayers() as $player){
            $faction = $plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
            if($faction === null){ continue; }
            $factionId = (string)$faction["faction_id"];
            if(($this->lastPatrolCall[$factionId] ?? 0) > $now - 600){ continue; }
            $members = $ai->membersOf($factionId);
            if($members === []){ continue; }
            $spotter = null;
            foreach($members as $member){
                if(PlayerFactionAiService::isFree($member, $now)){ $spotter = $member; break; }
            }
            if($spotter === null){ continue; }
            foreach($derps->derps() as $derp){
                $enemyId = (string)($derp["faction_id"] ?? "");
                $skirmish = (array)($derp["skirmish"] ?? []);
                if($enemyId === "" || ($skirmish["enemy_faction"] ?? "") === ""){ continue; }
                if($diplomacy->relation($factionId, $enemyId) !== "enemy"){ continue; }
                $this->lastPatrolCall[$factionId] = $now;
                $defenders = (array)($derp["defenders"] ?? []);
                $cx = (int)($derp["cx"] ?? 0);
                $cz = (int)($derp["cz"] ?? 0);
                $gy = (int)($derp["ground_y"] ?? 64);
                $enemyGear = $this->enemyGearTier($plugin, $enemyId);
                $ai->factionChat($plugin, $factionId,
                    "§c[FACTION] §e" . ($spotter["name"] ?? "AI") . " §7» spotted §f" . ($derp["faction_name"] ?? $enemyId) .
                    " §7PvPing at their derp — §f" . $cx . ", " . $gy . ", " . $cz . " §7— looks like §f" . count($defenders) .
                    " §7of them, gear around T" . $enemyGear . ". Banner or coords if you want to go — I'm calling it, not dragging you.");
                // Each member decides. Going members are listed; staying
                // members keep their activity (nothing is forced).
                $going = [];
                $staying = [];
                foreach($members as $member){
                    [$go, $reason] = self::shouldGo($member, $enemyGear, !PlayerFactionAiService::isFree($member, $now), true);
                    if($go){ $going[] = (string)($member["name"] ?? "AI"); }
                    else{ $staying[] = (string)($member["name"] ?? "AI") . " (" . $reason . ")"; }
                }
                if($going !== []){
                    $ai->factionChat($plugin, $factionId, "§b[FACTION] §7» going: §f" . implode(", ", $going) . "§7. Drop a §f/f banner §7or share coords and we'll come.");
                }
                if($staying !== []){
                    $ai->factionChat($plugin, $factionId, "§b[FACTION] §7» staying: §f" . implode(", ", $staying) . "§7 — they keep grinding.");
                }
                $plugin->getHistory()->record("derp_call", (string)($spotter["name"] ?? "AI"), "", $factionId, "Spotted " . ($derp["faction_name"] ?? $enemyId) . " PvPing at derp " . $cx . "," . $gy . "," . $cz . " (" . count($defenders) . " defenders, T" . $enemyGear . ")", 1);
                return;
            }
        }
    }

    /** Enemy faction gear tier, from the campaign record (1-5, default 2). */
    private function enemyGearTier(Main $plugin, string $enemyId) : int{
        $campaign = $plugin->getFactionCampaign();
        if($campaign === null){ return 2; }
        foreach($campaign->getFactions() as $f){
            if((string)($f["id"] ?? "") === $enemyId){
                return max(1, min(5, (int)($f["gear_tier"] ?? $f["tier"] ?? 2)));
            }
        }
        return 2;
    }
}
