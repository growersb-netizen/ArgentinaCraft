<?php
// Revisa que cada llamada estática a una clase del motor (VanillaItems::CAKE(), Facing::UP, ...) exista de verdad.
// Un nombre que no existe pasa el chequeo de sintaxis pero tira abajo el servidor cuando se usa.
// Uso: runtime/bin/php7/bin/php tests/check_engine_calls.php "$PWD/runtime/PocketMine-MP.phar" plugins/ArgentinaCraft_Core/src
$ph = "phar://" . $argv[1];
require $ph . "/vendor/autoload.php";
spl_autoload_register(function ($c) use ($ph) { foreach (["src", "generated"] as $d) { $f = $ph . "/$d/" . str_replace(["pocketmine\\", "\\"], ["", "/"], $c) . ".php"; if (file_exists($f)) { require_once $f; return; } } });
$bad = 0; $n = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($argv[2])) as $f) { if (!str_ends_with($f, '.php')) continue;
  $src = file_get_contents($f);
  preg_match_all('/^use (pocketmine\\\\[\w\\\\]+?)(?:\\\\(\w+))?(?: as (\w+))?;/m', $src, $uses, PREG_SET_ORDER);
  $alias = [];
  foreach ($uses as $u) { $full = $u[1] . (isset($u[2]) && $u[2] !== '' ? "\\" . $u[2] : ''); $short = ($u[3] ?? '') !== '' ? $u[3] : substr($full, strrpos($full, "\\") + 1); $alias[$short] = $full; }
  preg_match_all('/\b([A-Z]\w*)::([A-Za-z_]\w*)(\(?)/', $src, $mm, PREG_SET_ORDER);
  foreach ($mm as [$all, $a, $m, $paren]) { if (!isset($alias[$a]) || $m === 'class') continue; $c = $alias[$a]; $r = new ReflectionClass($c); $n++;
    if ($paren === '(') { $ok = $r->hasMethod($m); if (!$ok) { $doc = ''; for ($k = $r; $k; $k = $k->getParentClass()) $doc .= $k->getDocComment(); $ok = (bool) preg_match('/@method\s+static\s+\S+\s+' . $m . '\(/', $doc); } }
    else { $ok = $r->hasConstant($m) || ($r->isEnum() && $r->hasConstant($m)) || $r->hasProperty($m); }
    if (!$ok) { echo "$f: $a::$m" . ($paren ? "()" : "") . "\n"; $bad++; } } }
echo "revisados $n, faltan $bad\n";
exit($bad > 0 ? 1 : 0);
