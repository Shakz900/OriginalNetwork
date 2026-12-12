<?php
declare(strict_types=1);
namespace Network\Core\Enchantments;

/**
 * Minimal mcMMO-style skill XP ledger (Acrobatics / Gathering / Combat)
 * so Nimble, Skilling and Training multiply REAL skill XP instead of
 * vanilla XP. Persisted JSON, atomic replace. Wiki publishes no rates:
 * base grants and +10%/level are plugin design decisions.
 */
final class SkillXpService{
    private static ?string $path = null;
    /** @var array<string,array<string,int>> uuid => skill => xp */
    private static array $data = [];

    public static function init(string $dataFolder): void{
        self::$path = rtrim($dataFolder, "/") . "/skill_xp.json";
        if(is_file(self::$path)){
            $decoded = json_decode((string)file_get_contents(self::$path), true);
            self::$data = is_array($decoded) ? $decoded : [];
        }
    }
    /** Grant base XP multiplied by enchant level (+10%/level). Returns granted. */
    public static function grant(string $uuid, string $skill, int $base, int $enchantLevel = 0): int{
        $granted = (int)round($base * (1.0 + 0.10 * max(0, $enchantLevel)));
        self::$data[$uuid][$skill] = (int)(self::$data[$uuid][$skill] ?? 0) + $granted;
        self::save();
        return $granted;
    }
    public static function xp(string $uuid, string $skill): int{ return (int)(self::$data[$uuid][$skill] ?? 0); }
    /** mcMMO-style level: 100 XP per level, quadratic-ish via sqrt. */
    public static function level(string $uuid, string $skill): int{
        return (int)floor(sqrt(max(0, self::xp($uuid, $skill)) / 100.0));
    }
    private static function save(): void{
        if(self::$path === null){ return; }
        $tmp = self::$path . ".tmp";
        file_put_contents($tmp, json_encode(self::$data));
        rename($tmp, self::$path);
    }
    public static function resetForTests(): void{ self::$data = []; self::$path = null; }
}
