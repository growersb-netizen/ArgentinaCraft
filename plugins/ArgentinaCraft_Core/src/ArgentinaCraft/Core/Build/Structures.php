<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

/** Estructuras reutilizables entre mundos. */
final class Structures {

    /** Hash determinista barato (sin estado global) para variar alturas/colores. */
    public static function hash(int $n): int {
        return (($n * 2654435761) >> 7) & 0xFFFF;
    }

    /** Arco-portal de 5 de ancho con pad de 5x5 en el suelo. $axis = "x": el arco se extiende a lo largo de x. */
    public static function arch(int $cx, int $cz, string $axis, string $color, int $gy): \Generator {
        $c = Primitives::concrete($color);
        $lantern = VanillaBlocks::SEA_LANTERN();
        if ($axis === "x") {
            yield from Primitives::box($cx - 3, $gy + 1, $cz - 1, $cx - 3, $gy + 7, $cz + 1, $c);
            yield from Primitives::box($cx + 3, $gy + 1, $cz - 1, $cx + 3, $gy + 7, $cz + 1, $c);
            yield from Primitives::box($cx - 3, $gy + 7, $cz - 1, $cx + 3, $gy + 8, $cz + 1, $c);
            yield [$cx - 3, $gy + 9, $cz, $lantern];
            yield [$cx + 3, $gy + 9, $cz, $lantern];
        } else {
            yield from Primitives::box($cx - 1, $gy + 1, $cz - 3, $cx + 1, $gy + 7, $cz - 3, $c);
            yield from Primitives::box($cx - 1, $gy + 1, $cz + 3, $cx + 1, $gy + 7, $cz + 3, $c);
            yield from Primitives::box($cx - 1, $gy + 7, $cz - 3, $cx + 1, $gy + 8, $cz + 3, $c);
            yield [$cx, $gy + 9, $cz - 3, $lantern];
            yield [$cx, $gy + 9, $cz + 3, $lantern];
        }
        yield from Primitives::box($cx - 2, $gy, $cz - 2, $cx + 2, $gy, $cz + 2, $c);
        yield [$cx, $gy, $cz, $lantern];
    }

    /** Quiosco abierto de 7x7 con techo de color. */
    public static function kiosk(int $cx, int $cz, string $color, int $gy): \Generator {
        $quartz = VanillaBlocks::SMOOTH_QUARTZ();
        $lantern = VanillaBlocks::SEA_LANTERN();
        yield from Primitives::box($cx - 3, $gy, $cz - 3, $cx + 3, $gy, $cz + 3, Primitives::wool($color));
        foreach ([[-3, -3], [-3, 3], [3, -3], [3, 3]] as [$dx, $dz]) {
            yield from Primitives::box($cx + $dx, $gy + 1, $cz + $dz, $cx + $dx, $gy + 4, $cz + $dz, $quartz);
        }
        yield from Primitives::box($cx - 4, $gy + 5, $cz - 4, $cx + 4, $gy + 5, $cz + 4, Primitives::concrete($color));
        yield [$cx, $gy + 4, $cz, $lantern];
    }

    /** Camino plano de un ancho dado entre dos puntos alineados a un eje. */
    public static function path(int $x1, int $z1, int $x2, int $z2, int $gy, \pocketmine\block\Block $b): \Generator {
        yield from Primitives::box($x1, $gy, $z1, $x2, $gy, $z2, $b);
    }
}
