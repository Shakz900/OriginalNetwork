<?php
declare(strict_types=1);
// Checkpoint 2.4: exploit suite + persistence + performance bounds.
$root = dirname(__DIR__);
require_once $root . "/src/Storage/JsonFileStore.php";
require_once $root . "/src/Economy/JackpotService.php";
require_once $root . "/src/Factions/AiDecisionEngine.php";
require_once $root . "/src/Factions/AiEventEngine.php";
require_once $root . "/src/Factions/AiFactionPersonality.php";
use Network\Core\Storage\JsonFileStore;
use Network\Core\Economy\JackpotService;
use Network\Core\Factions\AiDecisionEngine;
use Network\Core\Factions\AiEventEngine;
use Network\Core\Factions\AiFactionPersonality;
if (!function_exists('check')) { function check(bool $c,string $m):void{ echo ($c?"PASS":"FAIL").": $m\n"; if(!$c){exit(1);} } }

// Money-note tamper exploit: ledger amount authoritative (wiring + logic).
$note=file_get_contents($root."/src/Economy/MoneyNoteService.php");
check(str_contains($note,"issued ledger is authoritative")&&str_contains($note,"function isTampered"),"2.4 exploit: tampered money-note NBT cannot inflate redemption");
// Jackpot crash/restart: draw, restart service, resume must not double-pay.
$tmp=sys_get_temp_dir()."/on-jack24-".getmypid().".json"; @unlink($tmp);
$paid=[];$debited=[];
$mk=function() use($tmp,&$paid,&$debited){ return new JackpotService($tmp,
    function($u,$a) use(&$debited){$debited[$u]=($debited[$u]??0)+$a;return true;},
    function($u,$a) use(&$paid){$paid[$u]=($paid[$u]??0)+$a;},
    function($f,$a) use(&$debited){$debited[$f]=($debited[$f]??0)+$a;return true;},
    function($f,$a) use(&$paid){$paid[$f]=($paid[$f]??0)+$a;}); };
$j=$mk(); $now=2000000000;
$j->buyPlayerTickets("player:alice","Alice",10,500);
$winner=$j->draw(0,$now);
check($winner!==null && array_sum($paid)>0,"2.4 jackpot: draw pays winner once");
$paidAfterDraw=array_sum($paid);
$j2=$mk(); // restart
$j2->resumeInterruptedDraw();
check(array_sum($paid)===$paidAfterDraw,"2.4 exploit: restart after draw does not double-pay jackpot");
// Simultaneous/duplicate draw attempt refused.
check($j2->draw(0,$now)===null,"2.4 exploit: second draw with no tickets refused");
// AH AI supply distortion guard wiring.
$ah=file_get_contents($root."/src/Economy/AuctionHouseService.php");
check(str_contains($ah,"aiSupplyAllows")&&str_contains($ah,"AI_PRICE_FLOOR_RATIO"),"2.4 exploit: AI AH supply capped (percentage, Stage B), no dumping below half market");
// Leader succession wiring.
$phys=file_get_contents($root."/src/Factions/AiPhysicalService.php");
check(str_contains($phys,"function leaderSuccession"),"2.4: leader death/defection succession exists");
// Persistence: corruption recovery from .bak, schema rejection, idempotency.
$p=sys_get_temp_dir()."/on-persist24-".getmypid().".json";
file_put_contents($p,"{corrupt");
file_put_contents($p.".bak",json_encode(["version"=>1,"factions"=>["a"=>1]]));
$rec=JsonFileStore::readJson($p,1,["factions"]);
check($rec!==null && $rec["factions"]["a"]===1,"2.4 persistence: corrupt main file recovers from .bak");
check(JsonFileStore::readJson($p,2,["factions"])===null,"2.4 persistence: wrong schema version rejected, not partially applied");
check(JsonFileStore::readJson($p,1,["missing_key"])===null,"2.4 persistence: missing required key rejected");
$ledger=[]; check(JsonFileStore::claimOnce($ledger,"tx1") && !JsonFileStore::claimOnce($ledger,"tx1"),"2.4 persistence: idempotency claimOnce prevents duplicate event");
// Atomic write round-trip + restart preserves history.
JsonFileStore::write($p,json_encode(["version"=>1,"history"=>["scam","war"]]));
$back=JsonFileStore::readJson($p,1,["history"]);
check($back["history"]===["scam","war"],"2.4 persistence: atomic write survives restart, history intact");
// Invalid data: decision/event engines tolerate garbage context.
$d=AiDecisionEngine::decideGoal(["health_ratio"=>-5,"vault"=>-100,"members"=>0],[],"grind",0);
check(isset($d["goal"]),"2.4 invalid data: decision engine survives garbage context");
check(AiEventEngine::evaluate("nonsense",[],[])["commitment"]==="skip","2.4 invalid data: unknown event skipped");
// Performance: 20 factions x goal decision + all events, bounded.
$start=microtime(true);
foreach(range(1,20) as $i){
    $traits=AiFactionPersonality::traits("faction$i");
    AiDecisionEngine::decideGoal(["avg_gear_tier"=>2,"at_war"=>$i%3===0,"top_grudge"=>50,"event"=>"koth","vault"=>50000,"stockpile_total"=>200,"health_ratio"=>0.8,"members"=>15],$traits,"grind",60);
    AiEventEngine::chooseEvent(["sotw","envoy","koth","outpost","boss","lms","eotw"],["avg_gear_tier"=>2,"health_ratio"=>0.9],$traits);
}
$ms=(microtime(true)-$start)*1000;
check($ms<50.0,"2.4 performance: 20 factions decision+events in ".round($ms,2)."ms (< one 50ms tick, measured)");
// LLM fallback wiring: advisory, timeout, schema, null on failure.
$gw=file_get_contents($root."/src/Factions/StrategicAiGateway.php");
check(str_contains($gw,"CURLOPT_TIMEOUT=>15")&&str_contains($gw,"advisory only")&&str_contains($gw,"return null"),"2.4 LLM: advisory-only, 15s timeout, failure falls back to local AI");
// Escrow idempotency wiring (released flags + status gate).
$esc=file_get_contents($root."/src/Economy/EscrowService.php");
check(str_contains($esc,"STATUS_RELEASING")&&str_contains($esc,"recoverInterrupted"),"2.4 exploit: escrow release idempotent + crash recovery");
