<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;

/**
 * Anti Silence (Legendary, max 1, Armor) — catalogue description:
 * "Reference-only entry: no live handler yet. Intended to prevent
 * silence effects on the wearer." This class is that handler.
 *
 * The wiki publishes no proc chance for Anti Silence — the description
 * says "prevent", so it is a full (100%) prevention, not a roll. That is
 * deliberately stronger than the Anti-Silence MASK (50% silence
 * negation) and the Dragon Slayer crystal (+10% Silence Immunity chance
 * roll), which remain separate, weaker layers checked after this one.
 */
final class AntiSilenceRules{
    public static function prevents(array $armorEnchants) : bool{
        return (int)($armorEnchants["anti_silence"] ?? 0) >= 1;
    }
}
