<?php

/*
 * ArgentinaCraft Core — plugin principal.
 * Datos de jugadores en SQLite (clave: XUID). Portales y landmarks salen de content/worlds/layout.json.
 */

declare(strict_types=1);

namespace ArgentinaCraft\Core;

use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;
use pocketmine\math\Vector3;
use pocketmine\world\Position;
use ArgentinaCraft\Core\Build\BuildRunner;
use ArgentinaCraft\Core\Build\HubBlueprint;
use ArgentinaCraft\Core\Build\BuenosAiresBlueprint;
use ArgentinaCraft\Core\Portal\PortalManager;
use ArgentinaCraft\Core\Quest\Catalog;
use ArgentinaCraft\Core\Quest\Engine;
use ArgentinaCraft\Core\Storage\Database;
use ArgentinaCraft\Core\Storage\PlayerId;

class Main extends PluginBase implements Listener {

    private ?Database $db = null;
    private ?PortalManager $portals = null;
    private ?Catalog $catalog = null;
    private ?Engine $engine = null;
    /** @var array<string,mixed> */
    private array $layout = [];

    /** Provincias del juego: clave => [nombre, descripción corta, color]. Los portales salen del layout. */
    private const PROVINCES = [
        "buenos_aires" => ["Buenos Aires", "La capital: Obelisco, Casa Rosada y la Bombonera.", TF::GOLD],
        "cordoba"      => ["Córdoba", "Sierras, ríos y la ciudad universitaria.", TF::GREEN],
        "misiones"     => ["Misiones", "Selva colorada y las Cataratas del Iguazú.", TF::DARK_GREEN],
        "mendoza"      => ["Mendoza", "Viñedos al pie de la cordillera de los Andes.", TF::DARK_PURPLE],
    ];

    private const ALIASES = [
        "ba" => "buenos_aires", "bsas" => "buenos_aires", "baires" => "buenos_aires",
        "cba" => "cordoba", "córdoba" => "cordoba", "mza" => "mendoza",
        "iguazu" => "misiones", "iguazú" => "misiones",
    ];

    public function onEnable(): void {
        $this->saveDefaultConfig();
        $this->getServer()->getPluginManager()->registerEvents($this, $this);

        $layout = $this->loadLayout();
        if ($layout === null) {
            $this->getLogger()->error("No se pudo leer content/worlds/layout.json: sin portales ni landmarks.");
        } else {
            $this->layout = $layout;
            $this->portals = new PortalManager($layout);
        }

        @mkdir($this->getDataFolder(), 0755, true);
        try {
            $this->db = new Database($this->getDataFolder() . "argentinacraft.sqlite");
        } catch (\Throwable $e) {
            $this->getLogger()->critical("No se pudo abrir la base de datos: " . $e->getMessage());
            $this->getServer()->getPluginManager()->disablePlugin($this);
            return;
        }

        $this->loadQuests();
        $this->getLogger()->info("ArgentinaCraft Core listo. Portales: " . ($this->portals?->count() ?? 0) . ", provincias: " . count(self::PROVINCES));
    }

    private function readJson(string $resource): ?array {
        $res = $this->getResource($resource);
        if ($res === null) {
            return null;
        }
        $txt = stream_get_contents($res);
        fclose($res);
        $data = is_string($txt) ? json_decode($txt, true) : null;
        return is_array($data) ? $data : null;
    }

    private function loadQuests(): void {
        $docs = [];
        foreach (array_keys(self::PROVINCES) as $prov) {
            $doc = $this->readJson("content/quests/$prov/quests.json");
            if ($doc !== null) {
                $docs[$prov] = $doc;
            }
        }
        $ach = $this->readJson("content/achievements/achievements.json") ?? ["achievements" => []];
        $this->catalog = new Catalog($docs, $ach, $this->layout);
        foreach ($this->catalog->errors() as $e) {
            $this->getLogger()->error("Contenido: " . $e);
        }
        foreach ($this->catalog->warnings() as $w) {
            $this->getLogger()->debug("Contenido: " . $w);
        }
        $avail = count(array_filter(array_keys($this->catalog->quests()), fn($id) => $this->catalog->isAvailable($id)));
        $this->engine = new Engine($this->db, $this->catalog, (int) $this->getConfig()->getNested("economy.daily-lugar-reward", 10));
        $this->getLogger()->info("Misiones: " . count($this->catalog->quests()) . " (disponibles: $avail), logros: " . count($this->catalog->achievements())
            . ", errores de contenido: " . count($this->catalog->errors()));
    }

    /** @param list<string> $msgs */
    private function tell(Player $player, array $msgs): void {
        foreach ($msgs as $m) {
            $player->sendMessage(TF::GREEN . $m);
        }
    }

    public function onDisable(): void {
        $this->db?->close();
        $this->db = null;
    }

    // ---------------------------------------------------------------- eventos

    public function onPlayerJoin(PlayerJoinEvent $event): void {
        $player = $event->getPlayer();
        $id = PlayerId::of($player);
        $db = $this->db;
        if ($db === null) {
            return;
        }
        $db->touchPlayer($id, $player->getName());
        $this->teleportToHub($player, false);
        $player->sendMessage(TF::GOLD . "¡Bienvenido a ArgentinaCraft, " . $player->getName() . "!");
        $player->sendMessage(TF::WHITE . "Caminá hasta un portal de colores para viajar. Con /pasaporte ves tus sellos.");
        if ($this->engine !== null) {
            $this->tell($player, $this->engine->onJoin($id));
        }
        $event->setJoinMessage(TF::YELLOW . $player->getName() . TF::GOLD . " llegó a ArgentinaCraft.");
    }

    public function onPlayerQuit(PlayerQuitEvent $event): void {
        $this->portals?->forget($event->getPlayer());
        $event->setQuitMessage(TF::GRAY . $event->getPlayer()->getName() . " se fue de ArgentinaCraft.");
    }

    public function onPlayerMove(PlayerMoveEvent $event): void {
        $to = $event->getTo();
        $from = $event->getFrom();
        if ($to->getFloorX() === $from->getFloorX() && $to->getFloorZ() === $from->getFloorZ()) {
            return;
        }
        $player = $event->getPlayer();
        $this->checkPortal($player);
        if ($this->engine !== null) {
            $id = PlayerId::of($player);
            $world = $player->getWorld()->getFolderName();
            $this->tell($player, $this->engine->onWalk($id, $world, hypot($to->x - $from->x, $to->z - $from->z)));
            $this->tell($player, $this->engine->onPosition($id, $world, $to->x, $to->z));
        }
    }

    // ---------------------------------------------------------------- portales

    private function checkPortal(Player $player): void {
        if ($this->portals === null) {
            return;
        }
        $world = $player->getWorld();
        $groundY = $world->getSpawnLocation()->getFloorY() - 1;
        $portal = $this->portals->portalAt($world->getFolderName(), $player->getPosition()->x, $player->getPosition()->y, $player->getPosition()->z, $groundY);
        if ($portal === null) {
            return;
        }
        $now = microtime(true);
        if (!$this->portals->ready($player, $now)) {
            return;
        }
        $this->portals->mark($player, $now);
        if ($portal["dest"] === "hub") {
            $this->teleportToHub($player, true);
        } else {
            $this->teleportToProvince($player, $portal["dest"]);
        }
    }

    public function teleportToHub(Player $player, bool $announce = true): void {
        $world = $this->getServer()->getWorldManager()->getWorldByName("hub");
        if ($world === null) {
            $player->sendMessage(TF::RED . "El HUB no está disponible ahora.");
            return;
        }
        $player->teleport($world->getSpawnLocation());
        if ($announce) {
            $player->sendMessage(TF::YELLOW . "Estás en el HUB. Desde acá elegís a qué provincia viajar.");
        }
        $this->portals?->mark($player, microtime(true));
    }

    public function teleportToProvince(Player $player, string $province): void {
        $province = strtolower(str_replace(" ", "_", $province));
        $province = self::ALIASES[$province] ?? $province;
        if (!isset(self::PROVINCES[$province])) {
            $player->sendMessage(TF::RED . "No conozco esa provincia. Probá con: " . implode(", ", array_keys(self::PROVINCES)));
            return;
        }
        [$nombre, $desc, $color] = self::PROVINCES[$province];
        $world = $this->getServer()->getWorldManager()->getWorldByName($province);
        if ($world === null || !($this->portals?->isBuilt($province) ?? false)) {
            $player->sendMessage(TF::YELLOW . $nombre . " todavía se está construyendo. ¡Pronto vas a poder visitarla!");
            return;
        }
        $player->teleport($world->getSpawnLocation());
        $this->portals->mark($player, microtime(true));
        $player->sendMessage($color . "Llegaste a " . $nombre . ". " . TF::WHITE . $desc);

        $db = $this->db;
        if ($db !== null) {
            $id = PlayerId::of($player);
            if ($db->addStamp($id, $province)) {
                $player->sendMessage(TF::GREEN . "¡Nuevo sello en tu pasaporte!");
            }
            if ($this->engine !== null) {
                $this->tell($player, $this->engine->onArrive($id, $province));
                $this->tell($player, $this->engine->evaluateAchievements($id));
            }
        }
    }

    public function teleportToLandmark(Player $player, string $key): void {
        $key = strtolower(str_replace(" ", "_", $key));
        $found = null;
        foreach ($this->layout as $worldName => $cfg) {
            if (is_array($cfg) && isset($cfg["landmarks"][$key])) {
                $found = [(string) $worldName, $cfg["landmarks"][$key]];
            }
        }
        if ($found === null) {
            $player->sendMessage(TF::RED . "No conozco ese lugar. Usá /landmark para ver la lista.");
            return;
        }
        [$worldName, $lm] = $found;
        $world = $this->getServer()->getWorldManager()->getWorldByName($worldName);
        if ($world === null) {
            $player->sendMessage(TF::RED . "Ese mundo no está disponible.");
            return;
        }
        $vx = (int) ($lm["visit"][0] ?? $lm["x"]);
        $vz = (int) ($lm["visit"][1] ?? $lm["z"]);
        $world->loadChunk($vx >> 4, $vz >> 4);
        $y = $world->getSpawnLocation()->getFloorY();
        $player->teleport(new Position($vx + 0.5, $y, $vz + 0.5, $world));
        $this->portals?->mark($player, microtime(true));
        $player->sendMessage(TF::AQUA . "Llegaste a " . $lm["name"] . ".");

        if ($this->engine !== null) {
            $this->tell($player, $this->engine->onPosition(PlayerId::of($player), $worldName, (float) $vx, (float) $vz));
        }
    }

    // ---------------------------------------------------------------- comandos

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool {
        $cmd = $command->getName();
        if ($cmd === "acbuild") {
            return $this->cmdBuild($sender, $args);
        }
        if ($cmd === "acprobe") {
            return $this->cmdProbe($sender, $args);
        }
        if (!($sender instanceof Player)) {
            $sender->sendMessage(TF::RED . "Este comando solo se usa dentro del juego.");
            return true;
        }
        switch ($cmd) {
            case "hub":
                $this->teleportToHub($sender);
                return true;
            case "provincia":
                if (empty($args[0])) {
                    $this->showProvinces($sender);
                } else {
                    $this->teleportToProvince($sender, $args[0]);
                }
                return true;
            case "landmark":
                if (empty($args[0])) {
                    $this->showLandmarks($sender);
                } else {
                    $this->teleportToLandmark($sender, $args[0]);
                }
                return true;
            case "pasaporte":
                $this->showPassport($sender);
                return true;
            case "monedas":
                $sender->sendMessage(TF::GOLD . "Tenés " . ($this->db?->coins(PlayerId::of($sender)) ?? 0) . " monedas.");
                return true;
            case "logros":
                $this->showAchievements($sender);
                return true;
            case "misiones":
                $this->showQuests($sender);
                return true;
            case "acinfo":
                $sender->sendMessage(TF::GOLD . "ArgentinaCraft: recorré Argentina, juntá sellos y monedas. Jugadores conectados: " . count($this->getServer()->getOnlinePlayers()));
                return true;
        }
        return false;
    }

    // ---------------------------------------------------------------- pantallas de texto

    private function showProvinces(Player $player): void {
        $player->sendMessage(TF::GOLD . "Provincias (usá /provincia <nombre> o caminá hasta el portal):");
        foreach (self::PROVINCES as $key => [$nombre, , $color]) {
            $estado = ($this->portals?->isBuilt($key) ?? false) ? "" : TF::GRAY . " (en construcción)";
            $player->sendMessage($color . "- " . $nombre . TF::GRAY . " /provincia " . $key . $estado);
        }
    }

    private function showLandmarks(Player $player): void {
        $player->sendMessage(TF::AQUA . "Lugares para visitar (usá /landmark <nombre>):");
        foreach ($this->layout as $cfg) {
            foreach (is_array($cfg) ? ($cfg["landmarks"] ?? []) : [] as $key => $lm) {
                $player->sendMessage(TF::WHITE . "- " . $lm["name"] . TF::GRAY . " /landmark " . $key);
            }
        }
    }

    private function showPassport(Player $player): void {
        $id = PlayerId::of($player);
        $stamps = $this->db?->stamps($id) ?? [];
        $player->sendMessage(TF::YELLOW . "Pasaporte de " . $player->getName());
        foreach (self::PROVINCES as $key => [$nombre]) {
            $player->sendMessage(in_array($key, $stamps, true) ? TF::GREEN . "[sello] " . $nombre : TF::GRAY . "[vacío] " . $nombre);
        }
        $player->sendMessage(TF::GOLD . "Monedas: " . ($this->db?->coins($id) ?? 0));
    }

    private function showAchievements(Player $player): void {
        if ($this->catalog === null || $this->db === null) {
            return;
        }
        $mine = $this->db->achievements(PlayerId::of($player));
        $all = $this->catalog->achievements();
        $player->sendMessage(TF::GOLD . "Logros: " . count($mine) . " de " . count($all));
        foreach ($all as $id => $a) {
            $name = $this->engine?->cleanText((string) $a["name"]) ?? $id;
            if (in_array($id, $mine, true)) {
                $player->sendMessage(TF::GREEN . "[listo] " . $name);
            } elseif (empty($a["hidden"])) {
                $player->sendMessage(TF::GRAY . "[ ] " . $name . ": " . $a["description"]);
            }
        }
    }

    private function showQuests(Player $player): void {
        if ($this->engine === null || $this->catalog === null) {
            return;
        }
        $id = PlayerId::of($player);
        $player->sendMessage(TF::GOLD . "Tus misiones:");
        $any = false;
        foreach ($this->engine->active($id, false) as $q) {
            $step = $this->engine->currentStep($id, $q["id"]);
            if ($step === null) {
                continue;
            }
            $any = true;
            $player->sendMessage(TF::YELLOW . "- " . $this->engine->cleanText((string) $q["name"]) . TF::WHITE . ": " . $step["description"]);
            if ($step["hint"] !== "") {
                $player->sendMessage(TF::GRAY . "  " . $this->engine->cleanText($step["hint"]));
            }
        }
        if (!$any) {
            $player->sendMessage(TF::GRAY . "No hay misiones nuevas por ahora. ¡Pronto habrá más provincias!");
        }
        $d = $this->engine->daily();
        if ($d !== null) {
            $player->sendMessage(TF::AQUA . "Misión del día: visitá " . $d["name"] . " (/landmark " . $d["key"] . ")");
        }
    }

    // =========================================================
    // ADMIN: CONSTRUCCIÓN PROCEDURAL (fuente: content/worlds/layout.json)
    // =========================================================

    /** @return array<string,mixed>|null */
    private function loadLayout(): ?array {
        $res = $this->getResource("content/worlds/layout.json");
        if ($res === null) {
            return null;
        }
        $json = stream_get_contents($res);
        fclose($res);
        $data = is_string($json) ? json_decode($json, true) : null;
        return is_array($data) ? $data : null;
    }

    private function cmdBuild(CommandSender $sender, array $args): bool {
        $name = strtolower($args[0] ?? "");
        $layout = $this->loadLayout();
        if ($layout === null) {
            $sender->sendMessage(TF::RED . "No se pudo leer content/worlds/layout.json (¿PHAR sin content?).");
            return true;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName($name);
        if (!isset($layout[$name]) || !is_array($layout[$name]) || $world === null || !in_array($name, ["hub", "buenos_aires"], true)) {
            $sender->sendMessage(TF::YELLOW . "Uso: /acbuild <hub|buenos_aires>");
            return true;
        }

        $groundY = 0;
        if ($name === "hub") {
            $bounds  = HubBlueprint::bounds();
            $factory = function (int $gy) use ($layout, &$groundY): \Generator {
                $groundY = $gy;
                return HubBlueprint::ops($gy, $layout["hub"]);
            };
        } else {
            $bounds  = BuenosAiresBlueprint::bounds();
            $factory = function (int $gy) use ($layout, &$groundY): \Generator {
                $groundY = $gy;
                return BuenosAiresBlueprint::ops($gy, $layout["buenos_aires"]);
            };
        }

        $sender->sendMessage(TF::YELLOW . "Construyendo " . $name . "... (por lotes, el servidor sigue activo)");
        $this->getLogger()->info("Construcción iniciada: " . $name);
        $log = $this->getLogger();
        BuildRunner::start($this, $world, $bounds, $factory, function (bool $ok, string $msg) use ($sender, $name, $layout, $world, &$groundY, $log): void {
            if (!$ok) {
                $log->error("Construcción de " . $name . " falló: " . $msg);
                $sender->sendMessage(TF::RED . "Falló la construcción de " . $name . ": " . $msg);
                return;
            }
            [$sx, $sz] = $layout[$name]["spawn"];
            $world->setSpawnLocation(new Vector3((int)$sx, $groundY + 1, (int)$sz));
            $world->save(true);
            $log->info("Construcción de " . $name . " lista (" . $msg . "), suelo y=" . $groundY);
            $sender->sendMessage(TF::GREEN . "Listo " . $name . ": " . $msg . ".");
        });
        return true;
    }

    private function cmdProbe(CommandSender $sender, array $args): bool {
        // /acprobe <mundo> <x> <y> <z>  → nombre del bloque ; /acprobe <mundo> <x> <z> → altura del bloque más alto
        $world = isset($args[0]) ? $this->getServer()->getWorldManager()->getWorldByName($args[0]) : null;
        if ($world === null || (count($args) !== 3 && count($args) !== 4)) {
            $sender->sendMessage(TF::YELLOW . "Uso: /acprobe <mundo> <x> <y> <z>  o  /acprobe <mundo> <x> <z>");
            return true;
        }
        if (count($args) === 3) {
            $world->loadChunk((int)$args[1] >> 4, (int)$args[2] >> 4);
            $sender->sendMessage("top y=" . var_export($world->getHighestBlockAt((int)$args[1], (int)$args[2]), true));
            return true;
        }
        $world->loadChunk((int)$args[1] >> 4, (int)$args[3] >> 4);
        $sender->sendMessage("block=" . $world->getBlockAt((int)$args[1], (int)$args[2], (int)$args[3])->getName());
        return true;
    }
}
