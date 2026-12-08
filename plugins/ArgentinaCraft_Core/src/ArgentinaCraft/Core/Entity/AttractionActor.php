<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Entity;

use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\player\Player;

abstract class AttractionActor extends Entity implements NeverSavedWithChunkEntity {

    public function __construct(Location $location, private ?\Closure $interact = null) {
        parent::__construct($location);
        $this->setHasGravity(false);
    }

    public static function create(string $kind, Location $at, ?\Closure $interact = null): self {
        return match ($kind) {
            "villager" => new VillageResident($at, $interact),
            "zombie" => new GhostZombie($at),
            "skeleton" => new GhostSkeleton($at),
            "creeper" => new GhostCreeper($at),
            "horse" => new CarouselHorse($at),
            "gondola" => new ParkGondola($at),
            default => new RideCart($at),
        };
    }

    protected function getInitialSizeInfo(): EntitySizeInfo { return new EntitySizeInfo(1.7, 0.7); }
    protected function getInitialDragMultiplier(): float { return 0.2; }
    protected function getInitialGravity(): float { return 0.0; }
    public function attack(EntityDamageEvent $source): void { $source->cancel(); }
    public function canCollideWith(Entity $entity): bool { return false; }

    protected function syncNetworkData(EntityMetadataCollection $properties): void {
        parent::syncNetworkData($properties);
        if ($this->interact !== null) {
            $properties->setString(EntityMetadataProperties::INTERACTIVE_TAG, "Hablar");
        }
    }

    public function onInteract(Player $player, Vector3 $clickPos): bool {
        if ($this->interact !== null) {
            ($this->interact)($player);
        }
        return true;
    }

    public function positionOnRoute(Location $at): void {
        $this->setPositionAndRotation($at, $at->yaw, $at->pitch);
        $this->updateMovement();
    }
}

final class VillageResident extends AttractionActor {
    public static function getNetworkTypeId(): string { return "minecraft:villager_v2"; }
}
final class GhostZombie extends AttractionActor {
    public static function getNetworkTypeId(): string { return "minecraft:zombie"; }
}
final class GhostSkeleton extends AttractionActor {
    public static function getNetworkTypeId(): string { return "minecraft:skeleton"; }
}
final class GhostCreeper extends AttractionActor {
    public static function getNetworkTypeId(): string { return "minecraft:creeper"; }
}
final class CarouselHorse extends AttractionActor {
    public static function getNetworkTypeId(): string { return "minecraft:horse"; }
}
final class ParkGondola extends AttractionActor {
    public static function getNetworkTypeId(): string { return "minecraft:minecart"; }
}
final class RideCart extends AttractionActor {
    public static function getNetworkTypeId(): string { return "minecraft:minecart"; }
}
