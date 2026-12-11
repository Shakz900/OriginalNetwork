<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Main;
use pocketmine\player\Player;

/**
 * /emote — chat emotes (wiki: Player ranks page, "/emotes" scale with
 * rank — RankService::rankLimits()["emotes"], 5–50). The catalogue holds
 * 50 emotes; a rank unlocks the first N of them, so higher ranks get
 * more emotes. Performing an emote broadcasts "* <player> <text>" to
 * everyone in the player's world.
 */
final class EmoteService{

    /** @var array<string, string> emote id => third-person text (no player name). */
    public const ALL = [
        "wave" => "waves hello.",
        "bow" => "bows deeply.",
        "cheer" => "cheers loudly!",
        "laugh" => "bursts out laughing.",
        "cry" => "bursts into tears.",
        "dance" => "breaks into a dance.",
        "salute" => "salutes sharply.",
        "shrug" => "shrugs.",
        "sleep" => "curls up and falls asleep.",
        "facepalm" => "facepalms.",
        "hug" => "opens their arms for a hug.",
        "kiss" => "blows a kiss.",
        "wink" => "winks.",
        "nod" => "nods approvingly.",
        "shake" => "shakes their head.",
        "point" => "points into the distance.",
        "clap" => "starts clapping.",
        "stomp" => "stomps the ground.",
        "spin" => "spins around.",
        "jump" => "jumps for joy.",
        "sit" => "sits down.",
        "think" => "strokes their chin thoughtfully.",
        "angry" => "shakes a fist angrily.",
        "scared" => "hides behind their hands.",
        "surprised" => "gasps in surprise!",
        "love" => "holds their hands over their heart.",
        "cool" => "leans back, looking cool.",
        "dab" => "hits a dab.",
        "floss" => "starts flossing.",
        "taunt" => "taunts the enemy.",
        "flex" => "flexes their muscles.",
        "sneeze" => "sneezes loudly.",
        "yawn" => "yawns sleepily.",
        "snore" => "snores loudly.",
        "blush" => "blushes bright red.",
        "grin" => "grins mischievously.",
        "glare" => "glares coldly.",
        "sigh" => "sighs heavily.",
        "pout" => "pouts.",
        "smirk" => "smirks.",
        "roar" => "lets out a mighty roar!",
        "howl" => "howls at the moon.",
        "pray" => "kneels and prays.",
        "meditate" => "sits cross-legged and meditates.",
        "train" => "starts shadow-boxing.",
        "celebrate" => "throws their arms up in celebration!",
        "mourn" => "bows their head in mourning.",
        "panic" => "runs around in a panic!",
        "hide" => "ducks behind cover.",
        "peek" => "peeks around the corner.",
    ];

    public function __construct(private Main $plugin){}

    /** All emote ids, in unlock order. Pure. */
    public static function all() : array{
        return self::ALL;
    }

    /** The first $limit emotes (the ones a rank with that limit unlocks). Pure. */
    public static function unlocked(int $limit) : array{
        return array_slice(self::ALL, 0, max(0, $limit), true);
    }

    /** True when $id is within the first $limit emotes. Pure. */
    public static function isUnlocked(string $id, int $limit) : bool{
        return isset(self::unlocked($limit)[strtolower(trim($id))]);
    }

    /** "* <player> <text>" for an emote, or null for an unknown id. Pure. */
    public static function format(string $id, string $playerName) : ?string{
        $text = self::ALL[strtolower(trim($id))] ?? null;
        if($text === null){
            return null;
        }
        return "* " . $playerName . " " . $text;
    }

    public function emoteLimit(Player $player) : int{
        $rank = $this->plugin->getRanks()->getRank($player->getUniqueId()->toString());
        return (int)RankService::rankLimits($rank)["emotes"];
    }

    public function listEmotes(Player $player) : void{
        $limit = $this->emoteLimit($player);
        $unlocked = self::unlocked($limit);
        $player->sendMessage("§6§lEMOTES §r§7(" . count($unlocked) . "/" . count(self::ALL) . " unlocked — your rank's limit)");
        $player->sendMessage("§7" . implode("§8, §f", array_keys($unlocked)));
        if(count($unlocked) < count(self::ALL)){
            $player->sendMessage("§8Rank up to unlock more emotes.");
        }
        $player->sendMessage("§7Use one with §f/emote <name>§7.");
    }

    public function perform(Player $player, string $id) : void{
        $id = strtolower(trim($id));
        if(!isset(self::ALL[$id])){
            $player->sendMessage("§cUnknown emote §f" . $id . "§c. See §f/emote list§c.");
            return;
        }
        $limit = $this->emoteLimit($player);
        if(!self::isUnlocked($id, $limit)){
            $player->sendMessage("§cThat emote unlocks at a higher rank (you have " . $limit . "/" . count(self::ALL) . ").");
            return;
        }
        $line = self::format($id, $player->getName()) ?? "";
        foreach($player->getWorld()->getPlayers() as $target){
            $target->sendMessage("§d" . $line);
        }
    }
}
