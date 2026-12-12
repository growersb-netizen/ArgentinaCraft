<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Axis;
use pocketmine\math\Facing;

/**
 * Las Sierras de Córdoba: reemplaza el cono escalonado por un cerro de verdad, con laderas
 * irregulares de pasto y roca, un sendero en espiral que sube hasta la cumbre (iluminado),
 * algarrobos y espinillos, piedras sueltas y una cruz con banco en la cima, como los cerros de las sierras chicas.
 *
 * El cerro queda al oeste de x = -22 para no tapar el mirador viejo ni el camino que llega a él.
 */
final class CordobaSierras {

    public const CX = -45;
    public const CZ = -45;
    public const H = 19;
    public const EAST_LIMIT = -22;

    private static function h(int $x, int $y, int $z): int {
        return crc32("sie" . $x . "," . $y . "," . $z) % 1000;
    }

    private static function radius(float $theta): float {
        return 21.5 + 1.5 * sin(3 * $theta + 0.5) + 1.0 * sin(5 * $theta + 1.3);
    }

    /** Alto del cerro (bloques sobre el pasto) en una columna; 0 si no hay cerro. */
    public static function heightAt(int $x, int $z): int {
        if ($x > self::EAST_LIMIT) {
            return 0;
        }
        $dx = $x - self::CX;
        $dz = $z - self::CZ;
        $d = sqrt($dx * $dx + $dz * $dz);
        $r = self::radius(atan2($dz, $dx));
        if ($d >= $r) {
            return 0;
        }
        // perfil redondeado: más empinado abajo, cumbre ancha
        $t = 1 - $d / $r;
        $h = (int) round(self::H * (1 - (1 - $t) ** 1.6));
        return max(0, min(self::H, $h));
    }

    /** El sendero: espiral que arranca en el este (al pie) y termina en la cumbre. */
    private static function trail(): array {
        $cells = [];
        $turns = 2.3;
        $steps = 900;
        for ($i = 0; $i <= $steps; $i++) {
            $u = $i / $steps;
            $theta = 0.0 + $u * $turns * 2 * M_PI;
            $r = (1 - $u) * (self::radius($theta) - 1.5) + $u * 2.5;
            $x = (int) round(self::CX + cos($theta) * $r);
            $z = (int) round(self::CZ + sin($theta) * $r);
            if ($x > self::EAST_LIMIT - 1) {
                continue;
            }
            $cells[$x . "," . $z] = [$x, $z];
            // el sendero tiene 2 de ancho
            $cells[($x - 1) . "," . $z] = [$x - 1, $z];
        }
        return $cells;
    }

    public static function ops(int $g): \Generator {
        $trail = self::trail();
        // alto del sendero: nunca sube más de 1 bloque por paso (para que se camine sin saltar paredes)
        for ($x = self::CX - 26; $x <= self::EAST_LIMIT; $x++) {
            for ($z = self::CZ - 26; $z <= self::CZ + 26; $z++) {
                $dx = $x - self::CX;
                $dz = $z - self::CZ;
                $d = sqrt($dx * $dx + $dz * $dz);
                if ($d > 23) {
                    continue;
                }
                $h = self::heightAt($x, $z);
                // borrar el cono viejo (capa i con radio 22 - i, y el farol de la punta)
                $old = min(21, (int) floor(22 - $d));
                for ($y = $g + max(1, $h + 1); $y <= $g + $old; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
                if ($h <= 0) {
                    if ($d < 23 && self::h($x, 1, $z) < 200) {
                        yield [$x, $g + 1, $z, self::h($x, 2, $z) < 500 ? V::TALL_GRASS() : V::FERN()];
                    }
                    continue;
                }
                $onTrail = isset($trail[$x . "," . $z]);
                for ($y = $g + 1; $y < $g + $h; $y++) {
                    $top = $g + $h - $y;
                    yield [$x, $y, $z, $top <= 2 ? V::DIRT() : (self::h($x, $y, $z) < 120 ? V::ANDESITE() : V::STONE())];
                }
                $rocky = $h >= 14 && self::h($x, 3, $z) < 350;
                $surface = match (true) {
                    $onTrail => V::GRASS_PATH(),
                    $rocky => self::h($x, 4, $z) < 500 ? V::STONE() : V::ANDESITE(),
                    self::h($x, 5, $z) < 60 => V::DIRT(),
                    default => V::GRASS(),
                };
                yield [$x, $g + $h, $z, $surface];
                if ($onTrail) {
                    continue;
                }
                yield from self::decor($x, $g + $h + 1, $z, $h);
            }
        }
        yield from self::trailLights($g, $trail);
        yield from self::summit($g);
        yield from self::foot($g);
    }

    /** Pastos, flores, piedras y árboles de las sierras. */
    private static function decor(int $x, int $y, int $z, int $h): \Generator {
        $r = self::h($x, 7, $z);
        if ($r < 14 && $h < 15) {
            // algarrobo: tronco torcido y copa ancha y chata
            yield from BaKit::roundTree($x, $y, $z, 3 + $r % 2, V::ACACIA_LOG(), V::ACACIA_LEAVES()->setNoDecay(true), 2);
        } elseif ($r < 20 && $h < 12) {
            // espinillo (aromito): arbolito bajo con flor amarilla
            yield [$x, $y, $z, V::OAK_LOG()];
            yield [$x, $y + 1, $z, V::FLOWERING_AZALEA_LEAVES()->setNoDecay(true)];
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$a, $b]) {
                yield [$x + $a, $y + 1, $z + $b, V::AZALEA_LEAVES()->setNoDecay(true)];
            }
        } elseif ($r < 32) {
            yield [$x, $y, $z, self::h($x, 8, $z) < 500 ? V::COBBLESTONE() : V::MOSSY_COBBLESTONE()];
        } elseif ($r < 150) {
            yield [$x, $y, $z, V::TALL_GRASS()];
        } elseif ($r < 190) {
            yield [$x, $y, $z, V::FERN()];
        } elseif ($r < 205) {
            yield [$x, $y, $z, match ($r % 3) { 0 => V::DANDELION(), 1 => V::CORNFLOWER(), default => V::OXEYE_DAISY() }];
        }
    }

    /** Postes con farol cada tanto a lo largo del sendero. */
    private static function trailLights(int $g, array $trail): \Generator {
        $i = 0;
        foreach ($trail as [$x, $z]) {
            if (++$i % 46 !== 0) {
                continue;
            }
            // al costado de afuera del sendero
            $dx = $x - self::CX;
            $dz = $z - self::CZ;
            $len = max(1.0, sqrt($dx * $dx + $dz * $dz));
            $px = (int) round($x + $dx / $len * 1.6);
            $pz = (int) round($z + $dz / $len * 1.6);
            if (isset($trail[$px . "," . $pz]) || $px > self::EAST_LIMIT) {
                continue;
            }
            $h = self::heightAt($px, $pz);
            if ($h <= 0) {
                continue;
            }
            yield [$px, $g + $h + 1, $pz, V::SPRUCE_FENCE()];
            yield [$px, $g + $h + 2, $pz, V::LANTERN()];
        }
    }

    /** La cumbre: cruz de madera, banco para mirar y un fogón de piedra. */
    private static function summit(int $g): \Generator {
        $top = $g + self::H;
        foreach ([[0, 0], [1, 0], [-1, 0], [0, 1], [0, -1], [1, 1], [-1, -1], [1, -1], [-1, 1]] as [$a, $b]) {
            yield [self::CX + $a, $top, self::CZ + $b, V::STONE_BRICKS()];
            yield [self::CX + $a, $top + 1, self::CZ + $b, V::AIR()];
        }
        // cruz
        $x = self::CX;
        $z = self::CZ - 2;
        for ($y = $top + 1; $y <= $top + 6; $y++) {
            yield [$x, $y, $z, V::BIRCH_LOG()];
        }
        foreach ([-1, 1] as $a) {
            yield [$x + $a, $top + 5, $z, V::BIRCH_LOG()->setAxis(Axis::X)];
        }
        yield [$x, $top + 7, $z, V::SEA_LANTERN()];
        // banco mirando al lago
        yield from BaKit::bench(self::CX + 2, $top + 1, self::CZ + 1, false, Facing::WEST);
        yield [self::CX - 2, $top + 1, self::CZ + 2, V::CAMPFIRE()];
        yield [self::CX - 2, $top + 1, self::CZ, V::COBBLESTONE_WALL()];
        yield [self::CX - 2, $top + 2, self::CZ, V::LANTERN()];
        // bandera argentina flameando en la cumbre
        yield from BaKit::flagpole(self::CX + 2, $top + 1, self::CZ - 2, 5, 4);
    }

    /** Al pie: cartel del sendero y portón de troncos donde empieza la subida. */
    private static function foot(int $g): \Generator {
        $x = self::EAST_LIMIT - 1;
        foreach ([-47, -43] as $z) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                yield [$x, $y, $z, V::SPRUCE_LOG()];
            }
        }
        for ($z = -47; $z <= -43; $z++) {
            yield [$x, $g + 4, $z, V::SPRUCE_LOG()->setAxis(Axis::Z)];
        }
        yield [$x, $g + 5, -45, V::LANTERN()];
    }

    /** Dónde empieza el sendero, para el cartel. */
    public static function trailStart(): array {
        return [self::EAST_LIMIT, self::CZ];
    }
}
