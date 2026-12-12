<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\player\Player;
use RuntimeException;

final class EconomyService{
    /** @var array<array-key, mixed> */
    private array $state = ["version" => 1, "balances" => [], "faction_balances" => [], "ledger" => []];
    private string $path;

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "economy.json";
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $data = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($data) || ($data["version"] ?? null) !== 1 || !is_array($data["balances"] ?? null) || !is_array($data["ledger"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Economy save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return;
        }
        if(!is_array($data["faction_balances"] ?? [])){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Economy save was invalid; starting from a clean state. A backup was retained.");
            $this->save(); return; }
        $this->state = array_replace($this->state, $data);
        $this->state["faction_balances"] = is_array($this->state["faction_balances"] ?? null) ? $this->state["faction_balances"] : [];
    }

    private function save() : void{
        $json=json_encode($this->state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){
            throw new RuntimeException("Unable to persist economy data.");
        }
    }

    private function record(string $type, string $from, string $to, int $amount, string $reason) : void{
        $this->state["ledger"][] = ["time" => time(), "type" => $type, "from" => $from, "to" => $to, "amount" => $amount, "reason" => $reason];
        if(count($this->state["ledger"]) > 2000){ $this->state["ledger"] = array_slice($this->state["ledger"], -2000); }
    }

    public function balance(string $uuid) : int{
        return max(0, (int)($this->state["balances"][$uuid] ?? 0));
    }

    /**
     * Credit a wallet by uuid (used for offline sellers on /ah and for
     * duel-wager refunds when a player has disconnected). Same authority
     * as adjustWallet; the Player overload stays the in-game path.
     */
    public function credit(string $uuid, int $amount, string $reason) : bool{
        if($uuid === "" || $amount < 1 || $amount > 100000000){ return false; }
        $before = $this->state;
        $balance = $this->balance($uuid);
        if($balance > 100000000 - $amount){ return false; }
        $this->state["balances"][$uuid] = $balance + $amount;
        $this->record("credit", "system", $uuid, $amount, $reason);
        try{ $this->save(); }catch(\Throwable $exception){
            $this->state = $before;
            $this->plugin->getLogger()->error("Wallet credit failed: " . $exception->getMessage());
            return false;
        }
        // Onboarding: money earned counts toward the grind step — except
        // the onboarding/daily rewards themselves, which would re-trigger
        // the step they just paid out (advance() credits via this method).
        if(!str_starts_with($reason, "onboarding step") && !str_starts_with($reason, "daily reward")){
            $this->plugin->getOnboarding()->recordEarn($uuid, $amount);
        }
        return true;
    }

    /**
     * Debit a wallet by uuid (used by /jackpot ticket purchases, which must
     * work from the scheduled draw tick where no Player object exists).
     * Same authority as adjustWallet's negative path; refuses when the
     * balance cannot cover the amount, so a failed debit never mints a
     * ticket.
     */
    public function debit(string $uuid, int $amount, string $reason) : bool{
        if($uuid === "" || $amount < 1 || $amount > 100000000){ return false; }
        $before = $this->state;
        $balance = $this->balance($uuid);
        if($balance < $amount){ return false; }
        $this->state["balances"][$uuid] = $balance - $amount;
        $this->record("debit", $uuid, "system", $amount, $reason);
        try{ $this->save(); }catch(\Throwable $exception){
            $this->state = $before;
            $this->plugin->getLogger()->error("Wallet debit failed: " . $exception->getMessage());
            return false;
        }
        return true;
    }

    public function adjustWallet(Player $player,int $delta,string $reason):bool{
        if($delta===0||abs($delta)>100000000){return false;}
        $uuid=$player->getUniqueId()->toString();$before=$this->state;$balance=$this->balance($uuid);
        if($delta<0&&$balance<abs($delta)){return false;}
        if($delta>0&&$balance>100000000-$delta){return false;}
        $this->state["balances"][$uuid]=$balance+$delta;
        $this->record($delta>0?"shop_sale":"shop_purchase",$delta>0?"system":$uuid,$delta>0?$uuid:"shop",abs($delta),$reason);
        try{$this->save();}catch(\Throwable $exception){$this->state=$before;$this->plugin->getLogger()->error("Wallet transaction failed: ".$exception->getMessage());return false;}
        // Onboarding grind: money earned (not spent, not a reward payout).
        if($delta > 0 && !str_starts_with($reason, "onboarding step") && !str_starts_with($reason, "daily reward")){
            $this->plugin->getOnboarding()->recordEarn($uuid, $delta);
        }
        return true;
    }
    public function showBalance(Player $player) : void{
        $player->sendMessage("§6WALLET §8» §a$" . number_format($this->balance($player->getUniqueId()->toString())));
    }

    public function transfer(Player $from, Player $to, int $amount) : bool{
        if($amount < 1 || $amount > 100000000){ $from->sendMessage("§cAmount must be between $1 and $100,000,000."); return false; }
        $fromId = $from->getUniqueId()->toString();
        $toId = $to->getUniqueId()->toString();
        if($fromId === $toId){ $from->sendMessage("§cYou cannot pay yourself."); return false; }
        $balance = $this->balance($fromId);
        if($balance < $amount){ $from->sendMessage("§cInsufficient funds. Balance: $" . number_format($balance)); return false; }
        $this->state["balances"][$fromId] = $balance - $amount;
        $this->state["balances"][$toId] = $this->balance($toId) + $amount;
        $this->record("player_transfer", $fromId, $toId, $amount, "player payment");
        $this->save();
        $from->sendMessage("§aPaid $" . number_format($amount) . " to " . $to->getName() . ".");
        $to->sendMessage("§aReceived $" . number_format($amount) . " from " . $from->getName() . ".");
        return true;
    }

    /** Faction bank balance for service-level reads (banner costs, AI wages, recruitment). */
    public function factionBalance(string $factionId) : int{
        return max(0, (int)($this->state["faction_balances"][$factionId] ?? 0));
    }

    public function factionBank(Player $player, string $action, int $amount = 0) : bool{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null){
            $player->sendMessage("§cYou must belong to a faction to use its bank.");
            return false;
        }
        $id = (string)$faction["faction_id"];
        $balance = max(0, (int)($this->state["faction_balances"][$id] ?? 0));
        if($action === "balance"){
            $player->sendMessage("§6FACTION BANK §8» §a$" . number_format($balance));
            return true;
        }
        if(!in_array($action, ["deposit", "withdraw"], true) || $amount < 1 || $amount > 100000000){
            $player->sendMessage("§cUsage: /f bank <balance|deposit|withdraw> [amount]");
            return false;
        }
        $uuid = $player->getUniqueId()->toString();
        $before = $this->state;
        if($action === "deposit"){
            $wallet = $this->balance($uuid);
            if($wallet < $amount){
                $player->sendMessage("§cInsufficient wallet funds. Balance: $" . number_format($wallet));
                return false;
            }
            if($balance > 2000000000 - $amount){
                $player->sendMessage("§cFaction bank balance limit reached.");
                return false;
            }
            $this->state["balances"][$uuid] = $wallet - $amount;
            $this->state["faction_balances"][$id] = $balance + $amount;
            $this->record("faction_deposit", $uuid, $id, $amount, "Faction bank deposit");
        }else{
            if(!in_array($faction["role"], ["leader", "officer"], true)){
                $player->sendMessage("§cOnly faction leaders and officers can withdraw from the faction bank.");
                return false;
            }
            if($balance < $amount){
                $player->sendMessage("§cInsufficient faction bank funds. Balance: $" . number_format($balance));
                return false;
            }
            $wallet = $this->balance($uuid);
            if($wallet > 100000000 - $amount){
                $player->sendMessage("§cYour wallet cannot hold that withdrawal.");
                return false;
            }
            $this->state["faction_balances"][$id] = $balance - $amount;
            $this->state["balances"][$uuid] = $wallet + $amount;
            $this->record("faction_withdrawal", $id, $uuid, $amount, "Faction bank withdrawal");
        }
        try{
            $this->save();
        }catch(\Throwable $exception){
            $this->state = $before;
            $this->plugin->getLogger()->error("Faction bank transaction could not be saved: " . $exception->getMessage());
            $player->sendMessage("§cBank transaction failed; contact an administrator.");
            return false;
        }
        $player->sendMessage("§aFaction bank " . $action . " successful. New bank balance: §f$" . number_format((int)$this->state["faction_balances"][$id]));
        return true;
    }

    public function debitFactionBank(Player $player, int $amount, string $reason) : bool{
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($player->getUniqueId()->toString());
        if($faction === null || !in_array($faction["role"] ?? "", ["leader", "officer"], true) || $amount < 1 || $amount > 100000000){ return false; }
        return $this->debitFactionBankById((string)$faction["faction_id"], $amount, $reason);
    }

    /** Bank debit without a player in hand (premium-claim rent sweeps). */
    public function debitFactionBankById(string $factionId, int $amount, string $reason) : bool{
        if($factionId === "" || $amount < 1 || $amount > 100000000){ return false; }
        $balance = max(0, (int)($this->state["faction_balances"][$factionId] ?? 0));
        if($balance < $amount){ return false; }
        $before = $this->state;
        $this->state["faction_balances"][$factionId] = $balance - $amount;
        $this->record("faction_expense", $factionId, "system", $amount, $reason);
        try{ $this->save(); }catch(\Throwable $exception){
            $this->state = $before;
            $this->plugin->getLogger()->error("Faction bank debit could not be saved: " . $exception->getMessage());
            return false;
        }
        return true;
    }

    public function creditFactionBank(string $factionId, int $amount, string $reason) : bool{
        if($factionId === "" || $amount < 1 || $amount > 100000000){ return false; }
        if($this->plugin->getDatabase()->getFactionById($factionId) === null){ return false; }
        $before = $this->state;
        $balance = max(0, (int)($this->state["faction_balances"][$factionId] ?? 0));
        if($balance > 2000000000 - $amount){ return false; }
        $this->state["faction_balances"][$factionId] = $balance + $amount;
        $this->record("faction_income", "system", $factionId, $amount, $reason);
        try{ $this->save(); }catch(\Throwable $exception){
            $this->state = $before;
            $this->plugin->getLogger()->error("Faction bank income could not be saved: " . $exception->getMessage());
            return false;
        }
        return true;
    }

    public function purgeFaction(string $factionId) : void{
        if(isset($this->state["faction_balances"][$factionId])){
            unset($this->state["faction_balances"][$factionId]);
            $this->save();
        }
    }

    public function administer(string $type, Player $target, int $amount, string $actor) : bool{
        if(!in_array($type, ["give", "take", "set"], true) || $amount < 0 || $amount > 100000000){ return false; }
        $id = $target->getUniqueId()->toString();
        $before = $this->balance($id);
        $after = match($type){
            "give" => min(100000000, $before + $amount),
            "take" => max(0, $before - $amount),
            "set" => $amount
        };
        $delta = abs($after - $before);
        $this->state["balances"][$id] = $after;
        $this->record("admin_" . $type, $actor, $id, $delta, "admin economy adjustment");
        $this->save();
        $target->sendMessage("§6Your wallet is now §a$" . number_format($after) . "§6.");
        return true;
    }
}
