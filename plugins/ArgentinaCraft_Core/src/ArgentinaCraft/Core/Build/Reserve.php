<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

final class Reserve {

    public const BOUNDS = [144, -16, 175, 15];
    public const ENTRY = [146, 0];

    public static function contains(int $x, int $z, array $bounds = self::BOUNDS): bool {
        return $x >= $bounds[0] && $x <= $bounds[2] && $z >= $bounds[1] && $z <= $bounds[3];
    }

    public static function interior(int $x, int $z): bool {
        return self::contains($x, $z, [145, -15, 174, 14]);
    }

    public static function ops(int $ground, string $biome): \Generator {
        foreach ([[-14, 144], [13, 144], [-14, 173], [13, 173]] as [$z, $x]) {
            yield from Primitives::box($x, $ground + 1, $z, $x, $ground + 3, $z, VanillaBlocks::OAK_LOG());
            yield [$x, $ground + 4, $z, VanillaBlocks::SEA_LANTERN()];
        }
        for ($layer = 0; $layer < 6; $layer++) {
            $stone = $layer % 3 === 2 ? VanillaBlocks::ANDESITE() : VanillaBlocks::STONE();
            yield from Primitives::disc(167, -6, $ground + 1 + $layer, 6 - $layer, $stone);
        }
        foreach ([[161, -6], [165, -1], [170, -2], [168, -10]] as [$x, $z]) {
            yield [$x, $ground + 2, $z, VanillaBlocks::COAL_ORE()];
        }
        foreach ([[151, -8], [155, -12], [155, 10], [164, 10], [171, 9]] as $index => [$x, $z]) {
            yield from Primitives::tree($x, $ground + 1, $z, $biome === "misiones" ? 7 : 4 + $index % 2);
        }
        if ($biome === "misiones" || $biome === "cordoba") {
            yield from Primitives::disc(166, 6, $ground, 3, VanillaBlocks::SAND());
            yield from Primitives::disc(166, 6, $ground, 2, VanillaBlocks::WATER());
        }
        if ($biome === "mendoza") {
            yield from Primitives::disc(161, 10, $ground, 3, VanillaBlocks::SAND());
        }
        yield from Primitives::box(146, $ground, -2, 154, $ground, 2, VanillaBlocks::GRASS_PATH());
    }
}
