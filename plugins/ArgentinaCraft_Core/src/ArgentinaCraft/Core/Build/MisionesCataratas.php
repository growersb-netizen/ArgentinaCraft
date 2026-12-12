<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * Las Cataratas del Iguazú: una herradura de roca basáltica de 16 bloques de alto con saltos de agua alrededor,
 * la Garganta del Diablo al fondo (un hueco redondo donde el agua cae por todos lados), el pozo de agua abajo
 * con la Isla San Martín y el arcoíris, y las pasarelas:
 * - Paseo Inferior: por la orilla oeste, pegado a la roca, hasta la cueva detrás de la cascada (la mazmorra).
 * - Pasarela central: sale del mirador del circuito y entra al pozo hasta un balcón frente a los saltos.
 * - Paseo Superior: escalera por el lado este, sendero arriba de la herradura y el balcón de la Garganta.
 * La cara de afuera de la herradura baja en escalones de a uno: se puede subir y bajar caminando por cualquier lado.
 *
 * Coordenadas: x crece al este, z al sur. La herradura abre hacia el norte, donde está el mirador del circuito.
 */
final class MisionesCataratas {

    public const CX = 0;
    public const CZ = 124;
    /** Radio del pozo (adentro de la herradura) y de la parte alta. */
    public const RI = 22;
    public const RO = 34;
    public const TOP = 16;
    /** La Garganta del Diablo: hueco redondo al fondo. */
    public const THROAT_X = 0;
    public const THROAT_Z = 146;
    private const THROAT_R2 = 56;
    /** Zona que arma este archivo. */
    public const X1 = -54;
    public const Z1 = 98;
    public const X2 = 54;
    public const Z2 = 182;
    public const RAINBOW_Z = 130;
    public const ISLAND = [12, 126];
    /** Escalera del Paseo Superior (lado este) y balcón de la Garganta. */
    public const STAIRS_Z = [123, 125];
    public const BALCONY = [-5, 149, 5, 153];

    /** @var array<string, int> */
    private static array $heights = [];

    private static function h(int $x, int $y, int $z): int {
        return crc32("igz" . $x . "," . $y . "," . $z) % 1000;
    }

    private static function dist(int $x, int $z): float {
        return sqrt(($x - self::CX) ** 2 + ($z - self::CZ) ** 2);
    }

    public static function isIsland(int $x, int $z): bool {
        return ($x - self::ISLAND[0]) ** 2 + ($z - self::ISLAND[1]) ** 2 <= 9;
    }

    public static function inThroat(int $x, int $z): bool {
        return ($x - self::THROAT_X) ** 2 + ($z - self::THROAT_Z) ** 2 <= self::THROAT_R2;
    }

    /** ¿Es agua del pozo (abajo de los saltos)? */
    public static function isBasin(int $x, int $z): bool {
        if ($z < self::Z1 || $x < self::X1 || $x > self::X2 || $z > self::Z2) {
            return false;
        }
        if (self::isIsland($x, $z)) {
            return false;
        }
        if (self::dist($x, $z) < self::RI) {
            return true;
        }
        if ($z <= 104 && abs($x) <= 19) {
            return true;
        }
        return self::inThroat($x, $z);
    }

    /** Borde oeste del pozo en la fila z (la x más chica que es agua). */
    private static function westEdge(int $z): int {
        if ($z <= 104) {
            return -19;
        }
        for ($x = -self::RI; $x <= 0; $x++) {
            if (self::dist($x, $z) < self::RI) {
                return $x;
            }
        }
        return 0;
    }

    /** El Paseo Inferior: tres bloques de tablones al ras del agua, pegados a la roca del oeste. */
    public static function isWestWalk(int $x, int $z): bool {
        if ($z < self::Z1 || $z > 126) {
            return false;
        }
        $e = self::westEdge($z);
        $p = $z > self::Z1 ? self::westEdge($z - 1) : $e;
        return $x >= min($e, $p) && $x <= max($e, $p) + 2;
    }

    /** La pasarela central y su balcón. */
    public static function isCenterWalk(int $x, int $z): bool {
        return ($z >= self::Z1 && $z <= 113 && abs($x) <= 1) || ($z >= 114 && $z <= 118 && abs($x) <= 6);
    }

    /** Alto del terreno sobre el pasto (0 = al ras). En el pozo es 0. */
    public static function heightAt(int $x, int $z): int {
        $k = $x . "," . $z;
        if (isset(self::$heights[$k])) {
            return self::$heights[$k];
        }
        $h = 0;
        if (!self::isBasin($x, $z) && !self::isWestWalk($x, $z) && !self::isIsland($x, $z)
            && $z >= self::Z1 && $z <= self::Z2 && $x >= self::X1 && $x <= self::X2) {
            $d = self::dist($x, $z);
            if ($d >= self::RI && $z >= 105) {
                $h = min(self::TOP - max(0, (int) floor($d - self::RO)), $z - 104);
            }
            $h = max(0, $h, CuevasPombero::coverAt($x, $z));
        }
        return self::$heights[$k] = $h;
    }

    /** Ángulo alrededor del centro: 0 = este, 90 = el fondo (sur), 180 = oeste. */
    private static function angle(int $x, int $z): float {
        return rad2deg(atan2($z - self::CZ, $x - self::CX));
    }

    /** ¿Cae agua por esta parte del borde? */
    public static function fallsAt(int $x, int $z): bool {
        if (self::inThroat($x, $z)) {
            return true;
        }
        $a = self::angle($x, $z);
        if (abs($a) > 135) {
            return false;
        }
        return ((int) floor(($a + 90) / 6)) % 3 !== 2;
    }

    /** La cortina de agua que tapa la boca de la cueva del Pombero. */
    public static function isCurtain(int $x, int $z): bool {
        return $z >= 122 && $z <= 126 && $x === self::westEdge($z);
    }

    /** Arriba, el río que llega al borde antes de caer. */
    private static function isRiver(int $x, int $z, int $h): bool {
        if ($h < 14) {
            return false;
        }
        $d = self::dist($x, $z);
        $nearThroat = ($x - self::THROAT_X) ** 2 + ($z - self::THROAT_Z) ** 2 <= 121;
        if (!($d < self::RI + 5.5 || $nearThroat) || !self::fallsAt($x, $z)) {
            return false;
        }
        // islotes con pasto en el medio del río, como los de verdad
        return self::h($x, 77, $z) % 9 !== 0;
    }

    /** Paseo Superior: un sendero de tablones arriba de la herradura, del lado este hasta la Garganta. */
    public static function isTopWalk(int $x, int $z): bool {
        if ($x < 0 || $z < 120) {
            return false;
        }
        $d = self::dist($x, $z);
        if ($d >= 29.5 && $d < 31.5) {
            return true;
        }
        return $z >= self::STAIRS_Z[0] && $z <= self::STAIRS_Z[1] && $x >= 29 && $x <= 34;
    }

    private static function isBalcony(int $x, int $z): bool {
        [$x1, $z1, $x2, $z2] = self::BALCONY;
        return $x >= $x1 && $x <= $x2 && $z >= $z1 && $z <= $z2;
    }

    private static function isStairs(int $x, int $z): bool {
        return $z >= self::STAIRS_Z[0] && $z <= self::STAIRS_Z[1] && $x >= 35 && $x <= 49;
    }

    /** Roca basáltica de la herradura, con musgo; arriba, la tierra colorada y el pasto. */
    private static function rock(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 330 => V::BASALT(),
            $r < 480 => V::SMOOTH_BASALT(),
            $r < 620 => V::STONE(),
            $r < 760 => V::MOSSY_COBBLESTONE(),
            $r < 840 => V::BLACKSTONE(),
            $r < 920 => V::TUFF(),
            default => V::COBBLESTONE(),
        };
    }

    private static function isGround(int $x, int $z): bool {
        return !self::isBasin($x, $z) && !self::isWestWalk($x, $z);
    }

    // ------------------------------------------------------------------ construcción

    public static function ops(int $g): \Generator {
        yield from self::terrain($g);
        yield from self::falls($g);
        yield from self::walks($g);
        yield from self::rainbow($g);
        yield from self::island($g);
        yield from self::jungle($g);
    }

    /** Lo viejo (la pared de piedra) se borra: la zona de adelante se limpia hasta arriba. */
    private static function inOldZone(int $x, int $z): bool {
        return $x >= -30 && $x <= 30 && $z >= self::Z1 && $z <= 113;
    }

    private static function terrain(int $g): \Generator {
        for ($x = self::X1; $x <= self::X2; $x++) {
            for ($z = self::Z1; $z <= self::Z2; $z++) {
                $old = self::inOldZone($x, $z);
                if (self::isBasin($x, $z) || self::isWestWalk($x, $z)) {
                    yield [$x, $g, $z, self::isWestWalk($x, $z) || self::isCenterWalk($x, $z) ? V::JUNGLE_PLANKS() : V::WATER()];
                    yield [$x, $g - 1, $z, V::DIRT()];
                    if ($old) {
                        for ($y = $g + 1; $y <= $g + 15; $y++) {
                            yield [$x, $y, $z, V::AIR()];
                        }
                    }
                    continue;
                }
                $h = self::heightAt($x, $z);
                if ($old || $h > 0 || self::isIsland($x, $z)) {
                    yield [$x, $g, $z, $h > 0 ? self::rock($x, $g, $z) : V::GRASS()];
                }
                for ($y = $g + 1; $y <= $g + $h; $y++) {
                    $top = $y === $g + $h;
                    $b = match (true) {
                        $top && self::isRiver($x, $z, $h) => V::WATER(),
                        $top => V::GRASS(),
                        $y === $g + $h - 1 => Primitives::terracotta("RED"),
                        default => self::rock($x, $y, $z),
                    };
                    yield [$x, $y, $z, $b];
                }
                if ($old) {
                    for ($y = $g + $h + 1; $y <= $g + 15; $y++) {
                        yield [$x, $y, $z, V::AIR()];
                    }
                }
            }
        }
    }

    /** Los saltos: columnas de agua contra la roca, del borde de arriba hasta el pozo. */
    private static function falls(int $g): \Generator {
        for ($x = self::X1; $x <= self::X2; $x++) {
            for ($z = self::Z1; $z <= self::Z2; $z++) {
                if (!self::isBasin($x, $z) && !self::isWestWalk($x, $z)) {
                    continue;
                }
                $top = 0;
                $faceDir = null;
                foreach ([[1, 0, Facing::EAST], [-1, 0, Facing::WEST], [0, 1, Facing::SOUTH], [0, -1, Facing::NORTH]] as [$dx, $dz, $f]) {
                    $nx = $x + $dx;
                    $nz = $z + $dz;
                    if (!self::isGround($nx, $nz)) {
                        continue;
                    }
                    $nh = self::heightAt($nx, $nz);
                    if ($nh > $top) {
                        $top = $nh;
                        $faceDir = $f;
                    }
                }
                if ($top < 6 || $faceDir === null) {
                    continue;
                }
                $curtain = self::isCurtain($x, $z);
                if ($curtain || (!self::isWestWalk($x, $z) && !self::isCenterWalk($x, $z) && self::fallsAt($x, $z))) {
                    $cap = self::isBalcony($x, $z) ? $g + self::TOP - 1 : $g + $top;
                    for ($y = $g + 1; $y <= $cap; $y++) {
                        yield [$x, $y, $z, V::WATER()];
                    }
                    continue;
                }
                // donde no cae agua: lianas colgando de la roca
                for ($y = $g + 4; $y < $g + $top; $y++) {
                    if (self::h($x, $y, $z) % 3 === 0) {
                        yield [$x, $y, $z, V::VINES()->setFace($faceDir, true)];
                    }
                }
            }
        }
    }

    private static function walks(int $g): \Generator {
        // baranda de la pasarela central y del balcón: barrotes, con postes de madera y faroles cada tanto
        $rail = [];
        for ($z = self::Z1; $z <= 113; $z++) {
            $rail[] = [-2, $z];
            $rail[] = [2, $z];
        }
        for ($x = -7; $x <= 7; $x++) {
            $rail[] = [$x, 119];
        }
        for ($z = 113; $z <= 118; $z++) {
            $rail[] = [-7, $z];
            $rail[] = [7, $z];
        }
        foreach ([-6, -5, -4, -3, 3, 4, 5, 6] as $x) {
            $rail[] = [$x, 113];
        }
        foreach ($rail as [$x, $z]) {
            $post = ($z % 6 === 0 && abs($x) === 2) || (abs($x) === 7 && ($z === 113 || $z === 119));
            yield [$x, $g + 1, $z, $post ? V::JUNGLE_FENCE() : V::IRON_BARS()];
            if ($post) {
                yield [$x, $g + 2, $z, V::LANTERN()];
            }
        }
        // bancos en el balcón para mirar los saltos
        foreach ([-4, 4] as $x) {
            yield [$x, $g + 1, 117, BaKit::stair(V::JUNGLE_STAIRS(), Facing::NORTH)];
        }
        // Paseo Superior: tablones arriba, escalera por el este y faroles
        for ($x = 0; $x <= 34; $x++) {
            for ($z = 120; $z <= 160; $z++) {
                if (!self::isTopWalk($x, $z) || self::isBasin($x, $z)) {
                    continue;
                }
                $h = self::heightAt($x, $z);
                yield [$x, $g + $h, $z, V::JUNGLE_PLANKS()];
                yield [$x, $g + $h + 1, $z, V::AIR()];
                if (self::h($x, 5, $z) % 23 === 0 && self::dist($x, $z) >= 31) {
                    yield [$x, $g + $h + 1, $z, V::JUNGLE_FENCE()];
                    yield [$x, $g + $h + 2, $z, V::LANTERN()];
                }
            }
        }
        for ($x = 35; $x <= 49; $x++) {
            for ($z = self::STAIRS_Z[0]; $z <= self::STAIRS_Z[1]; $z++) {
                $h = self::heightAt($x, $z);
                yield [$x, $g + $h, $z, BaKit::stair(V::JUNGLE_STAIRS(), Facing::WEST)];
                yield [$x, $g + $h + 1, $z, V::AIR()];
            }
            if ($x % 4 === 1) {
                foreach ([self::STAIRS_Z[0] - 1, self::STAIRS_Z[1] + 1] as $z) {
                    $h = self::heightAt($x, $z);
                    yield [$x, $g + $h + 1, $z, V::JUNGLE_FENCE()];
                    yield [$x, $g + $h + 2, $z, V::LANTERN()];
                }
            }
        }
        // el balcón de la Garganta del Diablo, colgado sobre el hueco
        [$x1, $z1, $x2, $z2] = self::BALCONY;
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                yield [$x, $g + self::TOP, $z, V::JUNGLE_PLANKS()];
                $edge = $x === $x1 || $x === $x2 || $z === $z1;
                yield [$x, $g + self::TOP + 1, $z, $edge ? V::JUNGLE_FENCE() : V::AIR()];
                yield [$x, $g + self::TOP + 2, $z, V::AIR()];
            }
        }
        foreach ([[$x1, $z1], [$x2, $z1]] as [$x, $z]) {
            yield [$x, $g + self::TOP + 2, $z, V::LANTERN()];
        }
        // baranda en el borde de arriba, donde no cae agua (para no caerse a la pasarela de abajo)
        for ($x = self::X1; $x <= self::X2; $x++) {
            for ($z = self::Z1; $z <= self::Z2; $z++) {
                if (!self::isGround($x, $z) || self::isBalcony($x, $z) || self::isTopWalk($x, $z)) {
                    continue;
                }
                $h = self::heightAt($x, $z);
                if ($h < 4 || self::isRiver($x, $z, $h)) {
                    continue;
                }
                foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
                    if (!self::isGround($x + $dx, $z + $dz)) {
                        yield [$x, $g + $h + 1, $z, V::JUNGLE_FENCE()];
                        break;
                    }
                }
            }
        }
    }

    /** El arcoíris que se forma con el rocío de los saltos, de orilla a orilla del pozo. */
    private static function rainbow(int $g): \Generator {
        $colors = [16 => DyeColor::RED, 15 => DyeColor::ORANGE, 14 => DyeColor::YELLOW, 13 => DyeColor::LIME,
            12 => DyeColor::LIGHT_BLUE, 11 => DyeColor::BLUE, 10 => DyeColor::PURPLE];
        for ($x = -16; $x <= 16; $x++) {
            for ($y = $g + 1; $y <= $g + 17; $y++) {
                $r = (int) floor(sqrt($x * $x + ($y - $g) ** 2));
                if (isset($colors[$r]) && self::isBasin($x, self::RAINBOW_Z)) {
                    yield [$x, $y, self::RAINBOW_Z, BaKit::glass($colors[$r])];
                }
            }
        }
    }

    /** La Isla San Martín, en el medio del pozo. */
    private static function island(int $g): \Generator {
        [$ix, $iz] = self::ISLAND;
        yield from self::jungleTree($g, $ix, $iz, 6);
        foreach ([[-2, 0], [1, 2], [2, -1], [-1, -2]] as $i => [$dx, $dz]) {
            yield [$ix + $dx, $g + 1, $iz + $dz, $i % 2 === 0 ? V::LARGE_FERN() : V::FERN()];
            if ($i % 2 === 0) {
                yield [$ix + $dx, $g + 2, $iz + $dz, V::LARGE_FERN()->setTop(true)];
            }
        }
    }

    /**
     * Árbol de la selva: tronco de jungla, copa redonda, lianas colgando y alguna mazorca de cacao.
     * Las hojas solo van donde hay aire (no se meten en la roca de al lado).
     */
    public static function jungleTree(int $g, int $x, int $z, int $height, ?\Closure $groundAt = null): \Generator {
        $groundAt ??= static fn(int $ax, int $az): int => self::heightAt($ax, $az);
        $y0 = $g + $groundAt($x, $z) + 1;
        for ($i = 0; $i < $height; $i++) {
            yield [$x, $y0 + $i, $z, V::JUNGLE_LOG()];
        }
        $top = $y0 + $height - 1;
        $leaves = V::JUNGLE_LEAVES()->setNoDecay(true);
        $r = 2 + ($height >= 7 ? 1 : 0);
        for ($dx = -$r; $dx <= $r; $dx++) {
            for ($dz = -$r; $dz <= $r; $dz++) {
                $ground = $g + $groundAt($x + $dx, $z + $dz);
                for ($dy = -1; $dy <= 2; $dy++) {
                    $d = $dx * $dx + $dz * $dz + $dy * $dy * 2;
                    $y = $top + $dy;
                    if ($d > $r * $r + 2 || ($dx === 0 && $dz === 0 && $dy <= 0) || $y <= $ground + 1) {
                        continue;
                    }
                    if (BaKit::h($x + $dx, $y, $z + $dz) > 60) {
                        yield [$x + $dx, $y, $z + $dz, $leaves];
                    }
                }
                // lianas que cuelgan del borde de la copa
                if (($dx * $dx + $dz * $dz) === $r * $r && self::h($x + $dx, 3, $z + $dz) % 2 === 0) {
                    [$sx, $sz, $face] = abs($dx) >= abs($dz)
                        ? ($dx > 0 ? [1, 0, Facing::WEST] : [-1, 0, Facing::EAST])
                        : ($dz > 0 ? [0, 1, Facing::NORTH] : [0, -1, Facing::SOUTH]);
                    $vx = $x + $dx + $sx;
                    $vz = $z + $dz + $sz;
                    $vGround = $g + $groundAt($vx, $vz);
                    for ($y = $top - 1; $y >= $top - 3 && $y > $vGround + 2; $y--) {
                        yield [$vx, $y, $vz, V::VINES()->setFace($face, true)];
                    }
                }
            }
        }
        // cacao en el tronco
        if ($height >= 5 && self::h($x, 9, $z) % 2 === 0) {
            yield [$x + 1, $y0 + 2, $z, V::COCOA_POD()->setFacing(Facing::WEST)->setAge(2)];
        }
    }

    /** Selva arriba de la herradura y en sus laderas: árboles, palmeras pindó, helechos y bromelias. */
    private static function jungle(int $g): \Generator {
        $flowers = [V::ALLIUM(), V::BLUE_ORCHID(), V::ORANGE_TULIP(), V::RED_TULIP(), V::OXEYE_DAISY()];
        for ($x = self::X1 + 3; $x <= self::X2 - 3; $x++) {
            for ($z = self::Z1; $z <= self::Z2 - 3; $z++) {
                if (!self::isGround($x, $z) || self::isIsland($x, $z) || self::isTopWalk($x, $z) || self::isStairs($x, $z)
                    || self::isBalcony($x, $z)) {
                    continue;
                }
                $h = self::heightAt($x, $z);
                if ($h < 1 || self::isRiver($x, $z, $h) || self::nearEdge($x, $z)) {
                    continue;
                }
                $r = self::h($x, 1, $z);
                $clear = self::dist($x, $z) >= self::RI + 5 && !self::nearPath($x, $z) && $h >= 3;
                if ($clear && $r % 43 === 0) {
                    yield from self::jungleTree($g, $x, $z, 5 + $r % 4);
                } elseif ($clear && $r % 101 === 7) {
                    yield from BaKit::palm($x, $g + $h + 1, $z, 7);
                } elseif ($r % 6 === 0) {
                    yield [$x, $g + $h + 1, $z, $r % 4 === 0 ? V::TALL_GRASS() : V::FERN()];
                } elseif ($r % 19 === 0) {
                    yield [$x, $g + $h + 1, $z, $flowers[$r % count($flowers)]];
                }
            }
        }
    }

    /** Al lado del pozo o de la baranda no va nada (ni plantas que tapen la vista). */
    private static function nearEdge(int $x, int $z): bool {
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
            if (!self::isGround($x + $dx, $z + $dz)) {
                return true;
            }
        }
        return false;
    }

    private static function nearPath(int $x, int $z): bool {
        for ($dx = -3; $dx <= 3; $dx++) {
            for ($dz = -3; $dz <= 3; $dz++) {
                if (self::isTopWalk($x + $dx, $z + $dz) || self::isStairs($x + $dx, $z + $dz) || self::isBalcony($x + $dx, $z + $dz)) {
                    return true;
                }
            }
        }
        return CuevasPombero::nearMouth($x, $z);
    }
}
