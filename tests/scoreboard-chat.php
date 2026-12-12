<?php
declare(strict_types=1);

if(!function_exists("check")){
    function check(bool $ok, string $message) : void{
        if(!$ok){ throw new RuntimeException("FAIL: " . $message); }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$root = dirname(__DIR__);
require_once $root . "/tests/stubs/PocketMineTaskStub.php";
require_once $root . "/tests/stubs/PocketMinePlayerStub.php";
require_once $root . "/src/Storage/JsonFileStore.php";
require_once $root . "/src/Player/PlayerKdrService.php";
require_once $root . "/src/Player/RankService.php";
require_once $root . "/src/Factions/ChatFormat.php";
require_once $root . "/src/UI/ScoreboardService.php";
require_once $root . "/src/NPC/SpawnNpcService.php";

// ---- KDR formatting (screenshot: "10.36 [114:11]"). ----
check(\Network\Core\Player\PlayerKdrService::formatKdr(114, 11) === "10.36 [114:11]", "KDR formats as '10.36 [114:11]'");
check(\Network\Core\Player\PlayerKdrService::formatKdr(0, 0) === "0.00 [0:0]", "new player KDR is '0.00 [0:0]'");
check(\Network\Core\Player\PlayerKdrService::formatKdr(5, 0) === "5.00 [5:0]", "KDR with no deaths divides by 1 (no divide-by-zero)");
$kdr = new \Network\Core\Player\PlayerKdrService(sys_get_temp_dir() . "/on-test-kdr-" . getmypid() . ".json");
$kdr->recordKill("uuid-a");
$kdr->recordKill("uuid-a");
$kdr->recordDeath("uuid-a");
check($kdr->kdrFor("uuid-a") === ["kills" => 2, "deaths" => 1], "KDR service records kills and deaths per player");
check($kdr->kdrFor("uuid-never-seen") === ["kills" => 0, "deaths" => 0], "KDR service returns 0/0 for an unseen player");

// ---- Scoreboard screenshot layout (docs/reference/scoreboard-chat-2018-11-16.jpg). ----
$lines = \Network\Core\UI\ScoreboardService::screenshotLines("Syke", "11/16", 1596850, 66272, 114, 11, "Hoxton", 1, 3);
check(array_keys($lines) === [12, 11, 10, 9, 8, 7], "scoreboard screenshot lines use scores 12..7 in order");
check($lines[12] === "§bSyke §f11/16", "scoreboard line 12: name aqua + date white ('Syke 11/16')");
check($lines[11] === "§aAccount §fSyke", "scoreboard line 11: 'Account' green + account name");
check($lines[10] === "§6Balance §f$1,596,850", "scoreboard line 10: 'Balance' gold + $1,596,850");
check($lines[9] === "§bXP §f66,272", "scoreboard line 9: 'XP' aqua + total XP 66,272");
check($lines[8] === "§cKDR §f10.36 [114:11]", "scoreboard line 8: 'KDR' red + 10.36 [114:11]");
check($lines[7] === "§eFaction §fHoxton §71 / 3", "scoreboard line 7: 'Faction' yellow + Hoxton + 1 / 3 (online / total)");
$noFaction = \Network\Core\UI\ScoreboardService::screenshotLines("Syke", "11/16", 0, 0, 0, 0, null, 0, 0);
check($noFaction[7] === "§eFaction §8None", "scoreboard Faction line shows None (grey) with no faction");

// ---- Chat format (screenshot: **Essential<fish> Fimble2 Wasted: ...). ----
check(\Network\Core\Factions\ChatFormat::rankSymbol("tier2") === "**", "rank symbol: Tier 2 is '**'");
check(\Network\Core\Factions\ChatFormat::rankSymbol("tier3") === "***", "rank symbol: Tier 3 is '***'");
check(\Network\Core\Factions\ChatFormat::rankSymbol("trainee") === "-", "rank symbol: Trainee is '-'");
$chat = \Network\Core\Factions\ChatFormat::format("tier2", "Hoxton", "Void2Steps", "gank them");
check(str_contains($chat, "<Hoxton>"), "chat format carries the faction tag in <>");
check(str_contains($chat, "Void2Steps"), "chat format carries the player name (Void2Steps)");
check(str_contains($chat, ": gank them"), "chat format ends with ': <message>'");
check(str_starts_with($chat, "§f**"), "chat format starts with the rank prefix (asterisks + rank name)");
$formatter = new \Network\Core\Factions\CosmicChatFormatter("tier2", "Hoxton");
check($formatter instanceof \pocketmine\player\chat\ChatFormatter, "CosmicChatFormatter implements PMMP's ChatFormatter (PlayerChatEvent::setFormatter)");
check($formatter->format("Void2Steps", "gank them") === $chat, "CosmicChatFormatter produces the same line as ChatFormat::format");
$listener = (string)file_get_contents($root . "/src/Factions/SocialSimulationListener.php");
check(str_contains($listener, "setFormatter(new CosmicChatFormatter"), "SocialSimulationListener sets the screenshot chat format before the AI-chat early return");

// ---- NPC look (screenshot: big white name, '20 HP' in red below). ----
check(\Network\Core\NPC\SpawnNpcService::agentNametag(20) === "§f§lCosmic Agent\n§c20 HP", "Cosmic Agent nametag: big white name + '20 HP' in red below");
check(\Network\Core\NPC\SpawnNpcService::agentNametag(7) === "§f§lCosmic Agent\n§c7 HP", "Cosmic Agent HP line tracks the NPC's real current health");
$npc = (string)file_get_contents($root . "/src/NPC/SpawnNpcService.php");
check(str_contains($npc, "ROLE_AGENT") && str_contains($npc, "[0.0, 0.0, 7.0]"), "Cosmic Agent NPC spawns in the spawn ring");
check(str_contains($npc, "refreshNametags"), "Cosmic Agent HP line refreshes on interact");
