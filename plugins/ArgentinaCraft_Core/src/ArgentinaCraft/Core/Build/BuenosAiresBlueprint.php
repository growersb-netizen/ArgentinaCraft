<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

/** Buenos Aires: Plaza de Mayo, Casa Rosada, Av. 9 de Julio con Obelisco, Caminito y La Bombonera. */
final class BuenosAiresBlueprint {

    /** @return int[] [x1, z1, x2, z2] */
    public static function bounds(): array {
        return [-90, -40, 115, 150];
    }

    /** @param array<string,mixed> $ba sección "buenos_aires" de layout.json */
    public static function ops(int $gy, array $ba): \Generator {
        yield from self::plazaDeMayo($gy);
        yield from self::casaRosada($gy);
        yield from self::avenida($gy);
        yield from self::obelisco($gy);
        yield from self::caminito($gy);
        yield from self::bombonera($gy);
        foreach (($ba["secrets"] ?? []) as $sec) {
            yield from self::estatuaDelMate((int)$sec["x"], (int)$sec["z"], $gy);
        }
        $r = $ba["return_portal"];
        yield from Structures::arch((int)$r["x"], (int)$r["z"], (string)$r["axis"], (string)$r["color"], $gy);
    }

    /** Secreto: pedestal verde con un "mate" dorado encima. */
    private static function estatuaDelMate(int $x, int $z, int $gy): \Generator {
        yield from Primitives::box($x - 1, $gy + 1, $z - 1, $x + 1, $gy + 1, $z + 1, Primitives::concrete("GREEN"));
        yield from Primitives::box($x, $gy + 2, $z, $x, $gy + 3, $z, Primitives::concrete("GREEN"));
        yield from Primitives::box($x - 1, $gy + 4, $z - 1, $x + 1, $gy + 5, $z + 1, VanillaBlocks::GOLD());
    }

    private static function plazaDeMayo(int $gy): \Generator {
        $bricks = VanillaBlocks::STONE_BRICKS();
        $quartz = VanillaBlocks::SMOOTH_QUARTZ();
        for ($x = -20; $x <= 20; $x++) {
            for ($z = -20; $z <= 20; $z++) {
                yield [$x, $gy, $z, (($x + $z) % 2 === 0) ? $quartz : $bricks];
            }
        }
        // Pirámide de Mayo
        yield from Primitives::box(-1, $gy + 1, -1, 1, $gy + 2, 1, $quartz);
        yield from Primitives::box(0, $gy + 3, 0, 0, $gy + 9, 0, $quartz);
        yield [0, $gy + 10, 0, VanillaBlocks::SEA_LANTERN()];
        // Paseo hacia el hub (portal de retorno): ya cubierto por la plaza
        foreach ([[-18, -12], [18, -12], [-18, 12], [18, 12]] as [$x, $z]) {
            yield from Primitives::tree($x, $gy + 1, $z, 5);
        }
    }

    private static function casaRosada(int $gy): \Generator {
        $pink = Primitives::concrete("PINK");
        $glass = VanillaBlocks::GLASS();
        $quartz = VanillaBlocks::SMOOTH_QUARTZ();
        yield from Primitives::shell(-22, $gy + 1, -30, 22, $gy + 14, -18, $pink, $glass);
        // Puerta central
        yield from Primitives::box(-1, $gy + 1, -18, 1, $gy + 4, -18, VanillaBlocks::AIR());
        // Columnas blancas frente al edificio
        for ($x = -16; $x <= 16; $x += 4) {
            yield from Primitives::box($x, $gy + 1, -17, $x, $gy + 10, -17, $quartz);
        }
        yield from Primitives::box(-17, $gy + 11, -17, 17, $gy + 11, -17, $quartz);
        // Banderas: azul y blanco sobre el techo
        yield from Primitives::box(-22, $gy + 15, -30, 22, $gy + 15, -30, Primitives::concrete("WHITE"));
        yield from Primitives::box(-1, $gy + 15, -24, 1, $gy + 19, -24, Primitives::concrete("LIGHT_BLUE"));
    }

    private static function avenida(int $gy): \Generator {
        $asphalt = Primitives::concrete("BLACK");
        $line = Primitives::concrete("WHITE");
        $sidewalk = VanillaBlocks::STONE_BRICKS();
        $grass = VanillaBlocks::GRASS();
        $zEnd = 140;
        yield from Primitives::box(-16, $gy, 21, 16, $gy, $zEnd, $asphalt);
        yield from Primitives::box(-2, $gy, 21, 2, $gy, $zEnd, $grass);
        yield from Primitives::box(-20, $gy, 21, -17, $gy, $zEnd, $sidewalk);
        yield from Primitives::box(17, $gy, 21, 20, $gy, $zEnd, $sidewalk);
        for ($z = 22; $z <= $zEnd; $z++) {
            if ($z % 4 < 2) {
                yield [-9, $gy, $z, $line];
                yield [9, $gy, $z, $line];
            }
        }
        // Árboles en el cantero central (salvo alrededor del Obelisco)
        for ($z = 30; $z <= $zEnd - 6; $z += 12) {
            if (abs($z - 96) > 10) {
                yield from Primitives::tree(0, $gy + 1, $z, 5);
            }
        }
        // Edificios a ambos lados, alturas deterministas
        $colors = ["WHITE", "LIGHT_GRAY", "GRAY", "CYAN", "LIGHT_BLUE", "PINK", "YELLOW"];
        $glass = VanillaBlocks::GLASS();
        $i = 0;
        for ($z = 24; $z <= 128; $z += 17) {
            foreach ([-1, 1] as $side) {
                $h = 14 + (Structures::hash($i * 7 + 3) % 8) * 4;
                $w = 12 + (Structures::hash($i * 13 + 5) % 4) * 2;
                $color = $colors[Structures::hash($i * 11 + 1) % count($colors)];
                $wall = Primitives::concrete($color);
                if ($side < 0) {
                    yield from Primitives::shell(-22 - $w, $gy + 1, $z, -22, $gy + $h, $z + 13, $wall, $glass);
                } else {
                    yield from Primitives::shell(22, $gy + 1, $z, 22 + $w, $gy + $h, $z + 13, $wall, $glass);
                }
                $i++;
            }
        }
    }

    private static function obelisco(int $gy): \Generator {
        $q = VanillaBlocks::SMOOTH_QUARTZ();
        $cz = 96;
        yield from Primitives::box(-3, $gy + 1, $cz - 3, 3, $gy + 2, $cz + 3, $q);
        for ($y = $gy + 3; $y <= $gy + 40; $y++) {
            $half = ($y < $gy + 26) ? 2 : 1;
            yield from Primitives::box(-$half, $y, $cz - $half, $half, $y, $cz + $half, $q);
        }
        yield from Primitives::box(-1, $gy + 41, $cz - 1, 1, $gy + 41, $cz + 1, $q);
        yield [0, $gy + 42, $cz, $q];
        yield [0, $gy + 43, $cz, VanillaBlocks::SEA_LANTERN()];
    }

    private static function caminito(int $gy): \Generator {
        $bricks = VanillaBlocks::STONE_BRICKS();
        // Camino desde la plaza hacia el oeste y luego al sur (calle Caminito)
        yield from Structures::path(-70, -3, -21, 3, $gy, $bricks);
        yield from Structures::path(-73, -3, -67, 70, $gy, $bricks);
        $colors = ["RED", "YELLOW", "BLUE", "GREEN", "ORANGE", "LIGHT_BLUE"];
        $air = VanillaBlocks::AIR();
        $glass = VanillaBlocks::GLASS_PANE();
        $i = 0;
        for ($z = 6; $z <= 60; $z += 9) {
            $h = 6 + ($i % 3) * 3;
            $wallW = Primitives::terracotta($colors[$i % 6]);
            $wallE = Primitives::terracotta($colors[($i + 3) % 6]);
            // Casas oeste (x -80..-75) y este (x -65..-60)
            yield from Primitives::shell(-80, $gy + 1, $z, -75, $gy + $h, $z + 7, $wallW, $glass);
            yield from Primitives::shell(-65, $gy + 1, $z, -60, $gy + $h, $z + 7, $wallE, $glass);
            yield from Primitives::box(-75, $gy + 1, $z + 3, -75, $gy + 3, $z + 4, $air);
            yield from Primitives::box(-65, $gy + 1, $z + 3, -65, $gy + 3, $z + 4, $air);
            yield from Primitives::box(-80, $gy + $h + 1, $z, -75, $gy + $h + 1, $z + 7, Primitives::concrete("WHITE"));
            yield from Primitives::box(-65, $gy + $h + 1, $z, -60, $gy + $h + 1, $z + 7, Primitives::concrete("WHITE"));
            $i++;
        }
    }

    private static function bombonera(int $gy): \Generator {
        $cx = 85;
        $cz = 55;
        $blue = Primitives::concrete("BLUE");
        $gold = Primitives::concrete("YELLOW");
        $white = Primitives::concrete("WHITE");
        $bricks = VanillaBlocks::STONE_BRICKS();
        // Camino desde la plaza hacia el este y luego al sur hasta la entrada
        yield from Structures::path(21, -3, 88, 3, $gy, $bricks);
        yield from Structures::path(82, 3, 88, 31, $gy, $bricks);
        // Muro exterior azul con franja dorada
        yield from Primitives::cylinder($cx, $cz, $gy + 1, $gy + 12, 24, $blue, 22);
        yield from Primitives::cylinder($cx, $cz, $gy + 6, $gy + 7, 24, $gold, 22);
        // Tribunas escalonadas
        for ($i = 0; $i < 5; $i++) {
            $r = 22 - 2 * $i;
            yield from Primitives::cylinder($cx, $cz, $gy + 1, $gy + 1 + $i, $r, $i % 2 === 0 ? $blue : $gold, $r - 3);
        }
        // Cancha: líneas blancas, círculo central y arcos
        yield from Primitives::box($cx - 10, $gy, $cz, $cx + 10, $gy, $cz, $white);
        yield from Primitives::disc($cx, $cz, $gy, 3, $white, 2);
        foreach ([-10, 10] as $dx) {
            yield from Primitives::box($cx + $dx, $gy + 1, $cz - 1, $cx + $dx, $gy + 2, $cz + 1, VanillaBlocks::IRON_BARS());
        }
        // Entrada norte
        yield from Primitives::box($cx - 2, $gy + 1, $cz - 24, $cx + 2, $gy + 5, $cz - 11, VanillaBlocks::AIR());
        // Luminarias
        foreach ([[-23, 0], [23, 0], [0, 23], [0, -23]] as [$dx, $dz]) {
            yield from Primitives::box($cx + $dx, $gy + 13, $cz + $dz, $cx + $dx, $gy + 16, $cz + $dz, VanillaBlocks::IRON_BARS());
            yield [$cx + $dx, $gy + 17, $cz + $dz, VanillaBlocks::SEA_LANTERN()];
        }
    }
}
