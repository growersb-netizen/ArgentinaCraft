<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

/** HUB central: plaza con sol de Mayo, bandera, cartel, portales a provincias y quioscos. */
final class HubBlueprint {

    /** @return int[] [x1, z1, x2, z2] */
    public static function bounds(): array {
        return [-45, -45, 45, 45];
    }

    /** @param array<string,mixed> $hub sección "hub" de layout.json */
    public static function ops(int $gy, array $hub): \Generator {
        $bricks = VanillaBlocks::STONE_BRICKS();
        $quartz = VanillaBlocks::SMOOTH_QUARTZ();
        $lantern = VanillaBlocks::SEA_LANTERN();
        $sky = Primitives::concrete("LIGHT_BLUE");
        $white = Primitives::concrete("WHITE");
        $sun = Primitives::concrete("YELLOW");

        // Plaza: círculos concéntricos (celeste, blanco, sol amarillo) como la bandera
        yield from Primitives::disc(0, 0, $gy, 26, $bricks);
        yield from Primitives::disc(0, 0, $gy, 20, $quartz, 18);
        yield from Primitives::disc(0, 0, $gy, 10, $sky);
        yield from Primitives::disc(0, 0, $gy, 6, $white);
        yield from Primitives::disc(0, 0, $gy, 2, $sun);

        // Farolas: sea lanterns en el anillo
        for ($a = 0; $a < 360; $a += 30) {
            $x = (int)round(19 * cos(deg2rad($a)));
            $z = (int)round(19 * sin(deg2rad($a)));
            yield [$x, $gy, $z, $lantern];
        }

        // Mástil + bandera argentina (3 franjas, sol en el centro)
        yield from Primitives::box(0, $gy + 1, 0, 0, $gy + 22, 0, VanillaBlocks::IRON_BARS());
        yield from self::flag($gy + 12);

        // Cartel "ARGENTINA / CRAFT" al norte
        yield from Primitives::box(-28, $gy + 1, -33, 28, $gy + 15, -32, Primitives::concrete("BLUE"));
        yield from Primitives::text("ARGENTINA", -26, $gy + 9, -31, $white);
        yield from Primitives::text("CRAFT", -14, $gy + 3, -31, $sun);

        // Portales a provincias (coordenadas desde layout.json)
        foreach ($hub["portals"] as $p) {
            yield from Structures::arch((int)$p["x"], (int)$p["z"], (string)$p["axis"], (string)$p["color"], $gy);
        }
        // Quioscos: pasaporte, tienda, logros, info
        foreach ($hub["kiosks"] as $k) {
            yield from Structures::kiosk((int)$k["x"], (int)$k["z"], (string)$k["color"], $gy);
        }

        // Arboleda perimetral
        for ($a = 0; $a < 360; $a += 20) {
            $x = (int)round(38 * cos(deg2rad($a)));
            $z = (int)round(38 * sin(deg2rad($a)));
            if ($z > -36) {
                yield from Primitives::tree($x, $gy + 1, $z, 5);
            }
        }
    }

    private static function flag(int $yBottom): \Generator {
        $sky = Primitives::concrete("LIGHT_BLUE");
        $white = Primitives::concrete("WHITE");
        $sun = Primitives::concrete("YELLOW");
        for ($row = 0; $row < 9; $row++) {
            $stripe = intdiv($row, 3) === 1 ? $white : $sky;
            // row 0 = abajo
            yield from Primitives::box(1, $yBottom + $row, 0, 14, $yBottom + $row, 0, $stripe);
        }
        yield from Primitives::box(7, $yBottom + 3, 0, 8, $yBottom + 4, 0, $sun);
        yield from Primitives::box(7, $yBottom + 4, 0, 8, $yBottom + 5, 0, $sun);
    }
}
