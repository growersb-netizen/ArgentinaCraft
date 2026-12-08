<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\World;

final class Workshop {

    public const WORLD = "taller";
    public const MATERIALS = [
        "Q" => "cuarzo liso", "S" => "ladrillos de piedra", "B" => "ladrillos",
        "G" => "vidrio", "O" => "tablones de roble", "F" => "vallas de roble",
    ];

    public static function material(string $key): Block {
        return match ($key) {
            "Q" => VanillaBlocks::SMOOTH_QUARTZ(), "S" => VanillaBlocks::STONE_BRICKS(),
            "B" => VanillaBlocks::BRICKS(), "G" => VanillaBlocks::GLASS(),
            "O" => VanillaBlocks::OAK_PLANKS(), "F" => VanillaBlocks::OAK_FENCE(),
        };
    }

    /** @return array{int,int} Origen dentro de un solo chunk. */
    public static function origin(int $playerSlot, int $modelIndex): array {
        return [4 + 32 * $playerSlot, 5 + 32 * $modelIndex];
    }

    /** @return \Generator<int,array{int,int,string}> x local, altura y símbolo */
    public static function cells(array $model): \Generator {
        $height = count($model["rows"]);
        foreach ($model["rows"] as $rowIndex => $row) {
            foreach (str_split($row) as $x => $key) {
                yield [$x, $height - $rowIndex - 1, $key];
            }
        }
    }

    public static function groundY(World $world, int $x, int $z): ?int {
        $top = $world->getHighestBlockAt($x + 8, $z + 3);
        return $top === null ? null : $top + 1;
    }

    public static function prepare(World $world, int $x, int $y, int $z, array $model): void {
        foreach (self::cells($model) as [$dx, $dy, $key]) {
            if ($key !== ".") {
                $world->setBlockAt($x + $dx, $y + $dy, $z + 5, self::material($key), false);
            }
            if ($dy === 0) {
                $world->setBlockAt($x + $dx, $y - 1, $z, VanillaBlocks::SMOOTH_STONE(), false);
            }
        }
        Wayfinding::placeSign($world, $x - 2, $y, $z + 2, "Taller", "Tocá: opciones");
    }

    /** @return list<string> Informa errores sin modificar el modelo construido. */
    public static function inspect(array $model, \Closure $blockAt): array {
        $errors = [];
        foreach (self::cells($model) as [$dx, $dy, $key]) {
            if ($blockAt($dx, $dy) !== $key) {
                $errors[] = "Columna " . ($dx + 1) . ", altura " . ($dy + 1) . ": " . (self::MATERIALS[$key] ?? "dejá un hueco");
            }
        }
        return $errors;
    }
}
