<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

/** Un circuito se completa pisando los puntos en orden, a la altura del recorrido. */
final class Circuit {

    public static function reaches(array $checkpoint, float $x, float $height, float $z): bool {
        [$cx, $cy, $cz] = $checkpoint;
        return abs($height - $cy) <= 1.25 && hypot($x - $cx - 0.5, $z - $cz - 0.5) <= 1.8;
    }

    /** @return array{int,int,int,int} */
    public static function bounds(array $course): array {
        $points = $course["checkpoints"];
        $points[] = $course["board"];
        return [min(array_column($points, 0)) - 2, min(array_column($points, 2)) - 2,
            max(array_column($points, 0)) + 2, max(array_column($points, 2)) + 2];
    }

    public static function ops(int $ground, array $course): \Generator {
        $trim = Primitives::concrete($course["color"]);
        $last = count($course["checkpoints"]) - 1;
        foreach ($course["checkpoints"] as $index => [$x, $height, $z]) {
            $surface = $ground + $height - 1;
            yield from Primitives::box($x - 1, $surface, $z - 1, $x + 1, $surface, $z + 1, $trim);
            yield [$x, $surface, $z, $index === $last ? VanillaBlocks::GOLD() : VanillaBlocks::SEA_LANTERN()];
        }
    }

    public static function displayTime(int $ms): string {
        return number_format($ms / 1000, 2, ",", "") . " s";
    }
}
