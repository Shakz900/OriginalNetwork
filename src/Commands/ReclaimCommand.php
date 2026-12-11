<?php

declare(strict_types=1);

namespace Network\Core\Commands;

use Network\Core\Main;
use Network\Core\Player\RankService;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * /reclaim — claim your rank's reclaim bundle once per season (wiki:
 * "Ranks 1-5 come with a set of items obtainable by executing /reclaim
 * once every season or after unlocking the rank").
 *
 * The wiki's cash notes and XP bottles are paid directly (wallet + XP),
 * because this plugin has no cash-note item. Every physical item in the
 * bundle does something real here:
 * - Transmog Scrolls are the real scrolls (CosmicEnchantItemCodec +
 *   CosmicEnchantService::transmogItem, via /ces transmog).
 * - mcMMO Credit Notes redeem on right-click for vanilla XP (10 XP per
 *   credit — a PLUGIN DEFAULT conversion; mcMMO itself has no system
 *   here, and this codebase already approximates mcMMO XP as vanilla XP).
 * - Faction Crystals redeem on right-click for +250 F Top points for
 *   the player's faction (PLUGIN DEFAULT amount), via
 *   FactionTerritoryService::addPoints. Redemption is handled in
 *   PlayerListener so it works from either hand event.
 * - The Item Nametag is a real vanilla name tag.
 */
final class ReclaimCommand extends Command{

    /** Vanilla XP granted per mcMMO credit when a note is redeemed. PLUGIN DEFAULT. */
    public const MCMMO_XP_PER_CREDIT = 10;
    /** F Top points granted per redeemed Faction Crystal. PLUGIN DEFAULT. */
    public const FACTION_CRYSTAL_POINTS = 250;

    /** Parse the credit amount out of an mcMMO Credit Note's custom name, or null. Pure. */
    public static function parseMcmmoCredit(string $customName) : ?int{
        if(preg_match('/mcMMO Credit Note §8\((\d+)\)/', $customName, $matches) !== 1){
            return null;
        }
        return (int)$matches[1];
    }

    /** Vanilla XP a note is worth. Pure. */
    public static function mcmmoXpForCredit(int $credit) : int{
        return max(0, $credit) * self::MCMMO_XP_PER_CREDIT;
    }

    /** True when $item is a Faction Crystal from /reclaim. */
    public static function isFactionCrystal(Item $item) : bool{
        return $item->getCustomName() === "§dFaction Crystal";
    }

    public function __construct(private Main $plugin){
        parent::__construct("reclaim", "Claim your rank's seasonal reclaim rewards", "/reclaim");
        $this->setPermission("originalnetwork.command");
    }

    /** mcMMO Credit Note: right-click to redeem for vanilla XP (see class docblock). */
    public static function makeMcmmoNote(int $credit) : Item{
        return VanillaItems::PAPER()->setCustomName("§bmcMMO Credit Note §8(" . $credit . ")")
            ->setLore(["§7Right-click to redeem for §b" . number_format(self::mcmmoXpForCredit($credit)) . " XP§7.", "§8mcMMO has no system here, so credit redeems as vanilla XP."]);
    }

    /** Faction Crystal: right-click to grant your faction F Top points. */
    public static function makeFactionCrystal() : Item{
        return VanillaItems::NETHER_STAR()
            ->setCustomName("§dFaction Crystal")
            ->setLore(["§7Right-click to grant your faction §6" . self::FACTION_CRYSTAL_POINTS . " F Top points§7.", "§8Join a faction first — the crystal is not consumed without one."]);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
        if(!$this->testPermission($sender)){
            return true;
        }
        if(!$sender instanceof Player){
            $sender->sendMessage("This command is player-only.");
            return true;
        }
        $uuid = $sender->getUniqueId()->toString();
        $ranks = $this->plugin->getRanks();
        $rank = $ranks->getRank($uuid);
        if(RankService::tier($rank) < 1){
            $sender->sendMessage("§c/reclaim is for Tier 1+ ranks. Complete your rank quest (see §f/rank§c) to unlock Tier 1.");
            return true;
        }
        if(!$ranks->canReclaim($uuid)){
            $sender->sendMessage("§cYou have already claimed your §f" . RankService::displayName($rank) . " §creclaim this season (" . RankService::CURRENT_SEASON . "). Unlock the next rank or wait for the next season.");
            return true;
        }
        $rewards = RankService::reclaimRewards($rank);
        $ranks->markReclaimed($uuid);

        // Tier XP/mcMMO buffs (wiki: Player Ranks, Outpost): the mcMMO
        // credit note is mcMMO XP, so it is multiplied by the rank mcMMO
        // multiplier and the outpost mcMMO multiplier of the player's
        // faction; the XP bottle is an XP gain, multiplied by the outpost
        // XP multiplier.
        $faction = $this->plugin->getDatabase()->getFactionForPlayer($uuid);
        $factionId = $faction === null ? "" : (string)$faction["faction_id"];
        $outposts = $this->plugin->getFactionOutposts();
        $rewards["mcmmo_credit"] = $rewards["mcmmo_credit"] > 0 ? \Network\Core\Gear\CosmicBuffResolver::mcmmoXp(
            $rewards["mcmmo_credit"],
            RankService::mcmmoMultiplier($rank),
            $outposts->mcmmoMultiplierForFaction($factionId)
        ) : 0;
        $rewards["xp"] = (int)ceil($rewards["xp"] * $outposts->xpMultiplierForFaction($factionId));

        if($rewards["cash"] > 0){
            $this->plugin->getEconomy()->adjustWallet($sender, $rewards["cash"], "reclaim " . $rank);
        }
        if($rewards["xp"] > 0){
            $sender->getXpManager()->addXp($rewards["xp"]);
        }
        $items = [];
        if($rewards["mcmmo_credit"] > 0){
            $items[] = self::makeMcmmoNote((int)$rewards["mcmmo_credit"]);
        }
        for($i = 0; $i < $rewards["transmog_scrolls"]; ++$i){
            $items[] = \Network\Core\Enchantments\CosmicEnchantItemCodec::makeTransmogScroll();
        }
        for($i = 0; $i < $rewards["faction_crystals"]; ++$i){
            $items[] = self::makeFactionCrystal();
        }
        for($i = 0; $i < $rewards["nametags"]; ++$i){
            $items[] = VanillaItems::NAME_TAG()->setCustomName("§eItem Nametag");
        }
        $dropped = 0;
        foreach($items as $item){
            foreach($sender->getInventory()->addItem($item) as $leftover){
                $sender->getWorld()->dropItem($sender->getPosition(), $leftover);
                ++$dropped;
            }
        }
        $parts = ["§a$" . number_format($rewards["cash"]), "§b" . number_format($rewards["xp"]) . " XP"];
        if($rewards["mcmmo_credit"] > 0){
            $parts[] = "§b" . $rewards["mcmmo_credit"] . " mcMMO Credit";
        }
        if($rewards["transmog_scrolls"] > 0){
            $parts[] = "§d" . $rewards["transmog_scrolls"] . "x Transmog Scroll";
        }
        if($rewards["faction_crystals"] > 0){
            $parts[] = "§d" . $rewards["faction_crystals"] . "x Faction Crystal";
        }
        if($rewards["nametags"] > 0){
            $parts[] = "§e" . $rewards["nametags"] . "x Item Nametag";
        }
        $sender->sendMessage("§6§lRECLAIM §r§f" . RankService::displayName($rank) . " bundle claimed: " . implode("§7, ", $parts) . "§f.");
        if($dropped > 0){
            $sender->sendMessage("§eYour inventory was full, so " . $dropped . " item stack(s) dropped at your feet.");
        }
        return true;
    }
}
