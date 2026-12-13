<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\utils\MobHeadType;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;
use pocketmine\math\Axis;
use pocketmine\math\Facing;

/**
 * Las Cuevas del Pombero: la mazmorra de Misiones, adentro de la herradura de las Cataratas. Se entra por el
 * Paseo Inferior, atravesando la cortina de agua del lado oeste.
 *
 * Siete salas: la Gruta de la Cascada (segura, el baqueano te equipa) → el Río Escondido (ahogados) → el Pasillo
 * de las Lianas (calaveras que tiran flechas y arañitas) → la Cueva de las Tarántulas → la Gruta del Arcoíris
 * (segura, te curás) → el Monte del Pombero (jefe final) → el Tesoro de los Jesuitas.
 *
 * El Pombero es un personaje de los cuentos guaraníes: un duende de la selva que silba de noche. Dicen que si le
 * dejás miel y tabaco te deja tranquilo.
 */
final class CuevasPombero extends DungeonPlan {

    public const WORLD = "misiones";
    public const META = MisionesCiudad::META;

    public const KEY = "pombero";
    public const NAME = "las Cuevas del Pombero";
    public const ENTRY_ROOM = "gruta";
    public const FIRST_FIGHT = "rio";
    public const BOSS_ROOM = "pombero";
    public const BOSS = "el Pombero";
    public const BOSS_SHORT = "al Pombero";
    public const BOSS_RISE = "¡Se escucha un silbido entre los árboles! El Pombero te vio.";
    public const GUARDS_CALL = "¡El Pombero silba y salen los ahogados del agua!";
    public const WIN_TITLE = "¡VENCISTE AL POMBERO!";
    public const AFTER_WIN = "Pasá al Tesoro de los Jesuitas: la reja del fondo se abrió.";
    public const BRIEFING = "Adelante hay 4 salas: el Río Escondido, el Pasillo de las Lianas, la Cueva de las Tarántulas y el Monte del Pombero. Cada paso se abre cuando vencés a todos.";
    public const TRAP_ROOM = "lianas";
    public const FIRST_PRIZE = 140;
    public const DAILY_PRIZE = 25;
    public const ARMERO_NAME = "El Baqueano";

    /** Salas: id => [nombre, x1, z1, x2, z2, alto interior]. */
    public const ROOMS = [
        "gruta" => ["La Gruta de la Cascada", -32, 120, -24, 128, 6],
        "rio" => ["El Río Escondido", -40, 130, -24, 142, 8],
        "lianas" => ["El Pasillo de las Lianas", -27, 144, -25, 156, 5],
        "tarantulas" => ["La Cueva de las Tarántulas", -28, 158, -12, 170, 8],
        "arcoiris" => ["La Gruta del Arcoíris", -10, 160, -2, 168, 6],
        "pombero" => ["El Monte del Pombero", 0, 156, 18, 172, 11],
        "tesoro" => ["El Tesoro de los Jesuitas", 20, 160, 28, 168, 7],
    ];
    public const SAFE = ["gruta", "arcoiris", "tesoro"];

    /** Pasos: [eje, fila, desde, hasta, sala que hay que ganar (null = siempre abierto)]. Eje "x": pared en x fija. */
    public const DOORS = [
        ["x", -23, 123, 125, null], ["z", 129, -29, -27, null], ["z", 143, -27, -25, "rio"],
        ["z", 157, -27, -25, "lianas"], ["x", -11, 163, 165, "tarantulas"], ["x", -1, 163, 165, null],
        ["x", 19, 163, 165, "pombero"],
    ];
    public const DOOR_HEIGHT = 4;

    public const WAVES = [
        "rio" => [["ahogado", -36, 133], ["ahogado", -30, 133], ["ahogado", -36, 140], ["ahogado", -29, 140], ["ahogado", -33, 137]],
        "lianas" => [["aranita", -26, 148], ["aranita", -26, 153]],
        "tarantulas" => [["arana", -24, 162], ["arana", -17, 162], ["arana", -21, 168], ["aranita", -15, 167], ["aranita", -26, 167], ["aranita", -14, 160]],
        "pombero" => [["pombero", 9, 167]],
    ];
    public const ROYAL_GUARD = [["ahogado", 3, 159], ["ahogado", 15, 159]];
    public const ARENAS = [
        "rio" => [-40, 130, -24, 142],
        "lianas" => [-27, 144, -25, 156],
        "tarantulas" => [-28, 158, -12, 170],
        "pombero" => [1, 157, 17, 171],
    ];
    /** Calaveras escondidas entre las lianas: [x de la calavera, z, hacia dónde tira en x]. */
    public const TRAPS = [[-28, 146, 1], [-24, 149, -1], [-28, 152, 1], [-24, 155, -1]];

    /** Dónde volvés si te ganan (al lado de la salida de la última sala ganada). yaw 0 = mirando al sur. */
    public const CHECKPOINTS = [
        "gruta" => [-28, 126, 0], "rio" => [-26, 141, 0], "lianas" => [-26, 155, 0], "tarantulas" => [-13, 164, 270],
        "arcoiris" => [-3, 164, 270], "pombero" => [17, 164, 270], "tesoro" => [22, 164, 270],
    ];
    public const ARMERO = [-31, 124, 270];

    /** Afuera, en el Paseo Inferior frente a la cortina de agua (a donde lleva el cartel «Volver»). */
    public const OUTSIDE = [-19, 124, 270];

    /** Boca de la cueva: el hueco en la roca detrás de la cascada. */
    private const MOUTH = [-22, 123, 125];

    public static function gateBlock(): Block {
        return V::JUNGLE_FENCE();
    }

    public static function subtitle(string $room, bool $cleared): string {
        return match ($room) {
            "gruta" => "Hablá con el Baqueano para equiparte",
            "rio" => $cleared ? "Ya lo ganaste" : "¡Los ahogados salen del agua!",
            "lianas" => $cleared ? "Ya lo ganaste" : "¡Cuidado con las flechas entre las lianas!",
            "tarantulas" => $cleared ? "Ya la ganaste" : "¡Cuidado, las tarántulas saltan!",
            "arcoiris" => "Descansá al lado de la cascadita: acá te curás",
            "pombero" => $cleared ? "El Pombero ya se fue" : "El jefe final. ¡Mucha suerte!",
            "tesoro" => "¡Encontraste el tesoro de los jesuitas!",
            default => "",
        };
    }

    public static function prizes(): array {
        $sword = VanillaItems::DIAMOND_SWORD()->setCustomName("§2Espada del Monte")
            ->setLore(["§7Se la ganaste al Pombero"]);
        $sword->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), 4));
        $boots = VanillaItems::DIAMOND_BOOTS()->setCustomName("§2Botas de la Selva")
            ->setLore(["§7Para saltar por las cataratas sin golpearte"]);
        $boots->addEnchantment(new EnchantmentInstance(VanillaEnchantments::FEATHER_FALLING(), 4));
        return [["la Espada del Monte", $sword, false], ["las Botas de la Selva", $boots, true]];
    }

    public static function floor(int $g): int {
        return $g;
    }

    public static function signs(int $g): array {
        $f = self::floor($g);
        return [
            [-19, $g + 1, 119, "Cuevas del Pombero", "Mazmorra: ¿te animás?", ""],
            [-15, $g + 1, 105, "Cuevas del Pombero", "Detrás de la cascada del fondo", ""],
            [-24, $f + 1, 127, "Volver", "Tocá: salir de la cueva", "salida"],
            [-30, $f + 1, 128, "El Río Escondido", "Ahogados adelante", ""],
            [-9, $f + 1, 160, "Descansá", "Acá te curás", ""],
            [-3, $f + 1, 160, "El Pombero", "¿Estás listo?", ""],
            [27, $f + 1, 161, "Volver", "Tocá: salir de la cueva", "salida"],
            [27, $f + 1, 167, "Tus récords", "Tocá: ver", "record"],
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
        return $x >= -42 && $x < 31 && $z >= 118 && $z < 175 && $y >= $f - 1 && $y <= $f + 14;
    }

    /**
     * Cuánto tiene que tener de alto el terreno de arriba para tapar las salas (con un bloque de roca y el pasto
     * sobre el techo); baja de a un bloque alrededor, así la loma se puede caminar.
     */
    public static function coverAt(int $x, int $z): int {
        $best = 0;
        foreach (self::ROOMS as [, $x1, $z1, $x2, $z2, $h]) {
            $dx = max($x1 - 1 - $x, 0, $x - $x2 - 1);
            $dz = max($z1 - 1 - $z, 0, $z - $z2 - 1);
            $best = max($best, $h + 3 - max($dx, $dz));
        }
        return $best;
    }

    /** Cerca de la boca de la cueva no crecen árboles (para que se vea la entrada). */
    public static function nearMouth(int $x, int $z): bool {
        return $x >= -30 && $x <= -18 && $z >= 116 && $z <= 132;
    }

    // ------------------------------------------------------------------ construcción

    /** @param bool $gatesOpen solo para las pruebas: deja los pasos abiertos. */
    public static function ops(int $g, bool $gatesOpen = false): \Generator {
        $f = self::floor($g);
        yield from self::gruta($f);
        yield from self::rio($f);
        yield from self::lianas($f);
        yield from self::tarantulas($f);
        yield from self::arcoiris($f);
        yield from self::pombero($f);
        yield from self::tesoro($f);
        yield from self::doors($f, $gatesOpen);
        yield from self::mouth($g);
    }

    private static function h(int $x, int $y, int $z): int {
        return crc32("pom" . $x . "," . $y . "," . $z) % 1000;
    }

    /** Roca húmeda de la cueva: basalto, piedra con musgo y tierra colorada. */
    private static function rock(int $x, int $y, int $z): Block {
        $r = self::h($x, $y, $z);
        return match (true) {
            $r < 280 => V::BASALT(),
            $r < 430 => V::MOSSY_COBBLESTONE(),
            $r < 560 => V::SMOOTH_BASALT(),
            $r < 640 => Primitives::terracotta("RED"),
            $r < 720 => V::MOSSY_STONE_BRICKS(),
            $r < 800 => V::TUFF(),
            default => V::STONE(),
        };
    }

    private static function rockWall(): \Closure {
        return static fn(int $x, int $y, int $z): Block => self::rock($x, $y, $z);
    }

    private static function skull(int $facing = Facing::UP): Block {
        return V::MOB_HEAD()->setMobHeadType(MobHeadType::SKELETON)->setFacing($facing);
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

    /** Lianas colgando del techo y de las paredes de una sala (no tapan el paso: se atraviesan). */
    private static function vines(int $f, string $id, int $every): \Generator {
        [, $x1, $z1, $x2, $z2, $h] = self::ROOMS[$id];
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                $r = self::h($x, 50, $z);
                if ($r % $every !== 0) {
                    continue;
                }
                $long = 1 + $r % 3;
                // lianas de cueva que cuelgan del techo, algunas con bayas que brillan
                for ($k = 0; $k < $long && $h - $k >= 4; $k++) {
                    $last = $k === $long - 1 || $h - $k - 1 < 4;
                    yield [$x, $f + $h - $k, $z, V::CAVE_VINES()->setHead($last)->setBerries($r % 2 === 0)];
                }
            }
        }
    }

    /** La boca: un hueco en la roca detrás de la cortina de agua, con marco de troncos. */
    private static function mouth(int $g): \Generator {
        [$x, $za, $zb] = self::MOUTH;
        for ($z = $za; $z <= $zb; $z++) {
            yield [$x, $g, $z, V::MOSSY_COBBLESTONE()];
            for ($y = $g + 1; $y <= $g + self::DOOR_HEIGHT; $y++) {
                yield [$x, $y, $z, V::AIR()];
            }
        }
        foreach ([$za - 1, $zb + 1] as $z) {
            for ($y = $g + 1; $y <= $g + self::DOOR_HEIGHT; $y++) {
                yield [$x, $y, $z, V::JUNGLE_LOG()];
            }
        }
        for ($z = $za - 1; $z <= $zb + 1; $z++) {
            yield [$x, $g + self::DOOR_HEIGHT + 1, $z, V::JUNGLE_LOG()->setAxis(Axis::Z)];
        }
        yield [$x, $g + self::DOOR_HEIGHT + 2, $za + 1, self::skull(Facing::EAST)];
    }

    private static function gruta(int $f): \Generator {
        yield from self::shell($f, "gruta", self::rockWall(),
            static fn(int $x, int $z): Block => self::h($x, 1, $z) % 3 === 0 ? V::GRAVEL() : V::MOSSY_COBBLESTONE());
        // el campamento del baqueano: hamaca paraguaya, fogón, barriles, cofre y su mapa en la pared
        foreach ([-31, -27] as $x) {
            yield [$x, $f + 1, 121, V::JUNGLE_FENCE()];
            yield [$x, $f + 2, 121, V::JUNGLE_FENCE()];
        }
        foreach ([-30, -29, -28] as $i => $x) {
            yield [$x, $f + 2, 121, BaKit::wool($i === 1 ? DyeColor::RED : DyeColor::WHITE)];
        }
        yield [-28, $f + 1, 126, V::CAMPFIRE()];
        yield [-32, $f + 1, 128, V::BARREL()];
        yield [-31, $f + 1, 128, V::BARREL()];
        yield [-32, $f + 2, 128, V::BARREL()];
        yield [-24, $f + 1, 121, V::CHEST()->setFacing(Facing::WEST)];
        yield [-32, $f + 1, 120, V::CRAFTING_TABLE()];
        foreach ([[-32, 3, 123], [-32, 3, 124], [-32, 4, 124], [-32, 4, 125]] as [$x, $dy, $z]) {
            yield [$x, $f + $dy, $z, BaKit::clay(DyeColor::WHITE)];
        }
        // goteras de la cascada: un charquito y flores que brillan en el techo
        yield [-25, $f, 128, V::WATER()];
        foreach ([[-29, 123], [-26, 126], [-30, 127]] as [$x, $z]) {
            yield [$x, $f + 6, $z, V::SPORE_BLOSSOM()];
        }
        foreach ([-30, -26] as $x) {
            yield [$x, $f + 6, 124, BaKit::hanging()];
        }
    }

    private static function rio(int $f): \Generator {
        yield from self::shell($f, "rio", self::rockWall(), static function (int $x, int $z): Block {
            // el río escondido cruza la sala de oeste a este, al ras del piso (se puede vadear)
            if ($z >= 135 && $z <= 137) {
                return V::WATER();
            }
            return self::h($x, 2, $z) % 4 === 0 ? V::GRAVEL() : V::SMOOTH_BASALT();
        });
        // puente de troncos sobre el río, en la línea de los pasos
        for ($z = 135; $z <= 137; $z++) {
            for ($x = -29; $x <= -27; $x++) {
                yield [$x, $f, $z, V::JUNGLE_PLANKS()];
            }
        }
        // camalotes, una canoa hundida, plantas de agua y luces verdes en el agua
        foreach ([[-38, 136], [-34, 135], [-32, 137], [-25, 136]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::LILY_PAD()];
        }
        foreach ([[-36, 137], [-31, 135]] as [$x, $z]) {
            yield [$x, $f, $z, V::SEA_LANTERN()];
        }
        for ($x = -39; $x <= -35; $x++) {
            yield [$x, $f + 1, 132, V::JUNGLE_SLAB()];
        }
        yield [-39, $f + 1, 131, V::JUNGLE_PLANKS()];
        yield [-35, $f + 1, 131, V::JUNGLE_PLANKS()];
        foreach ([[-40, 134], [-24, 139], [-40, 140]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::BIG_DRIPLEAF_HEAD()];
        }
        foreach ([[-37, 139], [-26, 133]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::SMALL_DRIPLEAF()];
        }
        foreach ([[-36, 133], [-28, 133], [-36, 140], [-28, 140]] as [$x, $z]) {
            yield [$x, $f + 8, $z, V::GLOWSTONE()];
        }
        yield from self::vines($f, "rio", 7);
    }

    private static function lianas(int $f): \Generator {
        yield from self::shell($f, "lianas", static function (int $x, int $y, int $z): Block {
            // paredes tapadas de hojas y troncos: parece un túnel de selva
            $r = self::h($x, $y, $z);
            return match (true) {
                $r < 450 => V::JUNGLE_LEAVES()->setNoDecay(true),
                $r < 600 => V::JUNGLE_LOG(),
                default => self::rock($x, $y, $z),
            };
        }, static fn(int $x, int $z): Block => self::h($x, 3, $z) % 3 === 0 ? V::DIRT() : V::PODZOL());
        foreach (self::TRAPS as [$tx, $tz, $dir]) {
            yield [$tx, $f + 2, $tz, self::skull($dir > 0 ? Facing::EAST : Facing::WEST)];
        }
        foreach ([147, 151, 155] as $z) {
            yield [-26, $f + 5, $z, BaKit::hanging()];
        }
        yield from self::vines($f, "lianas", 3);
    }

    private static function tarantulas(int $f): \Generator {
        yield from self::shell($f, "tarantulas", self::rockWall(),
            static fn(int $x, int $z): Block => match (self::h($x, 4, $z) % 4) { 0 => V::GRAVEL(), 1 => V::PODZOL(), default => V::DIRT() });
        // nidos de tarántula (bolsas de seda), telarañas arriba en los rincones y huesos
        foreach ([[-28, 158], [-12, 158], [-28, 170], [-12, 170], [-20, 170]] as $i => [$x, $z]) {
            yield [$x, $f + 1, $z, BaKit::wool(DyeColor::WHITE)];
            if ($i % 2 === 0) {
                yield [$x, $f + 2, $z, BaKit::wool(DyeColor::LIGHT_GRAY)];
            }
            yield [$x, $f + 8, $z, V::COBWEB()];
        }
        foreach ([[-24, 158], [-16, 170], [-28, 164]] as $i => [$x, $z]) {
            yield [$x, $f + 1, $z, $i === 1 ? self::skull() : V::BONE_BLOCK()];
        }
        // raíces de los árboles de arriba que atraviesan el techo, y hongos que alumbran
        foreach ([[-24, 165], [-16, 162]] as [$x, $z]) {
            for ($y = $f + 1; $y <= $f + 8; $y++) {
                yield [$x, $y, $z, V::JUNGLE_LOG()];
            }
        }
        foreach ([[-22, 160], [-14, 168], [-26, 161], [-18, 165]] as [$x, $z]) {
            yield [$x, $f + 8, $z, V::SHROOMLIGHT()];
        }
        foreach ([[-27, 160], [-13, 163], [-21, 169]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::DEAD_BUSH()];
        }
        yield from self::vines($f, "tarantulas", 11);
    }

    private static function arcoiris(int $f): \Generator {
        yield from self::shell($f, "arcoiris", static function (int $x, int $y, int $z): Block {
            // cristales de todos los colores en las paredes, como el arcoíris de las cataratas
            $colors = [DyeColor::RED, DyeColor::ORANGE, DyeColor::YELLOW, DyeColor::LIME, DyeColor::LIGHT_BLUE, DyeColor::BLUE, DyeColor::PURPLE];
            $r = self::h($x, $y, $z);
            return $r % 4 === 0 && $y > 3 ? BaKit::glass($colors[$r % 7]) : self::rock($x, $y, $z);
        }, static fn(int $x, int $z): Block => V::SMOOTH_BASALT());
        // una cascadita que cae a un piletón
        for ($y = $f + 1; $y <= $f + 6; $y++) {
            yield [-6, $y, 168, V::WATER()];
        }
        foreach ([[-7, 167], [-6, 167], [-5, 167], [-7, 168], [-5, 168]] as [$x, $z]) {
            yield [$x, $f, $z, V::WATER()];
        }
        yield [-6, $f, 168, V::WATER()];
        yield [-4, $f + 1, 161, V::CAMPFIRE()];
        foreach ([-9, -3] as $x) {
            yield [$x, $f + 1, 166, BaKit::stair(V::JUNGLE_STAIRS(), Facing::SOUTH)];
        }
        foreach ([[-8, 162], [-4, 166], [-8, 167]] as [$x, $z]) {
            yield [$x, $f + 6, $z, V::SEA_LANTERN()];
        }
    }

    private static function pombero(int $f): \Generator {
        yield from self::shell($f, "pombero", self::rockWall(),
            static fn(int $x, int $z): Block => self::h($x, 6, $z) % 5 === 0 ? V::PODZOL() : V::GRASS());
        // el monte del Pombero: troncos enormes en las esquinas que sostienen el techo
        foreach ([[1, 157], [17, 157], [1, 171], [17, 171]] as [$x, $z]) {
            for ($y = $f + 1; $y <= $f + 11; $y++) {
                yield [$x, $y, $z, V::JUNGLE_LOG()];
            }
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
                $nx = $x + $dx;
                $nz = $z + $dz;
                if ($nx >= 0 && $nx <= 18 && $nz >= 156 && $nz <= 172) {
                    yield [$nx, $f + 11, $nz, V::JUNGLE_LEAVES()->setNoDecay(true)];
                    yield [$nx, $f + 10, $nz, V::CAVE_VINES()->setHead(true)->setBerries(true)];
                }
            }
        }
        // su rancho al fondo: horcones, techo de paja, la ofrenda de miel y la luz de las luciérnagas
        foreach ([[6, 171], [12, 171], [6, 169], [12, 169]] as [$x, $z]) {
            for ($y = $f + 1; $y <= $f + 3; $y++) {
                yield [$x, $y, $z, V::JUNGLE_FENCE()];
            }
        }
        for ($x = 6; $x <= 12; $x++) {
            for ($z = 169; $z <= 171; $z++) {
                yield [$x, $f + 4, $z, V::HAY_BALE()];
            }
        }
        yield [8, $f + 1, 171, V::HONEYCOMB()];
        yield [9, $f + 1, 171, V::BARREL()];
        yield [10, $f + 1, 171, V::FLOWER_POT()];
        for ($x = 2; $x <= 16; $x += 3) {
            for ($z = 158; $z <= 170; $z += 4) {
                if (self::h($x, 11, $z) % 2 === 0) {
                    yield [$x, $f + 11, $z, V::GLOWSTONE()];
                }
            }
        }
        // helechos y arbustos contra las paredes (el centro queda libre para pelear)
        for ($x = 0; $x <= 18; $x++) {
            foreach ([156, 172] as $z) {
                if (self::h($x, 7, $z) % 3 === 0 && $x !== 1 && $x !== 17 && ($x < 6 || $x > 12 || $z === 156)) {
                    yield [$x, $f + 1, $z, V::FERN()];
                }
            }
        }
        foreach ([[0, 160], [18, 160], [0, 168], [18, 168]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::JUNGLE_LEAVES()->setNoDecay(true)];
        }
        yield from self::vines($f, "pombero", 13);
    }

    private static function tesoro(int $f): \Generator {
        yield from self::shell($f, "tesoro", static function (int $x, int $y, int $z): Block {
            // una bóveda de las misiones: piedra arenisca roja tallada, como en San Ignacio
            return match (self::h($x, $y, $z) % 5) {
                0 => V::CHISELED_RED_SANDSTONE(),
                1 => V::RED_SANDSTONE(),
                default => V::CUT_RED_SANDSTONE(),
            };
        }, static fn(int $x, int $z): Block => ($x + $z) % 2 === 0 ? V::RED_SANDSTONE() : V::SMOOTH_RED_SANDSTONE());
        foreach ([[21, 160], [24, 160], [21, 168], [24, 168]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::CHEST()->setFacing($z === 160 ? Facing::SOUTH : Facing::NORTH)];
        }
        foreach ([[28, 163, V::GOLD()], [28, 164, V::EMERALD()], [28, 165, V::GOLD()]] as [$x, $z, $block]) {
            yield [$x, $f + 1, $z, $block];
            yield [$x, $f + 2, $z, clone $block];
        }
        yield [28, $f + 3, 164, V::BELL()];
        yield [26, $f + 1, 164, V::LECTERN()->setFacing(Facing::WEST)];
        foreach ([[22, 162], [22, 166], [26, 162], [26, 166]] as [$x, $z]) {
            yield [$x, $f + 1, $z, V::CANDLE()->setLit(true)->setCount(3)];
        }
        yield [24, $f + 7, 164, BaKit::hanging()];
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
                for ($y = $f + 1; $y <= $f + self::DOOR_HEIGHT; $y++) {
                    yield [...$at($i, $y), V::JUNGLE_LOG()];
                }
            }
            for ($i = $a - 1; $i <= $b + 1; $i++) {
                yield [...$at($i, $f + self::DOOR_HEIGHT + 1), V::JUNGLE_LOG()->setAxis($axis === "x" ? Axis::Z : Axis::X)];
            }
        }
    }
}
