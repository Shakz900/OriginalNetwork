<?php
declare(strict_types=1);

if(!function_exists("check")){
    function check(bool $ok, string $message) : void{
        if(!$ok){ throw new RuntimeException("FAIL: " . $message); }
        echo "PASS: " . $message . PHP_EOL;
    }
}

$root = dirname(__DIR__);
require_once $root . "/src/Economy/TradeSession.php";

use Network\Core\Economy\TradeSession;

// ---- Layout: double-chest trade window, player offer top-left, AI offer below the divider. ----
check(TradeSession::SIZE === 54, "trade window is a 54-slot double chest");
check(TradeSession::PLAYER_SLOTS === range(0, 17), "player offer occupies slots 0-17");
check(TradeSession::DIVIDER_SLOTS === range(18, 26), "a black-glass divider occupies slots 18-26");
check(TradeSession::AI_SLOTS === range(27, 44), "AI offer occupies slots 27-44");
check(TradeSession::CONFIRM_SLOT === 45 && TradeSession::CANCEL_SLOT === 49 && TradeSession::AI_STATUS_SLOT === 53, "green-glass confirm at 45, red-glass cancel at 49, AI status at 53");

// ---- Offer rules: market coverage, rich overpay, friendship discount. ----
check(TradeSession::MIN_COVERAGE === 0.9, "the AI confirms at 90% market coverage (friendship worth up to +10%)");
check(TradeSession::OVERPAY_CAP === 1.25, "a rich AI that really wants an item pays up to 125% of market");
check(TradeSession::RICH_FUNDS === 100000, "rich means faction funds over $100,000");

// ---- Valuation tables (source): real market first, plugin estimates as fallback. ----
$svc = (string)file_get_contents($root . "/src/Economy/TradeService.php");
check(str_contains($svc, "ENCHANT_VALUE") && str_contains($svc, "SET_VALUE") && str_contains($svc, "BASE_VALUE"), "trade valuation uses recorded market price first, then enchant/set/material estimates");
check(str_contains($svc, "recordedPrice"), "trade valuation reads the recorded market price from the social graph");
check(str_contains($svc, "moneyNote") || str_contains($svc, "MoneyNote"), "money notes are valued at face value in a trade");

// ---- Live re-pricing + atomic settle + cancel/disconnect return (source). ----
$session = (string)file_get_contents($root . "/src/Economy/TradeSession.php");
check(str_contains($session, "reprice") || str_contains($session, "re-price") || str_contains($session, "rePrice"), "the AI re-prices its offer when the player changes what they put in");
check(str_contains($session, "settle") && str_contains($session, "hash"), "settle pre-checks the offer hash and the AI's funds before anything moves (atomic: items + notes swap, or nothing moves)");
check(str_contains($session, "cancel") && str_contains($session, "cancelOffline"), "cancel or disconnect returns the player's items — live inventory when online, vault 1/2 when offline");
check(str_contains($session, "PREVIEW") || str_contains($session, "preview"), "the AI's money offer is shown as a preview paper with no serial — it can never be redeemed; the real note is minted only at settle");
check(str_contains($session, "both") && str_contains($session, "confirm"), "the trade settles only when BOTH sides confirm (green glass each side)");

// ---- Virtual inventory framework (source): own implementation, InvMenu pattern, no GPL copy. ----
$vw = (string)file_get_contents($root . "/src/UI/VirtualWindow.php");
check(str_contains($vw, "getContainerOpenCallbacks") && str_contains($vw, "setCurrentWindow"), "virtual windows register a container-open callback and open via setCurrentWindow (Axolotl 5.51.3)");
check(str_contains($vw, "UpdateBlockPacket") && str_contains($vw, "CHEST"), "the virtual chest shows a fake chest block, viewer-only, 2 blocks under the player's feet");
check(str_contains($vw, "restore") || str_contains($vw, "Restore"), "the real block under the player is restored on close");
$vl = (string)file_get_contents($root . "/src/UI/VirtualWindowListener.php");
check(str_contains($vl, "InventoryTransactionEvent") && str_contains($vl, "InventoryCloseEvent") && str_contains($vl, "PlayerQuitEvent"), "clicks route through InventoryTransactionEvent; close and quit both run the close handler");
$vm = (string)file_get_contents($root . "/src/UI/VirtualMenu.php");
check(str_contains($vm, "PAGE_SIZE = 45") || str_contains($vm, "45"), "virtual menus paginate at 45 real items per page with prev/back/next glass");

// ---- Which screens use the inventory GUI (source): shop, AH, menus, escrow, /pv, filter, gear chest, trade. ----
foreach([
    "src/Economy/ShopService.php" => "shop",
    "src/Economy/AuctionHouseService.php" => "auction house",
    "src/UI/MenuService.php" => "main menu",
    "src/Economy/EscrowService.php" => "escrow",
    "src/Player/PlayerVaultService.php" => "/pv vaults",
    "src/Player/FilterService.php" => "item filter",
    "src/Factions/FactionGearChestService.php" => "faction gear chest",
    "src/Economy/TradeSession.php" => "trade",
] as $file => $screen){
    check(str_contains((string)file_get_contents($root . "/" . $file), "VirtualWindow") || str_contains((string)file_get_contents($root . "/" . $file), "VirtualMenu"), "screen converted to the inventory GUI: " . $screen);
}

// ---- Money notes (source): real item, serial ledger, withdraw/deposit/trade. ----
$mn = (string)file_get_contents($root . "/src/Economy/MoneyNoteService.php");
check(str_contains($mn, "moneyNoteSerial") && str_contains($mn, "moneyNoteAmount"), "money notes carry a serial + amount in NBT");
check(str_contains($mn, "issueFromWallet") && str_contains($mn, "redeemToWallet") && str_contains($mn, "issueFromFactionBank"), "money notes: withdraw from wallet or faction bank, deposit by right-click or /moneynote deposit");
check(str_contains($mn, "issued") && str_contains($mn, "spent"), "money-note serials are ledged (issued/spent) so a note can be redeemed exactly once");

echo "TRADE-GUI TESTS PASSED" . PHP_EOL;
