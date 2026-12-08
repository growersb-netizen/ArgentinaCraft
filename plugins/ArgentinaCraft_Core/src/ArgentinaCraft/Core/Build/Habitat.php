<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;
use pocketmine\world\World;

final class Habitat {

    public const ANIMAL_OFFSETS = [[-1, 0], [1, 1], [0, -2]];

    /** Enriquece los bordes del claro y deja libre el espacio para circular y observar. */
    public static function decorate(World $world, int $x, int $y, int $z, string $terrain): void {
        $palette = match ($terrain) {
            "forest" => [VanillaBlocks::FERN(), VanillaBlocks::BLUE_ORCHID()],
            "dry" => [VanillaBlocks::DEAD_BUSH(), VanillaBlocks::DEAD_BUSH()],
            "meadow" => [VanillaBlocks::AZURE_BLUET(), VanillaBlocks::POPPY()],
            default => [VanillaBlocks::DANDELION(), VanillaBlocks::POPPY()],
        };
        $grass = VanillaBlocks::GRASS()->getTypeId();
        $air = VanillaBlocks::AIR()->getTypeId();
        foreach ([[-4, -3], [-4, 2], [-3, 4], [2, 4], [4, 2], [4, -2], [2, -4], [-1, -4]] as $i => [$dx, $dz]) {
            $bx = $x + $dx;
            $bz = $z + $dz;
            if ($world->loadChunk($bx >> 4, $bz >> 4) === null
                || $world->getBlockAt($bx, $y - 1, $bz)->getTypeId() !== $grass
                || $world->getBlockAt($bx, $y, $bz)->getTypeId() !== $air) {
                continue;
            }
            if ($terrain === "dry") {
                $world->setBlockAt($bx, $y - 1, $bz, VanillaBlocks::SAND(), false);
            }
            $world->setBlockAt($bx, $y, $bz, $palette[$i % count($palette)], false);
        }
    }
}
