<?php
// Pruebas del motor de misiones y logros (sin servidor). Uso: runtime/bin/php7/bin/php tests/quest_test.php
declare(strict_types=1);

$root = dirname(__DIR__);
$src = $root . "/plugins/ArgentinaCraft_Core/src/ArgentinaCraft/Core/";
require $src . "Storage/Database.php";
require $src . "Quest/Catalog.php";
require $src . "Quest/Engine.php";
require $src . "Build/Workshop.php";
require $src . "Build/Reserve.php";
require $src . "Build/Interiors.php";
require $src . "Build/Circuit.php";
require $src . "Build/PenaltyPitch.php";

use ArgentinaCraft\Core\Build\PenaltyPitch;

use ArgentinaCraft\Core\Build\Circuit;

use ArgentinaCraft\Core\Build\Interiors;

use ArgentinaCraft\Core\Build\Reserve;

use ArgentinaCraft\Core\Build\Workshop;

use ArgentinaCraft\Core\Storage\Database;
use ArgentinaCraft\Core\Quest\{Catalog, Engine};

$fails = 0;
function check(string $n, bool $ok): void { global $fails; echo ($ok ? "OK   " : "FAIL ") . $n . "\n"; if (!$ok) { $fails++; } }
function has(array $msgs, string $needle): bool { foreach ($msgs as $m) { if (str_contains($m, $needle)) { return true; } } return false; }

$layout = json_decode(file_get_contents($root . "/content/worlds/layout.json"), true);
$docs = [];
foreach (glob($root . "/content/quests/*/quests.json") as $f) { $docs[basename(dirname($f))] = json_decode(file_get_contents($f), true); }
$ach = json_decode(file_get_contents($root . "/content/achievements/achievements.json"), true);

// ---- Contenido real
$cat = new Catalog($docs, $ach, $layout);
check("el contenido real no tiene errores de validación", $cat->errors() === []);
if ($cat->errors() !== []) { print_r($cat->errors()); }
check("misiones de Buenos Aires disponibles", $cat->isAvailable("ba_welcome") && $cat->isAvailable("ba_obelisco") && $cat->isAvailable("ba_explorer") && $cat->isAvailable("ba_hidden_mate"));
check("las 26 misiones están disponibles (HUB y cuatro provincias)", count(array_filter(array_keys($cat->quests()), fn($id) => $cat->isAvailable($id))) === 26);
$noCba = $layout; unset($noCba["cordoba"]);
$catNo = new Catalog($docs, $ach, $noCba);
check("provincia sin construir: sus misiones NO disponibles", !$catNo->isAvailable("cba_sierras") && $catNo->isAvailable("mza_andes"));

// ---- Validación: contenido roto se detecta
$bad = ["x" => ["quests" => [
  ["id" => "q1", "name" => "a", "steps" => [["id" => "s", "type" => "volar"]], "rewards" => []],
  ["id" => "q2", "name" => "b", "chain_next" => "no_existe", "steps" => [["id" => "s", "type" => "reach_location", "landmark" => "fantasma"]], "rewards" => ["achievement" => "nada"]],
  ["id" => "q1", "name" => "dup", "steps" => [["id" => "s", "type" => "claim"]], "rewards" => []],
  ["id" => "q3", "name" => "c", "requirement" => ["completed_quests" => ["zzz"]], "steps" => [["id" => "s", "type" => "find_secret", "secret_id" => "no"]], "rewards" => []],
]]];
$badCat = new Catalog($bad, ["achievements" => []], $layout);
$e = implode("|", $badCat->errors());
check("detecta tipo de paso desconocido", str_contains($e, "tipo de paso desconocido"));
check("detecta chain_next inexistente", str_contains($e, "no_existe"));
check("detecta logro inexistente", str_contains($e, "'nada' no existe"));
check("detecta misión duplicada", str_contains($e, "duplicada"));
check("detecta landmark/secreto sin resolver", substr_count($e, "no se puede resolver") >= 2);
check("detecta requisito inexistente", str_contains($e, "'zzz'"));

// ---- Motor
$f = sys_get_temp_dir() . "/ac_quest_" . getmypid() . ".sqlite"; @unlink($f);
$db = new Database($f);
$X = "100"; $db->touchPlayer($X, "Noah");
$eng = new Engine($db, $cat, 10);

$m = $eng->onJoin($X);
check("logro 'first_join' al entrar (+10 monedas)", has($m, "Llegué a Argentina") && $db->coins($X) === 10);
check("no se repite al volver a entrar", $eng->onJoin($X) === [] && $db->coins($X) === 10);

$db->addStamp($X, "buenos_aires");
$m = $eng->onArrive($X, "buenos_aires");
check("llegar a BA cumple ba_welcome", has($m, "Misión cumplida") && $db->questDone($X, "ba_welcome"));
$m2 = $eng->evaluateAchievements($X);
check("logro de sello de BA (por sello o por misión)", in_array("ba_first_visit", $db->achievements($X), true));
$c = $db->coins($X);
check("llegar de nuevo NO vuelve a pagar", $eng->onArrive($X, "buenos_aires") === [] && $db->coins($X) === $c);

check("en el HUB no avanza nada de BA", $eng->onPosition($X, "hub", 0, -96) === []);
$ob = $cat->landmark("obelisco");
check("lejos del Obelisco no cumple", $eng->onPosition($X, "buenos_aires", $ob["x"] + 40, $ob["z"]) === []);
$before = $db->coins($X);
$m = $eng->onPosition($X, "buenos_aires", $ob["x"], $ob["z"]);
check("en el Obelisco cumple la misión (+50 misión +50 logro)", has($m, "Misión cumplida") && $db->coins($X) === $before + 100);

$cam = $cat->landmark("caminito"); $bom = $cat->landmark("la_bombonera");
check("Explorador Porteño aún bloqueado", !array_filter($eng->active($X), fn($q) => $q["id"] === "ba_explorer"));
$eng->onPosition($X, "buenos_aires", $cam["x"], $cam["z"]);
$m = $eng->onPosition($X, "buenos_aires", $bom["x"], $bom["z"]);
check("al completar los 3 lugares se cobra solo Explorador Porteño", has($m, "Explorador Porteño") && $db->questDone($X, "ba_explorer") && in_array("ba_complete", $db->achievements($X), true));

$sec = $layout["buenos_aires"]["secrets"]["hidden_mate_statue"];
check("secreto no aparece en la lista para el jugador", !array_filter($eng->active($X, false), fn($q) => $q["id"] === "ba_hidden_mate"));
$m = $eng->onPosition($X, "buenos_aires", (float) $sec["x"], (float) $sec["z"]);
check("encontrar el secreto da el logro y las monedas", has($m, "Mate") && in_array("mate_secret_found", $db->achievements($X), true));

// ---- Altura mínima (cima) y caminata larga
$H = "500"; $db->touchPlayer($H, "Alpinista");
$cim = $cat->landmark("cima_de_las_sierras");
$eng->onArrive($H, "cordoba");
check("al pie de la sierra (altura 1) NO cumple la cima", $eng->onPosition($H, "cordoba", $cim["x"], $cim["z"], null, 1.0) === [] && !$db->questDone($H, "cba_sierras"));
check("en el aire pero lejos del centro NO cumple", $eng->onPosition($H, "cordoba", $cim["x"] + 30, $cim["z"], null, 20.0) === [] && !$db->questDone($H, "cba_sierras"));
check("arriba de la sierra (altura 20) cumple", has($eng->onPosition($H, "cordoba", $cim["x"], $cim["z"], null, 20.0), "Misión cumplida") && $db->questDone($H, "cba_sierras"));
$and = $cat->landmark("cima_de_los_andes");
$eng->onArrive($H, "mendoza");
check("Andes: altura 20 no alcanza (pide 28)", $eng->onPosition($H, "mendoza", $and["x"], $and["z"], null, 20.0) === [] && !$db->questDone($H, "mza_andes"));
check("Andes: altura 30 cumple", has($eng->onPosition($H, "mendoza", $and["x"], $and["z"], null, 30.0), "Misión cumplida"));
$eng->onArrive($H, "misiones");
for ($i = 0; $i < 99; $i++) { $eng->onWalk($H, "misiones", 5.0); }
check("495 de 500 m: sendero en la selva todavía no", !$db->questDone($H, "mis_jungle_walk"));
$eng->onWalk($H, "misiones", 5.0);
check("500 m: sendero cumplido", $db->questDone($H, "mis_jungle_walk"));
$cat1 = $cat->landmark("cataratas");
check("cataratas se cumple al llegar", has($eng->onPosition($H, "misiones", $cat1["x"], $cat1["z"]), "Cataratas") && $db->questDone($H, "mis_iguazu"));
$eng->evaluateAchievements($H);
check("las 4 provincias con sello dan el logro de todas las provincias", (function() use ($db, $eng, $H) { foreach (["buenos_aires","cordoba","mendoza","misiones"] as $p) { $db->addStamp($H, $p); } $eng->evaluateAchievements($H); return in_array("all_provinces", $db->achievements($H), true); })());

// ---- Anti-duplicación y persistencia
$coins = $db->coins($X);
$db->close();
$db = new Database($f); $eng = new Engine($db, $cat, 10);
foreach ([[$ob["x"], $ob["z"]], [$cam["x"], $cam["z"]], [$bom["x"], $bom["z"]], [(float) $sec["x"], (float) $sec["z"]]] as [$x, $z]) {
    $eng->onPosition($X, "buenos_aires", $x, $z);
}
$eng->onArrive($X, "buenos_aires"); $eng->onJoin($X); $eng->evaluateAchievements($X);
check("tras reiniciar y repetir todo, las monedas NO cambian", $db->coins($X) === $coins);
check("persisten misiones y logros", $db->questDone($X, "ba_obelisco") && count($db->achievements($X)) >= 5);

// ---- Jugadores independientes
$Y = "200"; $db->touchPlayer($Y, "Otro");
check("otro jugador empieza de cero", $db->coins($Y) === 0 && !$db->questDone($Y, "ba_obelisco"));
$eng->onArrive($Y, "buenos_aires");
check("el progreso de uno no afecta al otro", $db->questDone($Y, "ba_welcome") && !$db->questDone($Y, "ba_obelisco"));

// ---- Caminata (walk_distance) y NPC con un catálogo de prueba
$lay2 = $layout; $lay2["misiones"] = ["spawn" => [0, 0], "npcs" => [["id" => "guia_test"]]];
$docs2 = ["misiones" => ["quests" => [
  ["id" => "walk", "name" => "Caminá", "steps" => [["id" => "w", "type" => "walk_distance", "distance" => 20, "world" => "misiones"]], "rewards" => ["coins" => 40]],
  ["id" => "npc", "name" => "Hablá", "steps" => [["id" => "t", "type" => "talk_to_npc", "npc_id" => "guia_test"]], "rewards" => ["coins" => 5]],
  ["id" => "npc2", "name" => "Fantasma", "steps" => [["id" => "t", "type" => "talk_to_npc", "npc_id" => "nadie"]], "rewards" => []],
]]];
$cat2 = new Catalog($docs2, ["achievements" => []], $lay2);
$Z = "300"; $db->touchPlayer($Z, "Caminante"); $eng2 = new Engine($db, $cat2, 10);
check("misión con NPC inexistente queda no disponible", !$cat2->isAvailable("npc2") && $cat2->isAvailable("npc"));
for ($i = 0; $i < 3; $i++) { $eng2->onWalk($Z, "misiones", 5.0); }
check("15 de 20 metros: todavía no", !$db->questDone($Z, "walk"));
check("un salto de 100 bloques (teletransporte) NO cuenta", $eng2->onWalk($Z, "misiones", 100.0) === [] && !$db->questDone($Z, "walk"));
check("caminar en otro mundo no cuenta", $eng2->onWalk($Z, "hub", 5.0) === []);
$eng2->onWalk($Z, "misiones", 5.0);
check("20 metros: cumple y paga", $db->questDone($Z, "walk") && $db->coins($Z) === 40);
check("hablar con el NPC cumple la misión", has($eng2->onNpcTalk($Z, "guia_test"), "Misión cumplida") && $db->coins($Z) === 45);

// ---- Misión del día
$d1 = $eng->daily("2026-12-06"); $d2 = $eng->daily("2026-12-06"); $d3 = $eng->daily("2026-12-07");
check("misión del día es determinista", $d1 !== null && $d1["key"] === $d2["key"]);
check("cambia con la fecha (en alguna de dos fechas distintas)", $d1["key"] !== $d3["key"] || $eng->daily("2026-12-08")["key"] !== $d1["key"]);
$W = "400"; $db->touchPlayer($W, "Diario");
$m = $eng->onPosition($W, $d1["world"], $d1["x"], $d1["z"], "2026-12-06");
check("cumplir el lugar del día paga 10", has($m, "Misión del día") && $db->coins($W) >= 10);
$c = $db->coins($W);
$eng->onPosition($W, $d1["world"], $d1["x"], $d1["z"], "2026-12-06");
check("el mismo día no paga dos veces", $db->coins($W) === $c);
check("fecha de Buenos Aires con formato válido", preg_match('/^\d{4}-\d{2}-\d{2}$/', Engine::today()) === 1);

// Recorrer todo el catálogo publicado con un jugador nuevo.
$R = "500";
$db->touchPlayer($R, "Explorador");
$eng->onJoin($R);
$eng->onNpcTalk($R, "hub_guide_main", "mendoza");
$eng->onAnimalObserved($R, "mendoza", "mis_loros");
check("un avistamiento fuera de su hábitat no cuenta", !$db->questDone($R, "mis_loros_observation"));
check("el diálogo desde otro mundo no acredita la visita", !$db->questDone($R, "hub_guide_main_visit"));
check("la vuelta por Argentina exige las cinco visitas", !array_filter($eng->active($R), fn($q) => $q["id"] === "argentina_guided_tour"));
for ($pass = 0; $pass < 10; $pass++) {
    foreach ($eng->active($R) as $quest) {
        $step = $eng->currentStep($R, $quest["id"]);
        if ($step === null) {
            continue;
        }
        switch ($step["type"]) {
            case "arrive_in_world":
                $db->addStamp($R, $step["world"]);
                $eng->onArrive($R, $step["world"]);
                break;
            case "reach_location":
            case "find_secret":
                $eng->onPosition($R, $step["world"], $step["x"], $step["z"], null, max(1, $step["min_height"] ?? 0));
                break;
            case "walk_distance":
                for ($meters = 0; $meters < $step["distance"]; $meters += 0.5) {
                    $eng->onWalk($R, $step["world"], 0.5);
                }
                break;
            case "observe_animal":
                $eng->onAnimalObserved($R, $step["world"], $step["habitat"]);
                break;
            case "talk_to_npc":
                $eng->onNpcTalk($R, $step["npc"], $step["world"]);
                break;
            case "claim":
                $eng->onJoin($R);
                break;
        }
    }
}
foreach ($cat->quests() as $id => $quest) {
    check("recorrido completo del catálogo: " . $id, $db->questDone($R, $id));
}

$balance = $db->coins($R);
$eng->onNpcTalk($R, "hub_guide_main", "hub");
check("repetir el diálogo final no paga de nuevo", $db->coins($R) === $balance);

$rewards = $eng->passportRewards($R);
check("experiencia turística de las misiones: 255", $rewards["experience"] === 255);
check("títulos del catálogo reflejados en pasaporte", $rewards["titles"] === ["Explorador Porteño", "Mateador", "Embajador de ArgentinaCraft"]);
check("sellos turísticos reflejados en pasaporte", $rewards["stamps"] === ["obelisco", "iguazu"]);

// Planos de construcción publicados y verificación por material y posición.
$models = json_decode(file_get_contents($root . "/content/construction/models.json"), true)["models"];
check("cuatro planos de construcción", count($models) === 4);
foreach ($models as $key => $model) {
    $grid = [];
    foreach (Workshop::cells($model) as [$x, $y, $symbol]) {
        $grid[$x][$y] = $symbol;
    }
    $read = static function (int $x, int $y) use (&$grid): string { return $grid[$x][$y]; };
    check("plano correcto: " . $key, Workshop::inspect($model, $read) === []);
    $grid[0][0] = ".";
    check("plano incompleto: " . $key, Workshop::inspect($model, $read) !== []);
}
$before = $db->coins($R);
check("el taller paga una sola vez", $db->award($R, 35, "Obelisco", "build:obelisco")
    && !$db->award($R, 35, "Obelisco", "build:obelisco") && $db->coins($R) === $before + 35);

check("entrada de supervivencia dentro de la zona", Reserve::contains(...Reserve::ENTRY));
check("la plaza queda fuera de supervivencia", !Reserve::contains(0, 8));
check("el borde de la zona no se puede editar", Reserve::contains(144, 2) && !Reserve::interior(144, 2));
check("la cantera está dentro de la zona editable", Reserve::interior(167, -6));

$exhibitCount = 0;
foreach (Interiors::BOUNDS as $name => $bounds) {
    $ids = [];
    foreach ($layout[$name]["exhibits"] as $exhibit) {
        $exhibitCount++;
        $id = $exhibit["id"];
        check("exposición válida " . $id, !isset($ids[$id])
            && Reserve::contains($exhibit["x"], $exhibit["z"], $bounds)
            && count(array_unique($exhibit["options"])) === 3
            && isset($exhibit["options"][$exhibit["answer"]]));
        $ids[$id] = true;
    }
}
check("nueve exposiciones publicadas", $exhibitCount === 9);
check("una exposición no paga dos veces", $db->award($R, 12, "Sala de Mayo", "exhibit:buenos_aires:casa_mayo")
    && !$db->award($R, 12, "Sala de Mayo", "exhibit:buenos_aires:casa_mayo"));

foreach (array_keys(Interiors::BOUNDS) as $province) {
    $course = $layout[$province]["circuit"];
    $points = $course["checkpoints"];
    $ordered = count($points) >= 5;
    foreach ($points as $i => [$x, $height, $z]) {
        $ordered = $ordered && Circuit::reaches($points[$i], $x + 0.5, $height, $z + 0.5)
            && !Circuit::reaches($points[$i], $x + 0.5, $height + 2, $z + 0.5);
        if ($i > 0) {
            $ordered = $ordered && !Circuit::reaches($points[$i - 1], $x + 0.5, $height, $z + 0.5);
        }
    }
    check("puntos del circuito distinguibles: " . $province, $ordered);
}
check("marca personal en segundos", Circuit::displayTime(23456) === "23,46 s");

check("penales: centro un punto", PenaltyPitch::points(85, 2, PenaltyPitch::GOAL_Z) === 1);
check("penales: lateral dos puntos", PenaltyPitch::points(81, 2, PenaltyPitch::GOAL_Z) === 2);
check("penales: ángulo superior tres puntos", PenaltyPitch::points(89, 3, PenaltyPitch::GOAL_Z) === 3);
check("penales: postes y otros planos no puntúan", PenaltyPitch::points(80, 2, PenaltyPitch::GOAL_Z) === 0
    && PenaltyPitch::points(85, 2, PenaltyPitch::GOAL_Z - 1) === 0);
check("penales: la ronda tiene cinco tiros", PenaltyPitch::ATTEMPTS === 5);

$db->close();
foreach ([$f, "$f-wal", "$f-shm"] as $x) { @unlink($x); }
echo $fails === 0 ? "QUEST OK\n" : "QUEST FALLÓ ($fails)\n";
exit($fails === 0 ? 0 : 1);
