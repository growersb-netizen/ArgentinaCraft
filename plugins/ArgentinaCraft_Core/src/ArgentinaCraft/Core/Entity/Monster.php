<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Entity;

use pocketmine\entity\animation\ArmSwingAnimation;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Living;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\inventory\ContainerIds;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\world\sound\BowShootSound;

/**
 * Monstruo de las catacumbas: persigue al jugador más cercano que esté en su sala, pega de cerca o tira flechas.
 * No sale de su sala ($arena = [x1, z1, x2, z2]) y nunca se guarda en el mundo: lo crea y lo saca DungeonGame.
 */
abstract class Monster extends Living implements NeverSavedWithChunkEntity {

    protected const HP = 20;
    protected const SPEED = 0.12;
    protected const DAMAGE = 3.0;
    protected const ATTACK_TICKS = 20;
    protected const KNOCKBACK = 0.4;
    protected const RANGED = false;
    protected const SIGHT = 14.0;
    protected const HEIGHT = 1.9;
    protected const WIDTH = 0.6;
    protected const NAME = "Monstruo";
    protected const SCALE = 1.0;

    private ?Player $target = null;
    private int $nextThink = 0;
    private int $nextAttack = 0;
    private int $nextShot = 0;

    /** @param array{int, int, int, int} $arena */
    public function __construct(Location $location, public readonly string $room, private array $arena) {
        parent::__construct($location);
        $this->setCanSaveWithChunk(false);
        $this->setMaxHealth(static::HP);
        $this->setHealth(static::HP);
        if (static::SCALE !== 1.0) {
            $this->setScale(static::SCALE);
        }
        $this->nextShot = mt_rand(20, 50);
    }

    public static function create(string $kind, Location $location, string $room, array $arena): self {
        return match ($kind) {
            "zombi" => new CatZombie($location, $room, $arena),
            "momia" => new CatHusk($location, $room, $arena),
            "esqueleto" => new CatSkeleton($location, $room, $arena),
            "arana" => new CatSpider($location, $room, $arena),
            "aranita" => new CatCaveSpider($location, $room, $arena),
            "rey" => new CatKing($location, $room, $arena),
            "puma" => new CatPuma($location, $room, $arena),
            "guardian" => new StoneGuardian($location, $room, $arena),
            "minero" => new CatMiner($location, $room, $arena),
            "hielo" => new CatStray($location, $room, $arena),
            "gigante" => new SnowGiant($location, $room, $arena),
            "ahogado" => new CatDrowned($location, $room, $arena),
            "pombero" => new Pombero($location, $room, $arena),
            "zombigigante" => new ZombiGigante($location, $room, $arena),
        };
    }

    public function getName(): string {
        return static::NAME;
    }

    protected function getInitialSizeInfo(): EntitySizeInfo {
        return new EntitySizeInfo(static::HEIGHT, static::WIDTH);
    }

    /** Lo que lleva en la mano (se ve en el juego). */
    protected function heldItem(): ?Item {
        return null;
    }

    protected function sendSpawnPacket(Player $player): void {
        parent::sendSpawnPacket($player);
        $item = $this->heldItem();
        if ($item === null) {
            return;
        }
        $session = $player->getNetworkSession();
        $session->sendDataPacket(MobEquipmentPacket::create($this->getId(),
            ItemStackWrapper::legacy($session->getTypeConverter()->coreItemStackToNet($item)), 0, 0, ContainerIds::INVENTORY));
    }

    public function attack(EntityDamageEvent $source): void {
        // en las catacumbas no hay caídas ni ahogos: solo se los vence peleando (el fuego de una espada de netherita, sí)
        if (!in_array($source->getCause(), [EntityDamageEvent::CAUSE_ENTITY_ATTACK, EntityDamageEvent::CAUSE_PROJECTILE,
            EntityDamageEvent::CAUSE_FIRE_TICK], true)) {
            $source->cancel();
            return;
        }
        // las flechas de otros monstruos y de las trampas no los lastiman
        if ($source instanceof EntityDamageByEntityEvent && !($source->getDamager() instanceof Player)) {
            $source->cancel();
            return;
        }
        parent::attack($source);
    }

    public function isTargetable(Player $player): bool {
        if (!$player->isAlive() || !$player->isConnected() || $player->getWorld() !== $this->getWorld()
            || $player->getGamemode() === GameMode::SPECTATOR() || $player->getGamemode() === GameMode::CREATIVE()) {
            return false;
        }
        [$x1, $z1, $x2, $z2] = $this->arena;
        $p = $player->getPosition();
        return $p->x >= $x1 - 1 && $p->x < $x2 + 2 && $p->z >= $z1 - 1 && $p->z < $z2 + 2
            && abs($p->y - $this->location->y) < 6 && $p->distance($this->location) <= static::SIGHT;
    }

    protected function entityBaseTick(int $tickDiff = 1): bool {
        $hasUpdate = parent::entityBaseTick($tickDiff);
        if (!$this->isAlive() || $this->isClosed()) {
            return $hasUpdate;
        }
        $tick = $this->ticksLived;
        if ($tick >= $this->nextThink) {
            $this->nextThink = $tick + 10;
            $this->target = null;
            $best = INF;
            foreach ($this->getWorld()->getPlayers() as $player) {
                if ($this->isTargetable($player)) {
                    $d = $player->getPosition()->distanceSquared($this->location);
                    if ($d < $best) {
                        $best = $d;
                        $this->target = $player;
                    }
                }
            }
        }
        $target = $this->target;
        if ($target === null || !$this->isTargetable($target)) {
            $this->target = null;
            $this->stay();
            return true;
        }
        $me = $this->location;
        $to = $target->getPosition();
        $dx = $to->x - $me->x;
        $dz = $to->z - $me->z;
        $flat = sqrt($dx * $dx + $dz * $dz);
        $this->lookAt($to->add(0, $target->getEyeHeight(), 0));
        if (static::RANGED) {
            if ($flat > 9.0) {
                $this->walk($dx / $flat, $dz / $flat);
            } elseif ($flat < 3.5 && $flat > 0.01) {
                $this->walk(-$dx / $flat, -$dz / $flat);
            } else {
                $this->stay();
            }
            if ($tick >= $this->nextShot) {
                $this->nextShot = $tick + 45 + mt_rand(0, 15);
                $this->shoot($target);
            }
        } else {
            if ($flat > 1.1) {
                $this->walk($dx / $flat, $dz / $flat);
            } else {
                $this->stay();
            }
            if ($flat < 1.8 && abs($to->y - $me->y) < 1.6 && $tick >= $this->nextAttack) {
                $this->nextAttack = $tick + static::ATTACK_TICKS;
                $this->broadcastAnimation(new ArmSwingAnimation($this));
                $target->attack(new EntityDamageByEntityEvent($this, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK,
                    static::DAMAGE, [], static::KNOCKBACK));
            }
        }
        $this->think($target, $tick);
        return true;
    }

    /** Para el jefe: cosas extra en cada tick con un objetivo. */
    protected function think(Player $target, int $tick): void {
    }

    private function stay(): void {
        $this->motion = new Vector3(0, $this->motion->y, 0);
    }

    private function walk(float $nx, float $nz): void {
        [$x1, $z1, $x2, $z2] = $this->arena;
        $speed = static::SPEED;
        $p = $this->location;
        $nextX = $p->x + $nx * $speed * 3;
        $nextZ = $p->z + $nz * $speed * 3;
        $mx = $nextX < $x1 + 0.3 || $nextX > $x2 + 0.7 ? 0.0 : $nx * $speed;
        $mz = $nextZ < $z1 + 0.3 || $nextZ > $z2 + 0.7 ? 0.0 : $nz * $speed;
        $my = $this->motion->y;
        if ($this->onGround && ($mx !== 0.0 || $mz !== 0.0)) {
            $world = $this->getWorld();
            $ahead = $p->add($nx * 0.8, 0, $nz * 0.8);
            if ($world->getBlock($ahead)->isSolid() && !$world->getBlock($ahead->add(0, 1, 0))->isSolid()
                && !$world->getBlock($ahead->add(0, 2, 0))->isSolid()) {
                $my = 0.42;
            }
        }
        $this->motion = new Vector3($mx, $my, $mz);
    }

    private function shoot(Player $target): void {
        $eye = $this->location->add(0, $this->getEyeHeight(), 0);
        $aim = $target->getPosition()->add(0, $target->getEyeHeight() - 0.3, 0);
        $dir = $aim->subtractVector($eye);
        $len = $dir->length();
        if ($len < 0.01) {
            return;
        }
        $dir = $dir->divide($len);
        $dir = $dir->add(0, 0.012 * $len, 0)->normalize();
        $start = $eye->addVector($dir->multiply(0.8));
        $arrow = new Arrow(Location::fromObject($start, $this->getWorld(), $this->location->yaw, $this->location->pitch), $this, false);
        $arrow->setPickupMode(Arrow::PICKUP_NONE);
        $arrow->setBaseDamage(1.0);
        $arrow->setMotion($dir->multiply(1.5));
        $arrow->spawnToAll();
        $this->getWorld()->addSound($this->location, new BowShootSound());
    }
}

final class CatZombie extends Monster {
    protected const HP = 20;
    protected const SPEED = 0.11;
    protected const DAMAGE = 3.0;
    protected const NAME = "Zombi";
    public static function getNetworkTypeId(): string { return EntityIds::ZOMBIE; }
}

final class CatHusk extends Monster {
    protected const HP = 26;
    protected const SPEED = 0.10;
    protected const DAMAGE = 4.0;
    protected const NAME = "Momia";
    public static function getNetworkTypeId(): string { return EntityIds::HUSK; }
}

final class CatSkeleton extends Monster {
    protected const HP = 16;
    protected const SPEED = 0.12;
    protected const RANGED = true;
    protected const SIGHT = 18.0;
    protected const HEIGHT = 1.99;
    protected const NAME = "Esqueleto";
    public static function getNetworkTypeId(): string { return EntityIds::SKELETON; }
    protected function heldItem(): ?Item { return VanillaItems::BOW(); }
}

final class CatSpider extends Monster {
    protected const HP = 16;
    protected const SPEED = 0.17;
    protected const DAMAGE = 2.0;
    protected const ATTACK_TICKS = 16;
    protected const HEIGHT = 0.9;
    protected const WIDTH = 1.4;
    protected const NAME = "Araña";
    public static function getNetworkTypeId(): string { return EntityIds::SPIDER; }
}

final class CatCaveSpider extends Monster {
    protected const HP = 12;
    protected const SPEED = 0.19;
    protected const DAMAGE = 2.0;
    protected const ATTACK_TICKS = 14;
    protected const HEIGHT = 0.5;
    protected const WIDTH = 0.7;
    protected const NAME = "Arañita";
    public static function getNetworkTypeId(): string { return EntityIds::CAVE_SPIDER; }
}

/** Puma de las sierras: rápido y bajito, salta encima. */
final class CatPuma extends Monster {
    protected const HP = 18;
    protected const SPEED = 0.19;
    protected const DAMAGE = 3.0;
    protected const ATTACK_TICKS = 18;
    protected const KNOCKBACK = 0.5;
    protected const HEIGHT = 0.7;
    protected const WIDTH = 0.6;
    protected const SCALE = 1.5;
    protected const NAME = "Puma";
    public static function getNetworkTypeId(): string { return EntityIds::OCELOT; }
}

/**
 * Jefe final de una mazmorra: más grande, con su barra de vida arriba de la cabeza. Lo maneja DungeonGame
 * (refuerzos cuando se va quedando sin vida, y el premio cuando cae).
 */
abstract class Boss extends Monster {
    public const MAX = 160;
    protected const HP = 160;
    protected const SCALE = 1.4;
    private int $lastShown = -1;

    public function __construct(Location $location, string $room, array $arena) {
        parent::__construct($location, $room, $arena);
        $this->setNameTagAlwaysVisible(true);
        $this->dressUp();
        $this->showHealth();
    }

    protected function dressUp(): void {
    }

    protected function think(Player $target, int $tick): void {
        $this->showHealth();
    }

    public function showHealth(): void {
        $hp = (int) ceil($this->getHealth());
        if ($hp === $this->lastShown) {
            return;
        }
        $this->lastShown = $hp;
        $bars = (int) round(20 * $hp / static::MAX);
        $this->setNameTag("§l§c" . static::NAME . "\n§r§c" . str_repeat("|", $bars) . "§7" . str_repeat("|", 20 - $bars) . " §f" . $hp);
    }

    public function setHealth(float $amount): void {
        parent::setHealth($amount);
        if (isset($this->lastShown)) {
            $this->showHealth();
        }
    }
}

/** El Rey de las Catacumbas: un esqueleto negro grande con corona. */
final class CatKing extends Boss {
    public const MAX = 160;
    protected const HP = self::MAX;
    protected const SPEED = 0.10;
    protected const DAMAGE = 5.0;
    protected const ATTACK_TICKS = 26;
    protected const KNOCKBACK = 0.75;
    protected const SIGHT = 30.0;
    protected const HEIGHT = 2.4;
    protected const WIDTH = 0.7;
    protected const NAME = "Rey de las Catacumbas";

    public static function getNetworkTypeId(): string { return EntityIds::WITHER_SKELETON; }

    protected function heldItem(): ?Item { return VanillaItems::STONE_SWORD(); }

    protected function dressUp(): void {
        $this->getArmorInventory()->setHelmet(VanillaItems::GOLDEN_HELMET());
    }
}

/** El Guardián de Piedra de Ongamira: un gigante de piedra lento que pega muy fuerte. */
final class StoneGuardian extends Boss {
    public const MAX = 200;
    protected const HP = self::MAX;
    protected const SPEED = 0.085;
    protected const DAMAGE = 6.0;
    protected const ATTACK_TICKS = 30;
    protected const KNOCKBACK = 1.0;
    protected const SIGHT = 30.0;
    protected const HEIGHT = 2.7;
    protected const WIDTH = 1.4;
    protected const SCALE = 1.15;
    protected const NAME = "Guardián de Piedra";

    public static function getNetworkTypeId(): string { return EntityIds::IRON_GOLEM; }
}

/** Minero fantasma de Paramillos: un zombi aldeano con su pico. */
final class CatMiner extends Monster {
    protected const HP = 22;
    protected const SPEED = 0.11;
    protected const DAMAGE = 3.0;
    protected const NAME = "Minero perdido";
    public static function getNetworkTypeId(): string { return EntityIds::ZOMBIE_VILLAGER; }
    protected function heldItem(): ?Item { return VanillaItems::IRON_PICKAXE(); }
}

/** Esqueleto congelado de la galería helada: tira flechas desde lejos. */
final class CatStray extends Monster {
    protected const HP = 18;
    protected const SPEED = 0.11;
    protected const RANGED = true;
    protected const SIGHT = 18.0;
    protected const HEIGHT = 1.99;
    protected const NAME = "Esqueleto helado";
    public static function getNetworkTypeId(): string { return EntityIds::STRAY; }
    protected function heldItem(): ?Item { return VanillaItems::BOW(); }
}

/** El Gigante de las Nieves: un oso blanco enorme que vive en el fondo de la mina. */
final class SnowGiant extends Boss {
    public const MAX = 240;
    protected const HP = self::MAX;
    protected const SPEED = 0.09;
    protected const DAMAGE = 6.0;
    protected const ATTACK_TICKS = 28;
    protected const KNOCKBACK = 1.1;
    protected const SIGHT = 30.0;
    protected const HEIGHT = 1.4;
    protected const WIDTH = 1.4;
    protected const SCALE = 1.9;
    protected const NAME = "Gigante de las Nieves";

    public static function getNetworkTypeId(): string { return EntityIds::POLAR_BEAR; }
}

/** Ahogado del Río Escondido: sale del agua con su tridente. */
final class CatDrowned extends Monster {
    protected const HP = 22;
    protected const SPEED = 0.11;
    protected const DAMAGE = 3.0;
    protected const NAME = "Ahogado";
    public static function getNetworkTypeId(): string { return EntityIds::DROWNED; }
    protected function heldItem(): ?Item { return VanillaItems::TRIDENT(); }
}

/** El Pombero: el duende de la selva de los cuentos guaraníes. Acá es grande, rápido y silba antes de pegar. */
final class Pombero extends Boss {
    public const MAX = 220;
    protected const HP = self::MAX;
    protected const SPEED = 0.12;
    protected const DAMAGE = 5.5;
    protected const ATTACK_TICKS = 24;
    protected const KNOCKBACK = 0.9;
    protected const SIGHT = 30.0;
    protected const HEIGHT = 1.95;
    protected const WIDTH = 0.6;
    protected const SCALE = 1.7;
    protected const NAME = "El Pombero";

    public static function getNetworkTypeId(): string { return EntityIds::VINDICATOR; }

    protected function heldItem(): ?Item { return VanillaItems::STICK(); }
}

final class ZombiGigante extends Boss {
    public const MAX = 240;
    protected const HP = self::MAX;
    protected const SPEED = 0.1;
    protected const DAMAGE = 5.0;
    protected const ATTACK_TICKS = 28;
    protected const KNOCKBACK = 1.1;
    protected const SIGHT = 34.0;
    protected const HEIGHT = 1.95;
    protected const WIDTH = 0.6;
    protected const SCALE = 2.6;
    protected const NAME = "El Zombi Gigante";

    public static function getNetworkTypeId(): string { return EntityIds::ZOMBIE; }

    protected function heldItem(): ?Item { return VanillaItems::GOLDEN_SHOVEL(); }
}
