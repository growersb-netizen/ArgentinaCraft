<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\CopperOxidation;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\utils\MobHeadType;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;
use pocketmine\math\Facing;

/**
 * Las Grutas de Ongamira: la mazmorra de Córdoba, metida adentro de un paredón de piedra colorada
 * (como los de Ongamira, al norte de las sierras). La provincia es un mundo plano con muy poca tierra,
 * así que la gruta no va bajo tierra: el cerro se arma encima del pasto y las salas quedan adentro.
 *
 * Se entra por la cara este del cerro. Siete salas en forma de U:
 * entrada (segura, el Baqueano te equipa) → la Grieta (zombis y momias) → la Cueva de los Pumas →
 * el Arroyo Escondido (calaveras que tiran flechas) → el Alero de las Pinturas (seguro, pinturas rupestres)
 * → la Caverna del Guardián (jefe final) → el tesoro, que sale otra vez afuera.
 *
 * Coordenadas: x crece al este, z al sur. El piso de las salas es el nivel del pasto ($g).
 */
final class Ongamira extends DungeonPlan {

    public const WORLD = "cordoba";
    public const META = CordobaCiudad::META;
    public const BOUNDS = [-92, 28, -18, 102];

    public const KEY = "ongamira";
    public const NAME = "las Grutas de Ongamira";
    public const ENTRY_ROOM = "entrada";
    public const FIRST_FIGHT = "grieta";
    public const BOSS_ROOM = "guardian";
    public const BOSS = "el Guardián de Piedra";
    public const BOSS_SHORT = "al Guardián";
    public const BOSS_RISE = "¡El Guardián de Piedra se despertó! Toda la cueva tiembla.";
    public const GUARDS_CALL = "¡El Guardián llama a los pumas!";
    public const WIN_TITLE = "¡VENCISTE AL GUARDIÁN!";
    public const AFTER_WIN = "Pasá al tesoro: la empalizada del fondo se abrió.";
    public const BRIEFING = "Adelante hay 4 salas: la Grieta, la Cueva de los Pumas, el Arroyo de las flechas y el Guardián de Piedra. Cada paso se abre cuando vencés a todos.";
    public const TRAP_ROOM = "arroyo";
    public const FIRST_PRIZE = 120;
    public const DAILY_PRIZE = 25;
    public const ARMERO_NAME = "El Baqueano";

    /** Salas: id => [nombre, x1, z1, x2, z2, alto interior]. */
    public const ROOMS = [
        "entrada" => ["La Boca de la Gruta", -44, 44, -36, 52, 6],
        "grieta" => ["La Grieta", -60, 41, -46, 55, 8],
        "pumas" => ["La Cueva de los Pumas", -78, 40, -62, 56, 9],
        "arroyo" => ["El Arroyo Escondido", -72, 58, -70, 74, 5],
        "pinturas" => ["El Alero de las Pinturas", -78, 76, -64, 84, 6],
        "guardian" => ["La Caverna del Guardián", -62, 70, -40, 92, 12],
        "tesoro" => ["El Tesoro de la Gruta", -38, 77, -30, 85, 7],
    ];
    public const SAFE = ["entrada", "pinturas", "tesoro"];

    /** Pasos: [eje, fila, desde, hasta, sala que hay que ganar (null = siempre abierto)]. Eje "x": pared en x fija. */
    public const DOORS = [
        ["x", -35, 47, 49, null], ["x", -45, 47, 49, null], ["x", -61, 47, 49, "grieta"],
        ["z", 57, -72, -70, "pumas"], ["z", 75, -72, -70, "arroyo"], ["x", -63, 79, 81, null],
        ["x", -39, 80, 82, "guardian"],
    ];
    public const DOOR_HEIGHT = 4;

    public const WAVES = [
        "grieta" => [["zombi", -56, 44], ["zombi", -56, 52], ["zombi", -50, 44], ["momia", -50, 52], ["momia", -58, 48]],
        "pumas" => [["puma", -74, 44], ["puma", -74, 52], ["puma", -68, 44], ["puma", -68, 52], ["puma", -76, 48]],
        "arroyo" => [["esqueleto", -72, 73], ["esqueleto", -70, 73]],
        "guardian" => [["guardian", -51, 85]],
    ];
    public const ROYAL_GUARD = [["puma", -58, 73], ["puma", -44, 73]];
    public const ARENAS = [
        "grieta" => [-60, 41, -46, 55],
        "pumas" => [-78, 40, -62, 56],
        "arroyo" => [-72, 58, -70, 74],
        "guardian" => [-61, 71, -41, 91],
    ];
    /** Calaveras en las paredes del arroyo: [x de la calavera, z, hacia dónde tira en x]. */
    public const TRAPS = [[-73, 61, 1], [-69, 64, -1], [-73, 67, 1], [-69, 70, -1], [-73, 73, 1]];

    /** Dónde volvés si te ganan (al lado de la salida de la última sala ganada). yaw 90 = mirando al oeste. */
    public const CHECKPOINTS = [
        "entrada" => [-43, 48, 90], "grieta" => [-59, 48, 90], "pumas" => [-71, 55, 0], "arroyo" => [-71, 73, 0],
        "pinturas" => [-66, 80, 270], "guardian" => [-42, 81, 270], "tesoro" => [-36, 81, 270],
    ];
    public const ARMERO = [-41, 45, 0];

    /** Afuera, frente a la boca de la gruta (a donde lleva el cartel «Volver»). */
    public const OUTSIDE = [-21, 48, 90];

    public static function gateBlock(): Block {
        return V::DARK_OAK_FENCE();
    }

    public static function subtitle(string $room, bool $cleared): string {
        return match ($room) {
            "entrada" => "Hablá con el Baqueano para equiparte",
            "grieta" => $cleared ? "Ya la ganaste" : "¡Vencé a todos para abrir la empalizada!",
            "pumas" => $cleared ? "Ya la ganaste" : "¡Cuidado, los pumas son rápidos!",
            "arroyo" => $cleared ? "Ya lo ganaste" : "¡Cuidado con las flechas de las calaveras!",
            "pinturas" => "Descansá y mirá las pinturas: acá te curás",
            "guardian" => $cleared ? "El Guardián ya cayó" : "El jefe final. ¡Mucha suerte!",
            "tesoro" => "¡Lo lograste!",
            default => "",
        };
    }

    public static function prizes(): array {
        $sword = VanillaItems::DIAMOND_SWORD()->setCustomName("§6Espada de Ongamira")
            ->setLore(["§7Se la ganaste al Guardián de Piedra"]);
        $sword->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), 4));
        $helmet = VanillaItems::DIAMOND_HELMET()->setCustomName("§6Casco del Guardián");
        $helmet->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PROTECTION(), 3));
        return [["la Espada de Ongamira", $sword, false], ["el Casco del Guardián", $helmet, true]];
    }

    public static function floor(int $g): int {
        return $g;
    }

    public static function signs(int $g): array {
        $f = self::floor($g);
        return [
            [-22, $g + 1, 45, "Grutas de Ongamira", "Mazmorra: ¿te animás?", ""],
            [-22, $g + 1, 51, "Grutas de Ongamira", "Jefe: Guardián de Piedra", ""],
            [-37, $f + 1, 45, "Volver", "Tocá: salir de la gruta", "salida"],
            [-44, $f + 1, 45, "La Grieta", "Zombis y momias adelante", ""],
            [-77, $f + 1, 77, "Pinturas rupestres", "Miralas sin tocar", ""],
            [-65, $f + 1, 83, "Descansá", "Acá te curás", ""],
            [-65, $f + 1, 77, "El Guardián", "¿Estás listo?", ""],
            [-31, $f + 1, 78, "Volver", "Tocá: salir de la gruta", "salida"],
            [-31, $f + 1, 84, "Tus récords", "Tocá: ver", "record"],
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
        return $x >= -80 && $x < -28 && $z >= 38 && $z < 95 && $y >= $f - 1 && $y <= $f + 15;
    }

    // ------------------------------------------------------------------ construcción

    /** @param bool $gatesOpen solo para las pruebas: deja los pasos abiertos. */
    public static function ops(int $g, bool $gatesOpen = false): \Generator {
        $f = self::floor($g);
        yield from self::cliff($g);
        yield from self::mouth($g);
        yield from self::entrada($f);
        yield from self::grieta($f);
        yield from self::pumas($f);
        yield from self::arroyo($f);
        yield from self::pinturas($f);
        yield from self::guardian($f);
        yield from self::tesoro($f);
        yield from self::doors($f, $gatesOpen);
    }

    private static function h(int $x, int $y, int $z): int {
        return crc32("ong" . $x . "," . $y . "," . $z) % 1000;
    }

    /** Piedra colorada en capas, como los paredones de Ongamira. */
    private static function rock(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        $band = ($y + intdiv(self::h($x >> 2, 0, $z >> 2), 400)) % 7;
        if ($r < 60) {
            return V::HARDENED_CLAY();
        }
        return match ($band) {
            0, 1 => V::RED_SANDSTONE(),
            2 => V::SMOOTH_RED_SANDSTONE(),
            3 => V::STAINED_CLAY()->setColor(DyeColor::ORANGE),
            4 => V::HARDENED_CLAY(),
            5 => V::STAINED_CLAY()->setColor(DyeColor::RED),
            default => V::CUT_RED_SANDSTONE(),
        };
    }

    private static function ground(int $x, int $z): Block {
        return match (self::h($x, 1, $z) % 7) {
            0, 1 => V::RED_SAND(),
            2 => V::GRAVEL(),
            3 => V::STAINED_CLAY()->setColor(DyeColor::ORANGE),
            default => V::SMOOTH_RED_SANDSTONE(),
        };
    }

    private static function skull(int $facing = Facing::UP): Block {
        return V::MOB_HEAD()->setMobHeadType(MobHeadType::SKELETON)->setFacing($facing);
    }

    /** Distancia (en bloques, tipo tablero) de una columna a la caja con paredes de una sala. */
    private static function dist(int $x, int $z, int $x1, int $z1, int $x2, int $z2): int {
        $dx = max($x1 - 1 - $x, 0, $x - $x2 - 1);
        $dz = max($z1 - 1 - $z, 0, $z - $z2 - 1);
        return max($dx, $dz);
    }

    /** Alto del cerro en una columna (0 = no hay cerro). */
    public static function cliffHeight(int $x, int $z): int {
        $best = 0;
        $margin = 3 + intdiv(self::h($x >> 2, 7, $z >> 2), 334);
        foreach (self::ROOMS as [, $x1, $z1, $x2, $z2, $h]) {
            $d = self::dist($x, $z, $x1, $z1, $x2, $z2);
            if ($d > $margin) {
                continue;
            }
            $top = $h + 4 + self::h($x >> 1, 3, $z >> 1) % 3 - max(0, $d - 2);
            $best = max($best, $top);
        }
        return $best;
    }

    /** El cerro: piedra colorada en capas, con pasto, arbustos y algún árbol arriba. */
    private static function cliff(int $g): \Generator {
        [$bx1, $bz1, $bx2, $bz2] = self::BOUNDS;
        for ($x = $bx1; $x <= $bx2; $x++) {
            for ($z = $bz1; $z <= $bz2; $z++) {
                $top = self::cliffHeight($x, $z);
                if ($top <= 0) {
                    // pedregullo al pie del paredón
                    if (self::cliffHeight($x + 1, $z) > 0 || self::cliffHeight($x - 1, $z) > 0
                        || self::cliffHeight($x, $z + 1) > 0 || self::cliffHeight($x, $z - 1) > 0) {
                        if (self::h($x, 2, $z) < 450) {
                            yield [$x, $g, $z, self::h($x, 4, $z) < 500 ? V::RED_SAND() : V::GRAVEL()];
                        }
                    }
                    continue;
                }
                for ($y = $g + 1; $y < $g + $top; $y++) {
                    yield [$x, $y, $z, self::rock($x, $y, $z)];
                }
                $r = self::h($x, 9, $z);
                yield [$x, $g + $top, $z, $r < 650 ? V::GRASS() : ($r < 850 ? V::RED_SAND() : self::rock($x, $g + $top, $z))];
                if ($r < 650) {
                    $p = self::h($x, 11, $z);
                    if ($p < 120) {
                        yield [$x, $g + $top + 1, $z, V::TALL_GRASS()];
                    } elseif ($p < 150) {
                        yield [$x, $g + $top + 1, $z, V::DEAD_BUSH()];
                    } elseif ($p < 165) {
                        yield [$x, $g + $top + 1, $z, V::ACACIA_LEAVES()->setNoDecay(true)];
                    } elseif ($p < 171) {
                        yield from BaKit::roundTree($x, $g + $top + 1, $z, 3, V::ACACIA_LOG(), V::ACACIA_LEAVES()->setNoDecay(true), 2);
                    }
                }
            }
        }
    }

    /** La boca de la gruta en la cara este y el sendero que llega desde la plaza. */
    private static function mouth(int $g): \Generator {
        for ($x = -35; $x <= -20; $x++) {
            $wide = $x >= -32;
            for ($z = $wide ? 46 : 47; $z <= ($wide ? 50 : 49); $z++) {
                for ($y = $g + 1; $y <= $g + ($wide ? 5 : 4); $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
                yield [$x, $g, $z, $z === 48 ? V::GRASS_PATH() : V::GRAVEL()];
            }
        }
        // alero: viga de troncos sobre la boca y antorchas
        for ($z = 45; $z <= 51; $z++) {
            yield [-32, $g + 6, $z, V::SPRUCE_LOG()->setAxis(\pocketmine\math\Axis::Z)];
        }
        foreach ([45, 51] as $z) {
            for ($y = $g + 1; $y <= $g + 5; $y++) {
                yield [-32, $y, $z, V::SPRUCE_LOG()];
            }
            yield [-31, $g + 4, $z, V::TORCH()->setFacing(Facing::EAST)];
        }
        // sendero desde la plaza de llegada
        for ($x = -19; $x <= -7; $x++) {
            yield [$x, $g, 48, V::GRASS_PATH()];
        }
        for ($z = 13; $z <= 47; $z++) {
            yield [-7, $g, $z, V::GRASS_PATH()];
        }
        foreach ([[-9, 20], [-9, 30], [-9, 40], [-14, 46], [-19, 50]] as [$x, $z]) {
            yield [$x, $g + 1, $z, V::SPRUCE_FENCE()];
            yield [$x, $g + 2, $z, V::LANTERN()];
        }
    }

    /**
     * Caja de una sala.
     * @param \Closure(int, int, int): Block $wall
     * @param \Closure(int, int): Block $floor
     */
    private static function shell(int $f, string $id, \Closure $wall, \Closure $floor): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::ROOMS[$id];
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            for ($z = $z1 - 1; $z <= $z2 + 1; $z++) {
                $edge = $x < $x1 || $x > $x2 || $z < $z1 || $z > $z2;
                yield [$x, $f, $z, $edge ? $wall($x, $f, $z) : $floor($x, $z)];
                yield [$x, $f + $h + 1, $z, $wall($x, $f + $h + 1, $z)];
                for ($y = $f + 1; $y <= $f + $h; $y++) {
                    yield [$x, $y, $z, $edge ? $wall($x, $y, $z) : V::AIR()];
                }
            }
        }
    }

    private static function rockWall(): \Closure {
        return static fn(int $x, int $y, int $z): Block => self::rock($x, $y, $z);
    }

    private static function stalactites(int $f, string $id, int $every): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::ROOMS[$id];
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $r = self::h($x, 21, $z);
                if ($r % $every !== 0) {
                    continue;
                }
                $long = 1 + $r % 3;
                for ($k = 0; $k < $long; $k++) {
                    yield [$x, $f + $h - $k, $z, $k === $long - 1 ? V::RED_SANDSTONE_WALL() : self::rock($x, $f + $h - $k, $z)];
                }
            }
        }
    }

    private static function entrada(int $f): \Generator {
        yield from self::shell($f, "entrada", self::rockWall(),
            static fn(int $x, int $z): Block => self::h($x, 5, $z) % 3 === 0 ? V::PACKED_MUD() : V::STAINED_CLAY()->setColor(DyeColor::ORANGE));
        // fogón con troncos para sentarse
        yield [-40, $f + 1, 51, V::CAMPFIRE()];
        yield [-42, $f + 1, 51, V::SPRUCE_LOG()->setAxis(\pocketmine\math\Axis::Z)];
        yield [-38, $f + 1, 51, V::SPRUCE_LOG()->setAxis(\pocketmine\math\Axis::Z)];
        // monturas, aperos y provisiones del baqueano
        yield [-44, $f + 1, 44, V::BARREL()];
        yield [-43, $f + 1, 44, V::HAY_BALE()];
        yield [-43, $f + 2, 44, V::HAY_BALE()];
        yield [-39, $f + 1, 44, V::CHEST()->setFacing(Facing::SOUTH)];
        yield [-38, $f + 1, 44, V::CAULDRON()];
        yield [-44, $f + 1, 52, V::SMITHING_TABLE()];
        yield [-44, $f + 2, 52, V::LANTERN()];
        // poncho colgado en la pared
        foreach ([[-41, 0], [-40, 1], [-39, 0]] as [$x, $stripe]) {
            foreach ([3, 4] as $dy) {
                yield [$x, $f + $dy, 43, V::WOOL()->setColor($stripe === 1 && $dy === 3 ? DyeColor::BLACK : DyeColor::RED)];
            }
        }
        foreach ([[-40, 46], [-40, 50]] as [$x, $z]) {
            yield [$x, $f + 6, $z, V::LANTERN()->setHanging(true)];
        }
        yield [-36, $f + 3, 51, V::TORCH()->setFacing(Facing::WEST)];
    }

    private static function grieta(int $f): \Generator {
        yield from self::shell($f, "grieta", self::rockWall(),
            static fn(int $x, int $z): Block => self::ground($x, $z));
        yield from self::stalactites($f, "grieta", 9);
        // la grieta se angosta: salientes de roca en las paredes norte y sur (sin tapar los lugares de los monstruos)
        foreach ([[-58, 41], [-53, 41], [-48, 41], [-58, 55], [-53, 55], [-48, 55]] as [$x, $z]) {
            for ($y = $f + 1; $y <= $f + 8; $y++) {
                yield [$x, $y, $z, self::rock($x, $y, $z)];
                if ($y >= $f + 3) {
                    yield [$x, $y, $z + ($z === 41 ? 1 : -1), self::rock($x, $y, $z + 1)];
                }
            }
        }
        foreach ([[-54, 43], [-52, 53], [-47, 44]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::BONE_BLOCK()];
        }
        yield [-49, $f + 1, 53, self::skull()];
        foreach ([[-60, 42], [-46, 54], [-60, 54]] as [$x, $z]) {
            yield [$x, $f + 8, $z, V::COBWEB()];
        }
        foreach ([[-53, 48], [-57, 48]] as [$x, $z]) {
            yield [$x, $f + 8, $z, V::LANTERN()->setHanging(true)];
        }
        foreach ([45, 51] as $z) {
            yield [-46, $f + 3, $z, V::TORCH()->setFacing(Facing::WEST)];
            yield [-60, $f + 3, $z, V::TORCH()->setFacing(Facing::EAST)];
        }
    }

    private static function pumas(int $f): \Generator {
        yield from self::shell($f, "pumas", self::rockWall(),
            static fn(int $x, int $z): Block => self::h($x, 6, $z) % 4 === 0 ? V::GRAVEL() : V::RED_SAND());
        yield from self::stalactites($f, "pumas", 13);
        // dos rayos de luz que bajan desde arriba del cerro
        foreach ([[-73, 47], [-66, 50]] as [$x, $z]) {
            for ($y = $f + 10; $y <= $f + 22; $y++) {
                yield [$x, $y, $z, V::AIR()];
            }
            yield [$x, $f + 1, $z, V::TALL_GRASS()];
        }
        // guaridas: pasto seco, huesos y rocas contra las paredes
        foreach ([[-78, 40], [-78, 56], [-62, 40], [-77, 41], [-63, 41], [-77, 55]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::HAY_BALE()];
        }
        foreach ([[-76, 41], [-64, 55], [-70, 40]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::BONE_BLOCK()];
        }
        foreach ([[-66, 41], [-75, 55], [-62, 47]] as [$x, $z]) {
            yield [$x, $f + 1, $z, self::rock($x, $f + 1, $z)];
            yield [$x, $f + 2, $z, V::RED_SANDSTONE_SLAB()];
        }
        // tronco caído
        for ($x = -68; $x <= -65; $x++) {
            yield [$x, $f + 1, 41, V::OAK_LOG()->setAxis(\pocketmine\math\Axis::X)];
        }
        foreach ([[-70, 44], [-70, 52]] as [$x, $z]) {
            yield [$x, $f + 9, $z, V::LANTERN()->setHanging(true)];
        }
        foreach ([44, 52] as $z) {
            yield [-62, $f + 3, $z, V::TORCH()->setFacing(Facing::WEST)];
            yield [-78, $f + 3, $z, V::TORCH()->setFacing(Facing::EAST)];
        }
    }

    private static function arroyo(int $f): \Generator {
        yield from self::shell($f, "arroyo", self::rockWall(),
            static fn(int $x, int $z): Block => $x === -72 ? V::WATER() : V::MOSSY_COBBLESTONE());
        foreach (self::TRAPS as [$tx, $tz, $dir]) {
            yield [$tx, $f + 2, $tz, self::skull($dir > 0 ? Facing::EAST : Facing::WEST)];
        }
        // helechos y musgo a la orilla del agua
        foreach ([59, 63, 66, 69, 72] as $z) {
            yield [-70, $f + 1, $z, $z % 2 === 0 ? V::FERN() : V::TALL_GRASS()];
        }
        foreach ([[-71, 62], [-71, 68]] as [$x, $z]) {
            yield [$x, $f + 5, $z, V::LANTERN()->setHanging(true)];
        }
        foreach ([59, 65, 71] as $z) {
            yield [-72, $f + 5, $z, V::HANGING_ROOTS()];
        }
    }

    private static function pinturas(int $f): \Generator {
        yield from self::shell($f, "pinturas", self::rockWall(),
            static fn(int $x, int $z): Block => self::h($x, 8, $z) % 3 === 0 ? V::RED_SAND() : V::SMOOTH_RED_SANDSTONE());
        // el alero: la pared del oeste es lisa y clara, con pinturas (manos, guanacos, soles y personas)
        $art = [
            "...........",
            ".W.....R.R.",
            "WWW...RRRR.",
            ".W.....R.R.",
            "...........",
            ".B...WW..W.",
            "BBB.WWWW.W.",
            ".B..W..W.W.",
        ];
        foreach ($art as $row => $line) {
            $y = $f + 6 - $row;
            if ($y <= $f) {
                continue;
            }
            for ($i = 0; $i < strlen($line); $i++) {
                $z = 77 + $i;
                $block = match ($line[$i]) {
                    "W" => V::STAINED_CLAY()->setColor(DyeColor::WHITE),
                    "R" => V::STAINED_CLAY()->setColor(DyeColor::RED),
                    "B" => V::STAINED_CLAY()->setColor(DyeColor::BLACK),
                    default => V::SMOOTH_SANDSTONE(),
                };
                yield [-79, $y, $z, $block];
            }
        }
        // manos pintadas en la pared sur
        foreach ([-76, -73, -69, -66] as $x) {
            yield [$x, $f + 3, 85, V::STAINED_CLAY()->setColor(DyeColor::WHITE)];
            yield [$x, $f + 4, 85, V::STAINED_CLAY()->setColor($x % 2 === 0 ? DyeColor::RED : DyeColor::WHITE)];
        }
        // morteros cavados en la piedra (para moler maíz) y una baranda para mirar sin tocar
        foreach ([[-74, 82], [-72, 83], [-70, 82]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::CAULDRON()];
        }
        for ($z = 77; $z <= 84; $z++) {
            yield [-77, $f + 1, $z, $z === 77 ? V::AIR() : V::SPRUCE_FENCE()];
        }
        foreach ([[-71, 78], [-71, 83]] as [$x, $z]) {
            yield [$x, $f + 6, $z, V::LANTERN()->setHanging(true)];
        }
        yield [-64, $f + 1, 84, V::CAMPFIRE()];
    }

    private static function guardian(int $f): \Generator {
        yield from self::shell($f, "guardian", self::rockWall(),
            static fn(int $x, int $z): Block => match (self::h($x, 3, $z) % 5) {
                0 => V::GRAVEL(), 1 => V::SMOOTH_RED_SANDSTONE(), default => V::RED_SANDSTONE(),
            });
        yield from self::stalactites($f, "guardian", 11);
        // ronda de piedras paradas alrededor del centro
        foreach ([[-51, 76], [-46, 78], [-44, 83], [-46, 88], [-56, 88], [-58, 83], [-56, 78]] as $i => [$x, $z]) {
            $tall = 3 + $i % 3;
            for ($y = $f + 1; $y <= $f + $tall; $y++) {
                yield [$x, $y, $z, $y === $f + $tall ? V::CHISELED_RED_SANDSTONE() : V::CUT_RED_SANDSTONE()];
            }
        }
        // cristales que brillan en las paredes y en el techo
        foreach ([[-61, 72], [-61, 90], [-41, 72], [-41, 90], [-61, 81], [-50, 71], [-50, 91]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::AMETHYST()];
            yield [$x, $f + 2, $z, V::AMETHYST_CLUSTER()];
        }
        for ($x = -60; $x <= -42; $x += 3) {
            for ($z = 72; $z <= 90; $z += 3) {
                if (self::h($x, 13, $z) % 3 === 0) {
                    yield [$x, $f + 13, $z, V::SHROOMLIGHT()];
                }
            }
        }
        foreach ([[-51, 76], [-51, 86], [-58, 81], [-44, 81]] as [$x, $z]) {
            for ($y = $f + 10; $y <= $f + 12; $y++) {
                yield [$x, $y, $z, V::CHAIN()];
            }
            yield [$x, $f + 9, $z, V::LANTERN()->setHanging(true)];
        }
        // el trono de piedra del Guardián
        for ($x = -54; $x <= -48; $x++) {
            yield [$x, $f + 1, 91, V::POLISHED_BLACKSTONE()];
        }
        for ($y = $f + 2; $y <= $f + 5; $y++) {
            yield [-51, $y, 91, V::CHISELED_RED_SANDSTONE()];
        }
        foreach ([-54, -48] as $x) {
            yield [$x, $f + 2, 91, V::SOUL_CAMPFIRE()];
        }
        foreach ([[-60, 92], [-42, 92], [-60, 70]] as [$x, $z]) {
            yield [$x, $f + 1, $z, self::skull()];
        }
    }

    private static function tesoro(int $f): \Generator {
        yield from self::shell($f, "tesoro", self::rockWall(),
            static fn(int $x, int $z): Block => ($x + $z) % 2 === 0 ? V::GOLD() : V::SMOOTH_RED_SANDSTONE());
        foreach ([[-37, 77], [-37, 85], [-33, 77], [-33, 85]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::CHEST()->setFacing($z === 77 ? Facing::SOUTH : Facing::NORTH)];
        }
        foreach ([[-30, 81, V::GOLD()], [-30, 80, V::EMERALD()], [-30, 82, V::DIAMOND()]] as [$x, $z, $block]) {
            yield [$x, $f + 1, $z, $block];
            yield [$x, $f + 2, $z, clone $block];
        }
        yield [-30, $f + 3, 81, V::GOLD()];
        foreach ([[-35, 78], [-35, 84], [-31, 81]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::AMETHYST_CLUSTER()];
        }
        yield [-34, $f + 7, 81, V::LANTERN()->setHanging(true)];
        // el mortero de oro: el premio de la gruta
        yield [-34, $f + 1, 81, V::COPPER()->setOxidation(CopperOxidation::NONE)];
        yield [-34, $f + 2, 81, V::CAULDRON()];
    }

    private static function doors(int $f, bool $gatesOpen): \Generator {
        foreach (self::DOORS as [$axis, $fixed, $a, $b, $gate]) {
            $at = static fn(int $i, int $y): array => $axis === "x" ? [$fixed, $y, $i] : [$i, $y, $fixed];
            for ($i = $a; $i <= $b; $i++) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    yield [...$at($i, $y), $gate !== null && !$gatesOpen ? self::gateBlock() : V::AIR()];
                }
            }
            // marco de troncos
            foreach ([$a - 1, $b + 1] as $i) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    yield [...$at($i, $y), V::SPRUCE_LOG()->setStripped(true)];
                }
            }
            for ($i = $a - 1; $i <= $b + 1; $i++) {
                yield [...$at($i, $f + self::DOOR_HEIGHT + 1), V::SPRUCE_LOG()->setStripped(true)->setAxis($axis === "x" ? \pocketmine\math\Axis::Z : \pocketmine\math\Axis::X)];
            }
        }
    }
}
