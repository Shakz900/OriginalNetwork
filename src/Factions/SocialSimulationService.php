<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use RuntimeException;

/**
 * Lightweight, event-driven social simulation. All world/chat mutations stay on the main thread.
 * Dialogue is deterministic and bounded; no blocking network/LLM call is made from a tick.
 */
final class SocialSimulationService{
    private string $path;
    /** @var array<array-key, mixed> */
    private array $data = [];
    private int $lastGlobalThread = 0;
    /** @var array<array-key, mixed> */
    private array $lastReplyByPlayer = [];
    /** @var array<array-key, mixed> */
    private array $personalities = [
        ["name"=>"VaultKing","style"=>"merchant","lines"=>["blaze spawner still available?","price is firm unless you buy two","need a trusted mm for this one"]],
        ["name"=>"ToxicVex","style"=>"trash-talk","lines"=>["you lot went quiet after that fight","say it with your chest in warzone","that base is not holding till reset"]],
        ["name"=>"OldGuard","style"=>"veteran","lines"=>["check the rep before you trade","never rush a deal without checking the item","hold your claims and patch the walls"]],
        ["name"=>"NullSignal","style"=>"scout","lines"=>["movement near the west lane","saw a squad leaving spawn","warzone is getting busy"]],
        ["name"=>"KairoOnTop","style"=>"competitive","lines"=>["who is contesting koth?","lff for a serious faction","need two for a warzone push"]],
        ["name"=>"xGhostly","style"=>"ganker","lines"=>["clean fight","you were one hit","run it back in warzone"]]
    ];

    public function __construct(private Main $plugin){
        $this->path = $plugin->getDataFolder() . "social_simulation.json";
        $this->load();
    }

    private function load() : void{
        $default = ["version"=>1,"reputation"=>[],"events"=>[],"threads"=>[]];
        if(is_file($this->path)){
            $raw = json_decode((string)file_get_contents($this->path), true);
            if(is_array($raw) && ($raw["version"] ?? null) === 1){
                $this->data = array_replace($default, $raw);
                return;
            }
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->plugin->getLogger()->warning("Social simulation data invalid; retained backup and initialised clean state.");
        }
        $this->data = $default;
        $this->save();
    }

    private function save() : void{
        $json=json_encode($this->data,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        if(!\Network\Core\Storage\JsonFileStore::write($this->path,$json)){throw new RuntimeException("Unable to persist SocialSimulationService.php state.");}
    }

    public function getReputation(string $key) : int{
        return max(0, min(100, (int)($this->data["reputation"][$key] ?? 50)));
    }

    public function adjustReputation(string $key, int $delta, string $reason) : int{
        $this->data["reputation"][$key] = max(0, min(100, $this->getReputation($key) + $delta));
        $this->rememberEvent("rep", $key . " reputation " . ($delta >= 0 ? "+" : "") . $delta . ": " . $reason);
        $this->save();
        return $this->getReputation($key);
    }

    public function rememberEvent(string $type, string $detail) : void{
        $this->data["events"][] = ["type"=>substr($type,0,24),"detail"=>substr($detail,0,160),"time"=>time()];
        $this->data["events"] = array_slice($this->data["events"], -10);
        $this->save();
    }

    public function getRecentEvents() : array{return array_reverse($this->data["events"]);}

    public function onPlayerChat(Player $player, string $message) : void{
        $message = trim(preg_replace('/\s+/', ' ', strip_tags($message)) ?? "");
        if($message === "" || strlen($message) > 180){return;}
        $uuid = $player->getUniqueId()->toString();
        $now = time();
        if(($this->lastReplyByPlayer[$uuid] ?? 0) > $now - 12){return;}
        $this->lastReplyByPlayer[$uuid] = $now;
        $lower = strtolower($message);
        $profile = $this->chooseResponder($lower);
        if($profile === null){return;}
        $reply = $this->composeReply($profile, $lower, $player);
        $delay = random_int(40, 120);
        $this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($profile, $reply, $player) : void{
            if(!$player->isConnected()){return;}
            $this->plugin->getServer()->broadcastMessage("§8[§d" . $profile["name"] . "§8] §f" . $reply);
            $this->data["threads"][] = ["bot"=>$profile["name"],"player"=>$player->getName(),"message"=>$reply,"time"=>time()];
            $this->data["threads"] = array_slice($this->data["threads"], -40);
            $this->save();
            $this->scheduleFollowup($profile, $reply);
        }), $delay);
    }

    private function chooseResponder(string $message) : ?array{
        $now = time();
        if($this->lastGlobalThread > $now - random_int(8, 15)){return null;}
        $trigger = preg_match('/\b(gg|gf|lff|koth|warzone|trade|sell|buy|spawner|ench|book|middleman|mm|scam|base|raid|who|anyone|team)\b/i', $message) === 1;
        if(!$trigger && random_int(1, 5) !== 1){return null;}
        $this->lastGlobalThread = $now;
        if(str_contains($message, "mm") || str_contains($message, "middleman") || str_contains($message, "trade") || str_contains($message, "sell") || str_contains($message, "buy")){
            return $this->personalities[0];
        }
        if(str_contains($message, "scam") || str_contains($message, "rep")){return $this->personalities[2];}
        if(str_contains($message, "koth") || str_contains($message, "lff") || str_contains($message, "team")){return $this->personalities[4];}
        if(str_contains($message, "raid") || str_contains($message, "base")){return $this->personalities[3];}
        return $this->personalities[array_rand($this->personalities)];
    }

    private function composeReply(array $profile, string $message, Player $player) : string{
        $rep = $this->getReputation($player->getUniqueId()->toString());
        if(str_contains($message, "mm") || str_contains($message, "middleman")){
            // Scamming-audit fix (2026-12-11): there is no NPC middleman
            // service — /escrow is the middleman. Never promise one.
            return $rep >= 75 ? "use /escrow for this one — it holds both sides' items and money until both confirm. check the items and terms first." : "don't hand anything over first — use /escrow, it holds both sides until both confirm.";
        }
        if(str_contains($message, "scam")){return "check /rep before trusting anyone. screenshots and a clean trade history matter.";}
        if(str_contains($message, "trade") || str_contains($message, "sell") || str_contains($message, "buy")){
            return $rep >= 70 ? "you've got decent rep, send the offer and we can sort a fair price." : "price first, then use ah or a trusted mm. not handing over first.";
        }
        if(str_contains($message, "koth")){return "I'll be near mid. bring pots and don't split the squad.";}
        if(str_contains($message, "lff") || str_contains($message, "team")){return "what gear and how active are you? need people who show up for fights.";}
        if(str_contains($message, "gg") || str_contains($message, "gf")){return "gg, that was close. run it back later.";}
        if(str_contains($message, "raid") || str_contains($message, "base")){return "keep a scout out and patch the weak side before they come back.";}
        return $profile["lines"][array_rand($profile["lines"])];
    }

    private function scheduleFollowup(array $profile, string $firstReply) : void{
        // A bounded two-bot exchange makes the fast-path feel conversational without
        // performing network calls or expensive work inside the server tick.
        if(random_int(1, 100) > 38 || time() - $this->lastGlobalThread < 8){return;}
        $partners = [
            "VaultKing"=>["KairoOnTop","what's your counter offer?","220k and we do it clean with a mm."],
            "ToxicVex"=>["xGhostly","anyway, meet us at mid.","say less, bring pots."],
            "OldGuard"=>["VaultKing","keep the deal in chat so both sides can verify.","facts, no item leaves until terms are clear."],
            "NullSignal"=>["KairoOnTop","two players just rotated east.","copy, pulling a squad to the lane."],
            "KairoOnTop"=>["NullSignal","need one more player.","I'll ask around spawn."],
            "xGhostly"=>["ToxicVex","respect if you stay for the rematch.","always, run it back."]
        ];
        [$partner, $line, $answer] = $partners[$profile["name"]];
        $this->queueNpcLine($profile["name"], $line, random_int(45, 90));
        $this->queueNpcLine($partner, $answer, random_int(105, 165));
    }

    private function queueNpcLine(string $name, string $line, int $delayTicks) : void{
        $this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($name, $line) : void{
            // Respect the global conversation throttle so AI chatter cannot flood chat.
            $now = time();
            if($now - $this->lastGlobalThread < 2){return;}
            $this->lastGlobalThread = $now;
            $this->plugin->getServer()->broadcastMessage("§8[§d" . $name . "§8] §f" . $line);
            $this->data["threads"][] = ["bot"=>$name,"player"=>"","message"=>$line,"time"=>$now];
            $this->data["threads"] = array_slice($this->data["threads"], -40);
            $this->save();
        }), $delayTicks);
    }
}
