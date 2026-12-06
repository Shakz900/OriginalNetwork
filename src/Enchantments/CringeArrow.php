<?php
declare(strict_types=1);

namespace Network\Core\Enchantments;

use pocketmine\block\utils\DyeColor;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\ProjectileHitEvent;
use pocketmine\item\FireworkRocket as FireworkItem;
use pocketmine\item\FireworkRocketExplosion;
use pocketmine\item\FireworkRocketType;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\network\mcpe\protocol\types\CacheableNbt;
use pocketmine\world\sound\FireworkExplosionSound;
use pocketmine\world\particle\ExplodeParticle;
use pocketmine\world\particle\FlameParticle;
use pocketmine\world\particle\SmokeParticle;

final class CringeArrow extends Arrow{

    public static function getNetworkTypeId() : string{
        return EntityIds::FIREWORKS_ROCKET;
    }

    protected function getInitialSizeInfo() : EntitySizeInfo{
        return new EntitySizeInfo(0.30, 0.32);
    }

    private static function makeFireworkExplosion() : FireworkRocketExplosion{
        return new FireworkRocketExplosion(
            FireworkRocketType::SMALL_BALL,
            [DyeColor::RED(), DyeColor::BLUE(), DyeColor::LIME(), DyeColor::YELLOW()],
            [DyeColor::PURPLE(), DyeColor::WHITE()],
            true,
            true
        );
    }

    private static function makeFireworkMetadata() : CacheableNbt{
        $explosions = new ListTag([self::makeFireworkExplosion()->toCompoundTag()]);
        $fireworkData = CompoundTag::create()->setTag(
            FireworkItem::TAG_FIREWORK_DATA,
            CompoundTag::create()->setTag(FireworkItem::TAG_EXPLOSIONS, $explosions)
        );
        return new CacheableNbt($fireworkData);
    }

    public static function validateRuntimeCompatibility() : void{
        self::getNetworkTypeId();
        self::makeFireworkMetadata();
        EntityMetadataProperties::FIREWORK_ITEM;
        class_exists(CringeBurst::class);
    }

    protected function syncNetworkData(EntityMetadataCollection $properties) : void{
        parent::syncNetworkData($properties);
        $properties->setCompoundTag(EntityMetadataProperties::FIREWORK_ITEM, self::makeFireworkMetadata());
    }

    protected function onHit(ProjectileHitEvent $event) : void{
        parent::onHit($event);
        if($this->isClosed()){
            return;
        }
        $position = $event->getRayTraceResult()->hitVector;
        $burst = new CringeBurst($this->getLocation(), 1, [self::makeFireworkExplosion()]);
        $this->getWorld()->addEntity($burst);
        $burst->spawnToAll();
        $burst->explode();
        $burst->flagForDespawn();

        $world = $this->getWorld();
        $world->addParticle($position, new ExplodeParticle());
        $world->addParticle($position->add(0.0, 0.18, 0.0), new FlameParticle());
        $world->addParticle($position->add(0.12, 0.0, 0.0), new SmokeParticle());
        $world->addSound($position, new FireworkExplosionSound());
    }
}
