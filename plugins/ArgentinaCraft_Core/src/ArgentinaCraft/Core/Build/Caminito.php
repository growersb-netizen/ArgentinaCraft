<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

final class Caminito {

    public const BOUNDS = [-101, -3, 26, 108];

    public static function ops(int $g): \Generator {
        $stone = VanillaBlocks::STONE_BRICKS();
        $cobble = VanillaBlocks::COBBLESTONE();
        $wood = VanillaBlocks::DARK_OAK_PLANKS();
        $air = VanillaBlocks::AIR();
        $colors = ["RED", "YELLOW", "BLUE", "GREEN", "ORANGE", "CYAN"];
        // Pavement, gutters and a visually consistent walking lane, from the access to the river.
        for ($z = 5; $z <= 103; $z++) {
            for ($x = -73; $x <= -67; $x++) {
                yield [$x, $g, $z, abs($x + 70) === 3 || ($x + $z) % 5 === 0 ? $stone : $cobble];
            }
        }

        foreach ([-73, -67] as $x) {
            yield from Primitives::box($x, $g + 1, 5, $x, $g + 4, 5, Primitives::terracotta("CYAN"));
            yield [$x, $g + 5, 5, VanillaBlocks::SEA_LANTERN()];
        }
        yield from Primitives::box(-73, $g + 5, 5, -67, $g + 5, 5, Primitives::terracotta("CYAN"));
        yield from Primitives::box(-73, $g + 6, 5, -67, $g + 6, 5, Primitives::terracotta("YELLOW"));

        // Work inside the old houses. Keep the two existing furnished rooms and their exhibits.
        for ($row = 0; $row < 7; $row++) {
            $z = 6 + 9 * $row;
            foreach ([[-80, -75], [-60, -65]] as $side => [$back, $front]) {
                $in = $back < $front ? -1 : 1;
                $trim = Primitives::terracotta($colors[($row + 3 * $side + 2) % count($colors)]);
                $eave = $front - $in;
                yield from Primitives::box($eave, $g + 4, $z + 2, $eave, $g + 4, $z + 5, $trim);
                yield [$eave, $g + 5, $z + 3, $trim];
                yield [$eave, $g + 4, $z + 3, VanillaBlocks::LANTERN()->setHanging(true)];
                if (($side === 0 && $z === 24) || ($side === 1 && $z === 33)) {
                    continue;
                }
                yield from Primitives::box($back - $in, $g + 1, $z + 1, $front + $in, $g + 1, $z + 6, VanillaBlocks::SPRUCE_PLANKS());
                yield from Primitives::box($front, $g + 2, $z + 3, $front, $g + 3, $z + 4, $air);
                yield [$back - $in, $g + 2, $z + 5, $row % 2 === 0 ? VanillaBlocks::CRAFTING_TABLE() : VanillaBlocks::FURNACE()];
                yield [$back - $in, $g + 2, $z + 6, VanillaBlocks::BARREL()];
                yield [$front + $in, $g + 2, $z + 1, $row % 2 === 0 ? $wood : VanillaBlocks::BOOKSHELF()];
                yield [$back - $in, $g + 4, $z + 5, VanillaBlocks::SEA_LANTERN()];
            }
        }

        // Plaza at the end of the street and a quay at the water's edge.
        yield from Primitives::box(-86, $g, 73, -68, $g, 91, $stone);
        for ($z = 75; $z <= 89; $z += 2) {
            for ($x = -84; $x <= -72; $x += 2) {
                yield [$x, $g, $z, VanillaBlocks::POLISHED_ANDESITE()];
            }
        }
        yield from Primitives::box(-100, $g, 71, -88, $g, 103, VanillaBlocks::WATER());
        yield from Primitives::box(-87, $g, 71, -87, $g, 103, $wood);
        yield from Primitives::box(-87, $g + 1, 72, -87, $g + 1, 102, VanillaBlocks::SPRUCE_FENCE());
        foreach ([75, 82, 89, 98] as $z) {
            yield [-87, $g + 1, $z, VanillaBlocks::SPRUCE_LOG()];
            yield [-87, $g + 2, $z, VanillaBlocks::LANTERN()];
        }
        foreach ([75, 87] as $z) {
            yield from Primitives::box(-82, $g + 1, $z, -78, $g + 1, $z, VanillaBlocks::SPRUCE_STAIRS());
        }
        // Small gallery pavilion creates an actual end-of-street destination.
        foreach ([[-83, 79], [-83, 85], [-77, 79], [-77, 85]] as [$x, $z]) {
            yield from Primitives::box($x, $g + 1, $z, $x, $g + 4, $z, VanillaBlocks::BRICKS());
        }
        yield from Primitives::box(-84, $g + 5, 78, -76, $g + 5, 86, Primitives::terracotta("RED"));
        yield from Primitives::box(-84, $g + 6, 79, -76, $g + 6, 85, Primitives::terracotta("ORANGE"));
        yield [-80, $g + 5, 82, VanillaBlocks::SEA_LANTERN()];
        yield from Primitives::box(-82, $g + 1, 84, -78, $g + 1, 84, $wood);
    }
}
