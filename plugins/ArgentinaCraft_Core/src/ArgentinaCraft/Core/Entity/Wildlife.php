<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Entity;

use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\VanillaItems;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

abstract class Wildlife extends Entity implements NeverSavedWithChunkEntity {

    protected const HEIGHT = 0.9;
    protected const WIDTH = 0.6;
    private int $nextHeading = 0;

    public function __construct(Location $location, private \Closure $observe, private ?\Closure $hunt = null) {
        parent::__construct($location);
        $this->home = $location->asVector3();
        $this->setCanSaveWithChunk(false);
    }

    private Vector3 $home;

    public static function create(string $species, Location $location, \Closure $observe, ?\Closure $hunt = null): self {
        return match ($species) {
            "chicken" => new HabitatChicken($location, $observe, $hunt),
            "sheep" => new HabitatSheep($location, $observe, $hunt),
            "rabbit" => new HabitatRabbit($location, $observe, $hunt),
            "llama" => new HabitatLlama($location, $observe, $hunt),
            "parrot" => new HabitatParrot($location, $observe, $hunt),
        };
    }

    protected function getInitialSizeInfo(): EntitySizeInfo {
        return new EntitySizeInfo(static::HEIGHT, static::WIDTH);
    }

    protected function getInitialDragMultiplier(): float { return 0.20; }

    protected function getInitialGravity(): float { return 0.08; }

    public function attack(EntityDamageEvent $source): void {
        if (!$source instanceof EntityDamageByEntityEvent || !$source->getDamager() instanceof Player
            || $this->hunt === null || !($this->hunt)($source->getDamager(), $this)) {
            $source->cancel();
            return;
        }
        parent::attack($source);
    }

    protected function onDeath(): void {
        if ($this->hunt === null) {
            return;
        }
        $loot = match (static::getNetworkTypeId()) {
            "minecraft:chicken" => [VanillaItems::RAW_CHICKEN(), VanillaItems::FEATHER()],
            "minecraft:sheep" => [VanillaItems::RAW_MUTTON(), VanillaBlocks::WOOL()->asItem()],
            "minecraft:llama" => [VanillaItems::LEATHER()],
            "minecraft:rabbit" => [VanillaItems::RAW_RABBIT(), VanillaItems::RABBIT_HIDE()],
            default => [],
        };
        foreach ($loot as $item) {
            $this->getWorld()->dropItem($this->getPosition(), $item);
        }
    }

    public function onInteract(Player $player, Vector3 $clickPos): bool {
        ($this->observe)($player);
        return true;
    }

    public function onUpdate(int $currentTick): bool {
        parent::onUpdate($currentTick);
        if ($this->isClosed()) {
            return false;
        }
        if ($this->isAlive() && $currentTick >= $this->nextHeading && $this->isOnGround() && $this->getViewers() !== []) {
            $this->nextHeading = $currentTick + mt_rand(24, 58);
            $pos = $this->getPosition();
            $dx = $pos->x - $this->home->x;
            $dz = $pos->z - $this->home->z;
            $returning = hypot($dx, $dz) > 3.0;
            $angle = $returning ? atan2(-$dz, -$dx) : mt_rand(0, 359) * M_PI / 180;
            $speed = !$returning && mt_rand(0, 3) === 0 ? 0.0 : 0.19;
            $x = cos($angle);
            $z = sin($angle);
            $ahead = $pos->add($x, 0, $z);
            $world = $pos->getWorld();
            if ($world->isChunkLoaded($ahead->getFloorX() >> 4, $ahead->getFloorZ() >> 4)
                && $world->getBlock($ahead->subtract(0, 1, 0))->isSolid()
                && !$world->getBlock($ahead)->isSolid()
                && !$world->getBlock($ahead->add(0, 1, 0))->isSolid()) {
                $this->setRotation(rad2deg(atan2(-$x, $z)), 0.0);
                $this->setMotion(new Vector3($x * $speed, $speed > 0 && $this instanceof HabitatRabbit ? 0.20 : 0, $z * $speed));
            }
        }
        // Keep ticking even while standing still, so a nearby player can see it resume wandering.
        return true;
    }
}

final class HabitatChicken extends Wildlife {
    protected const HEIGHT = 0.7;
    protected const WIDTH = 0.4;
    public static function getNetworkTypeId(): string { return "minecraft:chicken"; }
}

final class HabitatSheep extends Wildlife {
    protected const HEIGHT = 1.3;
    protected const WIDTH = 0.9;
    public static function getNetworkTypeId(): string { return "minecraft:sheep"; }
}

final class HabitatRabbit extends Wildlife {
    protected const HEIGHT = 0.5;
    protected const WIDTH = 0.4;
    public static function getNetworkTypeId(): string { return "minecraft:rabbit"; }
}

final class HabitatLlama extends Wildlife {
    protected const HEIGHT = 1.87;
    protected const WIDTH = 0.9;
    public static function getNetworkTypeId(): string { return "minecraft:llama"; }
}

final class HabitatParrot extends Wildlife {
    protected const HEIGHT = 0.8;
    protected const WIDTH = 0.5;
    public static function getNetworkTypeId(): string { return "minecraft:parrot"; }
}
