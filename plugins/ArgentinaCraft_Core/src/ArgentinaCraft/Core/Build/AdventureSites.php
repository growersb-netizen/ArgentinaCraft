<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks;

final class AdventureSites {

    public const RESERVE = [176, -16, 218, 15];
    public const PARK = [176, -16, 310, 94];
    public const RESIDENTS = [[184, -8], [196, 0], [185, 9]];
    public const CAVE_LIGHTS = [[202, 0], [206, 0], [210, 0], [214, 0]];
    public const BOARDS = [
        "cave" => [200, 2, "Carrito minero"],
        "coaster" => [229, 5, "Montaña rusa"],
        "ghost" => [268, 6, "Tren fantasma"],
        "wheel" => [242, 39, "Vuelta al mundo"],
        "carousel" => [273, 42, "Calesita"],
        "kart" => [232, 61, "Kartings"],
    ];
    public const SCARES = [[276, 1, 16, "zombie"], [291, 1, 23, "skeleton"], [280, 1, 29, "creeper"]];

    public static function village(string $province, int $g): \Generator {
        $walls = match ($province) {
            "buenos_aires" => VanillaBlocks::BRICKS(),
            "cordoba" => VanillaBlocks::COBBLESTONE(),
            "mendoza" => VanillaBlocks::MUD_BRICKS(),
            default => VanillaBlocks::JUNGLE_PLANKS(),
        };
        yield from Primitives::box(176,$g,-2,200,$g,2,VanillaBlocks::GRASS_PATH());
        foreach ([[184,-10], [192,-10], [184,9], [192,9]] as [$x,$z]) {
            $face = $z < 0 ? $z + 3 : $z - 3;
            yield from Primitives::box($x,$g,min($face,0),$x,$g,max($face,0),VanillaBlocks::GRASS_PATH());
            yield from Primitives::shell($x-3,$g,$z-3,$x+3,$g+5,$z+3,$walls,VanillaBlocks::GLASS());
            yield from Primitives::box($x,$g+1,$face,$x,$g+2,$face,VanillaBlocks::AIR());
            yield [$x-2,$g+1,$z,VanillaBlocks::CRAFTING_TABLE()];
            yield [$x+2,$g+1,$z,VanillaBlocks::BARREL()];
            yield [$x,$g+1,$z,VanillaBlocks::SEA_LANTERN()];
            for ($s = 0; $s < 3; $s++) {
                yield from Primitives::box($x-4+$s,$g+5+$s,$z-4,$x+4-$s,$g+5+$s,$z+4,VanillaBlocks::SPRUCE_PLANKS());
            }
        }
        yield from Primitives::disc(180,8,$g,3,VanillaBlocks::STONE_BRICKS());
        yield from Primitives::disc(180,8,$g,1,VanillaBlocks::WATER());
        yield [178,$g+1,0,VanillaBlocks::SEA_LANTERN()];

        yield from Primitives::shell(200,$g,-4,217,$g+5,4,VanillaBlocks::STONE());
        yield from Primitives::box(200,$g+1,-2,200,$g+4,2,VanillaBlocks::AIR());
        yield from Primitives::box(217,$g+1,-2,217,$g+4,2,VanillaBlocks::AIR());
        for ($x = 200; $x <= 217; $x++) {
            yield [$x,$g+1,0,VanillaBlocks::RAIL()->setShape(1)];
            if ($x % 3 === 0) {
                yield [$x,$g+2,-4,VanillaBlocks::COAL_ORE()];
                yield [$x,$g+2,4,VanillaBlocks::COPPER_ORE()];
            }
        }
        foreach (self::CAVE_LIGHTS as [$x,$z]) {
            yield [$x,$g+5,$z,VanillaBlocks::REDSTONE_LAMP()];
        }
        yield [201,$g+1,2,VanillaBlocks::LEVER()];
        yield [216,$g+1,2,VanillaBlocks::LEVER()];
    }

    public static function park(int $g): \Generator {
        $path = VanillaBlocks::SMOOTH_STONE();
        yield from Primitives::box(176,$g,16,225,$g,16,$path);
        yield from Primitives::box(224,$g,5,232,$g,62,$path);
        yield from Primitives::box(229,$g,35,274,$g,42,$path);
        yield from Primitives::box(266,$g,5,270,$g,35,$path);
        yield from Primitives::box(240,$g,41,244,$g,49,$path);
        yield from Primitives::box(242,$g,47,257,$g,50,$path);
        foreach ([224, 231] as $x) {
            yield from Primitives::box($x,$g+1,16,$x,$g+6,16,Primitives::concrete("LIGHT_BLUE"));
        }
        yield from Primitives::box(224,$g+6,16,231,$g+6,16,Primitives::concrete("LIGHT_BLUE"));
        foreach ([226, 228, 230] as $x) {
            yield [$x,$g+6,16,VanillaBlocks::SEA_LANTERN()];
        }
        foreach ([8,18,28,38,48,58] as $z) {
            yield from Primitives::box(225,$g+1,$z,225,$g+3,$z,VanillaBlocks::OAK_FENCE());
            yield [225,$g+4,$z,VanillaBlocks::SEA_LANTERN()];
        }
        $coaster = self::route("coaster");
        foreach ($coaster as $i => [$x,$y,$z]) {
            yield from Primitives::box($x,$g,$z,$x,$g+$y-1,$z,VanillaBlocks::IRON_BARS());
            yield [$x,$g+$y,$z,Primitives::concrete("RED")];
            [$nextX] = $coaster[min($i+1,count($coaster)-1)];
            yield [$x,$g+$y+1,$z,VanillaBlocks::RAIL()->setShape($nextX === $x ? 0 : 1)];
        }
        yield from Primitives::box(230,$g+1,5,231,$g+1,8,$path);
        yield from Primitives::shell(266,$g,8,301,$g+7,33,VanillaBlocks::DEEPSLATE_BRICKS());
        yield from Primitives::box(267,$g+1,8,271,$g+4,8,VanillaBlocks::AIR());
        yield from Primitives::box(278,$g+1,8,282,$g+4,8,VanillaBlocks::AIR());
        $ghost = self::route("ghost");
        foreach ($ghost as $i => [$x,$y,$z]) {
            yield [$x,$g,$z,Primitives::concrete("PURPLE")];
            [$nextX] = $ghost[min($i+1,count($ghost)-1)];
            yield [$x,$g+1,$z,VanillaBlocks::RAIL()->setShape($nextX === $x ? 0 : 1)];
        }
        foreach (self::SCARES as [$x,$y,$z]) {
            yield [$x,$g+5,$z,VanillaBlocks::SOUL_LANTERN()];
        }
        yield from Primitives::disc(257,49,$g+1,10,Primitives::concrete("LIGHT_BLUE"));
        yield from Primitives::box(250,$g+1,49,264,$g+1,49,$path);
        yield from Primitives::box(257,$g+1,50,257,$g+12,50,VanillaBlocks::IRON());
        foreach (self::route("wheel") as [$x,$y,$z]) {
            yield [(int) round($x),$g+(int) round($y),$z-1,Primitives::concrete("YELLOW")];
        }
        yield from Primitives::disc(282,45,$g,8,Primitives::concrete("MAGENTA"));
        yield from Primitives::disc(282,45,$g+6,8,Primitives::wool("PINK"));
        yield from Primitives::disc(282,45,$g+7,5,Primitives::wool("WHITE"));
        yield from Primitives::box(282,$g+1,45,282,$g+5,45,VanillaBlocks::QUARTZ_PILLAR());
        foreach ([[277,40], [287,40], [277,50], [287,50]] as [$x,$z]) {
            yield from Primitives::box($x,$g+1,$z,$x,$g+5,$z,VanillaBlocks::OAK_FENCE());
            yield [$x,$g+5,$z,VanillaBlocks::SEA_LANTERN()];
        }
        foreach (self::route("kart") as [$x,$y,$z]) {
            yield from Primitives::box($x-2,$g,$z-2,$x+2,$g,$z+2,Primitives::concrete("GRAY"));
            yield [$x,$g,$z,Primitives::concrete("WHITE")];
        }
    }

    /** Consecutive points share full-length segments; heights are relative to the world's ground. */
    public static function route(string $ride): array {
        return match ($ride) {
            "cave" => [[200,1,0],[216,1,0],[218,1,0],[216,1,0],[200,1,0]],
            "coaster" => self::line([[231,1,8],[231,10,18],[231,13,29],[245,13,29],[245,3,22],[245,7,15],[245,2,8],[231,1,8]]),
            "ghost" => self::line([[269,1,7],[269,1,16],[282,1,16],[282,1,23],[297,1,23],[297,1,29],[280,1,29],[280,1,7]]),
            "wheel" => self::circle(257,12,49,10,true),
            "carousel" => self::circle(282,1,45,5,false),
            "mina" => Castle::rideRoute(),
            "kart" => self::line([[235,1,63],[297,1,63],[303,1,69],[303,1,82],[297,1,88],[239,1,88],[233,1,82],[233,1,66],[235,1,63]]),
        };
    }

    public static function line(array $corners): array {
        $points = [array_shift($corners)];
        foreach ($corners as $end) {
            [$x,$y,$z] = $points[array_key_last($points)];
            $steps = max(abs($end[0]-$x),abs($end[1]-$y),abs($end[2]-$z));
            for ($i=1; $i <= $steps; $i++) {
                $points[] = [(int) round($x+($end[0]-$x)*$i/$steps), (int) round($y+($end[1]-$y)*$i/$steps),
                    (int) round($z+($end[2]-$z)*$i/$steps)];
            }
        }
        return $points;
    }

    private static function circle(int $x, int $y, int $z, int $radius, bool $vertical): array {
        $points = [];
        for ($i=0; $i <= 48; $i++) {
            $angle = $i * M_PI / 24;
            $side = sin($angle) * $radius;
            $other = -cos($angle) * $radius;
            $points[] = [$x+$side,$vertical ? $y+$other : $y,$vertical ? $z : $z+$other];
        }
        return $points;
    }
}
