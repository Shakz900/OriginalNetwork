<?php
declare(strict_types=1);

namespace Network\Core\Bots;

/**
 * Converts high-level combat decisions into horizontal movement vectors.
 * Pure math: safe to exercise in unit tests without loading a server world.
 */
final class BotMovementPlanner{

    /** @return array{x:float,z:float} */
    public static function calculate(
        BotAction $action,
        float $distance,
        float $movementSkill,
        float $towardX,
        float $towardZ,
        float $strafeSide = 1.0,
        float $preferredDistance = 2.65
    ) : array{
        $skill = max(0.0, min(1.0, $movementSkill));
        $side = $strafeSide < 0.0 ? -1.0 : 1.0;
        $forward = 0.0;
        $lateral = 0.0;
        $approachSpeed = 0.38 + ($skill * 0.13);
        $strafeSpeed = 0.16 + ($skill * 0.13);

        // Consumable / kiting actions have their own movement first: a bot
        // throwing a pearl stands still to aim, a gapple eater backs off,
        // a speed potion is for closing fast, and an archer kites at bow
        // range instead of walking into sword range.
        if($action === BotAction::PEARL){
            return ["x" => 0.0, "z" => 0.0];
        }
        if($action === BotAction::GAPPLE){
            $forward = -($approachSpeed * 0.6);
            $lateral = $side * ($strafeSpeed * 0.5);
            return [
                "x" => ($towardX * $forward) - ($towardZ * $lateral),
                "z" => ($towardZ * $forward) + ($towardX * $lateral)
            ];
        }
        if($action === BotAction::SPEED){
            $forward = $approachSpeed * 1.25;
            $lateral = $side * ($strafeSpeed * 0.5);
            return [
                "x" => ($towardX * $forward) - ($towardZ * $lateral),
                "z" => ($towardZ * $forward) + ($towardX * $lateral)
            ];
        }
        if($action === BotAction::BOW){
            if($distance < 7.0){
                $forward = -($approachSpeed * 0.9);
            }elseif($distance > 13.0){
                $forward = $approachSpeed;
            }else{
                $forward = max(-0.16, min(0.22, ($distance - 10.0) * 0.18));
            }
            $lateral = $side * $strafeSpeed;
            return [
                "x" => ($towardX * $forward) - ($towardZ * $lateral),
                "z" => ($towardZ * $forward) + ($towardX * $lateral)
            ];
        }

        if($action === BotAction::RETREAT || $action === BotAction::HEAL){
            $forward = -($approachSpeed + 0.01);
            $lateral = $side * ($strafeSpeed * 0.55);
        }elseif($action === BotAction::APPROACH || $action === BotAction::REPOSITION || $distance > $preferredDistance + 0.45){
            $forward = $approachSpeed;
            $lateral = $side * ($strafeSpeed * 0.65);
        }else{
            $radial = max(-0.16, min(0.22, ($distance - $preferredDistance) * 0.18));
            if($action === BotAction::STRAFE_LEFT){
                $forward = $radial;
                $lateral = $strafeSpeed;
            }elseif($action === BotAction::STRAFE_RIGHT){
                $forward = $radial;
                $lateral = -$strafeSpeed;
            }elseif($action === BotAction::GUARD || $action === BotAction::PROTECT_TEAMMATE){
                $forward = $radial;
                $lateral = $side * ($strafeSpeed * 0.45);
            }else{
                // Attack decisions still circle-strafe while holding NoDebuff range.
                $forward = $radial;
                $lateral = $side * ($strafeSpeed * 0.85);
            }
        }

        return [
            "x" => ($towardX * $forward) - ($towardZ * $lateral),
            "z" => ($towardZ * $forward) + ($towardX * $lateral)
        ];
    }
}
