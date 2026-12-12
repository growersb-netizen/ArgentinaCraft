<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

/**
 * El plano de una mazmorra de pelea: salas en fila, monstruos de cada sala, rejas que se abren al ganar,
 * trampas, dónde volvés si te ganan y el jefe final. DungeonGame lee todo de acá, así cada mazmorra
 * (las Catacumbas del castillo y la de cada provincia) usa el mismo motor.
 *
 * Cada mazmorra concreta pisa estas constantes y escribe sus funciones de geometría.
 */
abstract class DungeonPlan {

    public const WORLD = "";
    public const META = "";
    /** Prefijo para récords y premios en la base (no cambiar: si cambia, se pierden los récords). */
    public const KEY = "";
    /** "las Catacumbas", "las Grutas de Ongamira"… (con artículo, para armar frases). */
    public const NAME = "";
    public const ENTRY_ROOM = "";
    /** La primera sala de pelea: al entrar arranca el cronómetro. */
    public const FIRST_FIGHT = "";
    public const BOSS_ROOM = "";
    /** Nombre del jefe con artículo: "el Rey de las Catacumbas". */
    public const BOSS = "";
    /** Cómo se lo llama corto en los récords: "al Rey". */
    public const BOSS_SHORT = "";
    public const BOSS_RISE = "";
    public const GUARDS_CALL = "";
    public const WIN_TITLE = "";
    public const AFTER_WIN = "";
    /** Explicación del armero: qué hay adelante. */
    public const BRIEFING = "";
    public const TRAP_ROOM = "";
    public const FIRST_PRIZE = 100;
    public const DAILY_PRIZE = 20;

    /** @var array<string, array{string, int, int, int, int, int}> id => [nombre, x1, z1, x2, z2, alto] */
    public const ROOMS = [];
    /** @var list<string> */
    public const SAFE = [];
    /** @var array<string, list<array{string, int, int}>> */
    public const WAVES = [];
    /** @var list<array{string, int, int}> */
    public const ROYAL_GUARD = [];
    /** @var array<string, array{int, int, int, int}> */
    public const ARENAS = [];
    /** @var list<array{int, int, int}> calavera [x, z, dirección en x] */
    public const TRAPS = [];
    /** @var array<string, array{int, int, int}> sala => [x, z, yaw] */
    public const CHECKPOINTS = [];
    /** @var array{int, int, int} [x, z, yaw] */
    public const ARMERO = [0, 0, 0];
    public const ARMERO_NAME = "Armero";

    /** De qué está hecha una reja cerrada (se abre al ganar la sala). */
    public static function gateBlock(): \pocketmine\block\Block {
        return \pocketmine\block\VanillaBlocks::IRON_BARS();
    }

    /** Subtítulo al entrar a una sala. */
    abstract public static function subtitle(string $room, bool $cleared): string;

    /** Premios del jefe: [nombre visible, objeto, va a la cabeza]. Se dan una sola vez por jugador (por nombre). */
    abstract public static function prizes(): array;

    abstract public static function floor(int $g): int;

    /** @return list<array{int, int, int, string, string, string}> [x, y, z, título, detalle, acción] */
    abstract public static function signs(int $g): array;

    /** @return list<array{int, int, int}> */
    abstract public static function gateCells(int $g, string $room): array;

    abstract public static function roomAt(int $g, float $x, float $y, float $z): ?string;

    abstract public static function inZone(int $g, float $x, float $y, float $z): bool;
}
