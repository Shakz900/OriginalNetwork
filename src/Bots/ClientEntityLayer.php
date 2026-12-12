<?php
declare(strict_types=1);

namespace Network\Core\Bots;

use pocketmine\entity\Entity;
use pocketmine\entity\Skin;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket;
use pocketmine\network\mcpe\protocol\PlayerListPacket;
use pocketmine\network\mcpe\protocol\RemoveActorPacket;
use pocketmine\network\mcpe\protocol\types\AbilitiesData;
use pocketmine\network\mcpe\protocol\types\AbilitiesLayer;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;
use pocketmine\network\mcpe\protocol\types\DeviceOS;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\network\mcpe\protocol\types\entity\LongMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\PropertySyncData;
use pocketmine\network\mcpe\protocol\types\entity\StringMetadataProperty;
use pocketmine\network\mcpe\protocol\types\GameMode;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\PlayerListEntry;
use pocketmine\network\mcpe\protocol\types\PlayerPermissions;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;

/**
 * Client-only entity layer — the CLIENT_ONLY tier of
 * VisibleAiDirector, implemented as packets, not entities.
 *
 * Design adopted from presentkim/client-entity-utils (MIT, see
 * docs/ATTRIBUTION-2026-12-11.md): a client-only entity is a
 * player-model visual that exists ONLY as packets sent to one
 * viewer. It is never ticked, never saved, never has physics, and
 * never touches the world — the server keeps a small ghost record
 * (name, position, skin, runtime id) and the client renders a
 * human-shaped figure at that position. When the player gets close
 * (or attacks), the ghost is PROMOTED: the packets are removed and
 * a real Human entity is spawned in its place by the caller.
 *
 * This is our own implementation from the protocol, not a copy of
 * client-entity-utils: the packet sequence follows the server's own
 * Human::sendSpawnPacket (Axolotl-PM 5.51.3) exactly — PlayerList
 * add (so the client accepts the skin), AddPlayerPacket, PlayerList
 * remove (so the ghost never lingers in the tab list) — and movement
 * is a MoveActorAbsolutePacket. The name tag is carried in the
 * metadata with ALWAYS_SHOW_NAMETAG + CAN_SHOW_NAMETAG, the same
 * flags setNameTagAlwaysVisible(true) sets on a real entity.
 *
 * Cost: one ghost is 3 packets to spawn and 1 packet per move. The
 * layer caps moves at 1/second per ghost per viewer (a ghost that
 * never moves costs nothing after spawn), and the director caps the
 * total at VisibleAiDirector::MAX_CLIENT_ONLY (120).
 */
final class ClientEntityLayer{
    /** @var array<string, array{id: string, name: string, nameTag: string, pos: Vector3, yaw: float, skin: Skin, runtimeId: int, uuid: \Ramsey\Uuid\UuidInterface}> */
    private array $ghosts = [];
    /** @var array<string, array<string, true>> viewer UUID => ghost ids currently shown to them. */
    private array $shownTo = [];
    /** @var array<string, int> viewer UUID + ghost id => last move tick (1 move/second cap). */
    private array $lastMoveTick = [];

    /** Register a ghost (no packets yet — showTo sends them). Returns the ghost id. */
    public function register(string $id, string $name, string $nameTag, Vector3 $pos, float $yaw, Skin $skin) : string{
        $this->ghosts[$id] = [
            "id" => $id,
            "name" => $name,
            "nameTag" => $nameTag,
            "pos" => $pos,
            "yaw" => $yaw,
            "skin" => $skin,
            "runtimeId" => Entity::nextRuntimeId(),
            "uuid" => Uuid::uuid4(),
        ];
        return $id;
    }

    public function ghost(string $id) : ?array{ return $this->ghosts[$id] ?? null; }

    /** Show a ghost to one viewer (3 packets). No-op when already shown. */
    public function showTo(Player $viewer, string $id) : bool{
        $ghost = $this->ghosts[$id] ?? null;
        if($ghost === null || !$viewer->isOnline()){ return false; }
        $viewerUuid = $viewer->getUniqueId()->toString();
        if(isset($this->shownTo[$viewerUuid][$id])){ return true; }
        $session = $viewer->getNetworkSession();
        $converter = $session->getTypeConverter();
        $skinData = $converter->getSkinAdapter()->toSkinData($ghost["skin"]);
        $session->sendDataPacket(PlayerListPacket::create([PlayerListEntry::createAdditionEntry($ghost["uuid"], $ghost["runtimeId"], $ghost["name"], $skinData)]));
        $flags = (1 << EntityMetadataFlags::CAN_SHOW_NAMETAG) | (1 << EntityMetadataFlags::ALWAYS_SHOW_NAMETAG);
        $session->sendDataPacket(AddPlayerPacket::create(
            $ghost["uuid"],
            $ghost["name"],
            $ghost["runtimeId"],
            "",
            $ghost["pos"],
            new Vector3(0, 0, 0),
            0.0,
            $ghost["yaw"],
            $ghost["yaw"],
            ItemStackWrapper::legacy($converter->coreItemStackToNet(\pocketmine\item\VanillaItems::AIR())),
            GameMode::SURVIVAL,
            [
                EntityMetadataProperties::NAMETAG => new StringMetadataProperty($ghost["nameTag"]),
                EntityMetadataProperties::FLAGS => new LongMetadataProperty($flags),
            ],
            new PropertySyncData([], []),
            new AbilitiesData(CommandPermissions::NORMAL, PlayerPermissions::VISITOR, $ghost["runtimeId"], [
                new AbilitiesLayer(AbilitiesLayer::LAYER_BASE, array_fill(0, AbilitiesLayer::NUMBER_OF_ABILITIES, false), 0.0, 0.0, 0.0),
            ]),
            [],
            null,
            "",
            DeviceOS::UNKNOWN
        ));
        $session->sendDataPacket(PlayerListPacket::create([PlayerListEntry::createRemovalEntry($ghost["uuid"])]));
        $this->shownTo[$viewerUuid][$id] = true;
        return true;
    }

    /** Move a shown ghost (1 packet, capped at 1/second per viewer). Returns false when throttled or not shown. */
    public function moveTo(Player $viewer, string $id, Vector3 $pos, float $yaw, int $tick) : bool{
        $ghost = $this->ghosts[$id] ?? null;
        if($ghost === null || !$viewer->isOnline()){ return false; }
        $viewerUuid = $viewer->getUniqueId()->toString();
        if(!isset($this->shownTo[$viewerUuid][$id])){ return false; }
        $key = $viewerUuid . "|" . $id;
        $last = $this->lastMoveTick[$key] ?? -20;
        if($tick - $last < 20){ return false; }
        $this->lastMoveTick[$key] = $tick;
        $this->ghosts[$id]["pos"] = $pos;
        $this->ghosts[$id]["yaw"] = $yaw;
        $viewer->getNetworkSession()->sendDataPacket(MoveActorAbsolutePacket::create($ghost["runtimeId"], $pos, 0.0, $yaw, $yaw, 0));
        return true;
    }

    /** Despawn a ghost from one viewer (1 packet). */
    public function despawnFrom(Player $viewer, string $id) : bool{
        $ghost = $this->ghosts[$id] ?? null;
        if($ghost === null){ return false; }
        $viewerUuid = $viewer->getUniqueId()->toString();
        if(!isset($this->shownTo[$viewerUuid][$id])){ return false; }
        if($viewer->isOnline()){
            $viewer->getNetworkSession()->sendDataPacket(RemoveActorPacket::create($ghost["runtimeId"]));
        }
        unset($this->shownTo[$viewerUuid][$id]);
        return true;
    }

    /** Despawn a ghost from every viewer that sees it, and forget it. */
    public function remove(string $id) : void{
        foreach(array_keys($this->shownTo) as $viewerUuid){
            unset($this->shownTo[$viewerUuid][$id]);
        }
        unset($this->ghosts[$id]);
    }

    /** Despawn everything a viewer sees (disconnect / world change). */
    public function despawnAllFrom(Player $viewer) : void{
        $viewerUuid = $viewer->getUniqueId()->toString();
        foreach(array_keys($this->shownTo[$viewerUuid] ?? []) as $id){
            $this->despawnFrom($viewer, $id);
        }
    }

    /**
     * Promote a ghost to a FULL real entity: the packets are removed
     * from every viewer, the ghost record is forgotten, and the
     * caller's real entity takes its place at the same position.
     * Returns the ghost's last position (or null when it did not exist).
     */
    public function promote(string $id) : ?Vector3{
        $ghost = $this->ghosts[$id] ?? null;
        if($ghost === null){ return null; }
        $pos = $ghost["pos"];
        $this->remove($id);
        return $pos;
    }

    public function ghostCount() : int{ return count($this->ghosts); }

    /** How many ghosts a viewer currently sees. */
    public function shownCount(Player $viewer) : int{
        return count($this->shownTo[$viewer->getUniqueId()->toString()] ?? []);
    }
}
