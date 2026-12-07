<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\plugin\Plugin;
use pocketmine\scheduler\Task;
use pocketmine\world\World;

/**
 * Aplica una construcción por lotes (N bloques por tick) para no congelar el servidor.
 * 1) pide la generación de todos los chunks del área, 2) aplica las operaciones, 3) guarda el mundo.
 */
final class BuildRunner {

    /** Chunk lejano usado solo para medir la altura del terreno virgen (fuera de toda construcción). */
    private const REF_CHUNK = -64;

    /**
     * @param int[] $bounds [x1, z1, x2, z2] del área a construir
     * @param \Closure(int):\Generator $opsFactory recibe la altura del suelo y devuelve el generador de operaciones
     * @param \Closure(bool,string):void $onDone
     */
    public static function start(Plugin $plugin, World $world, array $bounds, \Closure $opsFactory, \Closure $onDone, int $perTick = 4000): void {
        [$x1, $z1, $x2, $z2] = $bounds;
        $chunks = [];
        for ($cx = ($x1 >> 4) - 1; $cx <= ($x2 >> 4) + 1; $cx++) {
            for ($cz = ($z1 >> 4) - 1; $cz <= ($z2 >> 4) + 1; $cz++) {
                $chunks[] = [$cx, $cz];
            }
        }
        $chunks[] = [self::REF_CHUNK, self::REF_CHUNK];

        $pending = count($chunks);
        $failed = false;
        $started = false;

        $begin = function () use ($plugin, $world, $opsFactory, $onDone, $perTick): void {
            $gy = $world->getHighestBlockAt(self::REF_CHUNK * 16 + 8, self::REF_CHUNK * 16 + 8);
            if ($gy === null) {
                $onDone(false, "no se pudo medir el suelo del mundo");
                return;
            }
            $plugin->getScheduler()->scheduleRepeatingTask(new BuildTask($world, $opsFactory($gy), $perTick, $plugin, $onDone), 1);
        };

        foreach ($chunks as [$cx, $cz]) {
            $world->requestChunkPopulation($cx, $cz, null)->onCompletion(
                function () use (&$pending, &$failed, &$started, $begin): void {
                    $pending--;
                    if ($pending === 0 && !$failed && !$started) {
                        $started = true;
                        $begin();
                    }
                },
                function () use (&$failed, $onDone): void {
                    if (!$failed) {
                        $failed = true;
                        $onDone(false, "falló la generación de chunks");
                    }
                }
            );
        }
    }
}
