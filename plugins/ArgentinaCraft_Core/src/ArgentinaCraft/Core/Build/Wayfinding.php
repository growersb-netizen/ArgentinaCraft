<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;
use pocketmine\color\Color;
use pocketmine\block\tile\Sign;
use pocketmine\block\utils\SignText;
use pocketmine\world\World;

final class Wayfinding {

    /** Agrega señalización sin regenerar los mundos existentes. */
    public static function install(World $world, array $layout): int {
        [$sx, $sz] = $layout["spawn"];
        $y = $world->getSpawnLocation()->getFloorY();
        $signs = [];
        foreach ($layout["portals"] ?? [] as $portal) {
            $side = $portal["axis"] === "x" ? [4, 0] : [0, 4];
            $signs[] = [$portal["x"] + $side[0], $portal["z"] + $side[1], $portal["name"], "Portal"];
        }
        foreach ($layout["kiosks"] ?? [] as $kiosk) {
            $signs[] = [$kiosk["x"], $kiosk["z"] + ($kiosk["z"] < 0 ? 4 : -4), $kiosk["name"], "Tocá el quiosco"];
        }
        if (isset($layout["return_portal"])) {
            $portal = $layout["return_portal"];
            $signs[] = [$portal["x"] + 4, $portal["z"], "Volver al HUB", "Portal"];
        }
        foreach ($layout["landmarks"] ?? [] as $key => $place) {
            [$x, $z] = $place["visit"] ?? [$place["x"], $place["z"]];
            self::markRoute($world, $sx, $sz, $x, $z, $y);
            $signs[] = [$x + 2, $z, $place["name"], str_starts_with($key, "cima_") ? "Subí hasta la cima" : "Parada turística"];
        }

        $count = 0;
        foreach ($signs as [$x, $z, $title, $detail]) {
            foreach ([[0, 0], [0, 1], [0, -1], [1, 0], [-1, 0]] as [$dx, $dz]) {
                if (self::placeSign($world, $x + $dx, $y, $z + $dz, $title, $detail)) {
                    $count++;
                    break;
                }
            }
        }
        return $count;
    }

    public static function markRoute(World $world, int $x, int $z, int $endX, int $endZ, int $y): void {
        $grass = VanillaBlocks::GRASS()->getTypeId();
        $air = VanillaBlocks::AIR()->getTypeId();
        $path = VanillaBlocks::GRASS_PATH();
        while ($x !== $endX || $z !== $endZ) {
            if ($x !== $endX) {
                $x += $endX <=> $x;
            } else {
                $z += $endZ <=> $z;
            }
            if ($world->loadChunk($x >> 4, $z >> 4) !== null
                && $world->getBlockAt($x, $y - 1, $z)->getTypeId() === $grass
                && $world->getBlockAt($x, $y, $z)->getTypeId() === $air
                && $world->getBlockAt($x, $y + 1, $z)->getTypeId() === $air) {
                $world->setBlockAt($x, $y - 1, $z, $path, false);
            }
        }
    }

    public static function placeSign(World $world, int $x, int $y, int $z, string $title, string $detail): bool {
        if ($world->loadChunk($x >> 4, $z >> 4) === null) {
            return false;
        }
        $position = new \pocketmine\math\Vector3($x, $y, $z);
        $lines = self::signLines($title, $detail);
        $legacy = [$title, $detail, "", ""];
        $tile = $world->getTile($position);
        if ($tile instanceof Sign) {
            if (!in_array($tile->getText()->getLines(), [$lines, $legacy], true)) {
                return false;
            }
            self::writeText($tile, $lines);
            return true;
        }
        if ($world->getBlockAt($x, $y, $z)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()
            || !$world->getBlockAt($x, $y - 1, $z)->isSolid()) {
            return false;
        }
        $world->setBlockAt($x, $y, $z, VanillaBlocks::OAK_SIGN(), false);
        $tile = $world->getTile($position);
        if (!$tile instanceof Sign) {
            return false;
        }
        self::writeText($tile, $lines);
        return true;
    }

    /** @return list<string> */
    public static function signLines(string $title, string $detail): array {
        $lines = [];
        foreach ([$title, $detail] as $text) {
            $line = "";
            foreach (explode(" ", $text) as $word) {
                if ($line !== "" && mb_strlen($line . " " . $word) > 13) {
                    $lines[] = $line;
                    $line = "";
                }
                $line = $line === "" ? $word : $line . " " . $word;
            }
            $lines[] = $line;
        }
        return array_pad(array_slice($lines, 0, 4), 4, "");
    }

    private static function writeText(Sign $tile, array $lines): void {
        $text = new SignText($lines, new Color(20, 24, 30), true);
        $tile->setText($text);
        $tile->setBackText($text);
        $tile->setWaxed(true);
    }
}
