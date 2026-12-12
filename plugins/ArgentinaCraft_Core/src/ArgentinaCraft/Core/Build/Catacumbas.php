<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\utils\MobHeadType;
use pocketmine\math\Facing;

/**
 * Las Catacumbas: una mazmorra de pelea debajo de las minas del castillo.
 *
 * Se baja por una escalera que sale de las mazmorras del castillo. Siete salas en fila hacia el norte:
 * armería (segura) → cripta (zombis) → pasillo de las flechas (trampas y esqueletos) → nido de arañas →
 * antesala (segura) → sala del rey (jefe final) → tesoro. Cada reja se abre cuando ganás la sala de antes;
 * la parte que se mueve (monstruos, rejas, trampas) la maneja DungeonGame.
 *
 * Coordenadas: x crece al este, z al sur. $g es la altura del pasto del castillo; el piso de las catacumbas
 * está DROP bloques debajo del piso de las minas.
 */
final class Catacumbas extends DungeonPlan {

    public const WORLD = Castle::WORLD;
    public const META = "catacumbas:v1";
    public const BOUNDS = [-40, -192, 4, -36];
    public const DROP = 14;

    public const KEY = "catacumbas";
    public const NAME = "las Catacumbas";
    public const ENTRY_ROOM = "armeria";
    public const FIRST_FIGHT = "cripta";
    public const BOSS_ROOM = "rey";
    public const BOSS = "el Rey de las Catacumbas";
    public const BOSS_SHORT = "al Rey";
    public const BOSS_RISE = "¡El Rey de las Catacumbas se levantó de su trono!";
    public const GUARDS_CALL = "¡El Rey llama a sus guardias!";
    public const WIN_TITLE = "¡VENCISTE AL REY!";
    public const AFTER_WIN = "Pasá al tesoro: la reja detrás del trono está abierta.";
    public const BRIEFING = "Adelante hay 4 salas: zombis, flechas, arañas y el Rey. Cada reja se abre cuando vencés a todos.";
    public const TRAP_ROOM = "pasillo";

    public static function subtitle(string $room, bool $cleared): string {
        return match ($room) {
            "armeria" => "Hablá con el armero para equiparte",
            "cripta" => $cleared ? "Ya la ganaste" : "¡Vencé a todos para abrir la reja!",
            "pasillo" => $cleared ? "Ya la ganaste" : "¡Cuidado con las flechas de las calaveras!",
            "aranas" => $cleared ? "Ya la ganaste" : "¡Vencé a las arañas para seguir!",
            "antesala" => "Descansá: acá te curás",
            "rey" => $cleared ? "El Rey ya cayó" : "El jefe final. ¡Mucha suerte!",
            "tesoro" => "¡Lo lograste!",
            default => "",
        };
    }

    public static function prizes(): array {
        $sword = \pocketmine\item\VanillaItems::DIAMOND_SWORD()->setCustomName("§6Espada del Rey")
            ->setLore(["§7Se la ganaste al Rey de las Catacumbas"]);
        $sword->addEnchantment(new \pocketmine\item\enchantment\EnchantmentInstance(\pocketmine\item\enchantment\VanillaEnchantments::SHARPNESS(), 3));
        $crown = \pocketmine\item\VanillaItems::GOLDEN_HELMET()->setCustomName("§6Corona del Rey");
        $crown->addEnchantment(new \pocketmine\item\enchantment\EnchantmentInstance(\pocketmine\item\enchantment\VanillaEnchantments::PROTECTION(), 2));
        return [["la Espada del Rey", $sword, false], ["la Corona del Rey", $crown, true]];
    }

    /** Salas: id => [nombre, x1, z1, x2, z2, alto interior]. */
    public const ROOMS = [
        "armeria" => ["La Armería", -24, -65, -12, -55, 6],
        "cripta" => ["La Cripta de los Zombis", -26, -85, -10, -67, 7],
        "pasillo" => ["El Pasillo de las Flechas", -19, -105, -17, -87, 5],
        "aranas" => ["El Nido de las Arañas", -28, -127, -8, -107, 8],
        "antesala" => ["La Antesala", -22, -137, -14, -129, 6],
        "rey" => ["La Sala del Rey", -36, -175, 0, -139, 12],
        "tesoro" => ["El Tesoro del Rey", -33, -187, -21, -177, 7],
    ];
    /** Salas donde no hay pelea y te curás de a poco. */
    public const SAFE = ["armeria", "antesala", "tesoro"];

    /** Puertas: [fila z, x1, x2, sala que hay que ganar para abrirla (null = siempre abierta)]. */
    public const DOORS = [
        [-54, -19, -17, null], [-66, -19, -17, null], [-86, -19, -17, "cripta"], [-106, -19, -17, "pasillo"],
        [-128, -19, -17, "aranas"], [-138, -19, -17, null], [-176, -29, -27, "rey"],
    ];
    public const DOOR_HEIGHT = 4;

    /** Monstruos de cada sala: [tipo, x, z]. */
    public const WAVES = [
        "cripta" => [["zombi", -22, -80], ["zombi", -14, -80], ["zombi", -22, -72], ["zombi", -14, -72], ["momia", -18, -80]],
        "pasillo" => [["esqueleto", -19, -103], ["esqueleto", -17, -103]],
        "aranas" => [["arana", -24, -120], ["arana", -12, -120], ["arana", -18, -124],
            ["aranita", -23, -112], ["aranita", -13, -112], ["aranita", -18, -116]],
        "rey" => [["rey", -18, -166]],
    ];
    /** Guardias que llama el rey cuando se va quedando sin vida. */
    public const ROYAL_GUARD = [["esqueleto", -26, -158], ["esqueleto", -10, -158]];
    /** Por dónde pueden caminar los monstruos de cada sala (los del rey no se meten en los canales de lava). */
    public const ARENAS = [
        "cripta" => [-26, -85, -10, -67],
        "pasillo" => [-19, -105, -17, -87],
        "aranas" => [-28, -127, -8, -107],
        "rey" => [-34, -170, -2, -139],
    ];

    /** Trampas: calaveras en la pared que tiran flechas. [x de la calavera, z, hacia dónde tira en x]. */
    public const TRAPS = [[-20, -90, 1], [-16, -94, -1], [-20, -98, 1], [-16, -102, -1]];

    /** Dónde volvés si te ganan: sala => [x, z, yaw]. yaw 180 = mirando al norte. */
    public const CHECKPOINTS = [
        "armeria" => [-18, -57, 180], "cripta" => [-18, -84, 180], "pasillo" => [-18, -104, 180],
        "aranas" => [-18, -126, 180], "antesala" => [-18, -131, 180], "rey" => [-28, -168, 180],
        "tesoro" => [-28, -179, 180],
    ];

    /** El armero: [x, z, yaw] (270 = mirando al este). */
    public const ARMERO = [-22, -60, 270];

    public static function floor(int $g): int {
        return $g - Castle::DEPTH - self::DROP;
    }

    /** @return list<array{int, int, int, string, string, string}> [x, y, z, título, detalle, acción] */
    public static function signs(int $g): array {
        $l = $g - Castle::DEPTH;
        $f = self::floor($g);
        return [
            [-20, $l + 1, -37, "Catacumbas", "Bajá si te animás", ""],
            [-23, $f + 1, -56, "Armería", "Hablá con el armero", ""],
            [-13, $f + 1, -56, "Volver", "Tocá: al castillo", "salida"],
            [-13, $f + 1, -64, "La Cripta", "Zombis adelante", ""],
            [-21, $f + 1, -130, "Sala del Rey", "¿Estás listo?", ""],
            [-15, $f + 1, -130, "Descansá", "Acá te curás", ""],
            [-22, $f + 1, -186, "Volver", "Tocá: al castillo", "salida"],
            [-32, $f + 1, -182, "Tus récords", "Tocá: ver", "record"],
        ];
    }

    /** Bloques de una reja: lista de [x, y, z]. */
    public static function gateCells(int $g, string $room): array {
        $f = self::floor($g);
        $cells = [];
        foreach (self::DOORS as [$z, $x1, $x2, $gate]) {
            if ($gate !== $room) {
                continue;
            }
            for ($x = $x1; $x <= $x2; $x++) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    $cells[] = [$x, $y, $z];
                }
            }
        }
        return $cells;
    }

    /** En qué sala está un punto (las filas de las puertas no cuentan como sala). */
    public static function roomAt(int $g, float $x, float $y, float $z): ?string {
        $f = self::floor($g);
        foreach (self::ROOMS as $id => [, $x1, $z1, $x2, $z2, $h]) {
            if ($x >= $x1 && $x < $x2 + 1 && $z >= $z1 && $z < $z2 + 1 && $y >= $f && $y <= $f + $h + 1) {
                return $id;
            }
        }
        return null;
    }

    /** Toda la zona de las catacumbas (salas, puertas y escalera). */
    public static function inZone(int $g, float $x, float $y, float $z): bool {
        $f = self::floor($g);
        return $x >= -38 && $x < 3 && $z >= -189 && $z < -40 && $y >= $f - 1 && $y <= $g - Castle::DEPTH + 2;
    }

    // ------------------------------------------------------------------ construcción

    /** @param bool $gatesOpen solo para las pruebas: deja las rejas abiertas para ver que se llega a todos lados. */
    public static function ops(int $g, bool $gatesOpen = false): \Generator {
        $l = $g - Castle::DEPTH;
        $f = self::floor($g);
        yield from self::stairs($l, $f);
        yield from self::armeria($f);
        yield from self::cripta($f);
        yield from self::pasillo($f);
        yield from self::aranas($f);
        yield from self::antesala($f);
        yield from self::rey($f);
        yield from self::tesoro($f);
        yield from self::doors($f, $gatesOpen);
    }

    private static function h(int $x, int $y, int $z): int {
        return crc32("cat" . $x . "," . $y . "," . $z) % 1000;
    }

    private static function deep(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 140 => V::CRACKED_DEEPSLATE_BRICKS(),
            $r < 220 => V::DEEPSLATE_TILES(),
            $r < 250 => V::CRACKED_DEEPSLATE_TILES(),
            default => V::DEEPSLATE_BRICKS(),
        };
    }

    private static function old(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 200 => V::MOSSY_STONE_BRICKS(),
            $r < 330 => V::CRACKED_STONE_BRICKS(),
            $r < 450 => V::CRACKED_DEEPSLATE_BRICKS(),
            $r < 520 => V::MOSSY_COBBLESTONE(),
            default => V::DEEPSLATE_BRICKS(),
        };
    }

    private static function royal(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 160 => V::CRACKED_POLISHED_BLACKSTONE_BRICKS(),
            $r < 190 => V::GILDED_BLACKSTONE(),
            default => V::POLISHED_BLACKSTONE_BRICKS(),
        };
    }

    private static function skull(int $facing = Facing::UP): Block {
        return V::MOB_HEAD()->setMobHeadType(MobHeadType::SKELETON)->setFacing($facing);
    }

    private static function soulLight(): Block {
        return V::SOUL_LANTERN()->setHanging(true);
    }

    /**
     * Caja de una sala: piso, paredes, techo y aire adentro.
     * @param \Closure(int, int, int): Block $wall
     * @param \Closure(int, int): Block $floor
     */
    private static function shell(int $f, int $x1, int $z1, int $x2, int $z2, int $h, \Closure $wall, \Closure $floor, ?\Closure $ceiling = null): \Generator {
        $ceiling ??= $wall;
        for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
            for ($z = $z1 - 1; $z <= $z2 + 1; $z++) {
                $edge = $x < $x1 || $x > $x2 || $z < $z1 || $z > $z2;
                yield [$x, $f, $z, $edge ? $wall($x, $f, $z) : $floor($x, $z)];
                yield [$x, $f + $h + 1, $z, $ceiling($x, $f + $h + 1, $z)];
                for ($y = $f + 1; $y <= $f + $h; $y++) {
                    yield [$x, $y, $z, $edge ? $wall($x, $y, $z) : V::AIR()];
                }
            }
        }
    }

    private static function room(string $id): array {
        return self::ROOMS[$id];
    }

    /** Escalera de 13 escalones desde las mazmorras del castillo. */
    private static function stairs(int $l, int $f): \Generator {
        // abrir la pared norte de las mazmorras
        for ($x = -19; $x <= -17; $x++) {
            for ($y = $l + 1; $y <= $l + 4; $y++) {
                yield [$x, $y, -40, V::AIR()];
            }
        }
        for ($x = -20; $x <= -16; $x++) {
            yield [$x, $l + 5, -40, V::CHISELED_DEEPSLATE()];
        }
        $steps = $l - $f - 1;
        for ($k = 1; $k <= $steps; $k++) {
            $z = -40 - $k;
            $top = $l - $k;
            for ($x = -19; $x <= -17; $x++) {
                yield [$x, $top, $z, V::DEEPSLATE_BRICK_STAIRS()->setFacing(Facing::SOUTH)];
                for ($y = $top + 1; $y <= $top + 4; $y++) {
                    yield [$x, $y, $z, V::AIR()];
                }
                if ($top + 5 <= $l - 1) {
                    yield [$x, $top + 5, $z, self::deep($x, $top + 5, $z)];
                }
            }
            foreach ([-20, -16] as $x) {
                for ($y = $top; $y <= min($top + 4, $l - 1); $y++) {
                    yield [$x, $y, $z, self::deep($x, $y, $z)];
                }
            }
            if ($k % 4 === 2) {
                yield [-18, $top + 4, $z, self::soulLight()];
            }
        }
    }

    private static function armeria(int $f): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::room("armeria");
        yield from self::shell($f, $x1, $z1, $x2, $z2, $h,
            static fn(int $x, int $y, int $z): Block => self::deep($x, $y, $z),
            static fn(int $x, int $z): Block => ($x + $z) % 2 === 0 ? V::POLISHED_DEEPSLATE() : V::DEEPSLATE_TILES(),
            static fn(int $x, int $y, int $z): Block => V::DEEPSLATE_TILES());
        // alfombra roja del medio
        for ($z = $z1; $z <= $z2; $z++) {
            yield [-18, $f + 1, $z, V::CARPET()->setColor(DyeColor::RED)];
        }
        // pared oeste: la fragua y los bancos de trabajo (el armero queda en -22, -60)
        foreach ([[-65, V::BLAST_FURNACE()->setFacing(Facing::EAST)], [-64, V::ANVIL()->setFacing(Facing::NORTH)],
            [-63, V::SMITHING_TABLE()], [-58, V::FLETCHING_TABLE()], [-57, V::BARREL()]] as [$z, $block]) {
            yield [-24, $f + 1, $z, $block];
        }
        yield [-24, $f + 2, -57, V::BARREL()];
        yield [-23, $f + 1, -65, V::CAMPFIRE()];
        // pared este: depósito
        foreach ([-65, -64, -62, -61, -59, -58] as $z) {
            yield [-12, $f + 1, $z, $z % 2 === 0 ? V::BARREL() : V::CHEST()->setFacing(Facing::WEST)];
        }
        foreach ([-65, -64, -61] as $z) {
            yield [-12, $f + 2, $z, V::HAY_BALE()];
        }
        yield [-13, $f + 1, -60, V::LOOM()];
        // columnas con faroles de las almas
        foreach ([[-22, -64], [-14, -64], [-22, -56], [-14, -56]] as [$x, $z]) {
            if ($x === -22 && $z === -56) {
                continue;
            }
            for ($y = $f + 1; $y <= $f + $h; $y++) {
                yield [$x, $y, $z, V::POLISHED_DEEPSLATE()];
            }
        }
        foreach ([[-18, -63], [-18, -58], [-21, -60], [-15, -60]] as [$x, $z]) {
            yield [$x, $f + $h, $z, V::LANTERN()->setHanging(true)];
        }
        foreach ([-62, -57] as $z) {
            yield [$x2, $f + 3, $z, V::TORCH()->setFacing(Facing::WEST)];
            yield [$x1, $f + 3, $z, V::TORCH()->setFacing(Facing::EAST)];
        }
    }

    private static function cripta(int $f): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::room("cripta");
        yield from self::shell($f, $x1, $z1, $x2, $z2, $h,
            static fn(int $x, int $y, int $z): Block => self::old($x, $y, $z),
            static fn(int $x, int $z): Block => match (self::h($x, 0, $z) % 6) {
                0 => V::MOSSY_COBBLESTONE(), 1 => V::CRACKED_DEEPSLATE_TILES(), 2 => V::COBBLED_DEEPSLATE(),
                default => V::DEEPSLATE_TILES(),
            },
            static fn(int $x, int $y, int $z): Block => V::DEEPSLATE_BRICKS());
        // columnas
        foreach ([[-22, -83], [-14, -83], [-22, -76], [-14, -76], [-22, -69], [-14, -69]] as [$x, $z]) {
            for ($y = $f + 1; $y <= $f + $h; $y++) {
                yield [$x, $y, $z, $y === $f + 1 || $y === $f + $h ? V::CHISELED_DEEPSLATE() : V::POLISHED_DEEPSLATE()];
            }
            yield [$x, $f + $h - 1, $z + 1, V::COBWEB()];
        }
        // sarcófagos contra las paredes, con velas y calaveras
        foreach ([[-26, -25], [-11, -10]] as [$ax, $bx]) {
            foreach ([-83, -78, -73] as $zs) {
                for ($z = $zs; $z <= $zs + 2; $z++) {
                    foreach ([$ax, $bx] as $x) {
                        yield [$x, $f + 1, $z, V::SMOOTH_STONE()];
                        yield [$x, $f + 2, $z, V::STONE_BRICK_SLAB()];
                    }
                }
                $inner = $ax === -26 ? $bx + 1 : $ax - 1;
                yield [$inner, $f + 1, $zs, V::CANDLE()->setLit(true)->setCount(3)];
                yield [$inner, $f + 1, $zs + 2, self::skull()];
            }
        }
        // huesos tirados y telarañas en las esquinas de arriba
        foreach ([[-25, -68], [-11, -68], [-25, -84], [-11, -84]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::BONE_BLOCK()];
            yield [$x, $f + $h, $z, V::COBWEB()];
            yield [$x, $f + $h - 1, $z, V::COBWEB()];
        }
        foreach ([[-18, -84], [-18, -70], [-24, -77], [-12, -77]] as [$x, $z]) {
            yield [$x, $f + $h, $z, self::soulLight()];
        }
        foreach ([-80, -71] as $z) {
            yield [$x1, $f + 4, $z, V::SOUL_TORCH()->setFacing(Facing::EAST)];
            yield [$x2, $f + 4, $z, V::SOUL_TORCH()->setFacing(Facing::WEST)];
        }
    }

    private static function pasillo(int $f): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::room("pasillo");
        yield from self::shell($f, $x1, $z1, $x2, $z2, $h,
            static fn(int $x, int $y, int $z): Block => $y === $f + 3 && $z % 4 === 0 ? V::CHISELED_STONE_BRICKS() : self::old($x, $y, $z),
            static fn(int $x, int $z): Block => $x === -18 ? V::POLISHED_DEEPSLATE() : V::STONE_BRICKS(),
            static fn(int $x, int $y, int $z): Block => V::DEEPSLATE_BRICKS());
        foreach (self::TRAPS as [$tx, $tz, $dir]) {
            // la calavera queda metida en la pared, mirando al pasillo
            yield [$tx, $f + 2, $tz, self::skull($dir > 0 ? Facing::EAST : Facing::WEST)];
            yield [-18, $f + 1, $tz, V::STONE_PRESSURE_PLATE()];
        }
        foreach ([-88, -96, -104] as $z) {
            yield [-19, $f + $h, $z, V::COBWEB()];
        }
        foreach ([-92, -100] as $z) {
            yield [-18, $f + $h, $z, self::soulLight()];
        }
        yield [$x1, $f + 3, -88, V::SOUL_TORCH()->setFacing(Facing::EAST)];
        yield [$x2, $f + 3, -104, V::SOUL_TORCH()->setFacing(Facing::WEST)];
    }

    private static function aranas(int $f): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::room("aranas");
        yield from self::shell($f, $x1, $z1, $x2, $z2, $h,
            static fn(int $x, int $y, int $z): Block => match (self::h($x, $y, $z) % 5) {
                0 => V::MOSSY_COBBLESTONE(), 1 => V::COBBLESTONE(), default => V::COBBLED_DEEPSLATE(),
            },
            static fn(int $x, int $z): Block => match (self::h($x, 1, $z) % 6) {
                0, 1 => V::GRAVEL(), 2 => V::DIRT(), 3 => V::MOSSY_COBBLESTONE(), default => V::COBBLED_DEEPSLATE(),
            },
            static fn(int $x, int $y, int $z): Block => self::h($x, $y, $z) % 23 === 0 ? V::SHROOMLIGHT() : V::COBBLED_DEEPSLATE());
        $spawns = array_map(static fn(array $m): string => $m[1] . "," . $m[2], self::WAVES["aranas"]);
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $nearWall = min($x - $x1, $x2 - $x, $z - $z1, $z2 - $z);
                $r = self::h($x, 7, $z) % 100;
                // telarañas en el techo por todos lados
                if ($r < 30) {
                    yield [$x, $f + $h, $z, V::COBWEB()];
                }
                if ($r < 12) {
                    yield [$x, $f + $h - 1, $z, V::COBWEB()];
                }
                // y en el piso solo contra las paredes, lejos de las puertas
                if ($nearWall <= 1 && ($x < -21 || $x > -15) && !in_array($x . "," . $z, $spawns, true)) {
                    if ($r < 45) {
                        yield [$x, $f + 1, $z, V::COBWEB()];
                    } elseif ($r < 55) {
                        yield [$x, $f + 1, $z, V::BONE_BLOCK()];
                    } elseif ($r < 60) {
                        yield [$x, $f + 1, $z, self::skull()];
                    }
                }
            }
        }
        // estalagmitas de piedra
        foreach ([[-24, -110], [-12, -110], [-25, -124], [-11, -124], [-20, -120], [-16, -113]] as [$x, $z]) {
            $tall = 1 + self::h($x, 2, $z) % 3;
            for ($y = $f + 1; $y <= $f + $tall; $y++) {
                yield [$x, $y, $z, V::COBBLED_DEEPSLATE()];
            }
            yield [$x, $f + $h, $z, V::COBBLED_DEEPSLATE()];
            yield [$x, $f + $h - 1, $z, V::COBBLESTONE_WALL()];
        }
        foreach ([[-18, -110], [-18, -122], [-24, -117], [-12, -117]] as [$x, $z]) {
            yield [$x, $f + $h, $z, self::soulLight()];
        }
    }

    private static function antesala(int $f): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::room("antesala");
        yield from self::shell($f, $x1, $z1, $x2, $z2, $h,
            static fn(int $x, int $y, int $z): Block => self::royal($x, $y, $z),
            static fn(int $x, int $z): Block => ($x + $z) % 2 === 0 ? V::POLISHED_BLACKSTONE() : V::POLISHED_BLACKSTONE_BRICKS(),
            static fn(int $x, int $y, int $z): Block => V::POLISHED_BLACKSTONE());
        // fuente para curarse
        yield [-14, $f + 1, -134, V::WATER_CAULDRON()];
        yield [-22, $f + 1, -134, V::WATER_CAULDRON()];
        // braseros a los lados de la puerta del rey
        foreach ([-21, -15] as $x) {
            yield [$x, $f + 1, -137, V::POLISHED_BLACKSTONE_BRICKS()];
            yield [$x, $f + 2, -137, V::SOUL_CAMPFIRE()];
        }
        for ($z = $z1; $z <= $z2; $z++) {
            yield [-18, $f + 1, $z, V::CARPET()->setColor(DyeColor::RED)];
        }
        foreach ([[-18, -131], [-18, -135]] as [$x, $z]) {
            yield [$x, $f + $h, $z, V::LANTERN()->setHanging(true)];
        }
        foreach ([-133] as $z) {
            yield [$x1, $f + 3, $z, V::TORCH()->setFacing(Facing::EAST)];
            yield [$x2, $f + 3, $z, V::TORCH()->setFacing(Facing::WEST)];
        }
    }

    private static function rey(int $f): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::room("rey");
        yield from self::shell($f, $x1, $z1, $x2, $z2, $h,
            static fn(int $x, int $y, int $z): Block => self::royal($x, $y, $z),
            static fn(int $x, int $z): Block => ($x + $z) % 2 === 0 ? V::POLISHED_BLACKSTONE() : V::POLISHED_BLACKSTONE_BRICKS(),
            static fn(int $x, int $y, int $z): Block => V::POLISHED_BLACKSTONE());
        // canales de lava detrás de rejas contra las paredes este y oeste
        foreach ([[$x1, $x1 + 1], [$x2, $x2 - 1]] as [$lx, $bx]) {
            for ($z = $z1; $z <= $z2; $z++) {
                yield [$lx, $f, $z, V::LAVA()];
                for ($y = $f + 1; $y <= $f + 3; $y++) {
                    yield [$bx, $y, $z, V::IRON_BARS()];
                }
            }
        }
        // columnas gruesas
        foreach ([-30, -7] as $px) {
            foreach ([-146, -157, -168] as $pz) {
                for ($dx = 0; $dx <= 1; $dx++) {
                    for ($dz = 0; $dz <= 1; $dz++) {
                        for ($y = $f + 1; $y <= $f + $h; $y++) {
                            $edge = $y === $f + 1 || $y === $f + $h;
                            yield [$px + $dx, $y, $pz + $dz, $edge ? V::CHISELED_POLISHED_BLACKSTONE() : V::POLISHED_BLACKSTONE_BRICKS()];
                        }
                    }
                }
                foreach ([[$px - 1, $pz, Facing::WEST], [$px + 2, $pz + 1, Facing::EAST]] as [$tx, $tz, $face]) {
                    yield [$tx, $f + 4, $tz, V::SOUL_TORCH()->setFacing($face)];
                }
            }
        }
        // alfombra hasta el trono
        for ($z = -164; $z <= -140; $z++) {
            yield [-18, $f + 1, $z, V::CARPET()->setColor(DyeColor::RED)];
            if ($z % 2 === 0) {
                foreach ([-19, -17] as $x) {
                    yield [$x, $f + 1, $z, V::CARPET()->setColor(DyeColor::YELLOW)];
                }
            }
        }
        // estrado y trono
        for ($x = -22; $x <= -14; $x++) {
            yield [$x, $f + 1, -171, V::POLISHED_BLACKSTONE_BRICK_STAIRS()->setFacing(Facing::NORTH)];
            for ($z = -175; $z <= -172; $z++) {
                yield [$x, $f + 1, $z, V::POLISHED_BLACKSTONE()];
            }
        }
        for ($x = -20; $x <= -16; $x++) {
            yield [$x, $f + 2, -172, V::POLISHED_BLACKSTONE_BRICK_STAIRS()->setFacing(Facing::NORTH)];
            for ($z = -175; $z <= -173; $z++) {
                yield [$x, $f + 2, $z, V::GILDED_BLACKSTONE()];
            }
        }
        yield [-18, $f + 3, -174, V::POLISHED_BLACKSTONE_STAIRS()->setFacing(Facing::NORTH)];
        yield [-19, $f + 3, -174, V::POLISHED_BLACKSTONE_BRICK_WALL()];
        yield [-17, $f + 3, -174, V::POLISHED_BLACKSTONE_BRICK_WALL()];
        for ($y = $f + 3; $y <= $f + 6; $y++) {
            yield [-18, $y, -175, $y === $f + 6 ? V::GOLD() : V::GILDED_BLACKSTONE()];
        }
        foreach ([-21, -15] as $x) {
            for ($y = $f + 2; $y <= $f + 4; $y++) {
                yield [$x, $y, -175, V::GOLD()];
            }
            yield [$x, $f + 5, -175, V::SOUL_CAMPFIRE()];
        }
        // arañas de luz colgando del techo
        foreach ([[-18, -150], [-18, -160], [-26, -152], [-10, -152], [-26, -164], [-10, -164]] as [$x, $z]) {
            for ($y = $f + 10; $y <= $f + $h; $y++) {
                yield [$x, $y, $z, V::CHAIN()];
            }
            yield [$x, $f + 9, $z, V::LANTERN()->setHanging(true)];
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
                for ($y = $f + 11; $y <= $f + $h; $y++) {
                    yield [$x + $dx, $y, $z + $dz, V::CHAIN()];
                }
                yield [$x + $dx, $f + 10, $z + $dz, V::SOUL_LANTERN()->setHanging(true)];
            }
        }
        // calaveras de los que no pudieron
        foreach ([[-33, -142], [-3, -142], [-33, -173], [-3, -173], [-25, -172], [-11, -172]] as [$x, $z]) {
            yield [$x, $f + 1, $z, self::skull()];
        }
    }

    private static function tesoro(int $f): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::room("tesoro");
        yield from self::shell($f, $x1, $z1, $x2, $z2, $h,
            static fn(int $x, int $y, int $z): Block => self::h($x, $y, $z) % 4 === 0 ? V::GILDED_BLACKSTONE() : V::POLISHED_BLACKSTONE_BRICKS(),
            static fn(int $x, int $z): Block => ($x + $z) % 2 === 0 ? V::GOLD() : V::POLISHED_BLACKSTONE(),
            static fn(int $x, int $y, int $z): Block => ($x + $z) % 4 === 0 ? V::SEA_LANTERN() : V::POLISHED_BLACKSTONE());
        // montañas de oro, diamante y esmeralda al fondo
        foreach ([[-31, V::GOLD()], [-26, V::DIAMOND()]] as [$px, $block]) {
            for ($dx = -1; $dx <= 1; $dx++) {
                for ($z = -187; $z <= -185; $z++) {
                    $height = 3 - abs($dx) - ($z === -185 ? 1 : 0);
                    for ($y = $f + 1; $y <= $f + max(1, $height); $y++) {
                        yield [$px + $dx, $y, $z, clone $block];
                    }
                }
            }
        }
        // cofres contra las paredes
        foreach ([-183, -181, -179] as $z) {
            yield [$x1, $f + 1, $z, V::CHEST()->setFacing(Facing::EAST)];
            yield [$x2, $f + 1, $z, V::CHEST()->setFacing(Facing::WEST)];
        }
        foreach ([[-27, -180], [-27, -184]] as [$x, $z]) {
            yield [$x, $f + $h, $z, V::LANTERN()->setHanging(true)];
        }
        // arco de la salida
        foreach ([-23, -21] as $x) {
            for ($y = $f + 1; $y <= $f + 3; $y++) {
                yield [$x, $y, -187, V::CRYING_OBSIDIAN()];
            }
        }
        yield [-22, $f + 3, -187, V::CRYING_OBSIDIAN()];
    }

    private static function doors(int $f, bool $gatesOpen): \Generator {
        foreach (self::DOORS as [$z, $x1, $x2, $gate]) {
            for ($x = $x1; $x <= $x2; $x++) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    yield [$x, $y, $z, $gate !== null && !$gatesOpen ? V::IRON_BARS() : V::AIR()];
                }
            }
            foreach ([$x1 - 1, $x2 + 1] as $x) {
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    yield [$x, $y, $z, V::CHISELED_DEEPSLATE()];
                }
            }
            for ($x = $x1 - 1; $x <= $x2 + 1; $x++) {
                yield [$x, $f + self::DOOR_HEIGHT + 1, $z, V::CHISELED_DEEPSLATE()];
            }
        }
    }
}
