<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;
use pocketmine\math\Facing;

final class LaBoca {

    public const BOUNDS = [62, -100, 247, -22];
    public const SIGNS = [
        [117, -99, "Brandsen", "Caminito al sur"],
        [138, -94, "La Bombonera", "Seguí Brandsen"],
        [150, -80, "Caminito", "Paseo peatonal"],
        [172, -65, "Vuelta de Rocha", "Ribera y puerto"],
        [180, -55, "Riachuelo", "Desemboca al este"],
        [204, -58, "Transbordador", "Nicolás Avellaneda"],
        [227, -63, "Río de la Plata", "Vista a la salida"],
        [203, -25, "Isla Maciel", "La Boca al norte"],
    ];

    public static function ops(int $ground): \Generator {
        $cobbles = VanillaBlocks::COBBLESTONE();
        $walk = VanillaBlocks::STONE_BRICKS();
        // Join the stadium plaza to Brandsen, then angle towards the waterfront.
        yield from Primitives::box(111, $ground, -100, 117, $ground, -92, $walk);
        yield from Primitives::box(92, $ground, -95, 183, $ground, -90, $cobbles);
        yield from Primitives::box(146, $ground, -90, 152, $ground, -76, $walk);
        for ($z = -81; $z <= -62; $z++) {
            $center = self::caminito($z);
            yield from Primitives::box($center - 3, $ground, $z, $center + 3, $ground, $z, $cobbles);
        }
        yield from Primitives::box(167, $ground, -63, 190, $ground, -52, $walk);
        yield from Primitives::box(163, $ground, -59, 231, $ground, -55, $walk);
        yield from Primitives::box(202, $ground, -58, 206, $ground, -52, $walk);
        yield from Primitives::box(225, $ground, -63, 229, $ground, -55, $walk);

        // Corrugated façades and usable courtyards along both sides of the pedestrian lane.
        foreach ([[-85, 159], [-77, 140], [-70, 145], [-80, 168], [-73, 175]] as $index => [$z, $x]) {
            yield from self::house($x, $z, $ground, $index);
        }
        foreach ([100, 112, 124, 136, 160, 172] as $x) {
            $color = $x % 3 === 0 ? "LIGHT_GRAY" : "ORANGE";
            yield from Primitives::shell($x, $ground, -88, $x + 7, $ground + 5, -83,
                Primitives::terracotta($color), VanillaBlocks::GLASS_PANE());
            yield from Primitives::box($x + 3, $ground + 1, -88, $x + 4, $ground + 2, -88, VanillaBlocks::AIR());
            yield [$x + 6, $ground + 1, -86, VanillaBlocks::BARREL()];
            yield [$x + 1, $ground + 5, -85, VanillaBlocks::SEA_LANTERN()];
        }

        // Widen the Riachuelo towards the Río de la Plata, with a quay on the north bank.
        for ($x = 63; $x <= 247; $x++) {
            $north = $x < 215 ? -51 : -51 - intdiv($x - 215, 3);
            $south = $x < 215 ? -29 : -29 + intdiv($x - 215, 5);
            for ($z = $north; $z <= $south; $z++) {
                yield [$x, $ground - 1, $z, VanillaBlocks::CLAY()];
                yield [$x, $ground, $z, VanillaBlocks::WATER()];
            }
            yield [$x, $ground, $north - 1, VanillaBlocks::POLISHED_ANDESITE()];
            if ($x >= 166 && $x <= 233 && abs($x - 204) > 3) {
                yield [$x, $ground + 1, $north - 1, VanillaBlocks::IRON_BARS()];
            }
        }
        foreach ([[179, -42, "RED"], [188, -38, "BLUE"], [222, -44, "YELLOW"]] as [$x, $z, $color]) {
            yield from Primitives::box($x - 6, $ground + 1, $z - 1, $x + 6, $ground + 1, $z + 1, Primitives::concrete($color));
            yield from Primitives::box($x - 7, $ground + 1, $z, $x + 7, $ground + 1, $z, VanillaBlocks::SPRUCE_PLANKS());
            yield from Primitives::shell($x - 4, $ground + 1, $z - 1, $x - 1, $ground + 4, $z + 1,
                Primitives::concrete("WHITE"), VanillaBlocks::GLASS_PANE());
        }
        foreach ([[115,-96], [133,-90], [145,-85], [157,-71], [173,-58], [184,-57], [195,-57], [217,-57], [231,-58]] as [$x, $z]) {
            yield from Primitives::box($x, $ground + 1, $z, $x, $ground + 3, $z, VanillaBlocks::IRON_BARS());
            yield [$x, $ground + 4, $z, VanillaBlocks::SEA_LANTERN()];
        }
        yield from self::bridge($ground);
    }

    private static function caminito(int $z): int {
        return $z <= -75 ? 149 : 149 + intdiv(($z + 75) * 3, 2);
    }

    private static function house(int $x, int $z, int $g, int $index): \Generator {
        $palettes = [["RED", "YELLOW"], ["BLUE", "ORANGE"], ["CYAN", "RED"], ["GREEN", "YELLOW"], ["PINK", "BLUE"]];
        [$wall, $trim] = array_map(Primitives::terracotta(...), $palettes[$index]);
        $wood = VanillaBlocks::SPRUCE_PLANKS();
        $face = $index === 1 || $index === 2 ? $x + 7 : $x;
        yield from Primitives::shell($x, $g, $z, $x + 7, $g + 8, $z + 6, $wall, VanillaBlocks::GLASS_PANE());
        yield from Primitives::box($face, $g + 1, $z + 2, $face, $g + 3, $z + 3, VanillaBlocks::AIR());
        yield from Primitives::box($x, $g + 4, $z, $x + 7, $g + 4, $z + 6, $trim);
        yield from Primitives::box($x, $g + 8, $z - 1, $x + 7, $g + 8, $z + 7, $wood);
        $balcony = $face === $x ? $x - 1 : $x + 8;
        yield from Primitives::box($balcony, $g + 4, $z + 1, $balcony, $g + 4, $z + 5, $wood);
        yield from Primitives::box($balcony, $g + 5, $z + 1, $balcony, $g + 5, $z + 5, VanillaBlocks::SPRUCE_FENCE());
        yield [$x + 3, $g + 1, $z + 1, VanillaBlocks::CRAFTING_TABLE()];
        yield [$x + 4, $g + 4, $z + 3, VanillaBlocks::SEA_LANTERN()];
    }

    private static function bridge(int $g): \Generator {
        $steel = VanillaBlocks::IRON_BARS();
        foreach ([199, 209] as $x) {
            foreach ([-53, -27] as $z) {
                yield from Primitives::box($x - 1, $g, $z - 1, $x + 1, $g + 2, $z + 1, VanillaBlocks::STONE_BRICKS());
                yield from Primitives::box($x, $g + 3, $z, $x, $g + 22, $z, $steel);
                yield [$x, $g + 23, $z, VanillaBlocks::SEA_LANTERN()];
            }
            yield from Primitives::box($x, $g + 21, -53, $x, $g + 22, -27, $steel);
            for ($z = -52; $z < -27; $z += 2) {
                yield [$x, $g + 20, $z, $steel];
            }
        }
        foreach ([-53, -27] as $z) {
            yield from Primitives::box(199, $g + 21, $z, 209, $g + 22, $z, $steel);
        }
        foreach ([201, 207] as $x) {
            yield from Primitives::box($x, $g + 3, -40, $x, $g + 20, -40, $steel);
            yield from Primitives::box($x, $g + 2, -52, $x, $g + 2, -28, $steel);
        }
        // Traversable low deck represents the crossing at the transporter platform.
        yield from Primitives::box(201, $g + 1, -52, 207, $g + 1, -28, VanillaBlocks::DARK_OAK_PLANKS());
        foreach ([[-53, Facing::SOUTH], [-27, Facing::NORTH]] as [$z, $facing]) {
            yield from Primitives::box(202, $g + 1, $z, 206, $g + 1, $z, VanillaBlocks::STONE_BRICK_STAIRS()->setFacing($facing));
        }
        yield from Primitives::box(200, $g, -26, 207, $g, -22, VanillaBlocks::STONE_BRICKS());
        yield [201, $g + 2, -39, VanillaBlocks::SEA_LANTERN()];
        yield [207, $g + 2, -41, VanillaBlocks::SEA_LANTERN()];
    }
}
