<?php

declare(strict_types=1);

namespace Network\Core\Bots;

use Network\Core\Gear\CosmicArmorSetService;
use Network\Core\Gear\CosmicLoadoutService;
use pocketmine\entity\Human;
use pocketmine\item\VanillaItems;

/**
 * Gear progression for AI players: the grind -> gear -> God Sets loop.
 * A bot's stage advances with days played, kills and grind time, and
 * higher difficulties start further along — so bots visibly get stronger
 * over days instead of staying at starter diamond forever, and an elite
 * bot is visibly better geared than a beginner.
 *
 * Stages: starter -> iron -> diamond -> enchanted -> gset -> god.
 * G-Set stages use the real Cosmic set pieces / loadouts, so the gear a
 * bot wears is the same gear a player chases.
 */
final class BotGearProgression{

    public const STAGE_STARTER = "starter";
    public const STAGE_IRON = "iron";
    public const STAGE_DIAMOND = "diamond";
    public const STAGE_ENCHANTED = "enchanted";
    public const STAGE_GSET = "gset";
    public const STAGE_GOD = "god";

    /** @var list<string> */
    public const STAGES = [self::STAGE_STARTER, self::STAGE_IRON, self::STAGE_DIAMOND, self::STAGE_ENCHANTED, self::STAGE_GSET, self::STAGE_GOD];

    /** 0..1 gear strength used by fight risk checks. */
    public static function gearScoreForStage(string $stage) : float{
        return match($stage){
            self::STAGE_STARTER => 0.10,
            self::STAGE_IRON => 0.25,
            self::STAGE_DIAMOND => 0.45,
            self::STAGE_ENCHANTED => 0.65,
            self::STAGE_GSET => 0.85,
            self::STAGE_GOD => 1.0,
            default => 0.10
        };
    }

    /** Progress points: days matter most, kills and grind time add up. */
    public static function stageFor(BotDifficulty $difficulty, int $ageDays, int $kills, int $grindTicks) : string{
        $base = match($difficulty){
            BotDifficulty::BEGINNER => 0,
            BotDifficulty::CASUAL => 5,
            BotDifficulty::COMPETITIVE => 15,
            BotDifficulty::ADVANCED => 30,
            BotDifficulty::ELITE => 50
        };
        $points = $base + ($ageDays * 10) + ($kills * 2) + (int) ($grindTicks / 1200);
        return match(true){
            $points < 15 => self::STAGE_STARTER,
            $points < 40 => self::STAGE_IRON,
            $points < 90 => self::STAGE_DIAMOND,
            $points < 180 => self::STAGE_ENCHANTED,
            $points < 320 => self::STAGE_GSET,
            default => self::STAGE_GOD
        };
    }

    /** Which Cosmic set a role builds toward. */
    public static function setForRole(BotRole $role) : string{
        return match($role){
            BotRole::TANK => "yeti",
            BotRole::ATTACKER => "supreme",
            BotRole::DEFENDER => "dragon_slayer",
            BotRole::SUPPORT => "mother_of_yijki",
            BotRole::ARCHER => "ranger",
            BotRole::ENGINEER => "dragon_slayer"
        };
    }

    /** Which G-Set loadout archetype a role builds toward. */
    public static function archetypeForRole(BotRole $role) : string{
        return match($role){
            BotRole::TANK => "tank",
            BotRole::ATTACKER => "attack",
            BotRole::DEFENDER => "dragon",
            BotRole::SUPPORT => "yeti",
            BotRole::ARCHER => "bow",
            BotRole::ENGINEER => "dragon"
        };
    }

    /** What the bot should do next to progress its gear. */
    public static function nextGoal(string $stage) : string{
        return match($stage){
            self::STAGE_STARTER => "Mine iron and gear up",
            self::STAGE_IRON => "Mine diamonds",
            self::STAGE_DIAMOND => "Enchant at the Enchanter",
            self::STAGE_ENCHANTED => "Build G-Set pieces (Tinkerer / Alchemist)",
            self::STAGE_GSET => "Complete your God Set",
            self::STAGE_GOD => "Hunt, raid and contest KOTH",
            default => "Grind for better gear"
        };
    }

    /**
     * Equip a bot for its stage. Early stages are plain vanilla kits;
     * G-Set stage wears real Cosmic set pieces; God stage wears a full
     * Cosmic loadout (armor + weapon). Consumables scale with the stage.
     */
    public static function applyToBot(Human $bot, string $stage, BotRole $role) : void{
        switch($stage){
            case self::STAGE_STARTER:
                $bot->getArmorInventory()->setContents([
                    0 => VanillaItems::LEATHER_CAP(),
                    1 => VanillaItems::LEATHER_TUNIC(),
                    2 => VanillaItems::LEATHER_PANTS(),
                    3 => VanillaItems::LEATHER_BOOTS()
                ]);
                $bot->getInventory()->setItem(0, VanillaItems::STONE_SWORD());
                BotMatchService::stockConsumables($bot, 4, 1, 0, 1);
                break;
            case self::STAGE_IRON:
                $bot->getArmorInventory()->setContents([
                    0 => VanillaItems::IRON_HELMET(),
                    1 => VanillaItems::IRON_CHESTPLATE(),
                    2 => VanillaItems::IRON_LEGGINGS(),
                    3 => VanillaItems::IRON_BOOTS()
                ]);
                $bot->getInventory()->setItem(0, VanillaItems::IRON_SWORD());
                BotMatchService::stockConsumables($bot, 8, 2, 1, 2);
                break;
            case self::STAGE_DIAMOND:
                $bot->getArmorInventory()->setContents([
                    0 => VanillaItems::DIAMOND_HELMET(),
                    1 => VanillaItems::DIAMOND_CHESTPLATE(),
                    2 => VanillaItems::DIAMOND_LEGGINGS(),
                    3 => VanillaItems::DIAMOND_BOOTS()
                ]);
                $bot->getInventory()->setItem(0, VanillaItems::DIAMOND_SWORD());
                BotMatchService::stockConsumables($bot, 12, 3, 1, 3);
                break;
            case self::STAGE_ENCHANTED:
                $pieces = CosmicArmorSetService::createPieces(self::setForRole($role));
                if($pieces !== []){
                    $bot->getArmorInventory()->setContents([0 => $pieces[0], 1 => $pieces[1], 2 => $pieces[2], 3 => $pieces[3]]);
                }
                $bot->getInventory()->setItem(0, VanillaItems::DIAMOND_SWORD());
                BotMatchService::stockConsumables($bot, 16, 4, 2, 4);
                break;
            case self::STAGE_GSET:
                $pieces = CosmicArmorSetService::createPieces(self::setForRole($role));
                if($pieces !== []){
                    $bot->getArmorInventory()->setContents([0 => $pieces[0], 1 => $pieces[1], 2 => $pieces[2], 3 => $pieces[3]]);
                }
                $loadout = CosmicLoadoutService::createLoadout(self::archetypeForRole($role));
                if(isset($loadout[4])){
                    $bot->getInventory()->setItem(0, $loadout[4]);
                }
                BotMatchService::stockConsumables($bot, 16, 5, 2, 6);
                break;
            case self::STAGE_GOD:
            default:
                BotMatchService::stockConsumables($bot, 16, 6, 3, 8);
                $loadout = CosmicLoadoutService::createLoadout(self::archetypeForRole($role));
                if(count($loadout) >= 5){
                    $bot->getArmorInventory()->setContents([0 => $loadout[0], 1 => $loadout[1], 2 => $loadout[2], 3 => $loadout[3]]);
                    $bot->getInventory()->setItem(0, $loadout[4]);
                    if(isset($loadout[5])){
                        // Slot 1 is pearls: the loadout's secondary goes to slot 9.
                        $bot->getInventory()->setItem(9, $loadout[5]);
                    }
                }
                break;
        }
    }
}
