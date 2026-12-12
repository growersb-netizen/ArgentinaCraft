<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Entity;

use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\particle\HeartParticle;

/**
 * Mascota comprada en la tienda: sigue a su dueño a todos lados (también entre mundos), no se lastima
 * y hace corazones cuando la tocás. No se guarda en el mapa: aparece cuando el dueño entra.
 */
abstract class Pet extends Entity implements NeverSavedWithChunkEntity {

    /** especie => [clase, vuela] */
    public const SPECIES = [
        "perro" => [PetWolf::class, false],
        "gato" => [PetCat::class, false],
        "zorro" => [PetFox::class, false],
        "panda" => [PetPanda::class, false],
        "loro" => [PetParrot::class, true],
        "hada" => [PetAllay::class, true],
    ];
    protected const HEIGHT = 0.8;
    protected const WIDTH = 0.6;

    private string $species = "perro";
    private int $nextHeart = 0;

    /** $owner null: solo para la prueba automática (se queda quieta). */
    public static function make(string $species, Location $location, ?Player $owner, string $name): self {
        $class = self::SPECIES[$species][0];
        $pet = new $class($location, $owner);
        $pet->species = $species;
        $pet->setNameTag($name);
        $pet->setNameTagAlwaysVisible(true);
        if (self::SPECIES[$species][1]) {
            $pet->setHasGravity(false);
        }
        return $pet;
    }

    /** @var (\Closure(Player): void)|null avisa a los desafíos del día que el dueño le hizo mimos */
    public static ?\Closure $onCuddle = null;

    final public function __construct(Location $location, private ?Player $owner) {
        parent::__construct($location);
        $this->setCanSaveWithChunk(false);
    }

    public function getOwner(): ?Player {
        return $this->owner;
    }

    public function getSpecies(): string {
        return $this->species;
    }

    protected function getInitialSizeInfo(): EntitySizeInfo {
        return new EntitySizeInfo(static::HEIGHT, static::WIDTH);
    }

    protected function getInitialDragMultiplier(): float { return 0.20; }

    protected function getInitialGravity(): float { return 0.08; }

    public function attack(EntityDamageEvent $source): void {
        $source->cancel();
        if ($source instanceof \pocketmine\event\entity\EntityDamageByEntityEvent && $source->getDamager() instanceof Player) {
            $this->cuddle($source->getDamager());
        }
    }

    public function onInteract(Player $player, Vector3 $clickPos): bool {
        $this->cuddle($player);
        return true;
    }

    private function cuddle(Player $player): void {
        $tick = $this->getWorld()->getServer()->getTick();
        if ($tick < $this->nextHeart) {
            return;
        }
        $this->nextHeart = $tick + 20;
        if ($player === $this->owner && self::$onCuddle !== null) {
            (self::$onCuddle)($player);
        }
        $pos = $this->getPosition();
        for ($i = 0; $i < 4; $i++) {
            $this->getWorld()->addParticle($pos->add(mt_rand(-5, 5) / 10, $this->size->getHeight() + 0.3 + $i * 0.15, mt_rand(-5, 5) / 10), new HeartParticle());
        }
    }

    public function onUpdate(int $currentTick): bool {
        if ($this->isClosed()) {
            return false;
        }
        if ($this->owner === null) {
            parent::onUpdate($currentTick);
            return !$this->isClosed();
        }
        if (!$this->owner->isOnline() || !$this->owner->isAlive()) {
            $this->flagForDespawn();
            return false;
        }
        parent::onUpdate($currentTick);
        if ($this->isClosed()) {
            return false;
        }
        $flies = self::SPECIES[$this->species][1];
        $target = $this->owner->getPosition();
        $pos = $this->getPosition();
        // en otro mundo la vuelve a hacer aparecer la tienda (Pets); muy lejos, aparece al lado del dueño
        if ($target->getWorld() !== $pos->getWorld()) {
            return true;
        }
        if ($pos->distanceSquared($target) > 16 * 16) {
            $this->teleport($target->add(-1, $flies ? 1.5 : 0, -1));
            return true;
        }
        $goal = $target->add(0, $flies ? 1.8 : 0, 0);
        $dx = $goal->x - $pos->x;
        $dz = $goal->z - $pos->z;
        $flat = sqrt($dx * $dx + $dz * $dz);
        $this->setRotation(rad2deg(atan2(-$dx, $dz)), 0.0);
        if ($flies) {
            $dy = $goal->y - $pos->y;
            $far = $pos->distance($goal);
            if ($far > 1.6) {
                $speed = min(0.45, 0.12 + $far * 0.05);
                $this->setMotion(new Vector3($dx / $far * $speed, $dy / $far * $speed, $dz / $far * $speed));
            } else {
                $this->setMotion(new Vector3(0, sin($currentTick / 10) * 0.02, 0));
            }
            return true;
        }
        if ($flat <= 2.2) {
            return true;
        }
        $speed = $flat > 6 ? 0.34 : 0.24;
        $mx = $dx / $flat * $speed;
        $mz = $dz / $flat * $speed;
        $my = $this->motion->y;
        if ($this->onGround) {
            $world = $pos->getWorld();
            $ahead = $pos->add($dx / $flat * 0.8, 0, $dz / $flat * 0.8);
            if ($world->getBlock($ahead)->isSolid() && !$world->getBlock($ahead->add(0, 1, 0))->isSolid()) {
                $my = 0.42;
            }
        }
        $this->setMotion(new Vector3($mx, $my, $mz));
        return true;
    }
}

final class PetWolf extends Pet {
    protected const HEIGHT = 0.85;
    protected const WIDTH = 0.6;
    public static function getNetworkTypeId(): string { return "minecraft:wolf"; }
}

final class PetCat extends Pet {
    protected const HEIGHT = 0.7;
    protected const WIDTH = 0.6;
    public static function getNetworkTypeId(): string { return "minecraft:cat"; }
}

final class PetFox extends Pet {
    protected const HEIGHT = 0.7;
    protected const WIDTH = 0.6;
    public static function getNetworkTypeId(): string { return "minecraft:fox"; }
}

final class PetPanda extends Pet {
    protected const HEIGHT = 1.25;
    protected const WIDTH = 1.3;
    public static function getNetworkTypeId(): string { return "minecraft:panda"; }
}

final class PetParrot extends Pet {
    protected const HEIGHT = 0.9;
    protected const WIDTH = 0.5;
    public static function getNetworkTypeId(): string { return "minecraft:parrot"; }
}

final class PetAllay extends Pet {
    protected const HEIGHT = 0.6;
    protected const WIDTH = 0.35;
    public static function getNetworkTypeId(): string { return "minecraft:allay"; }
}
