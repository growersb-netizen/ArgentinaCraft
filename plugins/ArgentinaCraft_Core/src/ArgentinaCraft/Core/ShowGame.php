<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core;

use ArgentinaCraft\Core\Build\CordobaTalk;
use ArgentinaCraft\Core\Build\IslaDesafios as I;
use ArgentinaCraft\Core\Build\Primitives;
use ArgentinaCraft\Core\Build\Wayfinding;
use ArgentinaCraft\Core\Forms\SimpleForm;
use ArgentinaCraft\Core\Storage\Database;
use ArgentinaCraft\Core\Storage\PlayerId;
use pocketmine\block\Button;
use pocketmine\block\VanillaBlocks as V;
use pocketmine\block\tile\Sign;
use pocketmine\color\Color;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\Location;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\TextFormat as TF;
use pocketmine\world\particle\DustParticle;
use pocketmine\world\Position;
use pocketmine\world\sound\ClickSound;
use pocketmine\world\sound\PopSound;
use pocketmine\world\sound\XpLevelUpSound;
use pocketmine\world\World;

/**
 * Los juegos de la Isla de los Desafíos: la Torre Arcoíris, la Fiesta de Colores, el Laberinto, el Botón
 * Misterioso, la Gran Fuga y la Bóveda del Millón. El Coliseo es una mazmorra aparte (DungeonGame).
 *
 * Cada prueba ganada da una medalla (una vez) y monedas. Con todas las medallas se abre la Bóveda.
 */
final class ShowGame {

    /** Medallas: id => [nombre, monedas la primera vez]. */
    public const MEDALS = [
        "torre" => ["Torre Arcoíris", 50],
        "colores" => ["Fiesta de Colores", 50],
        "laberinto" => ["El Laberinto", 40],
        "boton" => ["El Botón Misterioso", 40],
        "carcel" => ["La Gran Fuga", 50],
        "coliseo" => ["El Coliseo", 0],
    ];
    public const VAULT_PRIZE = 300;
    private const COLOR_ROUNDS = 10;

    /** @var array<string, float> */
    private array $lastTouch = [];
    /** @var array<string, int> último descanso de la torre (-1 = el muelle) */
    private array $towerCheck = [];
    /** @var array<string, float> cuándo bajar al que llegó a la cima */
    private array $towerDown = [];
    /** @var array<string, float> */
    private array $mazeStart = [];
    /** @var array<string, int> */
    private array $winningButton = [];
    /** @var array<string, int> */
    private array $buttonTries = [];
    /** @var array<string, string> cell | tunnel | key */
    private array $jail = [];
    private float $crackUntil = 0.0;
    private float $gateUntil = 0.0;

    /** Fiesta de Colores. */
    private string $colorPhase = "idle";
    private float $colorUntil = 0.0;
    private int $colorRound = 0;
    private string $colorTarget = "WHITE";
    /** @var array<string, true> */
    private array $colorPlayers = [];
    private bool $floorReset = false;

    /**
     * @param \Closure(Player): void $celebrate
     * @param \Closure(Player): void $toHub
     */
    public function __construct(
        private Database $db,
        private \Closure $celebrate,
        private \Closure $toHub,
    ) {}

    private function world(): ?World {
        if ($this->db->getMeta(I::META) !== "ready") {
            return null;
        }
        return Server::getInstance()->getWorldManager()->getWorldByName(I::WORLD);
    }

    private static function ground(World $world): int {
        return $world->getSpawnLocation()->getFloorY() - 1;
    }

    private static function key(Player $player): string {
        return strtolower($player->getName());
    }

    private function send(Player $player, float $x, int $y, float $z, float $yaw): void {
        $player->teleport(new Location($x, $y, $z, $player->getWorld(), $yaw, 0));
    }

    // ---------------------------------------------------------------- medallas

    public function hasMedal(Player $player, string $medal): bool {
        $id = PlayerId::of($player);
        if ($medal === "coliseo") {
            return $this->db->getMeta("coliseo:victorias:" . $id) !== null;
        }
        return $this->db->getMeta("isla:medalla:" . $medal . ":" . $id) !== null;
    }

    public function medalCount(Player $player): int {
        $n = 0;
        foreach (array_keys(self::MEDALS) as $medal) {
            $n += $this->hasMedal($player, $medal) ? 1 : 0;
        }
        return $n;
    }

    private function giveMedal(Player $player, string $medal, string $how): void {
        [$name, $coins] = self::MEDALS[$medal];
        $first = !$this->hasMedal($player, $medal);
        $player->getWorld()->addSound($player->getPosition(), new XpLevelUpSound(30));
        $this->confetti($player->getWorld(), $player->getPosition());
        if (!$first) {
            $player->sendTitle(TF::GOLD . "¡Lo lograste otra vez!", TF::WHITE . $how, 5, 50, 10);
            return;
        }
        $id = PlayerId::of($player);
        $this->db->setMeta("isla:medalla:" . $medal . ":" . $id, (string) time());
        if ($coins > 0) {
            $this->db->award($id, $coins, "Medalla: " . $name, "isla:" . $medal);
        }
        $count = $this->medalCount($player);
        $total = count(self::MEDALS);
        $player->sendTitle(TF::GOLD . "¡MEDALLA!", TF::YELLOW . $name . TF::WHITE . " · " . $count . " de " . $total, 5, 70, 15);
        $player->sendMessage(TF::GOLD . "¡Ganaste la medalla de " . $name . "!" . TF::RESET . " " . $how
            . ($coins > 0 ? TF::GREEN . " +" . $coins . " monedas." : ""));
        if ($count >= $total) {
            $player->sendMessage(TF::GOLD . "¡Tenés todas las medallas! " . TF::WHITE . "Andá a la Bóveda del Millón, al sur de la plaza, y tocá el cartel para abrirla.");
        } else {
            $player->sendMessage(TF::GRAY . "Tenés " . $count . " de " . $total . " medallas. Con todas se abre la Bóveda del Millón.");
        }
        ($this->celebrate)($player);
    }

    /** Llamado por el Coliseo cuando alguien le gana al Zombi Gigante. */
    public function coliseoWon(Player $player): void {
        $count = $this->medalCount($player);
        $player->sendMessage(TF::GOLD . "¡Medalla del Coliseo!" . TF::GRAY . " Tenés " . $count . " de " . count(self::MEDALS) . " medallas.");
    }

    private function confetti(World $world, Vector3 $at): void {
        $colors = [new Color(255, 60, 60), new Color(255, 210, 40), new Color(60, 200, 255), new Color(120, 255, 90), new Color(230, 90, 255)];
        for ($i = 0; $i < 40; $i++) {
            $p = $at->add(mt_rand(-20, 20) / 10, mt_rand(5, 30) / 10, mt_rand(-20, 20) / 10);
            $world->addParticle($p, new DustParticle($colors[$i % count($colors)]));
        }
    }

    // ---------------------------------------------------------------- toques (carteles, botones, la pared)

    /** @return bool true si fue un toque de la isla */
    public function interact(PlayerInteractEvent $e): bool {
        $player = $e->getPlayer();
        $world = $this->world();
        if ($world === null || $player->getWorld() !== $world) {
            return false;
        }
        $block = $e->getBlock();
        $pos = $block->getPosition();
        $g = self::ground($world);
        $tile = $world->getTile($pos);
        $action = null;
        if ($tile instanceof Sign) {
            foreach (I::SIGNS as [$x, $dy, $z, $title, $detail, $act]) {
                if ($act !== "" && $pos->getFloorX() === $x && $pos->getFloorZ() === $z && $pos->getFloorY() === $g + 1 + $dy
                    && $tile->getText()->getLines() === Wayfinding::signLines($title, $detail)) {
                    $action = $act;
                    break;
                }
            }
            if ($action === null) {
                return false;
            }
        } elseif ($block instanceof Button) {
            foreach (I::buttons() as $i => [$x, $z]) {
                if ($pos->getFloorX() === $x && $pos->getFloorZ() === $z && $pos->getFloorY() === $g + 2) {
                    $action = "boton:" . $i;
                    break;
                }
            }
            if ($action === null) {
                return false;
            }
        } else {
            [$cx, $cdy, $cz] = I::JAIL_CRACK;
            if ($pos->getFloorX() === $cx && $pos->getFloorZ() === $cz
                && ($pos->getFloorY() === $g + $cdy || $pos->getFloorY() === $g + $cdy + 1)) {
                $action = "rajadura";
            } else {
                return false;
            }
        }
        $e->cancel();
        $k = self::key($player);
        $now = microtime(true);
        if (($this->lastTouch[$k] ?? 0.0) > $now - 0.45) {
            return true;
        }
        $this->lastTouch[$k] = $now;
        if (str_starts_with($action, "boton:")) {
            $this->pressButton($player, (int) substr($action, 6), $g);
            return true;
        }
        match ($action) {
            "hub" => ($this->toHub)($player),
            "medallas" => $this->showMedals($player),
            "ayuda" => $this->showHelp($player),
            "torre" => $this->startTower($player, $g),
            "colores" => $this->joinColors($player, $g),
            "laberinto" => $this->showMazeRecord($player),
            "boton" => $this->resetButtons($player),
            "jaula" => $this->send($player, I::BUTTON_ROOM_SPOT[0] + 0.5, $g + 1, I::BUTTON_ROOM_SPOT[1] + 0.5, I::BUTTON_ROOM_SPOT[2]),
            "boveda" => $this->openVault($player, $g),
            "boveda_salir" => $this->send($player, I::VAULT_OUTSIDE[0] + 0.5, $g + 1, I::VAULT_OUTSIDE[1] + 0.5, I::VAULT_OUTSIDE[2]),
            "carcel" => $this->enterJail($player, $g),
            "carcel_salir" => $this->leaveJail($player, $g, true),
            "llave" => $this->takeKey($player),
            "reja" => $this->openGate($player, $world, $g),
            "rajadura" => $this->breakWall($player, $world, $g),
            default => null,
        };
        return true;
    }

    private function showMedals(Player $player): void {
        $lines = [];
        foreach (self::MEDALS as $medal => [$name]) {
            $lines[] = ($this->hasMedal($player, $medal) ? TF::GREEN . "✔ " : TF::GRAY . "✘ ") . $name;
        }
        $count = $this->medalCount($player);
        $text = implode("\n", $lines) . "\n\n" . TF::RESET . "Tenés " . $count . " de " . count(self::MEDALS) . " medallas.\n"
            . ($count >= count(self::MEDALS) ? TF::GOLD . "¡Ya podés abrir la Bóveda del Millón!" : "Con todas las medallas se abre la Bóveda del Millón.");
        $player->sendForm(new SimpleForm("Tus medallas", $text, ["Cerrar"], static function (Player $p, int $i): void {}));
    }

    public function showHelp(Player $player): void {
        CordobaTalk::show($player, "Rulo, el presentador", [
            "¡Bienvenido a la Isla de los Desafíos! Hay 6 pruebas. Cada una que ganás te da una medalla y monedas. "
            . "Con las 6 medallas se abre la Bóveda del Millón. ¿Sobre cuál querés saber?",
            [
                ["Torre Arcoíris", "Está al este. Subí los 40 escalones de colores que dan vueltas alrededor de la torre. Si te caés al agua, volvés al último descanso verde. Arriba está el trofeo.", null],
                ["Fiesta de Colores", "Está al oeste. Parate en el piso de colores. Cuando digo un color, corré a una baldosa de ese color: las demás desaparecen. ¡Aguantá 10 rondas! Pueden jugar varios juntos.", null],
                ["El Laberinto", "Está al oeste, pasando la Fiesta de Colores. Entrá por la puerta verde y encontrá la salida roja. Te tomo el tiempo.", null],
                ["El Botón Misterioso", "Está al noreste. Hay 15 botones y solo uno gana. Los otros hacen cosas raras: te tiran para arriba, te dan galletitas... o te encierran en una jaula de vidrio.", null],
                ["La Gran Fuga", "Está al noroeste. Entrás preso a una celda y tenés que escapar: buscá la pared rajada, agarrá la llave del guardia y abrí la reja del patio.", null],
                ["El Coliseo", "Está al sudeste. Tres rondas de pelea: zombis, calaveras y arañas, y la Gran Final contra el Zombi Gigante. El Entrenador te da la armadura.", null],
                ["La Bóveda del Millón", "Está al sur de la plaza, la caja fuerte gigante. Cuando tengas las 6 medallas, tocá el cartel y se abre. Adentro hay un premio enorme.", null],
            ],
        ]);
    }

    // ---------------------------------------------------------------- la Bóveda

    private function openVault(Player $player, int $g): void {
        $count = $this->medalCount($player);
        $total = count(self::MEDALS);
        if ($count < $total) {
            $missing = [];
            foreach (self::MEDALS as $medal => [$name]) {
                if (!$this->hasMedal($player, $medal)) {
                    $missing[] = $name;
                }
            }
            $player->sendTitle(TF::RED . "Bóveda cerrada", TF::WHITE . "Tenés " . $count . " de " . $total . " medallas", 5, 50, 10);
            $player->sendMessage(TF::YELLOW . "Te faltan: " . TF::WHITE . implode(", ", $missing) . ".");
            return;
        }
        $this->send($player, I::VAULT_INSIDE[0] + 0.5, $g + 1, I::VAULT_INSIDE[1] + 0.5, I::VAULT_INSIDE[2]);
        $id = PlayerId::of($player);
        if ($this->db->award($id, self::VAULT_PRIZE, "La Bóveda del Millón", "isla:boveda")) {
            $gifts = [
                VanillaItems::GOLD_INGOT()->setCount(16)->setCustomName("§6Lingote de la Bóveda"),
                VanillaItems::DIAMOND()->setCount(8)->setCustomName("§bDiamante de la Bóveda"),
                VanillaItems::EMERALD()->setCount(8)->setCustomName("§aEsmeralda de la Bóveda"),
                VanillaItems::GOLDEN_APPLE()->setCount(4),
            ];
            foreach ($gifts as $item) {
                if ($player->getInventory()->canAddItem($item)) {
                    $player->getInventory()->addItem($item);
                }
            }
            $player->sendTitle(TF::GOLD . "¡ABRISTE LA BÓVEDA!", TF::YELLOW . "+" . self::VAULT_PRIZE . " monedas y tesoros", 5, 80, 20);
            $player->sendMessage(TF::GOLD . "¡Sos el gran campeón de la Isla de los Desafíos!" . TF::RESET . " Te llevaste " . self::VAULT_PRIZE
                . " monedas, lingotes, diamantes y esmeraldas.");
            ($this->celebrate)($player);
        } else {
            $player->sendTitle(TF::GOLD . "La Bóveda del Millón", TF::WHITE . "Tu tesoro ya te lo llevaste", 5, 50, 10);
        }
        $player->getWorld()->addSound($player->getPosition(), new XpLevelUpSound(30));
    }

    // ---------------------------------------------------------------- la Torre Arcoíris

    private function startTower(Player $player, int $g): void {
        $this->towerCheck[self::key($player)] = -1;
        [$x, $z, $yaw] = I::TOWER_START;
        $this->send($player, $x + 0.5, $g + 1, $z + 0.5, $yaw);
        $player->sendTitle(TF::LIGHT_PURPLE . "Torre Arcoíris", TF::WHITE . "Subí saltando hasta el trofeo", 5, 50, 10);
        $player->sendMessage(TF::AQUA . "Si te caés al agua, volvés al último descanso verde. ¡Saltá con cuidado!");
    }

    private function towerReturn(Player $player, int $g): void {
        $k = self::key($player);
        $check = $this->towerCheck[$k] ?? -1;
        if ($check < 0) {
            [$x, $z, $yaw] = I::TOWER_START;
            $this->send($player, $x + 0.5, $g + 1, $z + 0.5, $yaw);
        } else {
            [$x1, $z1, $size, $dy] = I::towerPads()[$check];
            $this->send($player, $x1 + $size / 2, $g + $dy + 1, $z1 + $size / 2, $player->getLocation()->yaw);
        }
        $player->sendTip(TF::AQUA . "¡Splash! Probá de nuevo");
    }

    private function moveTower(Player $player, Position $to, int $g): void {
        [$tx, $tz] = I::TOWER;
        $dx = $to->x - ($tx + 0.5);
        $dz = $to->z - ($tz + 0.5);
        $d = sqrt($dx * $dx + $dz * $dz);
        if ($d > 14) {
            return;
        }
        $k = self::key($player);
        if ($d <= I::TOWER_POOL && $to->y < $g + 0.9) {
            $this->towerReturn($player, $g);
            return;
        }
        $fx = $to->getFloorX();
        $fz = $to->getFloorZ();
        $fy = $to->getFloorY();
        $pads = I::towerPads();
        foreach (I::TOWER_CHECKPOINTS as $c) {
            [$x1, $z1, $size, $dy] = $pads[$c];
            if ($fy === $g + $dy + 1 && $fx >= $x1 && $fx < $x1 + $size && $fz >= $z1 && $fz < $z1 + $size
                && ($this->towerCheck[$k] ?? -1) < $c) {
                $this->towerCheck[$k] = $c;
                $player->sendTitle(" ", TF::GREEN . "Descanso " . (array_search($c, I::TOWER_CHECKPOINTS, true) + 1) . " de 3 · escalón " . ($c + 1) . " de " . I::TOWER_STEPS, 2, 30, 5);
                $player->getWorld()->addSound($to, new PopSound());
            }
        }
        if ($fy >= $g + I::towerTop() + 1 && $d <= 4.6 && !isset($this->towerDown[$k])) {
            $this->giveMedal($player, "torre", "Subiste los " . I::TOWER_STEPS . " escalones de la Torre Arcoíris.");
            $this->towerDown[$k] = microtime(true) + 4.0;
            unset($this->towerCheck[$k]);
        }
    }

    // ---------------------------------------------------------------- la Fiesta de Colores

    private function joinColors(Player $player, int $g): void {
        $k = self::key($player);
        if ($this->colorPhase === "show" || $this->colorPhase === "drop") {
            $player->sendMessage(TF::YELLOW . "Hay una partida jugándose. Esperá en la tribuna y entrás en la próxima.");
            return;
        }
        $this->colorPlayers[$k] = true;
        if ($this->colorPhase === "idle") {
            $this->colorPhase = "countdown";
            $this->colorUntil = microtime(true) + 6.0;
        }
        [$x1, $z1, $x2, $z2] = I::COLOR_FLOOR;
        $this->send($player, ($x1 + $x2) / 2 + 0.5 + mt_rand(-3, 3), $g + 1, ($z1 + $z2) / 2 + 0.5 + mt_rand(-3, 3), 180);
        $player->sendTitle(TF::LIGHT_PURPLE . "Fiesta de Colores", TF::WHITE . "Cuando diga un color, ¡corré a esa baldosa!", 5, 50, 10);
        $player->sendMessage(TF::AQUA . "Son " . self::COLOR_ROUNDS . " rondas y cada vez hay menos tiempo. Si te caés al agua, quedás afuera.");
    }

    private function paintFloor(World $world, int $g, ?string $only, int $seed): void {
        [$x1, $z1] = I::COLOR_FLOOR;
        foreach (I::colorLayout($seed) as $key => $color) {
            [$i, $j] = array_map("intval", explode(",", $key));
            $block = ($only === null || $only === $color) ? Primitives::concrete($color) : V::AIR();
            for ($dx = 0; $dx < I::COLOR_TILE; $dx++) {
                for ($dz = 0; $dz < I::COLOR_TILE; $dz++) {
                    $world->setBlockAt($x1 + $j * 3 + $dx, $g, $z1 + $i * 3 + $dz, $block, false);
                }
            }
        }
    }

    private int $colorSeed = 1;

    private function paintPanel(World $world, int $g, string $color): void {
        [$px1, $py1, $px2, $py2, $pz] = I::COLOR_PANEL;
        for ($x = $px1; $x <= $px2; $x++) {
            for ($y = $g + $py1; $y <= $g + $py2; $y++) {
                $world->setBlockAt($x, $y, $pz, Primitives::concrete($color), false);
            }
        }
    }

    /** @return list<Player> */
    private function colorRoster(World $world, int $g): array {
        $out = [];
        foreach ($this->colorPlayers as $k => $_) {
            $p = Server::getInstance()->getPlayerExact($k);
            if ($p === null || $p->getWorld() !== $world) {
                unset($this->colorPlayers[$k]);
                continue;
            }
            $pos = $p->getPosition();
            if ($pos->x < -57 || $pos->x > -35 || $pos->z < -11 || $pos->z > 11) {
                unset($this->colorPlayers[$k]);
                $p->sendMessage(TF::GRAY . "Saliste de la Fiesta de Colores.");
                continue;
            }
            $out[] = $p;
        }
        return $out;
    }

    private function eliminate(Player $player, int $g): void {
        unset($this->colorPlayers[self::key($player)]);
        [$x, $z, $yaw] = I::COLOR_RIM_RETURN;
        $this->send($player, $x + 0.5, $g + 1, $z + 0.5, $yaw);
        $player->sendTitle(TF::RED . "¡Al agua!", TF::WHITE . "Llegaste a la ronda " . $this->colorRound . ". ¡Probá otra vez!", 5, 40, 10);
    }

    private function tickColors(World $world, int $g, float $now): void {
        if (!$this->floorReset) {
            $this->paintFloor($world, $g, null, 1);
            $this->paintPanel($world, $g, "WHITE");
            $this->floorReset = true;
        }
        if ($this->colorPhase === "idle") {
            return;
        }
        $players = $this->colorRoster($world, $g);
        foreach ($players as $p) {
            if ($p->getPosition()->y < $g - 0.2) {
                $this->eliminate($p, $g);
            }
        }
        $players = $this->colorRoster($world, $g);
        if ($players === []) {
            $this->colorPhase = "idle";
            $this->paintFloor($world, $g, null, 1);
            $this->paintPanel($world, $g, "WHITE");
            return;
        }
        if ($now < $this->colorUntil) {
            if ($this->colorPhase === "countdown") {
                foreach ($players as $p) {
                    $p->sendTip(TF::YELLOW . "Empieza en " . (int) ceil($this->colorUntil - $now) . "...");
                }
            }
            return;
        }
        switch ($this->colorPhase) {
            case "countdown":
                $this->colorRound = 0;
                $this->nextColorRound($world, $g, $players);
                break;
            case "show":
                $this->paintFloor($world, $g, $this->colorTarget, $this->colorSeed);
                $this->colorPhase = "drop";
                $this->colorUntil = $now + 2.5;
                break;
            case "drop":
                if ($this->colorRound >= self::COLOR_ROUNDS) {
                    foreach ($players as $p) {
                        $this->giveMedal($p, "colores", "Aguantaste las " . self::COLOR_ROUNDS . " rondas de la Fiesta de Colores.");
                    }
                    $this->colorPlayers = [];
                    $this->colorPhase = "idle";
                    $this->paintFloor($world, $g, null, 1);
                    $this->paintPanel($world, $g, "WHITE");
                    break;
                }
                $this->nextColorRound($world, $g, $players);
                break;
        }
    }

    /** @param list<Player> $players */
    private function nextColorRound(World $world, int $g, array $players): void {
        $this->colorRound++;
        $this->colorSeed = mt_rand(2, 1_000_000);
        $layout = I::colorLayout($this->colorSeed);
        $present = array_values(array_unique($layout));
        $this->colorTarget = $present[mt_rand(0, count($present) - 1)];
        $this->paintFloor($world, $g, null, $this->colorSeed);
        $this->paintPanel($world, $g, $this->colorTarget);
        $seconds = max(4.0 - 0.25 * ($this->colorRound - 1), 1.75);
        $this->colorPhase = "show";
        $this->colorUntil = microtime(true) + $seconds;
        $name = I::COLORS[$this->colorTarget];
        $tf = match ($this->colorTarget) {
            "RED" => TF::RED, "ORANGE" => TF::GOLD, "YELLOW" => TF::YELLOW, "LIME" => TF::GREEN,
            "LIGHT_BLUE" => TF::AQUA, "BLUE" => TF::BLUE, "PURPLE" => TF::DARK_PURPLE, default => TF::LIGHT_PURPLE,
        };
        foreach ($players as $p) {
            $p->sendTitle($tf . "¡" . $name . "!", TF::WHITE . "Ronda " . $this->colorRound . " de " . self::COLOR_ROUNDS, 0, (int) ($seconds * 20), 5);
            $p->getWorld()->addSound($p->getPosition(), new ClickSound());
        }
    }

    // ---------------------------------------------------------------- el Laberinto

    private function moveMaze(Player $player, Position $to): void {
        [$ox, $oz] = I::MAZE_ORIGIN;
        $size = I::MAZE_CELLS * I::MAZE_PITCH;
        if ($to->x < $ox - 2 || $to->x > $ox + $size + 2 || $to->z < $oz - 3 || $to->z > $oz + $size + 4) {
            return;
        }
        $k = self::key($player);
        $fz = $to->getFloorZ();
        if (!isset($this->mazeStart[$k]) && $fz >= $oz + 1 && $fz <= $oz + 2) {
            $this->mazeStart[$k] = microtime(true);
            $player->sendTitle(TF::GREEN . "El Laberinto", TF::WHITE . "¡Encontrá la salida roja! Te tomo el tiempo", 5, 40, 10);
            return;
        }
        if (isset($this->mazeStart[$k]) && $fz >= $oz + $size + 1) {
            $seconds = (int) round(microtime(true) - $this->mazeStart[$k]);
            unset($this->mazeStart[$k]);
            $id = PlayerId::of($player);
            $best = $this->db->getMeta("isla:laberinto:mejor:" . $id);
            $record = $best === null || $seconds < (int) $best;
            if ($record) {
                $this->db->setMeta("isla:laberinto:mejor:" . $id, (string) $seconds);
            }
            $time = intdiv($seconds, 60) . ":" . str_pad((string) ($seconds % 60), 2, "0", STR_PAD_LEFT);
            $this->giveMedal($player, "laberinto", "Saliste del Laberinto en " . $time . ($record ? " ¡récord!" : "."));
        }
    }

    private function showMazeRecord(Player $player): void {
        $best = $this->db->getMeta("isla:laberinto:mejor:" . PlayerId::of($player));
        if ($best === null) {
            $player->sendMessage(TF::YELLOW . "Todavía no saliste del Laberinto. ¡Entrá por la puerta verde!");
            return;
        }
        $s = (int) $best;
        $player->sendMessage(TF::GOLD . "Tu récord en el Laberinto: " . TF::WHITE . intdiv($s, 60) . ":" . str_pad((string) ($s % 60), 2, "0", STR_PAD_LEFT));
    }

    // ---------------------------------------------------------------- el Botón Misterioso

    private function resetButtons(Player $player): void {
        $k = self::key($player);
        $this->winningButton[$k] = mt_rand(0, count(I::buttons()) - 1);
        $this->buttonTries[$k] = 0;
        $player->sendTitle(TF::RED . "El Botón Misterioso", TF::WHITE . "15 botones. Solo 1 gana. ¿Cuál es?", 5, 50, 10);
    }

    private function pressButton(Player $player, int $index, int $g): void {
        $k = self::key($player);
        if (!isset($this->winningButton[$k])) {
            $this->winningButton[$k] = mt_rand(0, count(I::buttons()) - 1);
            $this->buttonTries[$k] = 0;
        }
        $this->buttonTries[$k] = ($this->buttonTries[$k] ?? 0) + 1;
        $tries = $this->buttonTries[$k];
        $world = $player->getWorld();
        $world->addSound($player->getPosition(), new ClickSound());
        if ($index === $this->winningButton[$k]) {
            $this->giveMedal($player, "boton", "Encontraste el botón ganador en " . $tries . ($tries === 1 ? " intento." : " intentos."));
            $this->winningButton[$k] = mt_rand(0, count(I::buttons()) - 1);
            $this->buttonTries[$k] = 0;
            return;
        }
        $effects = $player->getEffects();
        $roll = mt_rand(0, 11);
        [$title, $sub] = match ($roll) {
            0 => ["¡Para arriba!", "Este botón te tira al cielo"],
            1 => ["¡Se apagó la luz!", "No ves nada por unos segundos"],
            2 => ["¡Súper velocidad!", "Corré como un rayo"],
            3 => ["¡Flotás!", "Subís como un globo"],
            4 => ["¡Modo tortuga!", "Caminás lentito"],
            5 => ["¡Súper salto!", "Saltás altísimo"],
            6 => ["¡Galletitas!", "Te tocaron 3 galletitas"],
            7 => ["¡Una torta!", "Para festejar aunque no ganaste"],
            8 => ["¡Confeti!", "Pero no era el ganador"],
            9 => ["¡JAULA!", "Botón trampa: quedaste encerrado"],
            default => ["Nada...", "Este no era. ¡Seguí probando!"],
        };
        match ($roll) {
            0 => $player->setMotion(new Vector3(0, 1.3, 0)),
            1 => $effects->add(new EffectInstance(VanillaEffects::BLINDNESS(), 60, 0, false)),
            2 => $effects->add(new EffectInstance(VanillaEffects::SPEED(), 200, 2, false)),
            3 => $effects->add(new EffectInstance(VanillaEffects::LEVITATION(), 40, 0, false)),
            4 => $effects->add(new EffectInstance(VanillaEffects::SLOWNESS(), 100, 1, false)),
            5 => $effects->add(new EffectInstance(VanillaEffects::JUMP_BOOST(), 200, 2, false)),
            6 => $player->getInventory()->addItem(VanillaItems::COOKIE()->setCount(3)),
            7 => $player->getInventory()->addItem(VanillaItems::CAKE()),
            8 => $this->confetti($world, $player->getPosition()),
            9 => $this->send($player, I::CAGE_SPOT[0] + 0.5, $g + 1, I::CAGE_SPOT[1] + 0.5, I::CAGE_SPOT[2]),
            default => null,
        };
        $player->sendTitle(TF::RED . $title, TF::WHITE . $sub, 3, 35, 8);
        $player->sendTip(TF::GRAY . "Intentos: " . $tries);
        if ($roll === 9) {
            $player->sendMessage(TF::YELLOW . "¡Caíste en la jaula! " . TF::WHITE . "Tocá el cartel «Salir de la jaula» para volver a la sala.");
        }
    }

    // ---------------------------------------------------------------- la Gran Fuga

    private function enterJail(Player $player, int $g): void {
        $this->jail[self::key($player)] = "cell";
        [$x, $z, $yaw] = I::JAIL_CELL_SPOT;
        $this->send($player, $x + 0.5, $g + 1, $z + 0.5, $yaw);
        $player->sendTitle(TF::RED . "¡Estás preso!", TF::WHITE . "Escapate de la cárcel", 5, 60, 10);
        $player->sendMessage(TF::GOLD . "Pista 1: " . TF::WHITE . "en la pared de tu celda hay ladrillos rajados. Tocalos.");
    }

    private function leaveJail(Player $player, int $g, bool $tp): void {
        unset($this->jail[self::key($player)]);
        if ($tp) {
            $this->send($player, -29.5, $g + 1, -21.5, 180);
            $player->sendMessage(TF::GRAY . "Saliste de la cárcel. Cuando quieras, intentá la Gran Fuga de nuevo.");
        }
    }

    private function breakWall(Player $player, World $world, int $g): void {
        $k = self::key($player);
        if (!isset($this->jail[$k])) {
            $player->sendTip(TF::GRAY . "Es una pared rajada");
            return;
        }
        foreach (I::JAIL_HOLE as [$x, $dy, $z]) {
            $world->setBlockAt($x, $g + $dy, $z, V::AIR());
        }
        $this->crackUntil = microtime(true) + 8.0;
        if ($this->jail[$k] === "cell") {
            $this->jail[$k] = "tunnel";
        }
        $player->sendTitle(TF::GREEN . "¡La pared se rompió!", TF::WHITE . "Pasá rápido por el túnel", 3, 40, 8);
        $player->sendMessage(TF::GOLD . "Pista 2: " . TF::WHITE . "el túnel lleva al cuarto del guardia. Buscá el llavero.");
        $world->addSound($player->getPosition(), new PopSound());
    }

    private function takeKey(Player $player): void {
        // el llavero está adentro del cuarto del guardia: si llegaste hasta acá, la llave es tuya
        $this->jail[self::key($player)] = "key";
        $player->sendTitle(TF::GOLD . "¡Tenés la llave!", TF::WHITE . "Ahora abrí la reja del patio", 3, 40, 8);
        $player->sendMessage(TF::GOLD . "Pista 3: " . TF::WHITE . "salí por la puerta del cuarto, cruzá el patio y tocá el cartel de la reja.");
    }

    private function openGate(Player $player, World $world, int $g): void {
        if (($this->jail[self::key($player)] ?? "") !== "key") {
            $player->sendTitle(TF::RED . "Cerrada", TF::WHITE . "Necesitás la llave del guardia", 3, 40, 8);
            return;
        }
        foreach (I::JAIL_GATE as [$x, $z]) {
            for ($y = $g + 1; $y <= $g + 3; $y++) {
                $world->setBlockAt($x, $y, $z, V::AIR());
            }
        }
        $this->gateUntil = microtime(true) + 6.0;
        $player->sendTitle(TF::GREEN . "¡Reja abierta!", TF::WHITE . "Corré a la zona verde de la libertad", 3, 40, 8);
    }

    private function moveJail(Player $player, Position $to, int $g): void {
        $k = self::key($player);
        if (!isset($this->jail[$k])) {
            return;
        }
        if ($to->x < -53 || $to->x > -23 || $to->z < -55 || $to->z > -20) {
            $this->leaveJail($player, $g, false);
            return;
        }
        [$fx, $fz] = I::JAIL_FREEDOM;
        if ($to->getFloorZ() >= -31 && $to->getFloorZ() <= -27 && $to->getFloorX() >= $fx - 2 && $to->getFloorX() <= $fx + 2
            && $this->jail[$k] === "key") {
            unset($this->jail[$k]);
            $this->giveMedal($player, "carcel", "Te escapaste de la cárcel.");
        }
    }

    /** Vuelve a cerrar la pared y la reja; si alguien quedó en el medio, lo corre para un costado. */
    private function tickJail(World $world, int $g, float $now): void {
        if ($this->crackUntil > 0.0 && $now >= $this->crackUntil) {
            $this->crackUntil = 0.0;
            foreach (I::JAIL_HOLE as [$x, $dy, $z]) {
                $this->nudge($world, $x, $z, -50.5, $z + 0.5, $g);
                $world->setBlockAt($x, $g + $dy, $z, V::CRACKED_STONE_BRICKS());
            }
        }
        if ($this->gateUntil > 0.0 && $now >= $this->gateUntil) {
            $this->gateUntil = 0.0;
            foreach (I::JAIL_GATE as [$x, $z]) {
                $this->nudge($world, $x, $z, $x + 0.5, $z + 1.5, $g);
                for ($y = $g + 1; $y <= $g + 3; $y++) {
                    $world->setBlockAt($x, $y, $z, V::IRON_BARS());
                }
            }
        }
    }

    private function nudge(World $world, int $x, int $z, float $toX, float $toZ, int $g): void {
        foreach ($world->getPlayers() as $p) {
            $pos = $p->getPosition();
            if ($pos->getFloorX() === $x && $pos->getFloorZ() === $z) {
                $p->teleport(new Vector3($toX, $g + 1, $toZ));
            }
        }
    }

    // ---------------------------------------------------------------- movimiento y reloj

    public function move(Player $player, Position $to): void {
        $world = $this->world();
        if ($world === null || $to->getWorld() !== $world) {
            return;
        }
        $g = self::ground($world);
        $this->moveTower($player, $to, $g);
        $this->moveMaze($player, $to);
        $this->moveJail($player, $to, $g);
        // si alguien cae al foso de la Fiesta de Colores sin estar jugando, lo saco
        [$x1, $z1, $x2, $z2] = I::COLOR_FLOOR;
        if ($to->y < $g - 0.2 && $to->x >= $x1 && $to->x < $x2 + 1 && $to->z >= $z1 && $to->z < $z2 + 1
            && !isset($this->colorPlayers[self::key($player)])) {
            [$rx, $rz, $ryaw] = I::COLOR_RIM_RETURN;
            $this->send($player, $rx + 0.5, $g + 1, $rz + 0.5, $ryaw);
        }
    }

    public function tick(): void {
        $world = $this->world();
        if ($world === null) {
            return;
        }
        $g = self::ground($world);
        $now = microtime(true);
        $this->tickColors($world, $g, $now);
        $this->tickJail($world, $g, $now);
        foreach ($this->towerDown as $k => $when) {
            if ($now < $when) {
                continue;
            }
            unset($this->towerDown[$k]);
            $p = Server::getInstance()->getPlayerExact($k);
            if ($p !== null && $p->getWorld() === $world) {
                [$x, $z, $yaw] = I::TOWER_START;
                $this->send($p, $x - 3.5, $g + 1, $z + 0.5, $yaw);
            }
        }
    }

    public function quit(Player $player): void {
        $k = self::key($player);
        unset($this->lastTouch[$k], $this->towerCheck[$k], $this->towerDown[$k], $this->mazeStart[$k],
            $this->winningButton[$k], $this->buttonTries[$k], $this->jail[$k], $this->colorPlayers[$k]);
    }

    /** Para las pruebas automáticas: estado de los juegos. */
    public function debugState(): array {
        return [
            "colores" => $this->colorPhase . ":" . $this->colorRound . ":" . count($this->colorPlayers),
            "carcel" => count($this->jail),
            "laberinto" => count($this->mazeStart),
        ];
    }

    /** Para las pruebas automáticas desde la consola. @param list<string> $args */
    public function debugCommand(array $args): string {
        $world = $this->world();
        if ($world === null) {
            return "no-lista";
        }
        $g = self::ground($world);
        [$x1, $z1] = I::COLOR_FLOOR;
        $world->loadChunk($x1 >> 4, $z1 >> 4);
        switch ($args[0] ?? "") {
            case "piso":
                $color = strtoupper($args[1] ?? "TODO");
                $this->paintFloor($world, $g, $color === "TODO" ? null : $color, 1);
                $air = 0;
                foreach (I::colorLayout(1) as $key => $_) {
                    [$i, $j] = array_map("intval", explode(",", $key));
                    $air += $world->getBlockAt($x1 + $j * 3, $g, $z1 + $i * 3)->getTypeId() === V::AIR()->getTypeId() ? 1 : 0;
                }
                return "piso huecos=" . $air . " de " . count(I::colorLayout(1));
            case "abrir":
                foreach (I::JAIL_HOLE as [$x, $dy, $z]) {
                    $world->setBlockAt($x, $g + $dy, $z, V::AIR());
                }
                foreach (I::JAIL_GATE as [$x, $z]) {
                    for ($y = $g + 1; $y <= $g + 3; $y++) {
                        $world->setBlockAt($x, $y, $z, V::AIR());
                    }
                }
                $this->crackUntil = microtime(true) + 4.0;
                $this->gateUntil = microtime(true) + 4.0;
                return "abierto";
            default:
                $s = $this->debugState();
                return "colores=" . $s["colores"] . " carcel=" . $s["carcel"] . " laberinto=" . $s["laberinto"];
        }
    }

    /** Para las pruebas automáticas: da una medalla como si la hubiera ganado. */
    public function debugMedal(Player $player, string $medal): void {
        if (isset(self::MEDALS[$medal]) && $medal !== "coliseo") {
            $this->giveMedal($player, $medal, "(prueba)");
        }
    }
}
