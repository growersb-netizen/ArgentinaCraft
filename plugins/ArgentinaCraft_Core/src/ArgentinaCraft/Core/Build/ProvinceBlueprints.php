<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

/** Córdoba (sierras y lago), Mendoza (viñedos y Andes) y Misiones (selva y cataratas). Coordenadas desde layout.json. */
final class ProvinceBlueprints {

    public const WORLDS = ["cordoba", "mendoza", "misiones"];

    /** @return int[] [x1, z1, x2, z2] */
    public static function bounds(string $world): array {
        return match ($world) {
            "cordoba"  => [-70, -70, 100, 100],
            "mendoza"  => [-100, -85, 110, 50],
            "misiones" => [-60, -40, 60, 130],
        };
    }

    /** @param array<string,mixed> $cfg sección del mundo en layout.json */
    public static function ops(string $world, int $gy, array $cfg): \Generator {
        yield from self::llegada($gy, $cfg);
        yield from match ($world) {
            "cordoba"  => self::cordoba($gy),
            "mendoza"  => self::mendoza($gy),
            "misiones" => self::misiones($gy),
        };
    }

    /** Plaza de llegada de 7 de radio y arco de vuelta al HUB. */
    private static function llegada(int $gy, array $cfg): \Generator {
        yield from Primitives::disc(0, 8, $gy, 7, VanillaBlocks::SMOOTH_QUARTZ());
        yield from Primitives::disc(0, 8, $gy, 2, VanillaBlocks::SEA_LANTERN());
        $r = $cfg["return_portal"];
        yield from Structures::arch((int) $r["x"], (int) $r["z"], (string) $r["axis"], (string) $r["color"], $gy);
    }

    /** Cono escalonado: cada capa es 1 bloque más angosta (se sube saltando de a un escalón). */
    private static function montana(int $cx, int $cz, int $gy, int $r0, int $h, int $snowFrom): \Generator {
        for ($i = 1; $i <= $h; $i++) {
            $b = $i >= $snowFrom ? VanillaBlocks::SNOW() : ($i % 5 === 0 ? VanillaBlocks::COBBLESTONE() : VanillaBlocks::STONE());
            yield from Primitives::cylinder($cx, $cz, $gy + $i, $gy + $i, $r0 - $i, $b);
        }
        yield [$cx, $gy + $h + 1, $cz, VanillaBlocks::SEA_LANTERN()];
    }

    private static function cordoba(int $gy): \Generator {
        // Sierras
        yield from self::montana(-45, -45, $gy, 22, 20, 99);
        // Lago San Roque: agua a ras del suelo con orilla de arena
        yield from Primitives::disc(60, 60, $gy, 22, VanillaBlocks::SAND());
        yield from Primitives::disc(60, 60, $gy, 20, VanillaBlocks::WATER());
        // Manzana Jesuítica: edificio colonial
        yield from Primitives::shell(-8, $gy + 1, -36, 8, $gy + 8, -24, Primitives::terracotta("YELLOW"), VanillaBlocks::GLASS());
        yield from Primitives::box(-1, $gy + 1, -24, 1, $gy + 4, -24, VanillaBlocks::AIR());
        yield from Primitives::box(-9, $gy + 9, -37, 9, $gy + 9, -23, Primitives::terracotta("RED"));
        foreach ([[-14, -10], [14, -10], [-14, 30], [14, 30], [30, -8]] as [$x, $z]) {
            yield from Primitives::tree($x, $gy + 1, $z, 5);
        }
    }

    private static function mendoza(int $gy): \Generator {
        // Los Andes
        yield from self::montana(-60, -45, $gy, 38, 36, 24);
        // Viñedos: filas de hojas sobre postes; los pasillos (x = 44, 52, ...) quedan libres
        for ($x = 40; $x <= 96; $x += 8) {
            yield from Primitives::box($x, $gy + 1, -20, $x, $gy + 1, 40, VanillaBlocks::OAK_FENCE());
            yield from Primitives::box($x, $gy + 2, -20, $x, $gy + 2, 40, VanillaBlocks::OAK_LEAVES());
        }
        // Bodega
        yield from Primitives::shell(-12, $gy + 1, -34, 6, $gy + 7, -24, Primitives::terracotta("BROWN"), VanillaBlocks::GLASS());
        yield from Primitives::box(-4, $gy + 1, -24, -2, $gy + 3, -24, VanillaBlocks::AIR());
        foreach ([[-16, 20], [16, 24], [20, -6]] as [$x, $z]) {
            yield from Primitives::tree($x, $gy + 1, $z, 5);
        }
    }

    private static function misiones(int $gy): \Generator {
        // Tierra colorada en el sendero de llegada
        yield from Primitives::box(-3, $gy, 16, 3, $gy, 80, Primitives::terracotta("RED"));
        // Selva: árboles repartidos de forma determinista, lejos del sendero, la llegada y las cataratas
        for ($i = 0; $i < 90; $i++) {
            $x = (Structures::hash($i * 7 + 1) % 105) - 52;
            $z = (Structures::hash($i * 13 + 5) % 112) - 36;
            if (abs($x) < 10) {
                continue;
            }
            yield from Primitives::tree($x, $gy + 1, $z, 6 + (Structures::hash($i) % 3));
        }
        // Cataratas del Iguazú: pared de roca con cuatro caídas de agua y una laguna al pie
        yield from Primitives::box(-22, $gy + 1, 108, 22, $gy + 14, 112, VanillaBlocks::STONE_BRICKS());
        yield from Primitives::box(-22, $gy + 1, 100, -20, $gy + 8, 108, VanillaBlocks::STONE_BRICKS());
        yield from Primitives::box(20, $gy + 1, 100, 22, $gy + 8, 108, VanillaBlocks::STONE_BRICKS());
        foreach ([-14, -5, 4, 13] as $x) {
            yield from Primitives::box($x - 1, $gy + 1, 107, $x + 1, $gy + 13, 107, VanillaBlocks::WATER());
        }
        yield from Primitives::box(-19, $gy, 98, 19, $gy, 106, VanillaBlocks::WATER());
        // Mirador de piedra frente a la laguna
        yield from Primitives::disc(0, 88, $gy, 4, VanillaBlocks::STONE_BRICKS());
    }
}
