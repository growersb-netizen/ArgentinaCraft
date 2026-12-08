<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

final class Interiors {

    public const BOUNDS = [
        "buenos_aires" => [-92, -37, 113, 146],
        "cordoba" => [-12, -39, 79, 34],
        "mendoza" => [-117, -61, 0, -13],
        "misiones" => [-14, 45, 14, 98],
    ];

    public static function ops(string $world, int $g): \Generator {
        yield from match ($world) {
            "buenos_aires" => self::buenosAires($g),
            "cordoba" => self::cordoba($g),
            "mendoza" => self::mendoza($g),
            "misiones" => self::misiones($g),
        };
    }

    private static function buenosAires(int $g): \Generator {
        $air = VanillaBlocks::AIR();
        $stone = VanillaBlocks::SMOOTH_QUARTZ();
        // Clear the center column that blocked the original doorway.
        yield from Primitives::box(-1, $g + 1, -18, 1, $g + 4, -17, $air);
        yield from Primitives::box(-2, $g + 1, -20, 2, $g + 1, -18, $stone);
        yield from self::gallery(-20, -29, 20, -19, $g, "RED", true);
        yield from Primitives::box(-15, $g + 2, -26, -10, $g + 2, -24, VanillaBlocks::DARK_OAK_PLANKS());
        yield from Primitives::box(10, $g + 2, -27, 14, $g + 2, -27, VanillaBlocks::BOOKSHELF());
        foreach ([-14, -8, 8, 14] as $x) {
            yield from Primitives::box($x, $g + 2, -28, $x, $g + 8, -28, $stone);
        }
        // Two original tenement interiors, with a workshop and a kitchen.
        foreach ([[ -79, -76, 24], [-64, -61, 33]] as [$west, $east, $z]) {
            yield from Primitives::box($west, $g + 1, $z + 1, $east, $g + 1, $z + 6, VanillaBlocks::SPRUCE_PLANKS());
            yield [$west + 1, $g + 2, $z + 1, VanillaBlocks::CRAFTING_TABLE()];
            yield [$west + 2, $g + 2, $z + 1, VanillaBlocks::FURNACE()];
            yield [$east - 1, $g + 2, $z + 6, VanillaBlocks::BARREL()];
            yield [$east - 1, $g + 4, $z + 5, VanillaBlocks::SEA_LANTERN()];
            yield from Primitives::box($west + 1, $g + 2, $z + 4, $east - 1, $g + 2, $z + 4, Primitives::wool("CYAN"));
        }
        // Cross the innermost seating ring to reach the pitch.
        yield from Primitives::box(83, $g + 1, 31, 87, $g + 6, 49, $air);
        yield from Primitives::box(83, $g, 31, 87, $g, 50, VanillaBlocks::STONE_BRICKS());
        for ($z = 46; $z <= 64; $z++) {
            for ($x = 74; $x <= 96; $x++) {
                $stripe = (int) floor(($z - 46) / 3) % 2;
                $line = $x === 74 || $x === 96 || $z === 46 || $z === 55 || $z === 64;
                yield [$x, $g, $z, Primitives::concrete($line ? "WHITE" : ($stripe ? "GREEN" : "LIME"))];
            }
        }
        yield from Primitives::disc(85, 55, $g, 3, Primitives::concrete("WHITE"), 2);
        yield from self::avenueGroundFloors($g);
    }

    /** Fourteen ground-floor rooms face the pedestrian avenue. */
    private static function avenueGroundFloors(int $g): \Generator {
        $air = VanillaBlocks::AIR();
        for ($z = 24; $z <= 128; $z += 17) {
            foreach ([-1, 1] as $side) {
                $x = $side * 22;
                $alternating = intdiv($z - 24, 17) % 2 === 0;
                $floor = $alternating ? VanillaBlocks::SMOOTH_QUARTZ() : VanillaBlocks::DARK_OAK_PLANKS();
                yield from Primitives::box($x + $side, $g + 1, $z + 1, $x + $side * 11, $g + 1, $z + 12, $floor);
                yield from Primitives::box($x, $g + 2, $z + 5, $x, $g + 4, $z + 8, $air);
                yield from Primitives::box($x - $side * 2, $g + 1, $z + 5, $x + $side, $g + 1, $z + 8, $floor);
                $display = $side < 0 ? VanillaBlocks::BOOKSHELF() : VanillaBlocks::BARREL();
                yield from Primitives::box($x + $side * 9, $g + 2, $z + 1, $x + $side * 10, $g + 3, $z + 4, $display);
                yield from Primitives::box($x + $side * 5, $g + 2, $z + 10, $x + $side * 10, $g + 2, $z + 10, VanillaBlocks::OAK_PLANKS());
                foreach ([3, 9] as $dz) {
                    yield [$x + $side * 4, $g + 5, $z + $dz, VanillaBlocks::SEA_LANTERN()];
                    yield [$x + $side * 8, $g + 5, $z + $dz, VanillaBlocks::SEA_LANTERN()];
                }
                // Interior ceiling ties the street level together and leaves space for later upper floors.
                yield from Primitives::box($x + $side, $g + 6, $z + 1, $x + $side * 11, $g + 6, $z + 12, VanillaBlocks::SMOOTH_STONE());
            }
        }
    }

    private static function cordoba(int $g): \Generator {
        yield from self::gallery(-7, -35, 7, -25, $g, "BROWN", true);
        for ($x = -5; $x <= 5; $x += 2) {
            yield from Primitives::box($x, $g + 2, -35, $x, $g + 4, -35, VanillaBlocks::BOOKSHELF());
        }
        yield from Primitives::box(-6, $g + 2, -32, -4, $g + 2, -30, VanillaBlocks::SPRUCE_PLANKS());
        yield from self::pavilion(67, 21, $g, "ORANGE", VanillaBlocks::COBBLESTONE());
        yield from Primitives::box(60, $g, 28, 68, $g, 38, VanillaBlocks::SPRUCE_PLANKS());
        yield from Primitives::box(66, $g, 39, 68, $g, 47, VanillaBlocks::SPRUCE_PLANKS());
    }

    private static function mendoza(int $g): \Generator {
        yield from self::gallery(-11, -33, 5, -25, $g, "PURPLE", false);
        foreach ([-10, -6, -2, 2] as $x) {
            yield from Primitives::box($x, $g + 2, -33, $x + 1, $g + 3, -33, VanillaBlocks::BARREL());
        }
        yield from Primitives::box(-10, $g + 2, -29, -7, $g + 2, -28, VanillaBlocks::DARK_OAK_PLANKS());
        // Refugio on the far side of the modeled mountain, with a lit trail around its base.
        yield from self::pavilion(-109, -51, $g, "LIGHT_BLUE", VanillaBlocks::STONE_BRICKS());
        yield from Primitives::box(-109, $g, -45, -107, $g, 1, VanillaBlocks::GRASS_PATH());
        yield from Primitives::box(-106, $g, -1, -23, $g, 1, VanillaBlocks::GRASS_PATH());
        for ($x = -106; $x <= -26; $x += 10) {
            yield from self::pathLight($x, -2, $g);
        }
    }

    private static function misiones(int $g): \Generator {
        yield from self::pavilion(0, 58, $g, "GREEN", VanillaBlocks::OAK_LOG());
        yield from Primitives::box(-2, $g, 65, 2, $g, 87, VanillaBlocks::SPRUCE_PLANKS());
        // Accessible raised boardwalk, with one-block steps up and down.
        for ($z = 87; $z <= 96; $z++) {
            $dy = $z === 87 ? 0 : ($z === 88 || $z === 96 ? 1 : 2);
            yield from Primitives::box(-4, $g + $dy, $z, 4, $g + $dy, $z, VanillaBlocks::SPRUCE_PLANKS());
            foreach ([-4, 4] as $x) {
                yield [$x, $g + $dy + 1, $z, VanillaBlocks::OAK_FENCE()];
            }
        }
        yield from self::pathLight(-5, 81, $g);
        yield from self::pathLight(5, 84, $g);
    }

    private static function gallery(int $x1, int $z1, int $x2, int $z2, int $g, string $color, bool $tiles): \Generator {
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $border = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                $floor = $border ? Primitives::terracotta($color)
                    : ($tiles && ($x + $z) % 2 === 0 ? VanillaBlocks::SMOOTH_QUARTZ() : VanillaBlocks::SPRUCE_PLANKS());
                yield [$x, $g + 1, $z, $floor];
            }
        }
        for ($x = $x1 + 2; $x < $x2; $x += 5) {
            yield [$x, $g + 5, $z1 + 1, VanillaBlocks::SEA_LANTERN()];
            if ($z2 - $z1 > 6) {
                yield [$x, $g + 5, $z2 - 1, VanillaBlocks::SEA_LANTERN()];
            }
        }
    }

    private static function pavilion(int $x, int $z, int $g, string $color, \pocketmine\block\Block $posts): \Generator {
        yield from Primitives::box($x - 6, $g, $z - 5, $x + 6, $g, $z + 5, VanillaBlocks::SPRUCE_PLANKS());
        foreach ([-6, 6] as $dx) {
            foreach ([-5, 5] as $dz) {
                yield from Primitives::box($x + $dx, $g + 1, $z + $dz, $x + $dx, $g + 5, $z + $dz, $posts);
            }
        }
        for ($level = 0; $level <= 4; $level++) {
            $half = 7 - $level;
            foreach ([-$half, $half] as $dx) {
                yield from Primitives::box($x + $dx, $g + 5 + $level, $z - 6, $x + $dx, $g + 5 + $level, $z + 6, Primitives::terracotta($color));
            }
        }
        yield from Primitives::box($x - 2, $g + 9, $z - 6, $x + 2, $g + 9, $z + 6, Primitives::terracotta($color));
        yield from Primitives::box($x - 5, $g + 1, $z - 4, $x - 2, $g + 1, $z - 4, VanillaBlocks::DARK_OAK_PLANKS());
        yield from Primitives::box($x + 3, $g + 1, $z + 2, $x + 5, $g + 1, $z + 2, VanillaBlocks::SPRUCE_PLANKS());
        yield [$x - 4, $g + 4, $z, VanillaBlocks::SEA_LANTERN()];
        yield [$x + 4, $g + 4, $z, VanillaBlocks::SEA_LANTERN()];
    }

    private static function pathLight(int $x, int $z, int $g): \Generator {
        yield from Primitives::box($x, $g + 1, $z, $x, $g + 3, $z, VanillaBlocks::OAK_FENCE());
        yield [$x, $g + 4, $z, VanillaBlocks::SEA_LANTERN()];
    }
}
