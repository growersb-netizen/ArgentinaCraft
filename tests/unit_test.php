<?php
// Pruebas sin servidor: SQLite (persistencia, anti-duplicación) y geometría de portales.
// Uso: runtime/bin/php7/bin/php tests/unit_test.php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . "/plugins/ArgentinaCraft_Core/src/ArgentinaCraft/Core/Storage/Database.php";
require $root . "/plugins/ArgentinaCraft_Core/src/ArgentinaCraft/Core/Portal/PortalManager.php";

use ArgentinaCraft\Core\Storage\Database;
use ArgentinaCraft\Core\Portal\PortalManager;

$fails = 0;
function check(string $name, bool $ok): void {
    global $fails;
    echo ($ok ? "OK   " : "FAIL ") . $name . "\n";
    if (!$ok) { $fails++; }
}

// ---- SQLite
$f = sys_get_temp_dir() . "/ac_test_" . getmypid() . ".sqlite";
@unlink($f);
$db = new Database($f);
check("jugador nuevo", $db->touchPlayer("2535400000000001", "Noah") === true);
check("jugador existente", $db->touchPlayer("2535400000000001", "NoahNuevoNombre") === false);
check("saldo inicial 0", $db->coins("2535400000000001") === 0);
check("premio se paga una vez", $db->award("2535400000000001", 25, "visita", "province:cordoba") === true);
check("premio repetido NO se paga", $db->award("2535400000000001", 25, "visita", "province:cordoba") === false);
check("saldo = 25 (sin duplicar)", $db->coins("2535400000000001") === 25);
check("otro ref sí se paga", $db->award("2535400000000001", 50, "lugar", "landmark:obelisco") === true);
check("jugador inexistente no cobra", $db->award("999", 10, "x", "welcome") === false);
check("monto negativo/cero rechazado", $db->award("2535400000000001", 0, "x", "r0") === false && $db->award("2535400000000001", -5, "x", "r1") === false);
check("sello nuevo", $db->addStamp("2535400000000001", "cordoba") === true);
check("sello repetido ignorado", $db->addStamp("2535400000000001", "cordoba") === false);
$db->close();
$db = new Database($f);                       // "reinicio"
check("persiste tras reiniciar: saldo", $db->coins("2535400000000001") === 75);
check("persiste tras reiniciar: sellos", $db->stamps("2535400000000001") === ["cordoba"]);
check("persiste: no re-paga tras reinicio", $db->award("2535400000000001", 25, "visita", "province:cordoba") === false);
$db->touchPlayer("2535400000000002", "Otro");
check("identidad por ID, no por nombre", $db->coins("2535400000000002") === 0);
// ---- Tienda
$u = "2535400000000003"; $db->touchPlayer($u, "Comprador");
check("sin monedas no compra", $db->buy($u, "tourist_hat", 100) === "pobre" && $db->coins($u) === 0);
$db->award($u, 150, "x", "seed");
check("compra con saldo suficiente", $db->buy($u, "tourist_hat", 100) === "ok" && $db->coins($u) === 50);
check("no se compra dos veces el mismo artículo", $db->buy($u, "tourist_hat", 100) === "ya_lo_tiene" && $db->coins($u) === 50);
check("saldo nunca negativo", $db->buy($u, "tango_cape", 500) === "pobre" && $db->coins($u) === 50);
check("owns() refleja la compra", $db->owns($u, "tourist_hat") && !$db->owns($u, "tango_cape"));
check("jugador inexistente no compra", $db->buy("999", "tourist_hat", 100) === "sin_jugador");
check("precio inválido rechazado", $db->buy($u, "x", 0) === "precio_invalido" && $db->buy($u, "x", -5) === "precio_invalido");
$db->close();
$db = new Database($f);
check("compras persisten tras reiniciar", $db->owns($u, "tourist_hat") && $db->coins($u) === 50);
$db->close();
foreach ([$f, $f . "-wal", $f . "-shm"] as $x) { @unlink($x); }

// ---- Portales (misma fuente que el constructor del mundo)
$layout = json_decode(file_get_contents($root . "/content/worlds/layout.json"), true);
$pm = new PortalManager($layout);
check("8 portales (4 HUB + 4 de vuelta)", $pm->count() === 8);
$gy = 3;
check("pad de Buenos Aires detectado", ($pm->portalAt("hub", 0.5, 4.0, -18.5, $gy)["dest"] ?? "") === "buenos_aires");
check("borde del pad (2 bloques) detectado", ($pm->portalAt("hub", 2.9, 4.0, -16.1, $gy)["dest"] ?? "") === "buenos_aires");
check("fuera del pad (3 bloques) no dispara", $pm->portalAt("hub", 3.5, 4.0, -18.5, $gy) === null);
check("volando alto sobre el pad no dispara", $pm->portalAt("hub", 0.5, 12.0, -18.5, $gy) === null);
check("spawn del HUB no es portal", $pm->portalAt("hub", 0.5, 4.0, 10.5, $gy) === null);
check("pad de vuelta en Buenos Aires -> hub", ($pm->portalAt("buenos_aires", 0.5, 4.0, 14.5, $gy)["dest"] ?? "") === "hub");
check("mismo lugar en otro mundo no dispara", $pm->portalAt("cordoba", 0.5, 4.0, -18.5, $gy) === null);
$sinCba = $layout; unset($sinCba["cordoba"]);
check("un mundo fuera del layout figura como no construido", (new PortalManager($sinCba))->isBuilt("cordoba") === false);
check("todos los mundos del layout figuran construidos", $pm->isBuilt("hub") && $pm->isBuilt("buenos_aires") && $pm->isBuilt("cordoba") && $pm->isBuilt("mendoza") && $pm->isBuilt("misiones"));
check("pad de vuelta en Misiones -> hub", ($pm->portalAt("misiones", 0.5, 4.0, 14.5, $gy)["dest"] ?? "") === "hub");
// El spawn de cada mundo debe quedar fuera de cualquier pad (si no, rebotaría)
foreach (["hub", "buenos_aires", "cordoba", "mendoza", "misiones"] as $w) {
    [$sx, $sz] = $layout[$w]["spawn"];
    check("spawn de $w fuera de pads", $pm->portalAt($w, $sx + 0.5, 4.0, $sz + 0.5, $gy) === null);
}

echo $fails === 0 ? "UNIT OK\n" : "UNIT FALLÓ ($fails)\n";
exit($fails === 0 ? 0 : 1);
