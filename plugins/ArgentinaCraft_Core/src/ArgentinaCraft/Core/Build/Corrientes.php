<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

final class Corrientes {

    public const BOUNDS = [-50, 86, 101, 129];

    public static function ops(int $g): \Generator {
        $paving = VanillaBlocks::STONE_BRICKS();
        for ($x = -48; $x <= 100; $x++) {
            yield [$x, $g, 107, Primitives::concrete($x % 6 < 2 ? "WHITE" : "GRAY")];
            yield [$x, $g, 106, $paving];
            yield [$x, $g, 108, $paving];
        }
        for ($x = 46; $x <= 100; $x++) {
            yield [$x, $g, 105, $paving];
            yield [$x, $g, 109, $paving];
        }
        yield from self::theater(60, 105, -1, $g, false);
        yield from self::theater(78, 110, 1, $g, true);
        foreach ([-44, -31, -19, -7, 7, 19, 31, 44, 54, 68, 82, 96] as $x) {
            // The central pavement stays open and light sources are spaced along its edges.
            yield [$x, $g, 106, VanillaBlocks::SEA_LANTERN()];
            yield [$x, $g, 108, VanillaBlocks::SEA_LANTERN()];
        }
        foreach ([46, 70, 94] as $x) {
            yield from Primitives::box($x, $g + 1, 109, $x, $g + 3, 109, VanillaBlocks::IRON_BARS());
            yield [$x, $g + 4, 109, VanillaBlocks::SEA_LANTERN()];
        }
    }

    private static function theater(int $x, int $front, int $in, int $g, bool $modern): \Generator {
        $back = $front + 15 * $in;
        $wall = $modern ? VanillaBlocks::POLISHED_ANDESITE() : VanillaBlocks::SMOOTH_SANDSTONE();
        $trim = $modern ? VanillaBlocks::SMOOTH_QUARTZ() : VanillaBlocks::POLISHED_GRANITE();
        $wallGlass = VanillaBlocks::GLASS_PANE();
        yield from Primitives::shell($x - 8, $g + 1, $front, $x + 8, $g + 10, $back, $wall, $wallGlass);
        yield from Primitives::box($x - 8, $g, $front, $x + 8, $g, $back, VanillaBlocks::DARK_OAK_PLANKS());
        yield from Primitives::box($x - 2, $g + 1, $front, $x + 2, $g + 4, $front + $in, VanillaBlocks::AIR());
        foreach ([-7, -4, 4, 7] as $dx) {
            yield from Primitives::box($x + $dx, $g + 1, $front - $in, $x + $dx, $g + 8, $front - $in, $trim);
            yield [$x + $dx, $g + 9, $front - $in, VanillaBlocks::SEA_LANTERN()];
        }
        yield from Primitives::box($x - 8, $g + 9, $front, $x + 8, $g + 9, $front - $in, $trim);
        yield from Primitives::box($x - 5, $g + 5, $front, $x + 5, $g + 5, $front - 2 * $in, Primitives::concrete("BLACK"));
        for ($dx = -5; $dx <= 5; $dx++) {
            yield [$x + $dx, $g + 5, $front - 2 * $in, $dx % 2 === 0 ? VanillaBlocks::SEA_LANTERN() : Primitives::concrete("YELLOW")];
        }

        // Aisle, upholstered seating and an illuminated stage behind the entrance.
        yield from Primitives::box($x - 1, $g + 1, $front + $in, $x + 1, $g + 1, $front + 11 * $in,
            VanillaBlocks::CARPET()->setColor(Primitives::color($modern ? "BLUE" : "RED")));
        foreach ([5, 7, 9] as $row) {
            foreach ([-1, 1] as $side) {
                yield from Primitives::box($x + 3 * $side, $g + 1, $front + $row * $in, $x + 6 * $side, $g + 1, $front + $row * $in,
                    VanillaBlocks::DARK_OAK_STAIRS()->setFacing($in > 0 ? \pocketmine\math\Facing::SOUTH : \pocketmine\math\Facing::NORTH));
            }
        }
        yield from Primitives::box($x - 6, $g + 1, $front + 12 * $in, $x + 6, $g + 1, $front + 14 * $in, VanillaBlocks::DARK_OAK_PLANKS());
        yield from Primitives::box($x - 6, $g + 2, $front + 14 * $in, $x + 6, $g + 6, $front + 14 * $in, Primitives::wool("RED"));
        foreach ([-5, -2, 2, 5] as $dx) {
            yield [$x + $dx, $g + 2, $front + 12 * $in, VanillaBlocks::SEA_LANTERN()];
        }
    }
}
