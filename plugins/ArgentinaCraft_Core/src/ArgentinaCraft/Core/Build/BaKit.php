<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\utils\SlabType;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/** Piezas chicas que se repiten en toda la ciudad: faroles, bancos, árboles, banderas, escaleras. */
final class BaKit {

    public static function h(int $x, int $y, int $z): int {
        return crc32("ba" . $x . "," . $y . "," . $z) % 1000;
    }

    public static function concrete(DyeColor $c): Block { return V::CONCRETE()->setColor($c); }
    public static function clay(DyeColor $c): Block { return V::STAINED_CLAY()->setColor($c); }
    public static function wool(DyeColor $c): Block { return V::WOOL()->setColor($c); }
    public static function carpet(DyeColor $c): Block { return V::CARPET()->setColor($c); }
    public static function pane(DyeColor $c): Block { return V::STAINED_GLASS_PANE()->setColor($c); }
    public static function glass(DyeColor $c): Block { return V::STAINED_GLASS()->setColor($c); }
    public static function hanging(): Block { return V::LANTERN()->setHanging(true); }

    public static function topSlab(Block $slab): Block {
        /** @var \pocketmine\block\Slab $slab */
        return $slab->setSlabType(SlabType::TOP);
    }

    /** Escalón mirando hacia $facing (el lado alto queda del lado opuesto). */
    public static function stair(Block $stairs, int $facing, bool $upsideDown = false): Block {
        /** @var \pocketmine\block\Stair $stairs */
        return $stairs->setFacing($facing)->setUpsideDown($upsideDown);
    }

    public static function box(int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, Block $b): \Generator {
        yield from Primitives::box($x1, $y1, $z1, $x2, $y2, $z2, $b);
    }

    public static function air(int $x1, int $y1, int $z1, int $x2, int $y2, int $z2): \Generator {
        yield from Primitives::box($x1, $y1, $z1, $x2, $y2, $z2, V::AIR());
    }

    /** Farol de calle porteño: poste negro de 3 y farol arriba. */
    public static function streetLamp(int $x, int $y, int $z): \Generator {
        yield [$x, $y, $z, V::POLISHED_BLACKSTONE_WALL()];
        yield [$x, $y + 1, $z, V::DARK_OAK_FENCE()];
        yield [$x, $y + 2, $z, V::DARK_OAK_FENCE()];
        yield [$x, $y + 3, $z, V::LANTERN()];
    }

    /** Banco de plaza de 3 de largo, apoyado mirando hacia $facing. Eje x si $alongX. */
    public static function bench(int $x, int $y, int $z, bool $alongX, int $facing): \Generator {
        for ($i = -1; $i <= 1; $i++) {
            $bx = $alongX ? $x + $i : $x;
            $bz = $alongX ? $z : $z + $i;
            yield [$bx, $y, $bz, self::stair(V::DARK_OAK_STAIRS(), $facing)];
        }
    }

    /** Palmera: tronco de jungla con hojas en cruz colgando. */
    public static function palm(int $x, int $y, int $z, int $h): \Generator {
        for ($i = 0; $i < $h; $i++) {
            yield [$x + ($i > $h - 3 ? 0 : 0), $y + $i, $z, V::JUNGLE_LOG()];
        }
        $top = $y + $h;
        $leaves = V::JUNGLE_LEAVES()->setNoDecay(true);
        yield [$x, $top, $z, $leaves];
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
            for ($k = 1; $k <= 3; $k++) {
                yield [$x + $dx * $k, $top - ($k === 3 ? 1 : 0), $z + $dz * $k, $leaves];
            }
            yield [$x + $dx * 3, $top - 2, $z + $dz * 3, $leaves];
        }
        foreach ([[1, 1], [-1, 1], [1, -1], [-1, -1]] as [$dx, $dz]) {
            yield [$x + $dx, $top, $z + $dz, $leaves];
            yield [$x + $dx * 2, $top - 1, $z + $dz * 2, $leaves];
        }
    }

    /** Árbol de copa redonda (plátano, jacarandá o lapacho según las hojas). */
    public static function roundTree(int $x, int $y, int $z, int $h, Block $log, Block $leaves, int $r = 2): \Generator {
        for ($i = 0; $i < $h; $i++) {
            yield [$x, $y + $i, $z, $log];
        }
        $top = $y + $h - 1;
        for ($dx = -$r; $dx <= $r; $dx++) {
            for ($dy = -1; $dy <= 2; $dy++) {
                for ($dz = -$r; $dz <= $r; $dz++) {
                    $d = $dx * $dx + $dz * $dz + $dy * $dy * 2;
                    if ($d <= $r * $r + 2 && !($dx === 0 && $dz === 0 && $dy <= 0)
                        && self::h($x + $dx, $top + $dy, $z + $dz) > 80) {
                        yield [$x + $dx, $top + $dy, $z + $dz, $leaves];
                    }
                }
            }
        }
    }

    public static function jacaranda(int $x, int $y, int $z): \Generator {
        yield from self::roundTree($x, $y, $z, 5, V::DARK_OAK_LOG(), V::FLOWERING_AZALEA_LEAVES()->setNoDecay(true), 2);
    }

    public static function lapacho(int $x, int $y, int $z): \Generator {
        yield from self::roundTree($x, $y, $z, 5, V::CHERRY_LOG(), V::CHERRY_LEAVES()->setNoDecay(true), 2);
    }

    public static function platano(int $x, int $y, int $z): \Generator {
        yield from self::roundTree($x, $y, $z, 6, V::BIRCH_LOG(), V::OAK_LEAVES()->setNoDecay(true), 3);
    }

    /**
     * Bandera argentina de $w x 3 colgada de un mástil. $at(dx, dy) devuelve [x, y, z]
     * (dx crece alejándose del mástil, dy hacia arriba).
     */
    public static function flag(\Closure $at, int $w = 5): \Generator {
        $mid = intdiv($w, 2);
        for ($dx = 0; $dx < $w; $dx++) {
            yield [...$at($dx, 2), self::wool(DyeColor::LIGHT_BLUE)];
            yield [...$at($dx, 1), $dx === $mid ? V::GLOWSTONE() : self::wool(DyeColor::WHITE)];
            yield [...$at($dx, 0), self::wool(DyeColor::LIGHT_BLUE)];
        }
    }

    /** Mástil de $h con bandera arriba hacia +x. */
    public static function flagpole(int $x, int $y, int $z, int $h, int $w = 5): \Generator {
        for ($i = 0; $i < $h; $i++) {
            yield [$x, $y + $i, $z, V::IRON_BARS()];
        }
        yield [$x, $y + $h, $z, V::END_ROD()];
        yield from self::flag(static fn(int $dx, int $dy): array => [$x + 1 + $dx, $y + $h - 3 + $dy, $z], $w);
    }

    /** Maceta grande con flores o un arbusto. */
    public static function planter(int $x, int $y, int $z, int $kind): \Generator {
        yield [$x, $y, $z, V::POLISHED_ANDESITE()];
        $plant = match ($kind % 4) {
            0 => V::AZALEA(),
            1 => V::FLOWERING_AZALEA(),
            2 => V::ROSE_BUSH(),
            default => V::PEONY(),
        };
        if ($plant instanceof \pocketmine\block\DoublePlant) {
            yield [$x, $y + 1, $z, $plant];
            yield [$x, $y + 2, $z, (clone $plant)->setTop(true)];
        } else {
            yield [$x, $y + 1, $z, $plant];
        }
    }

    /** Mesa de café: pata de cerca con tapa de placa. */
    public static function table(int $x, int $y, int $z): \Generator {
        yield [$x, $y, $z, V::DARK_OAK_FENCE()];
        yield [$x, $y + 1, $z, V::DARK_OAK_PRESSURE_PLATE()];
    }

    /** Semáforo de esquina: poste negro, caja con luces. */
    public static function trafficLight(int $x, int $y, int $z): \Generator {
        for ($i = 0; $i < 3; $i++) {
            yield [$x, $y + $i, $z, V::POLISHED_BLACKSTONE_WALL()];
        }
        yield [$x, $y + 3, $z, V::REDSTONE_LAMP()->setPowered(true)];
        yield [$x, $y + 4, $z, V::GLOWSTONE()];
        yield [$x, $y + 5, $z, V::POLISHED_BLACKSTONE()];
    }

    /** Cuadro en la pared: marco de madera y lámina de color. $at(dx, dy) devuelve [x, y, z]. */
    public static function painting(\Closure $at, DyeColor $a, DyeColor $b, int $w = 3, int $hgt = 2): \Generator {
        for ($dx = 0; $dx < $w; $dx++) {
            for ($dy = 0; $dy < $hgt; $dy++) {
                $edge = $dx === 0 || $dx === $w - 1 || $dy === 0 || $dy === $hgt - 1;
                yield [...$at($dx, $dy), $edge && $w > 2 && $hgt > 2 ? V::DARK_OAK_LOG()->setStripped(true) : self::wool(($dx + $dy) % 2 === 0 ? $a : $b)];
            }
        }
    }

    /** Escalera recta de $n escalones subiendo en la dirección $dir (dx, dz), ancho $w hacia el costado (sx, sz). */
    public static function flight(int $x, int $y, int $z, int $dx, int $dz, int $n, int $w, int $sx, int $sz, Block $stairs, Block $solid): \Generator {
        $facing = match (true) {
            $dx > 0 => Facing::EAST, $dx < 0 => Facing::WEST, $dz > 0 => Facing::SOUTH, default => Facing::NORTH,
        };
        for ($k = 0; $k < $n; $k++) {
            for ($i = 0; $i < $w; $i++) {
                $cx = $x + $dx * $k + $sx * $i;
                $cz = $z + $dz * $k + $sz * $i;
                for ($u = 0; $u < $k; $u++) {
                    yield [$cx, $y + $u, $cz, $solid];
                }
                yield [$cx, $y + $k, $cz, self::stair(clone $stairs, $facing)];
                for ($u = 1; $u <= 3; $u++) {
                    yield [$cx, $y + $k + $u, $cz, V::AIR()];
                }
            }
        }
    }
}
