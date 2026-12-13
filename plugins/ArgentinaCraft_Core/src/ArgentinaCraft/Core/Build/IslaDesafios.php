<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\math\Facing;

/**
 * La Isla de los Desafíos: un mundo propio armado como un programa de juegos gigante.
 * Plaza del Show con el trofeo, escenario con pantalla, la Bóveda del Millón (se abre con todas las medallas)
 * y las pruebas: la Torre Arcoíris (parkour), la Fiesta de Colores, el Laberinto, el Botón Misterioso,
 * el Coliseo (pelea, con su propia mazmorra) y la Gran Fuga de la Cárcel.
 *
 * Coordenadas: x crece al este, z crece al sur. $g es la altura del pasto (63 en el mundo plano).
 */
final class IslaDesafios {

    public const WORLD = "isla";
    public const PRESET = "2;bedrock,58xstone,4xdirt,grass;1;";
    public const META = "isla:v1";
    public const NAME = "la Isla de los Desafíos";
    /** Toda la isla con el mar alrededor. Afuera de esto hay una pared invisible. */
    public const BOUNDS = [-86, -68, 92, 74];
    /** La isla en sí (adentro va el pasto, afuera el mar). */
    private const CORE = [-80, -62, 86, 68];
    public const SPAWN = [0, 12, 180];
    /** Rulo, el presentador: arriba del escenario, mirando a la plaza. [x, dy, z, yaw] */
    public const PRESENTER = [0, 3, -26, 0];

    // ---------------------------------------------------------------- pruebas (las usa ShowGame)

    /** Torre Arcoíris: centro del pilar, radio de la escalera, cantidad de escalones y descansos. */
    public const TOWER = [48, 0];
    public const TOWER_RADIUS = 6.0;
    public const TOWER_STEPS = 40;
    public const TOWER_STEP_DEG = 29.0;
    public const TOWER_CHECKPOINTS = [10, 20, 30];
    public const TOWER_POOL = 11.5;
    /** Donde arrancás la torre (sobre el muelle): [x, z, yaw]. */
    public const TOWER_START = [38, 0, 270];

    /** Fiesta de Colores: piso de 5x5 baldosas de 3x3. */
    public const COLOR_FLOOR = [-53, -7, -39, 7];
    public const COLOR_TILE = 3;
    public const COLOR_RIM_RETURN = [-46, 9, 180];
    /** Pantalla de color arriba de la tribuna norte: x1, y1 (sobre el pasto), x2, y2, z. */
    public const COLOR_PANEL = [-49, 8, -43, 10, -16];
    /** Colores que se usan en el piso. */
    public const COLORS = [
        "RED" => "ROJO", "ORANGE" => "NARANJA", "YELLOW" => "AMARILLO", "LIME" => "VERDE",
        "LIGHT_BLUE" => "CELESTE", "BLUE" => "AZUL", "PURPLE" => "VIOLETA", "PINK" => "ROSA",
    ];

    /** Laberinto: esquina noroeste, celdas y paso. */
    public const MAZE_ORIGIN = [-73, 22];
    public const MAZE_CELLS = 13;
    public const MAZE_PITCH = 3;
    public const MAZE_DOOR = 6;
    public const MAZE_HEIGHT = 4;

    /** El Botón Misterioso: dónde está cada botón (encima de su pedestal, a g + 2). */
    public const BUTTON_XS = [26, 30, 34, 38, 42];
    public const BUTTON_ZS = [-44, -40, -36];
    /** La jaula de vidrio (donde te manda un botón trampa): adentro [x1, z1, x2, z2] y dónde aparecés. */
    public const CAGE = [32, -55, 36, -53];
    public const CAGE_SPOT = [34, -54, 0];
    public const BUTTON_ROOM_SPOT = [32, -31, 180];

    /** La Bóveda: dónde aparecés adentro y afuera. */
    public const VAULT_INSIDE = [0, 27, 0];
    public const VAULT_OUTSIDE = [0, 21, 180];

    /** La Gran Fuga: tu celda, el agujero de la pared, el llavero, la reja grande y la salida. */
    public const JAIL_CELL_SPOT = [-47, -50, 0];
    /** Ladrillo rajado de la celda (se toca para escapar): [x, dy, z]. */
    public const JAIL_CRACK = [-49, 1, -50];
    /** Celdas del túnel que se abre: [x, dy, z]. */
    public const JAIL_HOLE = [[-49, 1, -50], [-49, 2, -50]];
    public const JAIL_KEY_SIGN = [-38, 0, -45];
    /** La reja del patio: [x, z] de cada columna (de g+1 a g+3). */
    public const JAIL_GATE = [[-31, -32], [-30, -32], [-29, -32]];
    public const JAIL_FREEDOM = [-30, -27];
    public const JAIL_YARD = [-36, -39, -25, -33];

    /** El Coliseo: puerta de afuera. */
    public const COLISEO_OUTSIDE = [24, 40, 180];

    /** [x, dy, z, título, detalle, acción] — y = pasto + 1 + dy. */
    public const SIGNS = [
        [3, 0, 13, "Isla de los", "Desafíos", ""],
        [-3, 0, 13, "Volver al HUB", "Tocá: viajar", "hub"],
        [5, 0, 9, "Tus medallas", "Tocá: ver", "medallas"],
        [-5, 0, 9, "Cómo se juega", "Tocá: leer", "ayuda"],
        // Torre Arcoíris
        [34, 0, 4, "Torre Arcoíris", "Tocá: empezar", "torre"],
        [34, 0, -4, "Torre Arcoíris", "Subí hasta el trofeo", ""],
        // Fiesta de Colores
        [-37, 0, -4, "Fiesta de Colores", "Tocá: jugar", "colores"],
        [-37, 0, 4, "Fiesta de Colores", "Parate en el color", ""],
        // Laberinto
        [-57, 0, 20, "El Laberinto", "Entrá y buscá la salida", ""],
        [-50, 0, 20, "Tu récord", "Tocá: ver", "laberinto"],
        // El Botón
        [29, 0, -30, "El Botón", "15 botones, 1 gana", ""],
        [35, 0, -30, "Botones", "Tocá: empezar de nuevo", "boton"],
        [34, 0, -53, "Salir de la jaula", "Tocá: volver", "jaula"],
        // Bóveda
        [3, 0, 22, "Bóveda del Millón", "Tocá: abrir", "boveda"],
        [-3, 0, 22, "Bóveda del Millón", "Con todas las medallas", ""],
        [2, 0, 26, "Salir", "Tocá: volver", "boveda_salir"],
        // Gran Fuga
        [-32, 0, -24, "La Gran Fuga", "Tocá: entrar preso", "carcel"],
        [-28, 0, -24, "La Gran Fuga", "Escapate de la cárcel", ""],
        [-46, 0, -49, "Me rindo", "Tocá: salir", "carcel_salir"],
        [-38, 0, -45, "Llavero", "Tocá: agarrar llave", "llave"],
        [-33, 0, -34, "Reja del patio", "Tocá con la llave", "reja"],
        // Coliseo
        [21, 0, 38, "El Coliseo", "Pelea: ¿te animás?", ""],
    ];

    public static function h(int $x, int $z, int $salt = 0): int {
        return crc32("isla" . $x . "," . $z . "," . $salt) % 1000;
    }

    /** Color del arcoíris para cualquier número, también negativo. */
    private static function rb(int $i): string {
        $n = count(self::RAINBOW);
        return self::RAINBOW[(($i % $n) + $n) % $n];
    }

    private static function c(string $color): Block {
        return Primitives::concrete($color);
    }

    private static function glass(string $color): Block {
        return V::STAINED_GLASS()->setColor(Primitives::color($color));
    }

    private static function stair(Block $stairs, int $facing, bool $upside = false): Block {
        /** @var \pocketmine\block\Stair $stairs */
        return $stairs->setFacing($facing)->setUpsideDown($upside);
    }

    /** Colores del arcoíris, para escalones, banderines y luces. */
    private const RAINBOW = ["RED", "ORANGE", "YELLOW", "LIME", "LIGHT_BLUE", "BLUE", "PURPLE", "MAGENTA", "PINK"];

    // ---------------------------------------------------------------- construcción

    public static function ops(int $g): \Generator {
        yield from self::terrain($g);
        yield from self::paths($g);
        yield from self::plaza($g);
        yield from self::stage($g);
        yield from self::vault($g);
        yield from self::tower($g);
        yield from self::colorParty($g);
        yield from self::maze($g);
        yield from self::buttonRoom($g);
        yield from self::jail($g);
        yield from ColiseoZombis::ops($g);
        yield from self::decor($g);
    }

    /** Pasto, playa, mar y la pared invisible del borde. */
    private static function terrain(int $g): \Generator {
        [$bx1, $bz1, $bx2, $bz2] = self::BOUNDS;
        [$cx1, $cz1, $cx2, $cz2] = self::CORE;
        for ($x = $bx1; $x <= $bx2; $x++) {
            for ($z = $bz1; $z <= $bz2; $z++) {
                $edge = $x === $bx1 || $x === $bx2 || $z === $bz1 || $z === $bz2;
                $inCore = $x >= $cx1 && $x <= $cx2 && $z >= $cz1 && $z <= $cz2;
                // esquinas redondeadas de la isla
                $corner = self::cornerCut($x, $z, $cx1, $cz1, $cx2, $cz2, 9);
                if ($inCore && !$corner) {
                    $toEdge = min($x - $cx1, $cx2 - $x, $z - $cz1, $cz2 - $z);
                    $round = self::cornerCut($x, $z, $cx1 + 3, $cz1 + 3, $cx2 - 3, $cz2 - 3, 6);
                    if ($toEdge < 3 || $round) {
                        yield [$x, $g - 1, $z, V::SANDSTONE()];
                        yield [$x, $g, $z, V::SAND()];
                    }
                    continue;
                }
                yield [$x, $g - 4, $z, V::SAND()];
                for ($y = $g - 3; $y <= $g; $y++) {
                    yield [$x, $y, $z, V::WATER()];
                }
                if ($edge) {
                    for ($y = $g - 3; $y <= $g + 8; $y++) {
                        yield [$x, $y, $z, V::BARRIER()];
                    }
                }
            }
        }
        // palmeras en la playa
        foreach ([[-78, -40], [-78, -10], [-78, 30], [-60, 66], [-20, 66], [20, 66], [60, 66], [84, 20], [84, -30], [60, -60], [10, -60], [-15, -60]] as [$x, $z]) {
            yield from self::palm($x, $g + 1, $z);
        }
    }

    private static function cornerCut(int $x, int $z, int $x1, int $z1, int $x2, int $z2, int $r): bool {
        foreach ([[$x1 + $r, $z1 + $r], [$x2 - $r, $z1 + $r], [$x1 + $r, $z2 - $r], [$x2 - $r, $z2 - $r]] as [$ox, $oz]) {
            $inX = ($ox === $x1 + $r) ? $x < $ox : $x > $ox;
            $inZ = ($oz === $z1 + $r) ? $z < $oz : $z > $oz;
            if ($inX && $inZ && ($x - $ox) ** 2 + ($z - $oz) ** 2 > $r * $r) {
                return true;
            }
        }
        return false;
    }

    private static function palm(int $x, int $y, int $z): \Generator {
        $lean = self::h($x, $z) % 2 === 0 ? 1 : -1;
        for ($i = 0; $i < 7; $i++) {
            yield [$x + ($i >= 4 ? $lean : 0), $y + $i, $z, V::JUNGLE_LOG()];
        }
        $tx = $x + $lean;
        $ty = $y + 7;
        $leaves = V::JUNGLE_LEAVES()->setNoDecay(true);
        yield [$tx, $ty, $z, $leaves];
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
            for ($k = 1; $k <= 3; $k++) {
                yield [$tx + $dx * $k, $ty - ($k === 3 ? 1 : 0), $z + $dz * $k, $leaves];
            }
        }
        foreach ([[1, 1], [-1, 1], [1, -1], [-1, -1]] as [$dx, $dz]) {
            yield [$tx + $dx, $ty, $z + $dz, $leaves];
            yield [$tx + $dx * 2, $ty - 1, $z + $dz * 2, $leaves];
        }
    }

    /** Caminos de 5 de ancho con borde y postes de luz. */
    private static function paths(int $g): \Generator {
        $runs = [
            // [x1, z1, x2, z2, eje de los postes ("x" = camino a lo largo de x)]
            [-2, -20, 2, -15, "z"],       // al escenario
            [15, -2, 35, 2, "x"],         // a la Torre Arcoíris
            [-36, -2, -15, 2, "x"],       // a la Fiesta de Colores
            [-2, 15, 2, 23, "z"],         // a la Bóveda
            [30, -27, 34, -3, "z"],       // al Botón
            [22, 3, 26, 41, "z"],         // al Coliseo
            [-32, 3, -28, 16, "z"],       // al Laberinto
            [-57, 17, -28, 21, "x"],
            [-32, -23, -28, -3, "z"],     // a la Gran Fuga
        ];
        foreach ($runs as [$x1, $z1, $x2, $z2, $axis]) {
            for ($x = $x1; $x <= $x2; $x++) {
                for ($z = $z1; $z <= $z2; $z++) {
                    $border = $axis === "x" ? ($z === $z1 || $z === $z2) : ($x === $x1 || $x === $x2);
                    $mid = $axis === "x" ? $z === intdiv($z1 + $z2, 2) : $x === intdiv($x1 + $x2, 2);
                    yield [$x, $g, $z, $border ? V::STONE_BRICKS() : ($mid && ($x + $z) % 6 === 0 ? V::SEA_LANTERN() : V::POLISHED_ANDESITE())];
                }
            }
            // postes de luz a los costados, cada 6
            if ($axis === "x") {
                for ($x = $x1 + 2; $x <= $x2 - 1; $x += 6) {
                    yield from self::lightPost($x, $g + 1, $z1 - 1);
                    yield from self::lightPost($x, $g + 1, $z2 + 1);
                }
            } else {
                for ($z = $z1 + 2; $z <= $z2 - 1; $z += 6) {
                    yield from self::lightPost($x1 - 1, $g + 1, $z);
                    yield from self::lightPost($x2 + 1, $g + 1, $z);
                }
            }
        }
    }

    private static function lightPost(int $x, int $y, int $z): \Generator {
        yield [$x, $y, $z, V::POLISHED_BLACKSTONE_WALL()];
        yield [$x, $y + 1, $z, V::POLISHED_BLACKSTONE_WALL()];
        yield [$x, $y + 2, $z, V::SEA_LANTERN()];
        yield [$x, $y + 3, $z, self::c(self::rb(self::h($x, $z)))];
    }

    // ---------------------------------------------------------------- plaza del show

    private static function plaza(int $g): \Generator {
        for ($dx = -16; $dx <= 16; $dx++) {
            for ($dz = -16; $dz <= 16; $dz++) {
                $d = sqrt($dx * $dx + $dz * $dz);
                if ($d > 16.4) {
                    continue;
                }
                $ang = rad2deg(atan2($dz, $dx)) + 360.0;
                $ray = ((int) floor($ang / 22.5)) % 2 === 0;
                $b = match (true) {
                    $d <= 2.5 => V::GOLD(),
                    $d <= 3.5 => V::QUARTZ(),
                    $d > 15.4 => V::QUARTZ_BRICKS(),
                    $d > 14.5 && $d <= 15.4 => ((int) round($ang / 11.25)) % 2 === 0 ? V::SEA_LANTERN() : V::QUARTZ_BRICKS(),
                    default => $ray ? self::c("WHITE") : self::c("LIGHT_BLUE"),
                };
                yield [$dx, $g, $dz, $b];
            }
        }
        // el trofeo gigante: pedestal de cuarzo, pie dorado, copa con asas
        yield from Primitives::box(-1, $g + 1, -1, 1, $g + 1, 1, V::QUARTZ_PILLAR());
        yield [0, $g + 2, 0, V::GOLD()];
        yield [0, $g + 3, 0, V::GOLD()];
        for ($dx = -1; $dx <= 1; $dx++) {
            for ($dz = -1; $dz <= 1; $dz++) {
                yield [$dx, $g + 4, $dz, V::GOLD()];
                if ($dx !== 0 || $dz !== 0) {
                    yield [$dx, $g + 5, $dz, V::GOLD()];
                    yield [$dx, $g + 6, $dz, V::GOLD()];
                }
            }
        }
        yield [0, $g + 5, 0, V::GLOWSTONE()];
        foreach ([[2, 0], [-2, 0]] as [$dx, $dz]) {
            yield [$dx, $g + 5, $dz, V::GOLD()];
            yield [$dx, $g + 6, $dz, V::GOLD()];
        }
        yield [0, $g + 7, 0, V::DIAMOND()];
        yield [0, $g + 8, 0, V::END_ROD()];
        // cuatro torres de luces alrededor de la plaza
        foreach ([[-11, -11], [11, -11], [-11, 11], [11, 11]] as [$x, $z]) {
            yield from self::lightTower($x, $g + 1, $z);
        }
        // bancos de cuarzo mirando al trofeo
        foreach ([[-8, -3, Facing::EAST], [-8, 3, Facing::EAST], [8, -3, Facing::WEST], [8, 3, Facing::WEST]] as [$x, $z, $f]) {
            for ($k = -1; $k <= 1; $k++) {
                yield [$x, $g + 1, $z + $k, self::stair(V::QUARTZ_STAIRS(), $f)];
            }
        }
    }

    private static function lightTower(int $x, int $y, int $z): \Generator {
        for ($i = 0; $i < 8; $i++) {
            yield [$x, $y + $i, $z, $i % 3 === 2 ? V::SEA_LANTERN() : V::QUARTZ_PILLAR()];
        }
        yield [$x, $y + 8, $z, V::GLOWSTONE()];
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
            yield [$x + $dx, $y + 8, $z + $dz, V::END_ROD()->setFacing(Facing::UP)];
            yield [$x + $dx, $y, $z + $dz, V::QUARTZ_SLAB()];
        }
        yield [$x, $y + 9, $z, self::c("YELLOW")];
    }

    // ---------------------------------------------------------------- escenario y pantalla gigante

    private static function stage(int $g): \Generator {
        // tarima negra con rayas doradas y luces en el piso
        for ($x = -18; $x <= 18; $x++) {
            for ($z = -34; $z <= -22; $z++) {
                yield [$x, $g + 1, $z, V::POLISHED_BLACKSTONE()];
                $edge = abs($x) === 18 || $z === -22 || $z === -34;
                $top = match (true) {
                    $edge => V::GOLD(),
                    ($x % 4 === 0 && $z % 4 === 0) => V::SEA_LANTERN(),
                    (($x + $z) % 6 === 0) => self::c("YELLOW"),
                    default => self::c("BLACK"),
                };
                yield [$x, $g + 2, $z, $top];
            }
        }
        // escalones de cuarzo al frente
        for ($x = -6; $x <= 6; $x++) {
            yield [$x, $g + 1, -21, self::stair(V::QUARTZ_STAIRS(), Facing::NORTH)];
        }
        // pantalla gigante: marco negro, fondo azul, foquitos alrededor y el nombre
        $z = -36;
        for ($x = -26; $x <= 26; $x++) {
            for ($y = $g + 1; $y <= $g + 23; $y++) {
                $frame = abs($x) === 26 || $y === $g + 23 || $y <= $g + 4;
                $bulb = !$frame && (abs($x) === 25 || $y === $g + 22 || $y === $g + 5);
                $b = match (true) {
                    $frame => self::c("BLACK"),
                    $bulb => (($x + $y) % 2 === 0) ? V::SEA_LANTERN() : V::GLOWSTONE(),
                    default => (($x + $y) % 2 === 0) ? self::c("BLUE") : self::c("LIGHT_BLUE"),
                };
                yield [$x, $y, $z, $b];
                yield [$x, $y, $z - 1, self::c("BLACK")];
            }
        }
        foreach (BaFont::cells("ISLA DE LOS") as [$col, $row]) {
            yield [-21 + $col, $g + 16 + $row, $z, self::c("WHITE")];
        }
        foreach (self::bigText("DESAFIOS") as [$col, $row]) {
            yield [-23 + $col, $g + 8 + $row, $z, self::c("YELLOW")];
        }
        // estrellitas arriba de la pantalla
        foreach ([-18, -9, 0, 9, 18] as $x) {
            yield [$x, $g + 24, $z, V::GOLD()];
            yield [$x, $g + 25, $z, V::END_ROD()->setFacing(Facing::UP)];
        }
        // torres de luces a los costados (truss de rejas con reflectores)
        foreach ([-27, 27] as $tx) {
            for ($y = $g + 1; $y <= $g + 26; $y++) {
                foreach ([[0, 0], [1, 0], [0, 1], [1, 1]] as [$dx, $dz]) {
                    yield [$tx + ($tx < 0 ? -$dx : $dx), $y, -35 + $dz, ($y - $g) % 5 === 0 ? V::SEA_LANTERN() : V::IRON_BARS()];
                }
            }
            yield [$tx, $g + 27, -35, V::GLOWSTONE()];
        }
        // parlantes gigantes a los costados del escenario
        foreach ([-21, 20] as $sx) {
            for ($x = $sx; $x <= $sx + 1; $x++) {
                for ($y = $g + 1; $y <= $g + 7; $y++) {
                    for ($sz = -31; $sz <= -28; $sz++) {
                        $cone = $sz === -28 && ($y === $g + 3 || $y === $g + 6);
                        yield [$x, $y, $sz, $cone ? V::NOTE_BLOCK() : self::c("BLACK")];
                    }
                }
            }
            yield [$sx, $g + 8, -30, V::JUKEBOX()];
        }
        // atril del presentador con luces
        yield [-2, $g + 3, -29, V::QUARTZ_PILLAR()];
        yield [-2, $g + 4, -29, V::SEA_LANTERN()];
        yield [2, $g + 3, -29, V::QUARTZ_PILLAR()];
        yield [2, $g + 4, -29, V::SEA_LANTERN()];
    }

    /** Letras de 5x5 para títulos grandes: [columna, fila desde abajo], 6 de paso. */
    public static function bigText(string $text): array {
        static $font = [
            'D' => ["####.", "#...#", "#...#", "#...#", "####."],
            'E' => ["#####", "#....", "####.", "#....", "#####"],
            'S' => [".####", "#....", ".###.", "....#", "####."],
            'A' => [".###.", "#...#", "#####", "#...#", "#...#"],
            'F' => ["#####", "#....", "####.", "#....", "#...."],
            'I' => ["#####", "..#..", "..#..", "..#..", "#####"],
            'O' => [".###.", "#...#", "#...#", "#...#", ".###."],
            'C' => [".####", "#....", "#....", "#....", ".####"],
            'L' => ["#....", "#....", "#....", "#....", "#####"],
            'B' => ["####.", "#...#", "####.", "#...#", "####."],
            'T' => ["#####", "..#..", "..#..", "..#..", "..#.."],
            'N' => ["#...#", "##..#", "#.#.#", "#..##", "#...#"],
            'V' => ["#...#", "#...#", "#...#", ".#.#.", "..#.."],
            ' ' => [".....", ".....", ".....", ".....", "....."],
        ];
        $out = [];
        foreach (str_split($text) as $i => $ch) {
            foreach ($font[$ch] ?? $font[' '] as $row => $line) {
                foreach (str_split($line) as $c => $px) {
                    if ($px === '#') {
                        $out[] = [$i * 6 + $c, 4 - $row];
                    }
                }
            }
        }
        return $out;
    }

    // ---------------------------------------------------------------- la Bóveda del Millón

    private static function vault(int $g): \Generator {
        // caja de hierro con molduras de piedra negra
        for ($x = -11; $x <= 11; $x++) {
            for ($z = 24; $z <= 38; $z++) {
                for ($y = $g; $y <= $g + 10; $y++) {
                    $wall = abs($x) === 11 || $z === 24 || $z === 38 || $y === $g || $y === $g + 10;
                    if (!$wall) {
                        yield [$x, $y, $z, V::AIR()];
                        continue;
                    }
                    $trim = $y === $g + 1 || $y === $g + 9 || (abs($x) === 11 && ($z === 24 || $z === 38));
                    $b = match (true) {
                        $y === $g => (($x + $z) % 2 === 0) ? V::GOLD() : V::POLISHED_BLACKSTONE(),
                        $trim => V::POLISHED_BLACKSTONE_BRICKS(),
                        $y === $g + 10 => V::IRON(),
                        default => V::IRON(),
                    };
                    yield [$x, $y, $z, $b];
                }
            }
        }
        // frente alto con el cartel BOVEDA en oro (se lee desde la plaza)
        for ($x = -11; $x <= 11; $x++) {
            for ($y = $g + 11; $y <= $g + 16; $y++) {
                yield [$x, $y, 24, V::POLISHED_BLACKSTONE()];
            }
        }
        foreach (BaFont::cells("BOVEDA") as [$col, $row]) {
            // mirando al sur desde la plaza, la derecha es x más chica
            yield [11 - $col, $g + 11 + $row, 24, V::GOLD()];
        }
        // puerta redonda de la bóveda: aro de hierro, rayos y manija dorada
        for ($dx = -4; $dx <= 4; $dx++) {
            for ($dy = -4; $dy <= 4; $dy++) {
                $d = sqrt($dx * $dx + $dy * $dy);
                if ($d > 3.5) {
                    continue;
                }
                $b = match (true) {
                    $d > 2.6 => V::IRON(),
                    $d < 0.5 => V::GOLD(),
                    ($dx === 0 || $dy === 0) => V::POLISHED_BLACKSTONE(),
                    default => self::c("LIGHT_GRAY"),
                };
                yield [$dx, $g + 5 + $dy, 24, $b];
            }
        }
        foreach ([[0, 2], [0, -2], [2, 0], [-2, 0]] as [$dx, $dy]) {
            yield [$dx, $g + 5 + $dy, 23, V::IRON_BARS()];
        }
        // ventanas con marco dorado para espiar el tesoro
        foreach ([-7, 7] as $wx) {
            for ($x = $wx - 2; $x <= $wx + 2; $x++) {
                for ($y = $g + 3; $y <= $g + 7; $y++) {
                    $frame = abs($x - $wx) === 2 || $y === $g + 3 || $y === $g + 7;
                    yield [$x, $y, 24, $frame ? V::GOLD() : V::GLASS()];
                }
            }
        }
        // adentro: montañas de oro, diamantes, esmeraldas y fajos de billetes
        foreach ([[-7, 34, 3, "gold"], [7, 34, 3, "gold"], [-3, 35, 2, "diamond"], [3, 35, 2, "diamond"], [0, 36, 2, "emerald"]] as [$px, $pz, $r, $kind]) {
            for ($k = 0; $k <= $r; $k++) {
                $rad = $r - $k;
                for ($dx = -$rad; $dx <= $rad; $dx++) {
                    for ($dz = -$rad; $dz <= $rad; $dz++) {
                        if (abs($dx) + abs($dz) > $rad + 1) {
                            continue;
                        }
                        $b = match ($kind) {
                            "gold" => self::h($px + $dx, $pz + $dz, $k) % 5 === 0 ? V::RAW_GOLD() : V::GOLD(),
                            "diamond" => V::DIAMOND(),
                            default => V::EMERALD(),
                        };
                        $z = min(37, $pz + $dz);
                        yield [$px + $dx, $g + 1 + $k, $z, $b];
                    }
                }
            }
        }
        foreach ([-9, 9] as $bx) {
            for ($z = 26; $z <= 31; $z++) {
                $h = 1 + self::h($bx, $z) % 3;
                for ($k = 0; $k < $h; $k++) {
                    yield [$bx, $g + 1 + $k, $z, $k % 2 === 0 ? Primitives::wool("LIME") : Primitives::wool("GREEN")];
                }
            }
        }
        // corona sobre un pedestal en el fondo y luces del techo
        yield [0, $g + 4, 37, V::QUARTZ_PILLAR()];
        foreach ([[-1, 0], [1, 0], [0, 0]] as [$dx]) {
            yield [$dx, $g + 5, 37, V::GOLD()];
        }
        yield [-1, $g + 6, 37, V::GOLD()];
        yield [1, $g + 6, 37, V::GOLD()];
        yield [0, $g + 6, 37, V::DIAMOND()];
        foreach ([-6, 0, 6] as $lx) {
            foreach ([28, 34] as $lz) {
                yield [$lx, $g + 9, $lz, V::SEA_LANTERN()];
                yield [$lx, $g + 8, $lz, V::LANTERN()->setHanging(true)];
            }
        }
        // alfombra roja de la entrada
        for ($z = 25; $z <= 31; $z++) {
            for ($x = -1; $x <= 1; $x++) {
                yield [$x, $g + 1, $z, V::CARPET()->setColor(DyeColor::RED)];
            }
        }
    }

    // ---------------------------------------------------------------- Torre Arcoíris

    /** @return list<array{int, int, int, int}> escalones [x1, z1, tamaño, altura del bloque sobre g] */
    public static function towerPads(): array {
        [$tx, $tz] = self::TOWER;
        $pads = [];
        for ($k = 0; $k < self::TOWER_STEPS; $k++) {
            $a = deg2rad(180.0 + $k * self::TOWER_STEP_DEG);
            $px = $tx + 0.5 + self::TOWER_RADIUS * cos($a);
            $pz = $tz + 0.5 + self::TOWER_RADIUS * sin($a);
            $size = in_array($k, self::TOWER_CHECKPOINTS, true) ? 3 : 2;
            $pads[] = [(int) floor($px - $size / 2), (int) floor($pz - $size / 2), $size, 1 + $k];
        }
        return $pads;
    }

    public static function towerTop(): int {
        return self::TOWER_STEPS + 1;
    }

    private static function tower(int $g): \Generator {
        [$tx, $tz] = self::TOWER;
        // pileta redonda con borde de cuarzo
        for ($dx = -14; $dx <= 14; $dx++) {
            for ($dz = -14; $dz <= 14; $dz++) {
                $d = sqrt($dx * $dx + $dz * $dz);
                if ($d > 13.5) {
                    continue;
                }
                $x = $tx + $dx;
                $z = $tz + $dz;
                if ($d <= self::TOWER_POOL) {
                    yield [$x, $g - 3, $z, V::PRISMARINE_BRICKS()];
                    for ($y = $g - 2; $y <= $g; $y++) {
                        yield [$x, $y, $z, V::WATER()];
                    }
                    if ($d > 10.5 && self::h($x, $z) % 4 === 0) {
                        yield [$x, $g - 3, $z, V::SEA_LANTERN()];
                    }
                } else {
                    yield [$x, $g, $z, $d > 12.6 ? V::QUARTZ_BRICKS() : V::SMOOTH_QUARTZ()];
                }
            }
        }
        // muelle de madera desde el camino
        for ($x = 36; $x <= 40; $x++) {
            for ($z = -1; $z <= 1; $z++) {
                yield [$x, $g, $z, V::OAK_PLANKS()];
            }
        }
        // pilar central con anillos de luz
        for ($y = $g - 3; $y <= $g + self::towerTop() - 1; $y++) {
            yield from Primitives::disc($tx, $tz, $y, 2, ($y - $g) % 5 === 0 ? V::SEA_LANTERN() : V::QUARTZ_BRICKS());
        }
        // escalones del arcoíris (los descansos son verde lima con una luz en el medio)
        foreach (self::towerPads() as $k => [$x1, $z1, $size, $dy]) {
            $isCheck = $size === 3;
            for ($x = $x1; $x < $x1 + $size; $x++) {
                for ($z = $z1; $z < $z1 + $size; $z++) {
                    $center = $isCheck && $x === $x1 + 1 && $z === $z1 + 1;
                    yield [$x, $g + $dy, $z, $center ? V::SEA_LANTERN() : ($isCheck ? self::c("LIME") : self::c(self::rb($k)))];
                }
            }
        }
        // la cima: plataforma de oro con el trofeo, un faro y una baranda de vidrio (abierta del lado del último escalón)
        $top = $g + self::towerTop();
        $pads = self::towerPads();
        [$lx, $lz] = $pads[count($pads) - 1];
        $openAngle = atan2($lz + 1 - $tz, $lx + 1 - $tx);
        for ($dx = -4; $dx <= 4; $dx++) {
            for ($dz = -4; $dz <= 4; $dz++) {
                $d = sqrt($dx * $dx + $dz * $dz);
                if ($d > 4.3) {
                    continue;
                }
                yield [$tx + $dx, $top, $tz + $dz, $d < 1.5 ? V::DIAMOND() : (($dx + $dz) % 2 === 0 ? V::GOLD() : V::QUARTZ())];
                if ($d > 3.3) {
                    $diff = abs(atan2(sin(atan2($dz, $dx) - $openAngle), cos(atan2($dz, $dx) - $openAngle)));
                    if ($diff > 0.6) {
                        yield [$tx + $dx, $top + 1, $tz + $dz, V::STAINED_GLASS_PANE()->setColor(DyeColor::YELLOW)];
                    }
                }
            }
        }
        // escalón de llegada: une el último escalón con la plataforma (sin saltos en diagonal)
        yield [$lx + 1, $top, $lz + 2, V::GOLD()];
        yield [$lx + 2, $top, $lz + 2, V::GOLD()];
        yield [$tx, $top + 1, $tz, V::BEACON()];
        foreach ([[1, 1], [-1, 1], [1, -1], [-1, -1]] as [$dx, $dz]) {
            yield [$tx + $dx, $top + 1, $tz + $dz, V::END_ROD()->setFacing(Facing::UP)];
        }
        // banderines de colores en el borde de la pileta
        for ($i = 0; $i < 16; $i++) {
            $a = deg2rad($i * 22.5);
            $x = $tx + (int) round(13 * cos($a));
            $z = $tz + (int) round(13 * sin($a));
            if (abs($z) <= 2 && $x < $tx) {
                continue; // la entrada del muelle queda libre
            }
            yield [$x, $g + 1, $z, V::POLISHED_BLACKSTONE_WALL()];
            yield [$x, $g + 2, $z, V::POLISHED_BLACKSTONE_WALL()];
            yield [$x, $g + 3, $z, self::c(self::rb($i))];
            yield [$x, $g + 4, $z, V::SEA_LANTERN()];
        }
    }

    // ---------------------------------------------------------------- Fiesta de Colores

    /** Color de cada baldosa (fila, columna) para una ronda. @return array<string, string> "i,j" => color */
    public static function colorLayout(int $seed): array {
        $names = array_keys(self::COLORS);
        $out = [];
        for ($i = 0; $i < 5; $i++) {
            for ($j = 0; $j < 5; $j++) {
                $out[$i . "," . $j] = $names[crc32($seed . ":" . $i . ":" . $j) % count($names)];
            }
        }
        return $out;
    }

    private static function colorParty(int $g): \Generator {
        [$x1, $z1, $x2, $z2] = self::COLOR_FLOOR;
        // borde para caminar alrededor
        for ($x = $x1 - 2; $x <= $x2 + 2; $x++) {
            for ($z = $z1 - 2; $z <= $z2 + 2; $z++) {
                $inFloor = $x >= $x1 && $x <= $x2 && $z >= $z1 && $z <= $z2;
                if ($inFloor) {
                    yield [$x, $g - 5, $z, V::PRISMARINE_BRICKS()];
                    for ($y = $g - 4; $y <= $g - 1; $y++) {
                        yield [$x, $y, $z, V::WATER()];
                    }
                } else {
                    for ($y = $g - 5; $y <= $g - 1; $y++) {
                        yield [$x, $y, $z, V::STONE_BRICKS()];
                    }
                    yield [$x, $g, $z, (($x + $z) % 2 === 0) ? V::QUARTZ_BRICKS() : V::SMOOTH_QUARTZ()];
                }
            }
        }
        // el piso de baldosas de colores
        foreach (self::colorLayout(1) as $key => $color) {
            [$i, $j] = array_map("intval", explode(",", $key));
            for ($dx = 0; $dx < self::COLOR_TILE; $dx++) {
                for ($dz = 0; $dz < self::COLOR_TILE; $dz++) {
                    yield [$x1 + $j * 3 + $dx, $g, $z1 + $i * 3 + $dz, self::c($color)];
                }
            }
        }
        // tribunas al norte y al sur (escalones de lana de colores)
        foreach ([-1, 1] as $side) {
            for ($k = 0; $k <= 5; $k++) {
                $z = $side < 0 ? $z1 - 3 - $k : $z2 + 3 + $k;
                for ($x = $x1; $x <= $x2; $x++) {
                    for ($y = $g + 1; $y < $g + 1 + $k; $y++) {
                        yield [$x, $y, $z, V::STONE_BRICKS()];
                    }
                    yield [$x, $g + 1 + $k, $z, Primitives::wool(self::rb(($x + $k)))];
                }
            }
        }
        // tablero de color arriba de la tribuna norte
        [$px1, $py1, $px2, $py2, $pz] = self::COLOR_PANEL;
        for ($x = $x1; $x <= $x2; $x++) {
            for ($y = $g + 1; $y <= $g + 13; $y++) {
                yield [$x, $y, $pz, V::POLISHED_BLACKSTONE()];
            }
        }
        for ($x = $px1 - 1; $x <= $px2 + 1; $x++) {
            for ($y = $g + $py1 - 1; $y <= $g + $py2 + 1; $y++) {
                $frame = $x === $px1 - 1 || $x === $px2 + 1 || $y === $g + $py1 - 1 || $y === $g + $py2 + 1;
                yield [$x, $y, $pz, $frame ? V::SEA_LANTERN() : self::c("WHITE")];
            }
        }
        // luces en las cuatro esquinas
        foreach ([[$x1 - 2, $z1 - 2], [$x2 + 2, $z1 - 2], [$x1 - 2, $z2 + 2], [$x2 + 2, $z2 + 2]] as [$x, $z]) {
            yield from self::lightTower($x, $g + 1, $z);
        }
    }

    // ---------------------------------------------------------------- el Laberinto

    /**
     * Paredes del laberinto (siempre el mismo): un árbol que une todas las celdas y algunos atajos extra
     * para que no sea frustrante. @return array{array<string,bool>, array<string,bool>} [paredes este, paredes sur] abiertas
     */
    public static function mazeOpenings(): array {
        $n = self::MAZE_CELLS;
        $east = [];
        $south = [];
        $seen = [];
        $stack = [[self::MAZE_DOOR, 0]];
        $seen[self::MAZE_DOOR . ",0"] = true;
        $state = 20261213;
        $rand = static function (int $m) use (&$state): int {
            $state = ($state * 1103515245 + 12345) & 0x7fffffff;
            return intdiv($state, 65536) % $m;
        };
        while ($stack !== []) {
            [$i, $j] = $stack[count($stack) - 1];
            $next = [];
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$di, $dj]) {
                $ni = $i + $di;
                $nj = $j + $dj;
                if ($ni >= 0 && $ni < $n && $nj >= 0 && $nj < $n && !isset($seen[$ni . "," . $nj])) {
                    $next[] = [$ni, $nj, $di, $dj];
                }
            }
            if ($next === []) {
                array_pop($stack);
                continue;
            }
            [$ni, $nj, $di, $dj] = $next[$rand(count($next))];
            if ($di !== 0) {
                $east[min($i, $ni) . "," . $j] = true;
            } else {
                $south[$i . "," . min($j, $nj)] = true;
            }
            $seen[$ni . "," . $nj] = true;
            $stack[] = [$ni, $nj];
        }
        // atajos
        for ($i = 0; $i < $n - 1; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if ($rand(100) < 9) {
                    $east[$i . "," . $j] = true;
                }
                if ($rand(100) < 9) {
                    $south[$j . "," . $i] = true;
                }
            }
        }
        // plazoleta del medio
        for ($i = 5; $i <= 7; $i++) {
            for ($j = 5; $j <= 7; $j++) {
                if ($i < 7) {
                    $east[$i . "," . $j] = true;
                }
                if ($j < 7) {
                    $south[$i . "," . $j] = true;
                }
            }
        }
        return [$east, $south];
    }

    private static function maze(int $g): \Generator {
        [$ox, $oz] = self::MAZE_ORIGIN;
        $n = self::MAZE_CELLS;
        $p = self::MAZE_PITCH;
        $size = $n * $p;
        [$east, $south] = self::mazeOpenings();
        $hedge = V::OAK_LEAVES()->setNoDecay(true);
        $wall = static function (int $x, int $z) use ($g, $hedge): \Generator {
            for ($y = $g + 1; $y <= $g + self::MAZE_HEIGHT; $y++) {
                yield [$x, $y, $z, $hedge];
            }
        };
        // piso de caminito de grava fina con luces en algunas celdas
        for ($x = $ox; $x <= $ox + $size; $x++) {
            for ($z = $oz; $z <= $oz + $size; $z++) {
                yield [$x, $g, $z, self::h($x, $z, 7) % 9 === 0 ? V::PODZOL() : V::GRASS()];
            }
        }
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if (($i * 7 + $j * 3) % 5 === 0) {
                    yield [$ox + $i * $p + 1, $g, $oz + $j * $p + 1, V::SEA_LANTERN()];
                }
            }
        }
        // postes en cada esquina, con farolito arriba cada tanto
        for ($i = 0; $i <= $n; $i++) {
            for ($j = 0; $j <= $n; $j++) {
                $x = $ox + $i * $p;
                $z = $oz + $j * $p;
                $inCenter = $i >= 6 && $i <= 7 && $j >= 6 && $j <= 7;
                if ($inCenter) {
                    continue;
                }
                yield from $wall($x, $z);
                if (($i + $j) % 2 === 0) {
                    yield [$x, $g + self::MAZE_HEIGHT + 1, $z, V::LANTERN()];
                }
            }
        }
        // paredes entre celdas
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $x0 = $ox + $i * $p;
                $z0 = $oz + $j * $p;
                // pared norte (borde)
                if ($j === 0 && $i !== self::MAZE_DOOR) {
                    for ($k = 1; $k < $p; $k++) {
                        yield from $wall($x0 + $k, $z0);
                    }
                }
                // pared oeste (borde)
                if ($i === 0) {
                    for ($k = 1; $k < $p; $k++) {
                        yield from $wall($x0, $z0 + $k);
                    }
                }
                // pared este
                if ($i === $n - 1 || !isset($east[$i . "," . $j])) {
                    for ($k = 1; $k < $p; $k++) {
                        yield from $wall($x0 + $p, $z0 + $k);
                    }
                }
                // pared sur
                $exit = $j === $n - 1 && $i === self::MAZE_DOOR;
                if (!$exit && ($j === $n - 1 || !isset($south[$i . "," . $j]))) {
                    for ($k = 1; $k < $p; $k++) {
                        yield from $wall($x0 + $k, $z0 + $p);
                    }
                }
            }
        }
        // plazoleta del medio: fuente con agua y bancos
        $cx = $ox + 6 * $p + 1;
        $cz = $oz + 6 * $p + 1;
        foreach ([[0, 0], [1, 0], [0, 1], [1, 1]] as [$dx, $dz]) {
            yield [$cx + $dx, $g, $cz + $dz, V::WATER()];
        }
        foreach ([[-1, -1], [2, -1], [-1, 2], [2, 2]] as [$dx, $dz]) {
            yield [$cx + $dx, $g + 1, $cz + $dz, V::QUARTZ_PILLAR()];
            yield [$cx + $dx, $g + 2, $cz + $dz, V::LANTERN()];
        }
        // portales de entrada y salida
        foreach ([[$oz, "in"], [$oz + $size, "out"]] as [$z, $kind]) {
            $x1 = $ox + self::MAZE_DOOR * $p;
            $x2 = $x1 + $p;
            for ($y = $g + 1; $y <= $g + 6; $y++) {
                yield [$x1, $y, $z, V::STONE_BRICKS()];
                yield [$x2, $y, $z, V::STONE_BRICKS()];
            }
            for ($x = $x1; $x <= $x2; $x++) {
                yield [$x, $g + 6, $z, $kind === "in" ? self::c("LIME") : self::c("RED")];
                yield [$x, $g + 7, $z, V::STONE_BRICK_SLAB()];
            }
            yield [$x1, $g + 7, $z, V::SEA_LANTERN()];
            yield [$x2, $g + 7, $z, V::SEA_LANTERN()];
        }
        // camino desde la salida del laberinto de vuelta al camino principal
        $exitX = $ox + self::MAZE_DOOR * $p + 1;
        for ($z = $oz + $size + 1; $z <= $oz + $size + 3; $z++) {
            for ($x = $exitX - 1; $x <= $exitX + 2; $x++) {
                yield [$x, $g, $z, V::POLISHED_ANDESITE()];
            }
        }
    }

    /** ¿En qué celda del laberinto está este punto? null si afuera. */
    public static function mazeCell(float $x, float $z): ?array {
        [$ox, $oz] = self::MAZE_ORIGIN;
        $size = self::MAZE_CELLS * self::MAZE_PITCH;
        if ($x < $ox || $x >= $ox + $size + 1 || $z < $oz || $z >= $oz + $size + 1) {
            return null;
        }
        return [(int) floor(($x - $ox) / self::MAZE_PITCH), (int) floor(($z - $oz) / self::MAZE_PITCH)];
    }

    // ---------------------------------------------------------------- el Botón Misterioso

    /** Bloque de botón distinto para cada pedestal (para que se vean de colores). */
    public static function buttonBlock(int $index): Block {
        $buttons = [V::STONE_BUTTON(), V::OAK_BUTTON(), V::CRIMSON_BUTTON(), V::WARPED_BUTTON(), V::BIRCH_BUTTON(),
            V::POLISHED_BLACKSTONE_BUTTON(), V::CHERRY_BUTTON(), V::MANGROVE_BUTTON(), V::JUNGLE_BUTTON(), V::DARK_OAK_BUTTON(),
            V::ACACIA_BUTTON(), V::SPRUCE_BUTTON(), V::BAMBOO_BUTTON(), V::PALE_OAK_BUTTON(), V::STONE_BUTTON()];
        /** @var \pocketmine\block\Button $b */
        $b = $buttons[$index % count($buttons)];
        return $b->setFacing(Facing::UP);
    }

    /** @return list<array{int, int}> [x, z] de cada botón, en orden. */
    public static function buttons(): array {
        $out = [];
        foreach (self::BUTTON_ZS as $z) {
            foreach (self::BUTTON_XS as $x) {
                $out[] = [$x, $z];
            }
        }
        return $out;
    }

    private static function buttonRoom(int $g): \Generator {
        $x1 = 22; $x2 = 46; $z1 = -50; $z2 = -28; $top = $g + 9;
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                for ($y = $g; $y <= $top; $y++) {
                    $wall = $x === $x1 || $x === $x2 || $z === $z1 || $z === $z2;
                    if ($y === $g) {
                        $grid = !$wall && (($x - $x1) % 4 === 0 || ($z - $z1) % 4 === 0);
                        yield [$x, $y, $z, $wall ? V::QUARTZ_BRICKS() : ($grid ? self::c("LIGHT_BLUE") : V::SMOOTH_QUARTZ())];
                    } elseif ($y === $top) {
                        yield [$x, $y, $z, (($x - $x1) % 4 === 2 && ($z - $z1) % 4 === 2) ? V::SEA_LANTERN() : self::c("WHITE")];
                    } elseif ($wall) {
                        $stripe = $y === $g + 4;
                        $window = ($x === $x1 || $x === $x2) && $y >= $g + 5 && $y <= $g + 7 && ($z - $z1) % 4 !== 0;
                        yield [$x, $y, $z, $stripe ? self::c("LIGHT_BLUE") : ($window ? V::GLASS() : self::c("WHITE"))];
                    } else {
                        yield [$x, $y, $z, V::AIR()];
                    }
                }
            }
        }
        // entrada de tres de ancho
        yield from Primitives::box(31, $g + 1, $z2, 33, $g + 3, $z2, V::AIR());
        // cartel BOTON sobre la puerta (afuera, se lee desde el camino)
        foreach (BaFont::cells("BOTON") as [$col, $row]) {
            yield [23 + $col, $g + 5 + $row, $z2, self::c("RED")];
        }
        // adentro, en la pared del fondo, un signo de pregunta gigante
        foreach (["..###..", ".#...#.", ".....#.", "....#..", "...#...", "...#...", ".......", "...#..."] as $row => $line) {
            foreach (str_split($line) as $c => $px) {
                if ($px === '#') {
                    yield [31 + $c, $g + 8 - $row, $z1, self::c("RED")];
                }
            }
        }
        // pedestales con su botón, cada uno sobre una alfombrita de color
        foreach (self::buttons() as $i => [$x, $z]) {
            for ($dx = -1; $dx <= 1; $dx++) {
                for ($dz = -1; $dz <= 1; $dz++) {
                    yield [$x + $dx, $g, $z + $dz, self::c(self::rb($i))];
                }
            }
            yield [$x, $g + 1, $z, V::QUARTZ_PILLAR()];
            yield [$x, $g + 2, $z, self::buttonBlock($i)];
        }
        // la jaula de vidrio, del lado de afuera de la pared norte
        [$cx1, $cz1, $cx2, $cz2] = self::CAGE;
        for ($x = $cx1 - 1; $x <= $cx2 + 1; $x++) {
            for ($z = $cz1 - 1; $z <= $cz2 + 1; $z++) {
                for ($y = $g; $y <= $g + 4; $y++) {
                    $wall = $x === $cx1 - 1 || $x === $cx2 + 1 || $z === $cz1 - 1 || $z === $cz2 + 1 || $y === $g || $y === $g + 4;
                    yield [$x, $y, $z, $wall ? ($y === $g ? V::SMOOTH_QUARTZ() : self::glass("LIGHT_BLUE")) : V::AIR()];
                }
            }
        }
        yield [$cx1, $g + 3, $cz1, V::LANTERN()->setHanging(false)];
    }

    // ---------------------------------------------------------------- la Gran Fuga (cárcel)

    private static function jail(int $g): \Generator {
        // edificio de piedra con muros altos, celdas al norte y patio al sudeste
        $x1 = -52; $x2 = -24; $z1 = -54; $z2 = -26;
        for ($x = $x1; $x <= $x2; $x++) {
            for ($z = $z1; $z <= $z2; $z++) {
                yield [$x, $g, $z, V::STONE_BRICKS()];
            }
        }
        // muro exterior del penal (alto, con alambre de púas arriba)
        for ($x = $x1; $x <= $x2; $x++) {
            foreach ([$z1, $z2] as $z) {
                for ($y = $g + 1; $y <= $g + 7; $y++) {
                    yield [$x, $y, $z, self::h($x, $y, $z) % 7 === 0 ? V::CRACKED_STONE_BRICKS() : V::STONE_BRICKS()];
                }
                yield [$x, $g + 8, $z, V::IRON_BARS()];
            }
        }
        for ($z = $z1; $z <= $z2; $z++) {
            foreach ([$x1, $x2] as $x) {
                for ($y = $g + 1; $y <= $g + 7; $y++) {
                    yield [$x, $y, $z, self::h($x, $y, $z) % 7 === 0 ? V::CRACKED_STONE_BRICKS() : V::STONE_BRICKS()];
                }
                yield [$x, $g + 8, $z, V::IRON_BARS()];
            }
        }
        // torres de vigilancia en las esquinas con reflector
        foreach ([[$x1, $z1], [$x2, $z1], [$x1, $z2], [$x2, $z2]] as [$tx, $tz]) {
            yield from Primitives::box($tx - 1, $g + 1, $tz - 1, $tx + 1, $g + 10, $tz + 1, V::STONE_BRICKS());
            yield from Primitives::box($tx - 1, $g + 11, $tz - 1, $tx + 1, $g + 11, $tz + 1, V::DARK_OAK_PLANKS());
            yield [$tx, $g + 12, $tz, V::SEA_LANTERN()];
        }
        // bloque de celdas: x -51..-41, z -53..-46, techo a g+5
        $bx1 = -51; $bx2 = -41; $bz1 = -53; $bz2 = -46;
        for ($x = $bx1; $x <= $bx2; $x++) {
            for ($z = $bz1; $z <= $bz2; $z++) {
                for ($y = $g + 1; $y <= $g + 5; $y++) {
                    $outer = $x === $bx1 || $x === $bx2 || $z === $bz1 || $z === $bz2 || $y === $g + 5;
                    yield [$x, $y, $z, $outer ? V::STONE_BRICKS() : V::AIR()];
                }
            }
        }
        // tu celda: x -48..-46, z -52..-49 con reja al sur (al pasillo) y cama
        foreach ([-49, -45] as $wx) {
            for ($z = -52; $z <= -47; $z++) {
                for ($y = $g + 1; $y <= $g + 4; $y++) {
                    yield [$wx, $y, $z, V::STONE_BRICKS()];
                }
            }
        }
        for ($x = -48; $x <= -46; $x++) {
            for ($y = $g + 1; $y <= $g + 4; $y++) {
                yield [$x, $y, -48, V::IRON_BARS()];
            }
        }
        yield [-48, $g + 1, -52, Primitives::wool("RED")];
        yield [-46, $g + 1, -52, V::CAULDRON()];
        yield [-47, $g + 4, -50, V::LANTERN()->setHanging(true)];
        // ladrillo rajado que se puede romper (lo maneja ShowGame)
        [$crx, $cdy, $crz] = self::JAIL_CRACK;
        yield [$crx, $g + $cdy, $crz, V::CRACKED_STONE_BRICKS()];
        yield [$crx, $g + $cdy + 1, $crz, V::CRACKED_STONE_BRICKS()];
        // celdas vecinas (decoradas, cerradas)
        foreach ([-52, -44] as $cx) {
            // la del oeste usa la pared del edificio
            if ($cx === -44) {
                for ($x = -44; $x <= -42; $x++) {
                    for ($y = $g + 1; $y <= $g + 4; $y++) {
                        yield [$x, $y, -48, V::IRON_BARS()];
                    }
                }
                yield [-43, $g + 1, -52, Primitives::wool("RED")];
            }
        }
        // túnel secreto detrás de la pared rajada: x -50, z -51..-44, después sale al cuarto del guardia
        for ($z = -52; $z <= -44; $z++) {
            yield [-50, $g + 1, $z, V::AIR()];
            yield [-50, $g + 2, $z, V::AIR()];
            yield [-50, $g, $z, V::PODZOL()];
            if ($z % 3 === 0) {
                yield [-50, $g + 3, $z, V::OAK_PLANKS()];
            }
        }
        yield [-50, $g + 1, -46, V::AIR()];
        yield [-50, $g + 2, -46, V::AIR()];
        // pasillo del bloque de celdas
        for ($x = -50; $x <= -42; $x++) {
            for ($z = -47; $z <= -47; $z++) {
                yield [$x, $g, $z, V::POLISHED_ANDESITE()];
            }
        }
        // del túnel se sale al cuarto del guardia: x -50..-36, z -45..-40
        $gx1 = -51; $gx2 = -35; $gz1 = -46; $gz2 = -39;
        for ($x = $gx1; $x <= $gx2; $x++) {
            for ($z = $gz1; $z <= $gz2; $z++) {
                for ($y = $g + 1; $y <= $g + 5; $y++) {
                    $outer = $x === $gx1 || $x === $gx2 || $z === $gz2 || $y === $g + 5;
                    if ($z === $gz1) {
                        continue; // comparte la pared del bloque de celdas
                    }
                    yield [$x, $y, $z, $outer ? V::STONE_BRICKS() : V::AIR()];
                }
                yield [$x, $g, $z, (($x + $z) % 2 === 0) ? V::OAK_PLANKS() : V::SPRUCE_PLANKS()];
            }
        }
        // el túnel desemboca por un agujero en la pared del bloque de celdas (z -46)
        yield [-50, $g + 1, -46, V::AIR()];
        yield [-50, $g + 2, -46, V::AIR()];
        // muebles del guardia: escritorio, sillón, monitores
        yield [-44, $g + 1, -43, V::DARK_OAK_PLANKS()];
        yield [-43, $g + 1, -43, V::DARK_OAK_PLANKS()];
        yield [-44, $g + 2, -43, V::REDSTONE_LAMP()];
        yield [-42, $g + 2, -43, V::LANTERN()];
        yield [-42, $g + 1, -43, V::DARK_OAK_PLANKS()];
        for ($x = -48; $x <= -45; $x++) {
            yield [$x, $g + 3, -40, self::c("BLACK")];
            yield [$x, $g + 4, -40, self::c(self::h($x, -40) % 2 === 0 ? "LIME" : "GREEN")];
        }
        yield [-38, $g + 1, -46, V::STONE_BRICKS()];
        yield [-38, $g + 4, -42, V::LANTERN()->setHanging(true)];
        yield [-47, $g + 4, -42, V::LANTERN()->setHanging(true)];
        // puerta del cuarto del guardia al patio (al este): x -35, z -43..-42
        yield from Primitives::box($gx2, $g + 1, -43, $gx2, $g + 3, -42, V::AIR());
        // patio: piso de tierra, aros de básquet, banco de pesas
        [$yx1, $yz1, $yx2, $yz2] = self::JAIL_YARD;
        for ($x = $yx1; $x <= $yx2; $x++) {
            for ($z = $yz1; $z <= $yz2; $z++) {
                yield [$x, $g, $z, self::h($x, $z, 3) % 4 === 0 ? V::PODZOL() : V::PACKED_MUD()];
            }
        }
        // pasillo desde el cuarto del guardia al patio
        for ($x = -34; $x <= -30; $x++) {
            for ($z = -43; $z <= -40; $z++) {
                yield [$x, $g, $z, V::POLISHED_ANDESITE()];
            }
        }
        // muro interior que separa el patio de la salida, con la reja grande (z -32)
        for ($x = $x1 + 1; $x < $x2; $x++) {
            if ($x >= -31 && $x <= -29) {
                continue;
            }
            for ($y = $g + 1; $y <= $g + 5; $y++) {
                yield [$x, $y, -32, V::STONE_BRICKS()];
            }
        }
        foreach (self::JAIL_GATE as [$x, $z]) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                yield [$x, $y, $z, V::IRON_BARS()];
            }
            yield [$x, $g + 4, $z, V::STONE_BRICKS()];
            yield [$x, $g + 5, $z, V::STONE_BRICKS()];
        }
        // muro que cierra el patio del lado oeste (no se puede volver a la entrada por afuera)
        for ($z = -45; $z <= -33; $z++) {
            if ($z >= -45 && $z <= -39) {
                continue;
            }
            for ($y = $g + 1; $y <= $g + 5; $y++) {
                yield [-37, $y, $z, V::STONE_BRICKS()];
            }
        }
        for ($x = -51; $x <= -38; $x++) {
            for ($y = $g + 1; $y <= $g + 5; $y++) {
                yield [$x, $y, -38, V::STONE_BRICKS()];
            }
        }
        // salida: puerta en el muro sur del penal hacia el camino, con la zona de LIBERTAD
        yield from Primitives::box(-31, $g + 1, $z2, -29, $g + 3, $z2, V::AIR());
        for ($x = -32; $x <= -28; $x++) {
            for ($z = -31; $z <= -27; $z++) {
                $center = $x === -30 && $z === -29;
                yield [$x, $g, $z, $center ? V::GLOWSTONE() : self::c("LIME")];
            }
        }
        // banco y pesas del patio
        yield [-34, $g + 1, -36, V::IRON()];
        yield [-34, $g + 2, -36, V::IRON_BARS()];
        yield [-26, $g + 1, -36, V::HAY_BALE()];
        yield [-27, $g + 1, -36, V::HAY_BALE()];
        foreach ([[-35, -39], [-26, -39]] as [$lx, $lz]) {
            yield from self::lightPost($lx, $g + 1, $lz);
        }
        // un guardia durmiendo (lo pone ShowGame como personaje) y las luces del pasillo
        yield [-46, $g + 4, -47, V::LANTERN()->setHanging(true)];
        // entrada para curiosos: la puerta grande del frente (al sur) está tapiada salvo la salida
        for ($x = -34; $x <= -26; $x++) {
            yield [$x, $g + 8, $z2, V::IRON_BARS()];
        }
    }

    // ---------------------------------------------------------------- decoración final

    private static function decor(int $g): \Generator {
        // canteros con flores y arbolitos entre las pruebas
        foreach ([[-12, -40], [12, -42], [-12, 45], [12, 45], [60, -20], [60, 20], [-60, -20], [-10, -50], [10, 52]] as [$x, $z]) {
            yield from BaKit::roundTree($x, $g + 1, $z, 4, V::OAK_LOG(), V::OAK_LEAVES()->setNoDecay(true), 2);
        }
        // guirnaldas de banderines entre las torres de luces de la plaza
        foreach ([[-11, -11, 11, -11], [11, -11, 11, 11], [11, 11, -11, 11], [-11, 11, -11, -11]] as [$ax, $az, $bx, $bz]) {
            $steps = max(abs($bx - $ax), abs($bz - $az));
            for ($s = 1; $s < $steps; $s++) {
                $x = $ax + intdiv(($bx - $ax) * $s, $steps);
                $z = $az + intdiv(($bz - $az) * $s, $steps);
                $sag = (int) round(2 * sin(M_PI * $s / $steps));
                if ($s % 2 === 0) {
                    yield [$x, $g + 9 - $sag, $z, Primitives::wool(self::rb($s))];
                }
            }
        }
    }

    // ---------------------------------------------------------------- la puerta en el HUB

    /** Puerta en el HUB: camino en diagonal desde la plaza (al sudeste), pad de colores y el cartel gigante. */
    public const HUB_META = "isla:hub-gate:v1";
    public const HUB_BOUNDS = [15, 15, 40, 51];
    public const HUB_PAD = [33, 33];
    public const HUB_SIGNS = [[22, 19, "Isla Desafíos", "Seguí el camino"], [29, 35, "Isla Desafíos", "Pisá el portal"]];

    public static function hubGateOps(int $g): \Generator {
        // saco los dos árboles de la arboleda que quedan en el camino
        foreach ([[29, 24], [19, 33]] as [$tx, $tz]) {
            yield from Primitives::box($tx - 2, $g + 1, $tz - 2, $tx + 2, $g + 8, $tz + 2, V::AIR());
        }
        // camino en diagonal con baldosas de colores y faroles a los costados
        for ($x = 17; $x <= 32; $x++) {
            for ($z = 17; $z <= 32; $z++) {
                $d = abs($x - $z);
                if ($d > 2 || $x * $x + $z * $z < 26 * 26) {
                    continue;
                }
                yield [$x, $g, $z, $d === 2 ? V::QUARTZ_BRICKS() : self::c(self::rb(intdiv($x + $z, 2)))];
            }
        }
        foreach ([21, 25, 29] as $t) {
            yield from self::lightPost($t + 3, $g + 1, $t);
            yield from self::lightPost($t, $g + 1, $t + 3);
        }
        // el pad: dorado con luz en el medio, y cuatro columnas arcoíris con un aro arriba
        [$px, $pz] = self::HUB_PAD;
        for ($x = $px - 2; $x <= $px + 2; $x++) {
            for ($z = $pz - 2; $z <= $pz + 2; $z++) {
                yield [$x, $g, $z, ($x === $px && $z === $pz) ? V::GLOWSTONE() : ((abs($x - $px) + abs($z - $pz)) % 2 === 0 ? V::GOLD() : self::c("YELLOW"))];
            }
        }
        foreach ([[-3, 0], [3, 0], [0, -3], [0, 3]] as $i => [$dx, $dz]) {
            for ($y = $g + 1; $y <= $g + 7; $y++) {
                yield [$px + $dx, $y, $pz + $dz, self::c(self::rb(($y - $g + $i * 2)))];
            }
        }
        for ($d = -3; $d <= 3; $d++) {
            foreach ([[$px + $d, $pz - 3], [$px + $d, $pz + 3], [$px - 3, $pz + $d], [$px + 3, $pz + $d]] as [$x, $z]) {
                yield [$x, $g + 8, $z, ($d % 2 === 0) ? V::SEA_LANTERN() : V::GOLD()];
            }
        }
        yield [$px, $g + 9, $pz, V::BEACON()];
        // el cartel gigante, mirando a la plaza (se lee desde el oeste: la derecha es z más grande)
        $bx = 39;
        for ($z = 16; $z <= 50; $z++) {
            for ($y = $g + 1; $y <= $g + 17; $y++) {
                $frame = $z === 16 || $z === 50 || $y === $g + 17 || $y === $g + 2;
                $bulb = !$frame && ($z === 17 || $z === 49 || $y === $g + 16) && ($z + $y) % 2 === 0;
                yield [$bx, $y, $z, $frame ? self::c("BLACK") : ($bulb ? V::SEA_LANTERN() : self::c("BLUE"))];
                yield [$bx + 1, $y, $z, self::c("BLACK")];
            }
            yield [$bx, $g + 1, $z, self::c("BLACK")];
        }
        foreach (BaFont::cells("ISLA") as [$col, $row]) {
            yield [$bx - 0, $g + 10 + $row, 26 + $col, self::c("WHITE")];
        }
        foreach (BaFont::cells("DESAFIOS") as [$col, $row]) {
            yield [$bx, $g + 4 + $row, 18 + $col, self::c("YELLOW")];
        }
    }
}
