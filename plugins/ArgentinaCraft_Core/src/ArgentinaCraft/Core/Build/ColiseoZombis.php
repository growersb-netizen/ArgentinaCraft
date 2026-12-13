<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;
use pocketmine\math\Facing;

/**
 * El Coliseo de la Isla de los Desafíos: la prueba de pelea. Un estadio de piedra arenisca con tribunas llenas.
 *
 * Cinco salas en fila de oeste a este: el Vestuario (seguro, el entrenador te equipa) → la Ronda 1 (zombis) →
 * la Ronda 2 (calaveras y arañas) → la Gran Final al aire libre (el Zombi Gigante) → la Sala de los Campeones.
 */
final class ColiseoZombis extends DungeonPlan {

    public const WORLD = IslaDesafios::WORLD;
    public const META = IslaDesafios::META;

    public const KEY = "coliseo";
    public const NAME = "el Coliseo";
    public const ENTRY_ROOM = "vestuario";
    public const FIRST_FIGHT = "ronda1";
    public const BOSS_ROOM = "final";
    public const BOSS = "el Zombi Gigante";
    public const BOSS_SHORT = "al Zombi Gigante";
    public const BOSS_RISE = "¡La tribuna grita! Sale el Zombi Gigante a la arena.";
    public const GUARDS_CALL = "¡El Zombi Gigante llama a sus ayudantes!";
    public const WIN_TITLE = "¡GANASTE EL COLISEO!";
    public const AFTER_WIN = "Pasá a la Sala de los Campeones: la reja del fondo se abrió.";
    public const BRIEFING = "Son 3 rondas: los zombis, las calaveras y arañas, y la Gran Final contra el Zombi Gigante. Cada reja se abre cuando ganás la ronda.";
    public const TRAP_ROOM = "";
    public const FIRST_PRIZE = 150;
    public const DAILY_PRIZE = 25;
    public const ARMERO_NAME = "El Entrenador";

    /** Salas: id => [nombre, x1, z1, x2, z2, alto interior]. Las paredes de al lado se comparten. */
    public const ROOMS = [
        "vestuario" => ["El Vestuario", 22, 43, 27, 49, 5],
        "ronda1" => ["Ronda 1: los Zombis", 29, 40, 37, 52, 6],
        "ronda2" => ["Ronda 2: Calaveras y Arañas", 39, 40, 47, 52, 6],
        "final" => ["La Gran Final", 49, 35, 71, 57, 10],
        "premios" => ["La Sala de los Campeones", 73, 43, 79, 49, 6],
    ];
    public const SAFE = ["vestuario", "premios"];

    /** Pasos: [eje, fila, desde, hasta, sala que hay que ganar (null = siempre abierto)]. */
    public const DOORS = [
        ["z", 42, 23, 25, null], ["x", 28, 45, 47, null], ["x", 38, 45, 47, "ronda1"],
        ["x", 48, 45, 47, "ronda2"], ["x", 72, 45, 47, "final"],
    ];
    public const DOOR_HEIGHT = 4;

    public const WAVES = [
        "ronda1" => [["zombi", 31, 42], ["zombi", 35, 42], ["zombi", 33, 46], ["zombi", 31, 50], ["zombi", 35, 50]],
        "ronda2" => [["esqueleto", 45, 42], ["esqueleto", 45, 50], ["arana", 41, 43], ["arana", 41, 49], ["zombi", 43, 46]],
        "final" => [["zombigigante", 64, 46]],
    ];
    public const ROYAL_GUARD = [["zombi", 54, 39], ["zombi", 54, 53]];
    public const ARENAS = [
        "ronda1" => [29, 40, 37, 52],
        "ronda2" => [39, 40, 47, 52],
        "final" => [49, 35, 71, 57],
    ];

    public const CHECKPOINTS = [
        "vestuario" => [23, 48, 0], "ronda1" => [36, 46, 270], "ronda2" => [46, 46, 270],
        "final" => [70, 46, 270], "premios" => [75, 46, 270],
    ];
    public const ARMERO = [26, 46, 90];
    public const OUTSIDE = IslaDesafios::COLISEO_OUTSIDE;

    public static function subtitle(string $room, bool $cleared): string {
        return match ($room) {
            "vestuario" => "Hablá con el Entrenador para equiparte",
            "ronda1" => $cleared ? "Ya la ganaste" : "¡Vienen los zombis!",
            "ronda2" => $cleared ? "Ya la ganaste" : "¡Cuidado con las flechas!",
            "final" => $cleared ? "El Zombi Gigante ya cayó" : "La Gran Final. ¡La tribuna te alienta!",
            "premios" => "¡Sos el campeón del Coliseo!",
            default => "",
        };
    }

    public static function prizes(): array {
        $sword = VanillaItems::DIAMOND_SWORD()->setCustomName("§6Espada del Campeón")
            ->setLore(["§7Se la ganaste al Zombi Gigante"]);
        $sword->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), 4));
        $crown = VanillaItems::GOLDEN_HELMET()->setCustomName("§6Corona del Coliseo")
            ->setLore(["§7Solo la tienen los campeones"]);
        $crown->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PROTECTION(), 4));
        return [["la Espada del Campeón", $sword, false], ["la Corona del Coliseo", $crown, true]];
    }

    public static function floor(int $g): int {
        return $g;
    }

    public static function signs(int $g): array {
        $f = self::floor($g);
        return [
            [27, $f + 1, 43, "Volver", "Tocá: salir del coliseo", "salida"],
            [22, $f + 1, 44, "El Coliseo", "3 rondas de pelea", ""],
            [79, $f + 1, 44, "Volver", "Tocá: salir del coliseo", "salida"],
            [79, $f + 1, 48, "Tus récords", "Tocá: ver", "record"],
        ];
    }

    public static function gateCells(int $g, string $room): array {
        $f = self::floor($g);
        $cells = [];
        foreach (self::DOORS as [$axis, $fixed, $a, $b, $gate]) {
            if ($gate !== $room) {
                continue;
            }
            for ($i = $a; $i <= $b; $i++) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    $cells[] = $axis === "x" ? [$fixed, $y, $i] : [$i, $y, $fixed];
                }
            }
        }
        return $cells;
    }

    public static function roomAt(int $g, float $x, float $y, float $z): ?string {
        $f = self::floor($g);
        foreach (self::ROOMS as $id => [, $x1, $z1, $x2, $z2, $h]) {
            if ($x >= $x1 && $x < $x2 + 1 && $z >= $z1 && $z < $z2 + 1 && $y >= $f && $y <= $f + $h + 1) {
                return $id;
            }
        }
        return null;
    }

    public static function inZone(int $g, float $x, float $y, float $z): bool {
        $f = self::floor($g);
        return $x >= 20 && $x < 82 && $z >= 33 && $z < 60 && $y >= $f - 1 && $y <= $f + 14;
    }

    // ------------------------------------------------------------------ construcción

    private static function h(int $x, int $y, int $z): int {
        return crc32("col" . $x . "," . $y . "," . $z) % 1000;
    }

    /** Piedra del coliseo: arenisca con partes gastadas. */
    private static function stone(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 520 => V::SMOOTH_SANDSTONE(),
            $r < 760 => V::CUT_SANDSTONE(),
            $r < 900 => V::SANDSTONE(),
            default => V::CHISELED_SANDSTONE(),
        };
    }

    /** @param bool $gatesOpen solo para las pruebas: deja los pasos abiertos. */
    public static function ops(int $g, bool $gatesOpen = false): \Generator {
        $f = self::floor($g);
        yield from self::stands($f);
        foreach (array_keys(self::ROOMS) as $id) {
            yield from self::room($f, $id);
        }
        yield from self::finalArena($f);
        yield from self::decor($f);
        yield from self::doors($f, $gatesOpen);
    }

    private static function room(int $f, string $id): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::ROOMS[$id];
        $open = $id === "final";
        $wallTop = $open ? $f + 8 : $f + $h + 1;
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            for ($z = $z1 - 1; $z <= $z2 + 1; $z++) {
                $edge = $x < $x1 || $x > $x2 || $z < $z1 || $z > $z2;
                $floor = match ($id) {
                    "vestuario" => (($x + $z) % 2 === 0) ? V::SPRUCE_PLANKS() : V::DARK_OAK_PLANKS(),
                    "premios" => (($x + $z) % 2 === 0) ? V::GOLD() : V::QUARTZ(),
                    "final" => self::h($x, 0, $z) % 6 === 0 ? V::RED_SAND() : V::SAND(),
                    default => self::h($x, 0, $z) % 5 === 0 ? V::GRAVEL() : V::SMOOTH_SANDSTONE(),
                };
                yield [$x, $f, $z, $edge ? self::stone($x, $f, $z) : $floor];
                if ($edge) {
                    for ($y = $f + 1; $y <= $wallTop; $y++) {
                        yield [$x, $y, $z, self::stone($x, $y, $z)];
                    }
                } else {
                    for ($y = $f + 1; $y <= ($open ? $f + 12 : $f + $h); $y++) {
                        yield [$x, $y, $z, V::AIR()];
                    }
                    if (!$open) {
                        $lamp = ($x - $x1) % 4 === 2 && ($z - $z1) % 4 === 2;
                        yield [$x, $f + $h + 1, $z, $lamp ? V::GLOWSTONE() : self::stone($x, $f + $h + 1, $z)];
                    }
                }
            }
        }
        // franja de color a media pared, de adentro
        $band = match ($id) {
            "vestuario" => "BLUE", "ronda1" => "GREEN", "ronda2" => "PURPLE", "premios" => "YELLOW", default => "RED",
        };
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            foreach ([$z1 - 1, $z2 + 1] as $z) {
                yield [$x, $f + 5, $z, Primitives::terracotta($band)];
            }
        }
        for ($z = $z1; $z <= $z2; $z++) {
            foreach ([$x1 - 1, $x2 + 1] as $x) {
                yield [$x, $f + 5, $z, Primitives::terracotta($band)];
            }
        }
    }

    /** La Gran Final: columnas con arcos, antorchas de fuego y el escudo en el piso. */
    private static function finalArena(int $f): \Generator {
        [, $x1, $z1, $x2, $z2] = self::ROOMS["final"];
        // arcos en la parte alta de los muros (de afuera se ve como el coliseo romano)
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            foreach ([$z1 - 1, $z2 + 1] as $z) {
                if (($x - $x1) % 4 === 1) {
                    yield [$x, $f + 7, $z, V::AIR()];
                    yield [$x, $f + 6, $z, V::IRON_BARS()];
                }
                yield [$x, $f + 9, $z, ($x % 2 === 0) ? self::stone($x, $f + 9, $z) : V::AIR()];
            }
        }
        // escudo en el medio de la arena: un círculo rojo y dorado
        $cx = intdiv($x1 + $x2, 2);
        $cz = intdiv($z1 + $z2, 2);
        for ($dx = -5; $dx <= 5; $dx++) {
            for ($dz = -5; $dz <= 5; $dz++) {
                $d = sqrt($dx * $dx + $dz * $dz);
                if ($d <= 5.3) {
                    yield [$cx + $dx, $f, $cz + $dz, $d > 4.4 ? V::GOLD() : ($d < 1.5 ? V::SEA_LANTERN() : Primitives::terracotta("RED"))];
                }
            }
        }
        // fogones en las esquinas de la arena
        foreach ([[$x1 + 1, $z1 + 1], [$x2 - 1, $z1 + 1], [$x1 + 1, $z2 - 1], [$x2 - 1, $z2 - 1]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::CHISELED_SANDSTONE()];
            yield [$x, $f + 2, $z, V::GLOWSTONE()];
        }
        // pilares de piedra para esconderse de las flechas
        foreach ([[56, 41], [56, 51], [63, 41], [63, 51]] as [$x, $z]) {
            for ($y = $f + 1; $y <= $f + 3; $y++) {
                yield [$x, $y, $z, V::QUARTZ_PILLAR()];
            }
            yield [$x, $f + 4, $z, V::LANTERN()];
        }
    }

    /** Tribunas llenas de gente (lana de colores) al norte y al sur de la final, y el cartel. */
    private static function stands(int $f): \Generator {
        [, $x1, $z1, $x2, $z2] = self::ROOMS["final"];
        $crowd = ["RED", "BLUE", "YELLOW", "LIME", "ORANGE", "LIGHT_BLUE", "PINK", "WHITE", "PURPLE"];
        foreach ([-1, 1] as $side) {
            for ($k = 0; $k < 8; $k++) {
                $z = $side < 0 ? $z1 - 2 - $k : $z2 + 2 + $k;
                if ($side > 0 && $z > 60) {
                    break;
                }
                for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
                    for ($y = $f + 1; $y <= $f + 1 + $k; $y++) {
                        yield [$x, $y, $z, self::stone($x, $y, $z)];
                    }
                    // la gente de la tribuna: lana de colores (una persona cada dos lugares)
                    $person = self::h($x, $k, $z) % 3 !== 0;
                    yield [$x, $f + 2 + $k, $z, $person ? Primitives::wool($crowd[self::h($x, 7, $z) % count($crowd)]) : V::AIR()];
                }
            }
        }
        // cartel COLISEO sobre la tribuna norte, mirando hacia la plaza (se lee desde el norte)
        $bz = $z1 - 10;
        $text = "COLISEO";
        $w = strlen($text) * 4 - 1;
        $bx1 = intdiv($x1 + $x2, 2) - intdiv($w, 2) - 2;
        $bx2 = $bx1 + $w + 3;
        for ($x = $bx1; $x <= $bx2; $x++) {
            for ($y = $f + 1; $y <= $f + 17; $y++) {
                $frame = $x === $bx1 || $x === $bx2 || $y === $f + 17 || $y === $f + 10;
                yield [$x, $y, $bz, $frame && $y >= $f + 10 ? V::GOLD() : self::stone($x, $y, $bz)];
            }
        }
        foreach (BaFont::cells($text) as [$col, $row]) {
            // mirando al sur desde la plaza, la derecha es x más chica
            yield [$bx2 - 2 - $col, $f + 11 + $row, $bz, Primitives::concrete("RED")];
        }
    }

    private static function decor(int $f): \Generator {
        // Vestuario: bancos, casilleros y una pizarra con la táctica
        foreach ([45, 46, 47, 48] as $z) {
            yield [22, $f + 1, $z, BaKit::stair(V::SPRUCE_STAIRS(), Facing::EAST)];
        }
        for ($x = 23; $x <= 26; $x++) {
            yield [$x, $f + 1, 49, V::BARREL()];
            yield [$x, $f + 2, 49, V::BARREL()];
        }
        for ($x = 24; $x <= 26; $x++) {
            for ($y = $f + 3; $y <= $f + 4; $y++) {
                yield [$x, $y, 50, Primitives::concrete("GREEN")];
            }
        }
        yield [27, $f + 1, 49, V::CRAFTING_TABLE()];
        yield [24, $f + 5, 46, V::LANTERN()->setHanging(true)];
        // Ronda 1 y 2: armas colgadas (rejas) y faroles
        foreach ([33, 43] as $mx) {
            foreach ([39, 53] as $z) {
                yield [$mx, $f + 3, $z, V::LANTERN()];
            }
        }
        // Sala de los Campeones: podio, trofeos y premios
        for ($x = 75; $x <= 77; $x++) {
            yield [$x, $f + 1, 49, $x === 76 ? V::GOLD() : V::IRON()];
        }
        yield [76, $f + 2, 49, V::GOLD()];
        yield [75, $f + 2, 49, V::END_ROD()];
        yield [77, $f + 2, 49, V::END_ROD()];
        foreach ([[74, 43], [78, 43]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::QUARTZ_PILLAR()];
            yield [$x, $f + 2, $z, V::DIAMOND()];
        }
        // fachada: banderas de colores sobre la entrada del vestuario
        foreach ([21, 27] as $x) {
            for ($y = $f + 1; $y <= $f + 9; $y++) {
                yield [$x, $y, 42, self::stone($x, $y, 42)];
            }
            yield [$x, $f + 10, 42, V::CAMPFIRE()];
        }
        for ($x = 22; $x <= 26; $x++) {
            yield [$x, $f + 7, 42, Primitives::wool($x % 2 === 0 ? "RED" : "YELLOW")];
            yield [$x, $f + 8, 42, V::CHISELED_SANDSTONE()];
        }
    }

    private static function doors(int $f, bool $gatesOpen): \Generator {
        foreach (self::DOORS as [$axis, $fixed, $a, $b, $gate]) {
            $at = static fn(int $i, int $y): array => $axis === "x" ? [$fixed, $y, $i] : [$i, $y, $fixed];
            for ($i = $a; $i <= $b; $i++) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    yield [...$at($i, $y), $gate !== null && !$gatesOpen ? self::gateBlock() : V::AIR()];
                }
            }
            foreach ([$a - 1, $b + 1] as $i) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT + 1; $y++) {
                    yield [...$at($i, $y), V::CHISELED_SANDSTONE()];
                }
            }
            for ($i = $a - 1; $i <= $b + 1; $i++) {
                yield [...$at($i, $f + self::DOOR_HEIGHT + 1), V::CUT_SANDSTONE()];
            }
        }
    }
}
