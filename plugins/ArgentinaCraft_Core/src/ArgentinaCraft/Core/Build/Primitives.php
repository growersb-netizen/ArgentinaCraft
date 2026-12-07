<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;

/**
 * Primitivas de construcción. Todas son generadores perezosos de [x, y, z, Block]
 * para que el BuildRunner las aplique por lotes sin saturar la memoria.
 */
final class Primitives {

    private const FONT = [
        'A' => [".###.", "#...#", "#####", "#...#", "#...#"],
        'R' => ["####.", "#...#", "####.", "#..#.", "#...#"],
        'G' => [".####", "#....", "#.###", "#...#", ".###."],
        'E' => ["#####", "#....", "####.", "#....", "#####"],
        'N' => ["#...#", "##..#", "#.#.#", "#..##", "#...#"],
        'T' => ["#####", "..#..", "..#..", "..#..", "..#.."],
        'I' => ["#####", "..#..", "..#..", "..#..", "#####"],
        'C' => [".####", "#....", "#....", "#....", ".####"],
        'F' => ["#####", "#....", "####.", "#....", "#...."],
    ];

    public static function color(string $name): DyeColor {
        /** @var DyeColor $c */
        $c = constant(DyeColor::class . "::" . $name);
        return $c;
    }

    public static function concrete(string $color): Block {
        return VanillaBlocks::CONCRETE()->setColor(self::color($color));
    }

    public static function terracotta(string $color): Block {
        return VanillaBlocks::STAINED_CLAY()->setColor(self::color($color));
    }

    public static function wool(string $color): Block {
        return VanillaBlocks::WOOL()->setColor(self::color($color));
    }

    /** Caja maciza entre dos esquinas (inclusivas). */
    public static function box(int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, Block $b): \Generator {
        for ($x = min($x1, $x2); $x <= max($x1, $x2); $x++) {
            for ($y = min($y1, $y2); $y <= max($y1, $y2); $y++) {
                for ($z = min($z1, $z2); $z <= max($z1, $z2); $z++) {
                    yield [$x, $y, $z, $b];
                }
            }
        }
    }

    /** Cáscara hueca de una caja (paredes, piso y techo). Las ventanas se pintan con $window cada 2 bloques. */
    public static function shell(int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, Block $wall, ?Block $window = null): \Generator {
        $x1m = min($x1, $x2); $x2m = max($x1, $x2);
        $y1m = min($y1, $y2); $y2m = max($y1, $y2);
        $z1m = min($z1, $z2); $z2m = max($z1, $z2);
        for ($x = $x1m; $x <= $x2m; $x++) {
            for ($y = $y1m; $y <= $y2m; $y++) {
                for ($z = $z1m; $z <= $z2m; $z++) {
                    $edgeX = ($x === $x1m || $x === $x2m);
                    $edgeZ = ($z === $z1m || $z === $z2m);
                    $edgeY = ($y === $y1m || $y === $y2m);
                    if (!$edgeX && !$edgeZ && !$edgeY) {
                        continue;
                    }
                    $isWindow = $window !== null && !$edgeY && ($edgeX || $edgeZ)
                        && (($y - $y1m) % 4 === 2 || ($y - $y1m) % 4 === 3) && (($x + $z) % 2 === 0)
                        && !(($edgeX && $edgeZ));
                    yield [$x, $y, $z, $isWindow ? $window : $wall];
                }
            }
        }
    }

    /** Disco horizontal (con hueco opcional) a la altura y. */
    public static function disc(int $cx, int $cz, int $y, int $r, Block $b, int $rInner = -1): \Generator {
        $r2 = $r * $r;
        $ri2 = $rInner >= 0 ? $rInner * $rInner : -1;
        for ($dx = -$r; $dx <= $r; $dx++) {
            for ($dz = -$r; $dz <= $r; $dz++) {
                $d2 = $dx * $dx + $dz * $dz;
                if ($d2 <= $r2 && $d2 > $ri2) {
                    yield [$cx + $dx, $y, $cz + $dz, $b];
                }
            }
        }
    }

    public static function cylinder(int $cx, int $cz, int $y1, int $y2, int $r, Block $b, int $rInner = -1): \Generator {
        for ($y = $y1; $y <= $y2; $y++) {
            yield from self::disc($cx, $cz, $y, $r, $b, $rInner);
        }
    }

    /** Árbol simple: tronco + copa esférica. */
    public static function tree(int $x, int $y, int $z, int $height = 5): \Generator {
        $log = VanillaBlocks::OAK_LOG();
        $leaves = VanillaBlocks::OAK_LEAVES();
        for ($i = 0; $i < $height; $i++) {
            yield [$x, $y + $i, $z, $log];
        }
        $top = $y + $height - 1;
        for ($dx = -2; $dx <= 2; $dx++) {
            for ($dy = -1; $dy <= 2; $dy++) {
                for ($dz = -2; $dz <= 2; $dz++) {
                    if ($dx * $dx + $dz * $dz + $dy * $dy * 2 <= 6 && !($dx === 0 && $dz === 0 && $dy <= 0)) {
                        yield [$x + $dx, $top + $dy, $z + $dz, $leaves];
                    }
                }
            }
        }
    }

    /** Texto en un plano z constante, legible desde +z mirando al norte (x crece hacia la derecha). */
    public static function text(string $text, int $x0, int $y0, int $z, Block $b): \Generator {
        $col = 0;
        foreach (str_split($text) as $ch) {
            if (isset(self::FONT[$ch])) {
                foreach (self::FONT[$ch] as $row => $line) {
                    foreach (str_split($line) as $c => $px) {
                        if ($px === '#') {
                            yield [$x0 + $col + $c, $y0 + (4 - $row), $z, $b];
                        }
                    }
                }
            }
            $col += 6;
        }
    }

    public static function textWidth(string $text): int {
        return strlen($text) * 6 - 1;
    }
}
