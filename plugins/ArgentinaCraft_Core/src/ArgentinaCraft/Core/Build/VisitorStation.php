<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\World;

final class VisitorStation {

    /** @return array{int,int} Cartel al frente de la entrada. */
    public static function plaque(array $npc): array {
        return [$npc["x"] - 2, $npc["z"] + 3];
    }

    public static function install(World $world, array $npc): bool {
        $x = $npc["x"];
        $z = $npc["z"];
        $y = $world->getSpawnLocation()->getFloorY();
        [$pillar, $roof] = match ($world->getFolderName()) {
            "buenos_aires" => [VanillaBlocks::BRICKS(), "RED"],
            "cordoba" => [VanillaBlocks::COBBLESTONE(), "ORANGE"],
            "mendoza" => [VanillaBlocks::SANDSTONE(), "PURPLE"],
            "misiones" => [VanillaBlocks::OAK_LOG(), "GREEN"],
            default => [VanillaBlocks::SMOOTH_QUARTZ(), "LIGHT_BLUE"],
        };
        $air = VanillaBlocks::AIR()->getTypeId();
        $operations = [];
        $put = static function (int $dx, int $dy, int $dz, Block $block) use (&$operations, $x, $y, $z): void {
            $operations[($x + $dx) . ":" . ($y + $dy) . ":" . ($z + $dz)] = [$x + $dx, $y + $dy, $z + $dz, $block];
        };
        foreach ([-2, 2] as $dx) {
            foreach ([-2, 1] as $dz) {
                for ($h = 0; $h < 4; $h++) {
                    $put($dx, $h, $dz, $pillar);
                }
            }
        }
        for ($dx = -3; $dx <= 3; $dx++) {
            for ($dz = -2; $dz <= 2; $dz++) {
                $trim = abs($dx) === 3 || abs($dz) === 2;
                $put($dx, 4, $dz, Primitives::terracotta($trim ? "WHITE" : $roof));
            }
        }
        $put(0, 4, -1, VanillaBlocks::SEA_LANTERN());
        $put(-1, 0, -2, $pillar);
        $put(0, 0, -2, Primitives::terracotta($roof));
        $put(1, 0, -2, $pillar);
        // Never replace a mismatching block. If an existing build occupies the site, leave it intact.
        foreach ($operations as [$bx, $by, $bz, $block]) {
            if ($world->loadChunk($bx >> 4, $bz >> 4) === null) {
                return false;
            }
            $existing = $world->getBlockAt($bx, $by, $bz);
            if ($existing->getTypeId() !== $air && $existing->getStateId() !== $block->getStateId()) {
                return false;
            }
        }
        foreach ($operations as [$bx, $by, $bz, $block]) {
            $world->setBlockAt($bx, $by, $bz, $block, false);
        }
        [$px, $pz] = self::plaque($npc);
        $name = explode(",", $npc["name"], 2)[0];
        return Wayfinding::placeSign($world, $px, $y, $pz, $name, "Tocá: hablar");
    }
}
