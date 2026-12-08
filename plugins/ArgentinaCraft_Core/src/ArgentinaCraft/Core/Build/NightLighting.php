<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

final class NightLighting {

    public const BOUNDS = [
        "hub" => [-13, -14, 13, 14],
        "buenos_aires" => [-74, 15, 20, 141],
        "cordoba" => [4, 11, 70, 48],
        "mendoza" => [-109, -46, -15, 10],
        "misiones" => [-6, 17, 6, 95],
    ];

    public static function ops(string $world, int $ground): \Generator {
        $light = VanillaBlocks::SEA_LANTERN();
        $positions = match ($world) {
            "hub" => [[-6, -12], [6, -12], [-12, -6], [12, -6], [-12, 6], [12, 6], [-6, 12], [6, 12]],
            "buenos_aires" => array_merge(array_map(static fn(int $z): array => [20, $z], [33, 45, 58, 72, 86, 98, 112, 126, 138]),
                array_map(static fn(int $z): array => [-71, $z], [16, 29, 42, 55, 68, 81, 94])),
            "cordoba" => [[6, 13], [15, 17], [25, 23], [36, 22], [47, 22], [57, 23], [62, 27], [64, 34]],
            "mendoza" => array_map(static fn(int $x): array => [$x, -1], range(-103, -23, 10)),
            "misiones" => array_map(static fn(int $z): array => [-2, $z], range(19, 83, 8)),
        };
        foreach ($positions as [$x, $z]) {
            yield [$x, $ground, $z, $light];
        }
    }
}
