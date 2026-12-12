<?php
declare(strict_types=1);

namespace Network\Core\Gear;

use pocketmine\color\Color;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\world\particle\DustParticle;
use pocketmine\entity\Human;
use pocketmine\player\Player;
use pocketmine\item\Item;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;

final class CosmicArmorSetService{
    /**
     * Wiki Custom Armor heroic bonuses. Convention: "incoming" is damage
     * REDUCTION, so a positive value means less damage taken and a negative
     * value means MORE damage taken — Phantom takes +25% more damage, so it
     * is stored as incoming -0.25. "pve" is the extra PvE/boss outgoing
     * bonus; the combat listener applies it only against non-player victims
     * (see getCombatMultipliers()). "pvp_only_outgoing" marks a set whose
     * "outgoing" is PvP-only — only KOTH has it (wiki: "+20% PvP Damage"
     * and "+20% PvE Damage" are two separate lines, so the +20% outgoing
     * never applies against mobs/bosses and the +20% PvE never applies
     * against players). "proc_bonus" is added to enchant proc chances.
     * "knockback_reduction" is only set on Ancient; see
     * getKnockbackReduction() — applied by CosmicCombatListener via
     * EntityDamageByEntityEvent::setKnockback().
     */
    private const SETS = [
        "phantom" => ["name"=>"Phantom","code"=>"P","color"=>"§5","skill"=>"Phantom Scythe","outgoing"=>0.55,"incoming"=>-0.25,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"pve"=>0.0,"knockback_reduction"=>0.0,"description"=>"+55% outgoing damage, +25% damage taken; Phantom Scythe active: spectral cleave and slow"],
        "yeti" => ["name"=>"Yeti","code"=>"Y","color"=>"§b","skill"=>"Sugar Burst","outgoing"=>0.10,"incoming"=>0.10,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"pve"=>0.0,"knockback_reduction"=>0.0,"description"=>"+10% damage, -10% damage taken; Sugar Burst: self-heal, speed and knockback"],
        "engineer" => ["name"=>"Engineer","code"=>"E","color"=>"§6","skill"=>"B-2 Bomber","outgoing"=>0.0,"incoming"=>0.35,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"pve"=>0.0,"knockback_reduction"=>0.0,"description"=>"-35% incoming damage; B-2 Bomber: controlled fire blast (no block damage)"],
        "dimensional_traveler" => ["name"=>"Dimensional Traveler","code"=>"D","color"=>"§d","skill"=>"Dimensional Shift","outgoing"=>0.30,"incoming"=>0.0,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"pve"=>0.0,"knockback_reduction"=>0.0,"description"=>"+30% outgoing damage; Dimensional Shift: invisibility and burst speed"],
        "dragon_slayer" => ["name"=>"Dragon Slayer","code"=>"DS","color"=>"§c","skill"=>"Dragon's Wrath","outgoing"=>0.15,"incoming"=>0.15,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"pve"=>0.0,"knockback_reduction"=>0.0,"description"=>"+15% damage, -15% damage taken; Dragon's Wrath: fire burst and fire resistance"],
        "ranger" => ["name"=>"Ranger","code"=>"R","color"=>"§a","skill"=>"Deadeye","outgoing"=>0.0,"incoming"=>0.0,"bow_outgoing"=>0.50,"bow_incoming"=>0.25,"proc_bonus"=>0.0,"pve"=>0.0,"knockback_reduction"=>0.0,"description"=>"+50% bow damage, -25% incoming bow damage (Ranger Bow); Deadeye: mark and damage nearby enemies"],
        "mother_of_yijki" => ["name"=>"Mother of Yijki","code"=>"M","color"=>"§e","skill"=>"Revenge of Yijki","outgoing"=>0.0,"incoming"=>0.35,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.05,"pve"=>0.0,"knockback_reduction"=>0.0,"description"=>"-35% incoming damage; Revenge of Yijki: retaliatory nature shockwave, knockback and regeneration"],
        "supreme" => ["name"=>"Supreme","code"=>"S","color"=>"§6","skill"=>"Supreme Overdrive","outgoing"=>0.15,"incoming"=>0.0,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.10,"pve"=>0.0,"knockback_reduction"=>0.0,"description"=>"+15% outgoing damage, +10% enchant proc rate; Supreme Overdrive: strength, speed and regeneration"],
        "koth" => ["name"=>"KOTH","code"=>"K","color"=>"§e","skill"=>"King's Decree","outgoing"=>0.20,"incoming"=>0.0,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"pve"=>0.20,"knockback_reduction"=>0.0,"pvp_only_outgoing"=>true,"description"=>"+20% PvP damage, +20% PvE/boss damage; King's Decree: fortify and suppress nearby foes"],
        // Ancient: the wiki's "+10% outgoing damage from soul enchants" has
        // no per-enchant hook in this codebase, so it is approximated as
        // proc_bonus 0.10 (flagged plugin approximation, not a wiki number).
        // Auto Bless is lore-only here (no Auto Bless implementation exists).
        "ancient" => ["name"=>"Ancient","code"=>"A","color"=>"§6","skill"=>"Leviathan's Curse","outgoing"=>0.35,"incoming"=>0.15,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.10,"pve"=>0.0,"knockback_reduction"=>0.50,"description"=>"+35% outgoing damage, +10% outgoing damage from soul enchants, -15% incoming damage, -50% knockback, Auto Bless; Leviathan's Curse ability (wiki: Custom Armor)"],
        "mutant" => ["name"=>"Mutant","code"=>"MU","color"=>"§a","skill"=>"Scorched Ripple","outgoing"=>0.10,"incoming"=>0.08,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"pve"=>0.0,"knockback_reduction"=>0.0,"description"=>"+10% outgoing damage, -8% incoming damage; Scorched Ripple ability (wiki offers Scorched Ripple OR Lingering TNT — Scorched Ripple chosen)"]
    ];

    /**
     * Wiki per-set Armor Set Crystal bonuses (Custom Armor). Same
     * convention as SETS: "incoming"/"bow_incoming" are damage reduction
     * (positive = less damage taken). Engineer also grants +20% B-2 Bomber,
     * stored as proc_bonus 0.20. Ancient and Mutant have no wiki crystal
     * values in the task, so they are deliberately absent here.
     * @var array<string, array<string, float>>
     */
    public const CRYSTAL_BONUS = [
        // Wiki (Crystals), exact numbers. Ability bonuses are stored as
        // proc_bonus (a generic proc/effectiveness boost, the same
        // convention as Engineer): Dimensional Traveler +20% Dimensional
        // Shift, Yeti +2% Sugar Burst, Mother of Yijki +20% Revenge of
        // Yijki. Immunities are chance rolls (0.10 = 10%): Dragon Slayer
        // +10% Silence Immunity +10% Freeze Immunity, Ranger +10%
        // Teleblock Immunity. Phantom +12.5% matches the 2025-02-07 buff.
        "phantom" => ["outgoing" => 0.125],
        "engineer" => ["incoming" => 0.09, "proc_bonus" => 0.20],
        "dimensional_traveler" => ["outgoing" => 0.075, "proc_bonus" => 0.20],
        "dragon_slayer" => ["outgoing" => 0.03, "incoming" => 0.05, "silence_immunity" => 0.10, "freeze_immunity" => 0.10],
        "koth" => ["outgoing" => 0.05, "pve" => 0.125],
        "ranger" => ["bow_outgoing" => 0.06, "bow_incoming" => 0.05, "teleblock_immunity" => 0.10],
        "supreme" => ["outgoing" => 0.03],
        "yeti" => ["outgoing" => 0.025, "incoming" => 0.025, "proc_bonus" => 0.02],
        "mother_of_yijki" => ["incoming" => 0.05, "proc_bonus" => 0.20],
        // Ancient crystal (screenshot ref-04 shows it applied): scaled
        // from the Ancient set values; wiki crystal table has no Ancient
        // row, so this is a recorded plugin approximation.
        "ancient" => ["outgoing" => 0.05, "incoming" => 0.025, "proc_bonus" => 0.10],
        "mutant" => ["outgoing" => 0.04, "incoming" => 0.02],
    ];

    /**
     * Display info for all 11 CosmicPE special sets, for the Gear menu.
     * All 11 are now implemented (Ancient and Mutant were added with the
     * wiki numbers in this pass); "implemented" marks which sets actually
     * grant combat effects.
     *
     * @return array<string, array{name:string, color:string, skill:string, description:string, implemented:bool}>
     */
    public static function wikiDisplaySets(): array{
        $sets = [];
        foreach(self::SETS as $id => $definition){
            $sets[$id] = [
                "name" => $definition["name"],
                "color" => $definition["color"],
                "skill" => $definition["skill"],
                "description" => $definition["description"],
                "implemented" => true,
            ];
        }
        return $sets;
    }
    private static array $skillCooldowns = [];

    public static function all(): array{ return self::SETS; }

    /** @return array<string, string> set id => display name (chat buy-request matching). */
    public static function allSetNames(): array{
        $out = [];
        foreach(self::SETS as $id => $def){ $out[$id] = (string)($def["name"] ?? $id); }
        return $out;
    }
    public static function normalize(string $name): ?string{
        $key = strtolower(trim(str_replace([" ","-"], "_", $name)));
        return isset(self::SETS[$key]) ? $key : null;
    }
    public static function createPieces(string $set): array{
        $id = self::normalize($set);
        if($id === null){ return []; }
        $definition = self::SETS[$id];
        $items = [VanillaItems::DIAMOND_HELMET(),VanillaItems::DIAMOND_CHESTPLATE(),VanillaItems::DIAMOND_LEGGINGS(),VanillaItems::DIAMOND_BOOTS()];
        $slots = ["HELMET","CHESTPLATE","LEGGINGS","BOOTS"];
        foreach($items as $index => $item){
            // CosmicPE display name: gold + aqua [enchant count], rendered
            // by writeItem from the plain base name ("Phantom Helmet").
            // The set colour stays in the "Set:" lore line below.
            $item->setLore(["§7Cosmic Custom Armor Set","§fSet: ".$definition["color"].$definition["name"],"§7Full-set bonus: ".$definition["description"],"§eActive skill: §f".$definition["skill"]." §7— /gset skill (45s cooldown)","§8Equip all four matching pieces."]);
            $item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PROTECTION(),4));
            $item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::UNBREAKING(),3));
            // Set membership is stored in NBT (CosmicEnchantItemCodec), never
            // as a visible §0[...] lore line.
            \Network\Core\Enchantments\CosmicEnchantItemCodec::markSet($item, $id);
            \Network\Core\Enchantments\CosmicEnchantItemCodec::writeItem($item, [], [], $definition["name"] . " " . ucfirst(strtolower($slots[$index])));
        }
        return $items;
    }

    /**
     * The pacing start (2026-12-11): a base, UN-ENCHANTED leather
     * version of a special set. Four leather pieces, dyed the set's
     * colour, carrying the set id in NBT and unbreakable — so they grant
     * the full set bonus and never wear out — but with NO enchantments
     * and NO vanilla defence bridge (leather 7 total vs diamond 20).
     * The slow-start gap is the pacing: the climb (real books, real
     * success rates, real XP, piece by piece) closes it. Used to seed
     * AI vaults (PlayerVaultService::seedAiVault) and the base
     * randomisation chest. The leather dye colours are a fixed
     * per-set mapping (plugin decision — the wiki publishes no leather
     * colour per set).
     */
    public static function createLeatherBasePieces(string $set): array{
        $id = self::normalize($set);
        if($id === null){ return []; }
        $definition = self::SETS[$id];
        $rgb = [
            "phantom" => 0x38245E, "yeti" => 0xB9E7F5, "engineer" => 0xC47A1A,
            "dimensional_traveler" => 0x7A1AC4, "dragon_slayer" => 0xC41A1A,
            "ranger" => 0x1AC44A, "mother_of_yijki" => 0xC4C41A, "supreme" => 0xC49A1A,
            "koth" => 0xC4A41A, "ancient" => 0x8A6A2A, "mutant" => 0x4AC41A,
        ][$id] ?? 0x808080;
        $slots = ["Helmet", "Chestplate", "Leggings", "Boots"];
        $items = [VanillaItems::LEATHER_CAP(), VanillaItems::LEATHER_TUNIC(), VanillaItems::LEATHER_PANTS(), VanillaItems::LEATHER_BOOTS()];
        foreach($items as $index => $item){
            $item->setCustomColor(Color::fromRGB($rgb));
            $item->setCustomName($definition["color"] . $definition["name"] . " " . $slots[$index]);
            $item->setLore(["§7Cosmic Custom Armor Set", "§fSet: " . $definition["color"] . $definition["name"], "§7Full-set bonus: " . $definition["description"], "§8Base leather — un-enchanted. Enchant it piece by piece."]);
            if($item instanceof \pocketmine\item\Durable){ $item->setUnbreakable(); }
            \Network\Core\Enchantments\CosmicEnchantItemCodec::markSet($item, $id);
            \Network\Core\Enchantments\CosmicEnchantItemCodec::writeItem($item, [], [], $definition["name"] . " " . $slots[$index]);
        }
        return $items;
    }
    public static function give(Player $player, string $set): bool{
        $id=self::normalize($set); if($id===null){return false;}
        foreach(self::createPieces($id) as $piece){foreach($player->getInventory()->addItem($piece) as $leftover){$player->getWorld()->dropItem($player->getPosition(),$leftover);}}
        $player->sendMessage("§dCOSMIC SET UNLOCKED: §f".self::SETS[$id]["name"]." §7— equip all four pieces; use /gset skill for its active ability.");
        return true;
    }
    /**
     * Full set worn, or null. An Omni-flagged piece is a wildcard matching
     * ANY set, so e.g. 3 Phantom pieces + 1 Omni piece counts as a full
     * Phantom set. A piece carrying both a set id and an Omni flag counts
     * as its named set only (it is never double-counted). Four Omni pieces
     * with no named piece match no set.
     */
    public static function getEquippedSet(Human $player): ?string{
        $counts=[];
        $omni=0;
        foreach($player->getArmorInventory()->getContents() as $item){
            // Set id comes from NBT (legacy §0[ONSET:...] lore still reads).
            $id=\Network\Core\Enchantments\CosmicEnchantItemCodec::readSetId($item);
            if($id!==null && isset(self::SETS[$id])){$counts[$id]=($counts[$id]??0)+1;}
            elseif(\Network\Core\Enchantments\CosmicEnchantItemCodec::isOmni($item)){$omni++;}
        }
        foreach($counts as $id=>$count){if($count+$omni>=4){return $id;}}
        return null;
    }

    /**
     * Summed Armor Set Crystal bonuses from every equipped piece (each
     * piece holds at most one crystal, and each crystal grants at most 4
     * bonus values, so a full set carries at most 16 crystal bonuses).
     * Keys: outgoing, incoming, bow_outgoing, bow_incoming, proc_bonus,
     * pve — all 0.0 when no crystalled piece is worn. "incoming" /
     * "bow_incoming" use the same reduction convention as SETS.
     * @return array<string, float>
     */
    public static function getCrystalBonuses(Human $player): array{
        $totals=["outgoing"=>0.0,"incoming"=>0.0,"bow_outgoing"=>0.0,"bow_incoming"=>0.0,"proc_bonus"=>0.0,"pve"=>0.0,"silence_immunity"=>0.0,"freeze_immunity"=>0.0,"teleblock_immunity"=>0.0];
        foreach($player->getArmorInventory()->getContents() as $item){
            foreach(\Network\Core\Enchantments\CosmicEnchantItemCodec::readCrystalBonuses($item) as $key=>$value){
                if(isset($totals[$key])){$totals[$key]+=(float)$value;}
            }
        }
        return $totals;
    }

    /**
     * Chance (0.0-1.0) that a player's Armor Set Crystals resist a named
     * immunity roll (silence_immunity / freeze_immunity /
     * teleblock_immunity, wiki: Crystals). Immunities sum across worn
     * crystalled pieces, capped at 100% — a plugin interpretation; the
     * wiki does not say whether they stack.
     */
    public static function crystalImmunityChance(Human $player, string $key): float{
        $bonuses = self::getCrystalBonuses($player);
        return min(1.0, max(0.0, (float)($bonuses[$key] ?? 0.0)));
    }

    /** Roll one crystal immunity chance; true when the effect is resisted. */
    public static function crystalImmunityResists(Human $player, string $key): bool{
        $chance = self::crystalImmunityChance($player, $key);
        return $chance > 0.0 && mt_rand() / mt_getrandmax() < $chance;
    }

    /**
     * Knockback reduction (0.0-1.0) from the equipped set — Ancient grants
     * 0.50. Applied by CosmicCombatListener: it scales the knockback of any
     * EntityDamageByEntityEvent whose victim wears a full Ancient set.
     */
    public static function getKnockbackReduction(Human $player): float{
        return self::knockbackReductionForSet(self::getEquippedSet($player));
    }

    /** Pure knockback reduction for a set id (0.0 when no set / no bonus). */
    public static function knockbackReductionForSet(?string $setId): float{
        if($setId === null || !isset(self::SETS[$setId])){ return 0.0; }
        return (float)(self::SETS[$setId]["knockback_reduction"] ?? 0.0);
    }

    /** Pure knockback scaling: $knockback reduced by $reduction (0.0-1.0, clamped), never below 0. */
    public static function reduceKnockback(float $knockback, float $reduction): float{
        return max(0.0, $knockback * (1.0 - min(1.0, max(0.0, $reduction))));
    }

    /**
     * Pure PvE/PvP split of set + crystal combat numbers, so the split is
     * unit-testable without a Human. $crystal is getCrystalBonuses() output.
     * Keys: outgoing, incoming, proc_bonus, pve. Against players the set's
     * outgoing applies; against mobs/bosses a pvp_only_outgoing set's
     * outgoing (KOTH) does not, and the pve bonus is reported for the
     * listener to multiply in. Crystal "outgoing" applies to both;
     * crystal "pve" is PvE-only, like the set pve. $ignoreSetBonuses (wiki
     * Stronghold: Abyssal owners negate ALL ENEMY armour set bonuses)
     * drops the set contribution but keeps crystal bonuses.
     * @param array<string, float> $crystal
     * @return array<string, float>
     */
    public static function splitMultipliers(?string $setId, array $crystal, bool $usingBow, bool $vsPlayer, bool $ignoreSetBonuses = false): array{
        $crystalOut = (float)($crystal["outgoing"] ?? 0.0) + ($usingBow ? (float)($crystal["bow_outgoing"] ?? 0.0) : 0.0);
        $crystalIn = (float)($crystal["incoming"] ?? 0.0) + ($usingBow ? (float)($crystal["bow_incoming"] ?? 0.0) : 0.0);
        $crystalProc = (float)($crystal["proc_bonus"] ?? 0.0);
        $crystalPve = (float)($crystal["pve"] ?? 0.0);
        $noSet = ["outgoing" => 1.0 + $crystalOut, "incoming" => max(0.1, 1.0 - $crystalIn), "proc_bonus" => $crystalProc, "pve" => $crystalPve];
        if($setId === null || !isset(self::SETS[$setId]) || $ignoreSetBonuses){
            return $noSet;
        }
        $set = self::SETS[$setId];
        $pvpOnly = (bool)($set["pvp_only_outgoing"] ?? false);
        $setOut = ($vsPlayer || !$pvpOnly) ? (float)$set["outgoing"] : 0.0;
        $out = 1.0 + $setOut + ($usingBow ? (float)$set["bow_outgoing"] : 0.0) + $crystalOut;
        $in = 1.0 - (float)$set["incoming"] - ($usingBow ? (float)$set["bow_incoming"] : 0.0) - $crystalIn;
        return ["outgoing" => $out, "incoming" => max(0.1, $in), "proc_bonus" => (float)$set["proc_bonus"] + $crystalProc, "pve" => (float)($set["pve"] ?? 0.0) + $crystalPve];
    }

    /**
     * Combat multipliers for an equipped set, split PvE vs PvP (wiki:
     * KOTH +20% PvP Damage / +20% PvE Damage). $vsPlayer is true when the
     * victim is a player; against mobs/bosses pass false so a pvp-only
     * outgoing bonus (KOTH) is excluded and the pve bonus is reported in
     * the "pve" key for the listener to apply. $ignoreSetBonuses is the
     * Stronghold Abyssal negation (set contributes nothing, crystals stay).
     */
    public static function getCombatMultipliers(Human $player,bool $usingBow=false,bool $ignoreSetBonuses=false,bool $vsPlayer=true):array{
        return self::splitMultipliers(self::getEquippedSet($player), self::getCrystalBonuses($player), $usingBow, $vsPlayer, $ignoreSetBonuses);
    }

    /** @param callable(Player):bool $isFriendly */
    public static function activateSkill(Player $player, callable $isFriendly): bool{
        $set=self::getEquippedSet($player);
        if($set===null){$player->sendMessage("§cYou need all four matching pieces of a Cosmic set.");return false;}
        $key=$player->getUniqueId()->toString().":".$set;
        $now=time(); $until=self::$skillCooldowns[$key]??0;
        if($until>$now){$player->sendMessage("§cSet skill cooldown: ".($until-$now)."s.");return false;}
        self::$skillCooldowns[$key]=$now+45;
        $world=$player->getWorld();
        $nearby=[];
        foreach($world->getPlayers() as $target){
            if($target===$player||!$target->isAlive()||$isFriendly($target)){continue;}
            if($target->getPosition()->distanceSquared($player->getPosition())<=36.0){
                // Poltergeist: chance to negate Dimensional Traveler /
                // Mother of Yijki stun and set-ability damage.
                if(in_array($set, ["dimensional_traveler","mother_of_yijki"], true)){
                    $poly = 0;
                    foreach($target->getArmorInventory()->getContents() as $piece){ foreach(\Network\Core\Enchantments\CosmicEnchantItemCodec::readItem($piece) as $eid => $elev){ if($eid === "poltergeist"){ $poly = max($poly, (int)$elev); } } }
                    if($poly > 0 && mt_rand() / mt_getrandmax() < \Network\Core\Enchantments\EnchantFinishRules::poltergeistNegateChance($poly)){
                        $target->sendTip("§bPoltergeist — set ability negated");
                        continue;
                    }
                }
                $nearby[]=$target;
            }
        }
        $name=self::SETS[$set]["name"];
        switch($set){
            case "phantom":
                foreach($nearby as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,3.0));$target->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),60,1));}
                $player->sendMessage("§5PHANTOM SCYTHE §7— spectral cleave released.");
                break;
            case "yeti":
                $player->setHealth(min($player->getMaxHealth(),$player->getHealth()+4.0));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),100,1));
                foreach($nearby as $target){self::pushAway($player,$target,0.85,0.35);}
                $player->sendMessage("§bSUGAR BURST §7— healed and knocked enemies back.");
                break;
            case "engineer":
                foreach($nearby as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,3.5));$target->setOnFire(3);self::pushAway($player,$target,0.55,0.2);}
                $player->sendMessage("§6B-2 BOMBER §7— controlled blast; terrain is protected.");
                break;
            case "dimensional_traveler":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),120,2));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::INVISIBILITY(),50,0));
                $player->sendMessage("§dDIMENSIONAL SHIFT §7— phase speed activated.");
                break;
            case "dragon_slayer":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::FIRE_RESISTANCE(),160,0));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),80,0));
                foreach($nearby as $target){$target->setOnFire(4);$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,2.5));}
                $player->sendMessage("§cDRAGON'S WRATH §7— flames surge around you.");
                break;
            case "ranger":
                foreach($nearby as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,2.0));$target->getWorld()->addParticle($target->getPosition()->add(0.0,2.2,0.0),new DustParticle(new Color(255,0,0)));$target->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),60,0));}
                $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),100,1));
                $player->sendMessage("§aDEADEYE §7— nearby enemies marked.");
                break;
            case "mother_of_yijki":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(),100,1));
                foreach($nearby as $target){$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,4.0));$target->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),80,1));self::pushAway($player,$target,1.05,0.45);}
                $player->sendMessage("§eREVENGE OF YIJKI §7— nature shockwave unleashed.");
                break;
            case "supreme":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),120,1));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),120,1));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::REGENERATION(),100,1));
                $player->sendMessage("§6SUPREME OVERDRIVE §7— all combat buffs activated.");
                break;
            case "koth":
                $player->getEffects()->add(new EffectInstance(VanillaEffects::RESISTANCE(),120,1));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),100,0));
                foreach($nearby as $target){$target->getEffects()->add(new EffectInstance(VanillaEffects::SLOWNESS(),100,1));}
                $player->sendMessage("§eKING'S DECREE §7— fortified; nearby foes suppressed.");
                break;
            case "ancient":
                // Leviathan's Curse: strength + speed for 10s, reusing the
                // existing skill-effect pattern (cf. Supreme Overdrive).
                $player->getEffects()->add(new EffectInstance(VanillaEffects::STRENGTH(),200,1));
                $player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(),200,1));
                $player->sendMessage("§6LEVIATHAN'S CURSE §7— strength and speed surge for 10s.");
                break;
            case "mutant":
                // Scorched Ripple: fire burst around the player, reusing the
                // Dragon's Wrath / B-2 Bomber fire-burst pattern.
                foreach($nearby as $target){$target->setOnFire(4);$target->attack(new EntityDamageEvent($target,EntityDamageEvent::CAUSE_MAGIC,2.5));self::pushAway($player,$target,0.55,0.2);}
                $player->sendMessage("§aSCORCHED RIPPLE §7— a ring of fire ripples outwards.");
                break;
        }
        return true;
    }
    private static function pushAway(Player $source,Player $target,float $horizontal,float $vertical):void{
        $dx=$target->getPosition()->x-$source->getPosition()->x;
        $dz=$target->getPosition()->z-$source->getPosition()->z;
        $length=max(0.001,sqrt($dx*$dx+$dz*$dz));
        $target->setMotion(new Vector3(($dx/$length)*$horizontal,$vertical,($dz/$length)*$horizontal));
    }
}
