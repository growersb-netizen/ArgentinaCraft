<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Axis;
use pocketmine\math\Facing;

/**
 * El Aconcagua: reemplaza el cono escalonado de Los Andes por una montaña de verdad. Abajo, la precordillera seca
 * (pasto duro, jarillas, piedras); en el medio, roca gris y rojiza; arriba, nieve y un glaciar colgando en la cara norte.
 * Un sendero sube en espiral desde la entrada del parque (al sureste) hasta la cumbre, pasando por el campamento
 * Plaza de Mulas (carpas, refugio y helipuerto). En la cumbre está la cruz de metal y la bandera.
 *
 * Adentro de la montaña están las Minas de Paramillos (la mazmorra de Mendoza), por eso tiene que ser maciza.
 * Coordenadas: x crece al este, z al sur. El cono viejo era de radio 37 en (-60, -45).
 */
final class MendozaAndes {

    public const CX = -60;
    public const CZ = -45;
    public const H = 42;
    public const EAST_LIMIT = -23;
    private const TURNS = 3.0;
    private const START = 0.80;

    private static ?array $trailCache = null;
    private static ?array $campCache = null;

    private static function h(int $x, int $y, int $z): int {
        return crc32("and" . $x . "," . $y . "," . $z) % 1000;
    }

    private static function radius(float $theta): float {
        return 35.0 + 2.0 * sin(2 * $theta + 0.4) + 1.3 * sin(5 * $theta + 2.1) + 0.8 * sin(9 * $theta);
    }

    /** Alto natural de la montaña (sin el campamento). */
    private static function natural(int $x, int $z): float {
        if ($x > self::EAST_LIMIT) {
            return 0.0;
        }
        $dx = $x - self::CX;
        $dz = $z - self::CZ;
        $d = sqrt($dx * $dx + $dz * $dz);
        $r = self::radius(atan2($dz, $dx));
        if ($d >= $r) {
            return 0.0;
        }
        $t = 1 - $d / $r;
        // perfil cóncavo de volcán: laderas largas y una cumbre angosta
        return self::H * (1 - (1 - $t) ** 1.45);
    }

    /** Alto de la montaña (bloques sobre el pasto) en una columna; 0 si no hay montaña. */
    public static function heightAt(int $x, int $z): int {
        $n = self::natural($x, $z);
        if ($n <= 0) {
            return 0;
        }
        [$cx, $cz, $ch] = self::camp();
        $dc = sqrt(($x - $cx) ** 2 + ($z - $cz) ** 2);
        if ($dc < 9) {
            // el campamento es una terraza plana que se funde de a poco con la ladera
            $w = $dc <= 6 ? 0.0 : ($dc - 6) / 3;
            $n = $ch * (1 - $w) + $n * $w;
        }
        return max(1, min(self::H, (int) round($n)));
    }

    /** Punto del sendero en la fracción $u (0 = pie, 1 = cumbre). */
    private static function trailPoint(float $u): array {
        $theta = self::START + $u * self::TURNS * 2 * M_PI;
        $r = (1 - $u) * (self::radius($theta) - 2.5) + $u * 2.0;
        return [self::CX + cos($theta) * $r, self::CZ + sin($theta) * $r];
    }

    /** Centro y alto del campamento Plaza de Mulas: sobre el sendero, a mitad de la subida. */
    public static function camp(): array {
        if (self::$campCache === null) {
            [$x, $z] = self::trailPoint(0.42);
            $x = (int) round($x);
            $z = (int) round($z);
            self::$campCache = [$x, $z, (int) round(self::natural($x, $z))];
        }
        return self::$campCache;
    }

    /** Celdas del sendero (2 de ancho). */
    public static function trail(): array {
        if (self::$trailCache !== null) {
            return self::$trailCache;
        }
        $cells = [];
        $steps = 2600;
        for ($i = 0; $i <= $steps; $i++) {
            [$fx, $fz] = self::trailPoint($i / $steps);
            $x = (int) round($fx);
            $z = (int) round($fz);
            if ($x > self::EAST_LIMIT - 1) {
                continue;
            }
            $cells[$x . "," . $z] = [$x, $z];
            $cells[($x - 1) . "," . $z] = [$x - 1, $z];
            $cells[$x . "," . ($z - 1)] = [$x, $z - 1];
        }
        return self::$trailCache = $cells;
    }

    /** Dónde empieza la subida (para el cartel y el guardaparque). */
    public static function trailStart(): array {
        [$x, $z] = self::trailPoint(0.0);
        return [(int) round($x), (int) round($z)];
    }

    public static function ops(int $g): \Generator {
        $trail = self::trail();
        for ($x = self::CX - 40; $x <= self::EAST_LIMIT + 1; $x++) {
            for ($z = self::CZ - 40; $z <= self::CZ + 40; $z++) {
                $dx = $x - self::CX;
                $dz = $z - self::CZ;
                $d = sqrt($dx * $dx + $dz * $dz);
                if ($d > 40) {
                    continue;
                }
                $h = self::heightAt($x, $z);
                // borrar el cono viejo (capa i con radio 38 - i) y su farol de la punta
                $old = $d <= 0.5 ? 37 : min(36, (int) floor(38 - $d));
                for ($y = $g + max(1, $h + 1); $y <= $g + $old; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
                if ($h <= 0) {
                    if ($d < 40 && self::h($x, 1, $z) < 120) {
                        yield [$x, $g + 1, $z, self::h($x, 2, $z) < 600 ? V::TALL_GRASS() : V::DEAD_BUSH()];
                    }
                    continue;
                }
                for ($y = $g + 1; $y < $g + $h; $y++) {
                    yield [$x, $y, $z, self::rock($x, $y, $z, $g + $h - $y)];
                }
                $onTrail = isset($trail[$x . "," . $z]);
                $theta = atan2($dz, $dx);
                yield [$x, $g + $h, $z, $onTrail ? self::trailSurface($h) : self::surface($x, $z, $h, $theta)];
                if (!$onTrail) {
                    yield from self::decor($x, $g + $h + 1, $z, $h);
                }
            }
        }
        yield from self::trailLights($g, $trail);
        yield from self::campamento($g);
        yield from self::summit($g);
        yield from self::parkGate($g);
    }

    private static function rock(int $x, int $y, int $z, int $depth): Block {
        if ($depth <= 1 && $y < 20) {
            return V::DIRT();
        }
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 90 => V::ANDESITE(),
            $r < 150 => V::GRANITE(),
            $r < 170 => V::GRAVEL(),
            default => V::STONE(),
        };
    }

    private static function trailSurface(int $h): Block {
        return match (true) {
            $h >= 30 => V::SNOW(),
            $h >= 12 => V::GRAVEL(),
            default => V::GRASS_PATH(),
        };
    }

    /** Lo que se ve de la montaña según la altura: precordillera, roca, nieve y el glaciar. */
    private static function surface(int $x, int $z, int $h, float $theta): Block {
        $r = self::h($x, 4, $z);
        // glaciar colgante en la cara norte (z negativa), de la mitad para arriba
        if ($h >= 18 && $theta > -2.25 && $theta < -1.35) {
            return $r < 160 ? V::BLUE_ICE() : V::PACKED_ICE();
        }
        if ($h >= 31 || ($h >= 26 && $r < 650)) {
            return $r < 70 ? V::PACKED_ICE() : V::SNOW();
        }
        if ($h >= 13) {
            return match (true) {
                $r < 300 => V::STONE(),
                $r < 520 => V::ANDESITE(),
                $r < 700 => V::GRANITE(),
                $r < 800 => V::GRAVEL(),
                default => $h < 20 ? V::DIRT() : V::STONE(),
            };
        }
        return match (true) {
            $r < 140 => V::GRAVEL(),
            $r < 230 => V::DIRT(),
            $r < 290 => V::ANDESITE(),
            default => V::GRASS(),
        };
    }

    /** Jarillas, coirones, piedras y nieve suelta. */
    private static function decor(int $x, int $y, int $z, int $h): \Generator {
        $r = self::h($x, 7, $z);
        if ($h >= 26) {
            if ($r < 120) {
                yield [$x, $y, $z, V::SNOW_LAYER()];
            }
            return;
        }
        if ($h >= 13) {
            if ($r < 25) {
                yield [$x, $y, $z, $r % 2 === 0 ? V::COBBLESTONE() : V::ANDESITE()];
            } elseif ($r < 45) {
                yield [$x, $y, $z, V::DEAD_BUSH()];
            }
            return;
        }
        if ($r < 18) {
            // jarilla: mata verde oscura y baja
            yield [$x, $y, $z, V::AZALEA_LEAVES()->setNoDecay(true)];
            if ($r < 6) {
                yield [$x, $y + 1, $z, V::AZALEA_LEAVES()->setNoDecay(true)];
            }
        } elseif ($r < 30) {
            yield [$x, $y, $z, V::COBBLESTONE()];
        } elseif ($r < 110) {
            yield [$x, $y, $z, V::TALL_GRASS()];
        } elseif ($r < 150) {
            yield [$x, $y, $z, V::DEAD_BUSH()];
        } elseif ($r < 156) {
            yield [$x, $y, $z, V::DANDELION()];
        }
    }

    /** Pircas con farol al costado de afuera del sendero. */
    private static function trailLights(int $g, array $trail): \Generator {
        $i = 0;
        foreach ($trail as [$x, $z]) {
            if (++$i % 60 !== 0) {
                continue;
            }
            $dx = $x - self::CX;
            $dz = $z - self::CZ;
            $len = max(1.0, sqrt($dx * $dx + $dz * $dz));
            $px = (int) round($x + $dx / $len * 1.8);
            $pz = (int) round($z + $dz / $len * 1.8);
            if (isset($trail[$px . "," . $pz]) || $px > self::EAST_LIMIT) {
                continue;
            }
            $h = self::heightAt($px, $pz);
            if ($h <= 0) {
                continue;
            }
            yield [$px, $g + $h + 1, $pz, V::COBBLESTONE_WALL()];
            yield [$px, $g + $h + 2, $pz, V::LANTERN()];
        }
    }

    /** Plaza de Mulas: carpas de colores, el refugio, el helipuerto y la bandera. */
    private static function campamento(int $g): \Generator {
        [$cx, $cz, $ch] = self::camp();
        $y = $g + $ch;
        $trail = self::trail();
        // piso de la terraza: piedra pisada
        for ($x = $cx - 6; $x <= $cx + 6; $x++) {
            for ($z = $cz - 6; $z <= $cz + 6; $z++) {
                if (($x - $cx) ** 2 + ($z - $cz) ** 2 > 36 || $x > self::EAST_LIMIT) {
                    continue;
                }
                yield [$x, $y, $z, isset($trail[$x . "," . $z]) ? V::GRAVEL() : (self::h($x, 31, $z) < 300 ? V::GRAVEL() : V::DIRT())];
                for ($k = 1; $k <= 4; $k++) {
                    yield [$x, $y + $k, $z, V::AIR()];
                }
            }
        }
        // las carpas, fuera del sendero
        $spots = [[-4, -3, DyeColor::ORANGE], [-4, 2, DyeColor::YELLOW], [3, -4, DyeColor::RED], [4, 2, DyeColor::LIGHT_BLUE]];
        foreach ($spots as [$a, $b, $color]) {
            $tx = $cx + $a;
            $tz = $cz + $b;
            if (self::tentBlocked($tx, $tz, $trail)) {
                continue;
            }
            yield from self::tent($tx, $y + 1, $tz, $color);
        }
        // helipuerto: una H blanca sobre piedra lisa
        $hx = $cx;
        $hz = $cz;
        if (!isset($trail[$hx . "," . $hz])) {
            foreach ([[-1, -1], [-1, 0], [-1, 1], [0, 0], [1, -1], [1, 0], [1, 1]] as [$a, $b]) {
                yield [$hx + $a, $y, $hz + $b, BaKit::concrete(DyeColor::WHITE)];
            }
        }
        // bandera y farol
        yield from BaKit::flagpole($cx + 5, $y + 1, $cz, 5, 4);
        yield [$cx - 5, $y + 1, $cz, V::COBBLESTONE_WALL()];
        yield [$cx - 5, $y + 2, $cz, V::LANTERN()];
        yield [$cx, $y + 1, $cz + 5, V::CAMPFIRE()];
    }

    private static function tentBlocked(int $x, int $z, array $trail): bool {
        for ($a = -1; $a <= 1; $a++) {
            for ($b = -1; $b <= 2; $b++) {
                if (isset($trail[($x + $a) . "," . ($z + $b)])) {
                    return true;
                }
            }
        }
        return false;
    }

    /** Carpa canadiense: dos aguas de lana, entrada abierta al sur. */
    private static function tent(int $x, int $y, int $z, DyeColor $color): \Generator {
        $w = BaKit::wool($color);
        for ($dz = 0; $dz <= 2; $dz++) {
            yield [$x - 1, $y, $z + $dz, $w];
            yield [$x + 1, $y, $z + $dz, $w];
            yield [$x, $y + 1, $z + $dz, $w];
        }
        yield [$x, $y, $z, $w];
        yield [$x, $y, $z + 1, BaKit::carpet(DyeColor::BROWN)];
        yield [$x, $y, $z + 2, V::AIR()];
    }

    /** Cumbre: la cruz de metal, la bandera, la pirca y la caja con el libro de cumbre. */
    private static function summit(int $g): \Generator {
        $top = $g + self::heightAt(self::CX, self::CZ);
        for ($a = -2; $a <= 2; $a++) {
            for ($b = -2; $b <= 2; $b++) {
                yield [self::CX + $a, $top, self::CZ + $b, abs($a) + abs($b) <= 2 ? V::SNOW() : V::PACKED_ICE()];
                for ($k = 1; $k <= 3; $k++) {
                    yield [self::CX + $a, $top + $k, self::CZ + $b, V::AIR()];
                }
            }
        }
        // la cruz de aluminio
        $x = self::CX;
        $z = self::CZ - 2;
        for ($y = $top + 1; $y <= $top + 5; $y++) {
            yield [$x, $y, $z, V::IRON_BARS()];
        }
        foreach ([-1, 1] as $a) {
            yield [$x + $a, $top + 4, $z, V::IRON_BARS()];
        }
        yield [$x, $top + 6, $z, V::IRON()];
        // pirca y libro de cumbre
        yield [self::CX - 2, $top + 1, self::CZ + 1, V::COBBLESTONE()];
        yield [self::CX - 2, $top + 2, self::CZ + 1, V::COBBLESTONE_WALL()];
        yield [self::CX - 1, $top + 1, self::CZ + 2, V::CHEST()->setFacing(Facing::NORTH)];
        yield from BaKit::flagpole(self::CX + 2, $top + 1, self::CZ - 1, 5, 4);
    }

    /** Portada del Parque Provincial Aconcagua donde empieza el sendero, con la casilla del guardaparque. */
    private static function parkGate(int $g): \Generator {
        [$sx, $sz] = self::trailStart();
        // arco de troncos sobre el sendero, mirando al sureste
        $gx = $sx + 3;
        $gz = $sz + 3;
        foreach ([[$gx - 2, $gz], [$gx + 2, $gz]] as [$x, $z]) {
            for ($y = $g + 1; $y <= $g + 4; $y++) {
                yield [$x, $y, $z, V::SPRUCE_LOG()];
            }
        }
        for ($x = $gx - 2; $x <= $gx + 2; $x++) {
            yield [$x, $g + 5, $gz, V::SPRUCE_LOG()->setAxis(Axis::X)];
        }
        yield [$gx, $g + 6, $gz, V::LANTERN()];
        // el sendero sigue de la portada hasta la montaña
        for ($k = 0; $k <= 4; $k++) {
            foreach ([-1, 0, 1] as $a) {
                if (self::heightAt($gx + $a - $k, $gz - $k) === 0) {
                    yield [$gx + $a - $k, $g, $gz - $k, V::GRASS_PATH()];
                }
            }
        }
        // casilla del guardaparque
        $bx = $gx + 4;
        $bz = $gz - 3;
        yield from BaKit::box($bx, $g + 1, $bz, $bx + 3, $g + 3, $bz + 3, V::SPRUCE_PLANKS());
        yield from BaKit::air($bx + 1, $g + 1, $bz + 1, $bx + 2, $g + 2, $bz + 2);
        yield from BaKit::box($bx - 1, $g + 4, $bz - 1, $bx + 4, $g + 4, $bz + 4, V::SPRUCE_SLAB());
        yield [$bx, $g + 1, $bz + 1, V::AIR()];
        yield [$bx, $g + 2, $bz + 1, V::AIR()];
        yield [$bx + 3, $g + 2, $bz + 2, V::GLASS_PANE()];
        yield [$bx + 2, $g + 1, $bz + 2, V::BARREL()];
        yield [$bx + 1, $g + 3, $bz + 1, BaKit::hanging()];
    }
}
