<?php
// Vuelca los bloques de una construcción a CSV (x,y,z,nombre) sin levantar el servidor.
// Uso: php tests/dump_build.php <PocketMine-MP.phar> castle|hubgate|catacumbas <salida.csv>
$phar = $argv[1]; $what = $argv[2]; $out = $argv[3];
require "phar://$phar/vendor/autoload.php";
$src = dirname(__DIR__) . "/plugins/ArgentinaCraft_Core/src";
spl_autoload_register(function ($c) use ($src) { $f = $src . "/" . str_replace("\\", "/", $c) . ".php"; if (is_file($f)) require $f; });
$gen = match ($what) {
    "castle" => \ArgentinaCraft\Core\Build\Castle::ops(63),
    "hubgate" => \ArgentinaCraft\Core\Build\Castle::hubGateOps(3),
    // el castillo con las Catacumbas encima, con todas las rejas abiertas (como cuando ganaste cada sala)
    "catacumbas" => (static function (): \Generator {
        yield from \ArgentinaCraft\Core\Build\Castle::ops(63);
        yield from \ArgentinaCraft\Core\Build\Catacumbas::ops(63, true);
    })(),
};
$f = fopen($out, "w");
foreach ($gen as [$x, $y, $z, $b]) {
    fwrite($f, "$x,$y,$z," . $b->getName() . "\n");
}
