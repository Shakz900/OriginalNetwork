<?php

declare(strict_types=1);

namespace Network\Core\Player;

use Network\Core\Enchantments\CosmicEnchantItemCodec;
use Network\Core\Main;
use pocketmine\entity\projectile\Projectile;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\item\Axe;
use pocketmine\item\Bow;
use pocketmine\item\Sword;
use pocketmine\player\Player;
use pocketmine\world\particle\ExplodeParticle;
use pocketmine\world\particle\FlameParticle;
use pocketmine\world\sound\ExplodeSound;
use pocketmine\world\sound\XpCollectSound;

/**
 * Kill feed + killstreak announcements + streak rewards.
 *
 * Feel/feedback ONLY: this listener never changes damage, enchants or
 * G-set procs — it only observes PlayerDeathEvent (the same event
 * FactionWarService and QuestListener already observe) and reacts with
 * chat, titles, sounds and particles. It deliberately does NOT duplicate
 * any proc logic from CosmicCombatListener / CosmicGSetProcListener:
 * on-kill enchants (soulbound, Inquisitive, kill-aura) stay in
 * CosmicGSetProcListener::onEntityDeath.
 *
 * Wiring (coordinator): construct with Main + the plugin's
 * KillstreakService, registerEvents() it in Main, and call
 * KillstreakService::clearPlayer() from PlayerListener::onPlayerQuit
 * alongside the existing proc-engine / G-set clears.
 *
 * Spam control: the plain kill line is throttled to one per killer per
 * second; milestone callouts (streak >= 3, first blood, revenge, streak
 * ended) always go through. Titles are reserved for streak milestones
 * of 5+, never for every kill.
 */
final class KillFeedListener implements Listener{

    /** Titles only at this streak and above. */
    public const TITLE_STREAK = 5;

    /** Minimum seconds between plain kill-feed lines from one killer. */
    private const FEED_COOLDOWN_SECONDS = 1;

    /** @var array<string, int> killer uuid => unix time of last kill line */
    private array $lastFeedAt = [];

    public function __construct(private Main $plugin, private KillstreakService $killstreaks){}

    public function onPlayerDeath(PlayerDeathEvent $event) : void{
        $victim = $event->getPlayer();
        $victimUuid = $victim->getUniqueId()->toString();
        $cause = $victim->getLastDamageCause();
        if(!$cause instanceof EntityDamageByEntityEvent){
            // Died to the world (fall, void, mob, lava): streak ends, no feed.
            $this->killstreaks->recordDeath($victimUuid);
            return;
        }
        $damager = $cause->getDamager();
        if($damager instanceof Projectile){
            $damager = $damager->getOwningEntity();
        }
        if(!$damager instanceof Player || $damager->getUniqueId()->toString() === $victimUuid){
            $this->killstreaks->recordDeath($victimUuid);
            return;
        }
        $killer = $damager;
        $killerUuid = $killer->getUniqueId()->toString();

        // Audit fix: SoloJourneyService bounties had no callers. A killer on
        // a 3+ streak now gets a server bounty on their head (huntable by
        // anyone), and killing a player who carries a bounty pays it out
        // exactly once — factionmates cannot farm each other.
        $now = time();
        $this->plugin->getSoloJourney()->placeStreakBounty($killerUuid, $streak, $now);
        $killerFaction = $this->plugin->getDatabase()->getFactionForPlayer($killerUuid);
        $victimFaction = $this->plugin->getDatabase()->getFactionForPlayer($victimUuid);
        $sameFaction = $killerFaction !== null && $victimFaction !== null && $killerFaction["faction_id"] === $victimFaction["faction_id"];
        $bountyPaid = $this->plugin->getSoloJourney()->claimBounty($killerUuid, $victimUuid, $now, $sameFaction);
        // Placed bounties (/network bounty place) are held in server history
        // and paid out here, exactly once, from the placer's up-front payment.
        $placedPaid = $this->plugin->getHistory()->claimBounty($killerUuid, $victimUuid);
        if($placedPaid > 0){
            $this->plugin->getEconomy()->credit($killerUuid, $placedPaid, "placed bounty collected on " . $victim->getName());
            $bountyPaid += $placedPaid;
        }
        if($bountyPaid > 0){
            $killer->sendMessage("§6§lBOUNTY CLAIMED §r§aYou collected a §f$" . number_format($bountyPaid) . " §abounty on §f" . $victim->getName() . "§a!");
        }
        [$weaponLabel, $weaponKind] = $this->describeWeapon($killer);
        $result = $this->killstreaks->recordKill($killerUuid, $victimUuid);
        $streak = (int)$result["streak"];
        // Onboarding: a PvP kill counts as a grind action, and as the
        // "fight" step when that is the player's current step.
        $this->plugin->getOnboarding()->recordKill($killerUuid);
        $this->plugin->getOnboarding()->recordFight($killerUuid);

        // Replace the vanilla death message with our feed line (same
        // setDeathMessage("") pattern BotMatchService/PracticeListener use).
        $event->setDeathMessage("");
        $now = time();
        if($now - ($this->lastFeedAt[$killerUuid] ?? 0) >= self::FEED_COOLDOWN_SECONDS){
            $this->lastFeedAt[$killerUuid] = $now;
            $this->broadcastToWorld($victim, KillFeedService::formatKill(
                $killer->getName(), $victim->getName(), $streak, $weaponLabel, $weaponKind
            ));
        }
        if($result["first_blood"] === true){
            $this->broadcastToWorld($victim, KillFeedService::formatFirstBlood($killer->getName(), $victim->getName()));
        }
        if($result["revenge"] === true){
            $this->broadcastToWorld($victim, KillFeedService::formatRevenge($killer->getName(), $victim->getName()));
        }
        if((int)$result["streak_ended"] >= 3){
            $this->broadcastToWorld($victim, KillFeedService::formatStreakEnded(
                $killer->getName(), $victim->getName(), (int)$result["streak_ended"]
            ));
        }
        if($streak >= 3){
            $this->broadcastToWorld($victim, KillFeedService::formatStreakCallout($killer->getName(), $streak));
        }

        // Feedback at the killer: flame + XP chime per kill, explosion
        // + title only for milestone streaks (5+). Particle/sound calls
        // reuse the exact $world->addParticle/addSound pattern from
        // CosmicCombatListener::procFx.
        $world = $killer->getWorld();
        $pos = $killer->getPosition()->add(0.0, 1.0, 0.0);
        if($streak >= self::TITLE_STREAK){
            $world->addParticle($pos, new ExplodeParticle());
            $world->addSound($pos, new ExplodeSound());
            $killer->sendTitle("§6§l" . $streak . " KILL STREAK", "§7Keep it going, §f" . $killer->getName() . "§7!", 10, 40, 10);
        }else{
            $world->addParticle($pos, new FlameParticle());
            $world->addSound($pos, new XpCollectSound());
        }

        if(is_array($result["reward"])){
            $this->applyReward($killer, $streak, $result["reward"]);
        }
    }

    /**
     * Killer's held weapon as [display label, kind]. Kind drives the
     * kill verb ("slayed" / "shot down" / "cleaved"); the label adds the
     * top custom enchant when the weapon has one, e.g. "Diamond Sword
     * of Lifesteal III" — read-only, no proc rolls, no state changes.
     */
    private function describeWeapon(Player $killer) : array{
        $held = $killer->getInventory()->getItemInHand();
        if($held->isNull()){
            return ["", ""];
        }
        $kind = $held instanceof Bow ? "bow" : ($held instanceof Axe ? "axe" : ($held instanceof Sword ? "sword" : ""));
        $label = $held->getName();
        $enchants = CosmicEnchantItemCodec::readItem($held);
        if($enchants !== []){
            arsort($enchants);
            $topId = (string)array_key_first($enchants);
            $definition = $this->plugin->getEnchantments()->get($topId);
            if($definition !== null && !$definition->referenceOnly){
                $label .= " of " . $definition->name . " " . self::roman((int)$enchants[$topId]);
            }
        }
        return [$label, $kind];
    }

    private static function roman(int $level) : string{
        return match($level){
            1 => "I", 2 => "II", 3 => "III", 4 => "IV", 5 => "V",
            6 => "VI", 7 => "VII", 8 => "VIII", 9 => "IX", 10 => "X",
            default => (string)$level,
        };
    }

    /**
     * Hand a streak reward to its real authorities: money to
     * EconomyService, tokens to the quest-token store, XP to the
     * player's XpManager, crate keys to CrateService. A failed credit
     * is logged, never silently swallowed, and never retried here.
     */
    private function applyReward(Player $killer, int $streak, array $reward) : void{
        $uuid = $killer->getUniqueId()->toString();
        if(($reward["money"] ?? 0) > 0
            && !$this->plugin->getEconomy()->credit($uuid, (int)$reward["money"], "Killstreak x" . $streak)){
            $this->plugin->getLogger()->warning("Killstreak reward failed: could not credit $" . (int)$reward["money"] . " to " . $killer->getName());
        }
        if(($reward["tokens"] ?? 0) > 0){
            $this->plugin->getDatabase()->addQuestTokens($uuid, (int)$reward["tokens"]);
        }
        if(($reward["xp"] ?? 0) > 0){
            $killer->getXpManager()->addXp((int)$reward["xp"]);
        }
        if(isset($reward["crate_key"])){
            $this->plugin->getCrates()->giveKey($killer, (string)$reward["crate_key"], 1);
        }
        $killer->sendMessage(KillFeedService::formatReward($reward, $streak));
    }

    /** World-scoped feed: only players in the victim's world see it. */
    private function broadcastToWorld(Player $victim, string $message) : void{
        foreach($victim->getWorld()->getPlayers() as $player){
            $player->sendMessage($message);
        }
    }
}
