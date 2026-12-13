<?php

/*
 * ArgentinaCraft Core — plugin principal.
 * Datos de jugadores en SQLite (clave: XUID). Portales y landmarks salen de content/worlds/layout.json.
 */

declare(strict_types=1);

namespace ArgentinaCraft\Core;

use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;
use pocketmine\event\server\DataPacketReceiveEvent;
use pocketmine\network\mcpe\protocol\PlayerAuthInputPacket;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\GameMode;
use pocketmine\item\StringToItemParser;
use pocketmine\item\Armor;
use pocketmine\item\Item;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\StringToEnchantmentParser;
use pocketmine\world\WorldCreationOptions;
use pocketmine\world\World;
use pocketmine\world\generator\Flat;
use ArgentinaCraft\Core\Forms\SimpleForm;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;
use pocketmine\math\Vector3;
use pocketmine\world\Position;
use ArgentinaCraft\Core\Build\BuildRunner;
use ArgentinaCraft\Core\Build\BuenosAiresCity;
use ArgentinaCraft\Core\Build\BaSegundaTanda;
use ArgentinaCraft\Core\Build\BaStaffTalk;
use ArgentinaCraft\Core\Build\HubBlueprint;
use ArgentinaCraft\Core\Build\Wayfinding;
use ArgentinaCraft\Core\Build\VisitorStation;
use ArgentinaCraft\Core\Build\Workshop;
use ArgentinaCraft\Core\Build\Reserve;
use ArgentinaCraft\Core\Build\Interiors;
use ArgentinaCraft\Core\Build\ArchitecturalDetail;
use ArgentinaCraft\Core\Build\Caminito;
use ArgentinaCraft\Core\Build\LaBoca;
use ArgentinaCraft\Core\Build\Corrientes;
use ArgentinaCraft\Core\Build\Bombonera;
use ArgentinaCraft\Core\Build\AdventureSites;
use ArgentinaCraft\Core\Build\Castle;
use ArgentinaCraft\Core\Build\Catacumbas;
use ArgentinaCraft\Core\Build\IslaDesafios;
use ArgentinaCraft\Core\Build\ColiseoZombis;
use ArgentinaCraft\Core\Build\CordobaCiudad;
use ArgentinaCraft\Core\Build\CordobaTalk;
use ArgentinaCraft\Core\Build\MendozaCiudad;
use ArgentinaCraft\Core\Build\MisionesCiudad;
use ArgentinaCraft\Core\Build\CarlosPaz;
use ArgentinaCraft\Core\Entity\AttractionActor;
use ArgentinaCraft\Core\Build\NightLighting;
use ArgentinaCraft\Core\Entity\CityWalker;
use ArgentinaCraft\Core\Build\Circuit;
use ArgentinaCraft\Core\Build\PenaltyPitch;
use pocketmine\entity\projectile\Snowball;
use pocketmine\event\entity\ProjectileHitBlockEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\VanillaItems;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\entity\Entity;
use pocketmine\block\tile\Sign;
use ArgentinaCraft\Core\Entity\Guide;
use ArgentinaCraft\Core\Entity\Monster;
use ArgentinaCraft\Core\Entity\Boss;
use ArgentinaCraft\Core\Entity\Pet;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\entity\projectile\Projectile;
use ArgentinaCraft\Core\Entity\Wildlife;
use ArgentinaCraft\Core\Build\Habitat;
use pocketmine\entity\Location;
use pocketmine\block\VanillaBlocks;
use pocketmine\color\Color;
use pocketmine\world\particle\DustParticle;
use ArgentinaCraft\Core\Build\BuenosAiresBlueprint;
use ArgentinaCraft\Core\Build\ProvinceBlueprints;
use ArgentinaCraft\Core\Portal\PortalManager;
use ArgentinaCraft\Core\Quest\Catalog;
use ArgentinaCraft\Core\Quest\Engine;
use ArgentinaCraft\Core\Storage\Database;
use ArgentinaCraft\Core\Storage\PlayerId;

class Main extends PluginBase implements Listener {

    private ?Database $db = null;
    /** @var array<string, Guide> */
    private array $guides = [];
    /** @var array<string, Wildlife> */
    private array $wildlife = [];
    private array $models = [];
    private array $workshopRequests = [];
    private array $reserveRespawn = [];
    private ?string $reserveBuilding = null;
    private ?string $interiorsBuilding = null;
    private ?string $circuitBuilding = null;
    /** @var array<int,array{world:string,next:int,started:int}> */
    private array $activeCircuits = [];
    private bool $stadiumBuilding = false;
    private bool $castleBuilding = false;
    private bool $castleGateBuilding = false;
    private bool $cityBuilding = false;
    private bool $city2Building = false;
    private ?StadiumGame $stadium = null;
    private ?DungeonGame $catacumbas = null;
    private ?ShowGame $show = null;
    private bool $islaBuilding = false;
    private bool $islaGateBuilding = false;
    private bool $catacumbasBuilding = false;
    /** Ciudades completas de las provincias, cada una con su mazmorra. */
    private const PROVINCE_CITIES = [CordobaCiudad::class, MendozaCiudad::class, MisionesCiudad::class];
    /** @var array<string, DungeonGame> mazmorras de las provincias, por mundo */
    private array $provinceDungeons = [];
    private ?string $provinceBuilding = null;
    private string $cucuMinute = "";
    private int $cucuHideAt = 0;
    private bool $penaltyBuilding = false;
    private ?string $detailBuilding = null;
    private bool $laBocaBuilding = false;
    private bool $caminitoBuilding = false;
    private ?string $adventureBuilding = null;
    private AdventureRides $rides;
    /** @var array<string, AttractionActor> */
    private array $residents = [];

    private bool $corrientesBuilding = false;
    private bool $nightLightingBuilding = false;
    /** @var array<string, CityWalker> */
    private array $pedestrians = [];
    /** @var array<int,array{shots:int,score:int,projectile:?Snowball,token:string}> */
    private array $penaltyRounds = [];
    private ?PortalManager $portals = null;
    private ?Catalog $catalog = null;
    private ?Engine $engine = null;
    /** @var array<string,array<string,mixed>> artículos de la tienda por id */
    private array $shop = [];
    /** @var list<array{id: string, name: string}> */
    private array $shopCategories = [];
    private ?Pets $pets = null;
    private ?DailyChallenges $challenges = null;
    /** @var list<Entity> */
    private array $probePets = [];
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
            $this->portals->add("hub", "castillo", "El Castillo y las Minas", Castle::HUB_PAD[0], Castle::HUB_PAD[1], Castle::WORLD);
            $this->portals->add("hub", "isla", "La Isla de los Desafíos", IslaDesafios::HUB_PAD[0], IslaDesafios::HUB_PAD[1], IslaDesafios::WORLD);
        }

        @mkdir($this->getDataFolder(), 0755, true);
        try {
            $this->db = new Database($this->getDataFolder() . "argentinacraft.sqlite");
        } catch (\Throwable $e) {
            $this->getLogger()->critical("No se pudo abrir la base de datos: " . $e->getMessage());
            $this->getServer()->getPluginManager()->disablePlugin($this);
            return;
        }

        $this->stadium = new StadiumGame($this, $this->db);
        $this->catacumbas = new DungeonGame($this, $this->db,
            fn(Player $player) => $this->celebrateDiscovery($player),
            fn(Player $player) => $this->teleportToCastle($player),
            fn(Player $player) => $this->openShop($player, "armas"), Catacumbas::class);
        foreach (self::PROVINCE_CITIES as $city) {
            $plan = $city::dungeon();
            $this->provinceDungeons[$city::WORLD] = new DungeonGame($this, $this->db,
                fn(Player $player) => $this->celebrateDiscovery($player),
                fn(Player $player) => $this->leaveProvinceDungeon($player, $plan),
                fn(Player $player) => $this->openShop($player, "armas"), $plan);
        }
        $this->show = new ShowGame($this->db,
            fn(Player $player) => $this->celebrateDiscovery($player),
            fn(Player $player) => $this->teleportToHub($player));
        $this->provinceDungeons[IslaDesafios::WORLD] = new DungeonGame($this, $this->db,
            function (Player $player): void {
                $this->celebrateDiscovery($player);
                $this->show?->coliseoWon($player);
            },
            fn(Player $player) => $this->leaveProvinceDungeon($player, ColiseoZombis::class),
            fn(Player $player) => $this->openShop($player, "armas"), ColiseoZombis::class);
        $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(fn() => $this->show?->tick()), 5);
        $this->pets = new Pets($this->db);
        $this->challenges = new DailyChallenges($this->db,
            fn(Player $player): ?string => $this->pets?->active($player),
            fn(Player $player) => $this->celebrateDiscovery($player));
        $this->getLogger()->info("Desafíos del día: " . count(DailyChallenges::POOL) . " desafíos posibles, 3 por jugador");
        Guide::$onTalk = fn(Player $player, string $guide) => $this->challenges?->record($player, "personaje", 1, $guide);
        Pet::$onCuddle = fn(Player $player) => $this->challenges?->record($player, "mimo");
        $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(function (): void {
            $this->pets?->tick($this->shop, array_values($this->getServer()->getOnlinePlayers()));
        }), 20);
        $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(function (): void {
            $this->catacumbas?->tick();
            foreach ($this->provinceDungeons as $game) {
                $game->tick();
            }
        }), 10);
        $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(fn() => $this->tickCucu()), 20);
        $this->loadQuests();
        $this->loadShop();
        $this->models = $this->readJson("content/construction/models.json")["models"] ?? [];
        $this->getLogger()->info("Modelos de construcción: " . count($this->models));
        $this->ensureWorld("libre");
        $this->ensureWorld(Castle::WORLD, Castle::PRESET);
        $this->ensureWorld(IslaDesafios::WORLD, IslaDesafios::PRESET);
        $this->rides = new AdventureRides();
        $this->rides->onStart = fn(Player $player, string $ride) => $this->challenges?->record($player, "juego");
        $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask($this->rides->tick(...)), 2);
        $this->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function (): void {
            $this->autoBuild();
            $this->refreshGuides(true);
            $this->refreshWildlife(true);
            $this->refreshReserves();
            $this->refreshInteriors();
            $this->refreshCircuits();
            $this->refreshPenaltyPitch();
            $this->refreshArchitecturalDetail();
            $this->refreshCaminito();
            $this->refreshCorrientes();
            $this->refreshNightLighting();
            $this->refreshAdventureSites();
            $this->refreshStadium();
            $this->refreshLaBoca();
            $this->refreshCastle();
            $this->refreshCastleGate();
            $this->refreshBuenosAiresCity();
            $this->refreshBaSegundaTanda();
            $this->refreshBaStaff(true);
            $this->refreshCatacumbas();
            $this->refreshCatacumbasStaff(true);
            $this->refreshProvinceCities();
            $this->refreshProvinceStaff(true);
            $this->refreshIsla();
            $this->refreshIslaGate();
            $this->refreshIslaStaff(true);
        }), 20);
        $this->getScheduler()->scheduleRepeatingTask(new \pocketmine\scheduler\ClosureTask(function (): void {
            $this->refreshGuides();
            $this->refreshWildlife();
            $this->refreshReserves();
            $this->refreshInteriors();
            $this->refreshCircuits();
            $this->refreshPenaltyPitch();
            $this->refreshArchitecturalDetail();
            $this->refreshCaminito();
            $this->refreshCorrientes();
            $this->refreshNightLighting();
            $this->refreshAdventureSites();
            $this->refreshStadium();
            $this->refreshLaBoca();
            $this->refreshCastle();
            $this->refreshCastleGate();
            $this->refreshBuenosAiresCity();
            $this->refreshBaSegundaTanda();
            $this->refreshBaStaff();
            $this->refreshCatacumbas();
            $this->refreshCatacumbasStaff();
            $this->refreshProvinceCities();
            $this->refreshProvinceStaff();
            $this->refreshIsla();
            $this->refreshIslaGate();
            $this->refreshIslaStaff();
        }), 40);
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
        foreach (array_merge(["hub"], array_keys(self::PROVINCES)) as $prov) {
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

    private function loadShop(): void {
        $eco = $this->readJson("content/economy/economy.json");
        foreach (($eco["shop_items"] ?? []) as $it) {
            if (isset($it["id"], $it["cost"], $it["type"])) {
                $this->shop[(string) $it["id"]] = $it;
            }
        }
        foreach (($eco["categories"] ?? []) as $c) {
            if (isset($c["id"], $c["name"])) {
                $this->shopCategories[] = ["id" => (string) $c["id"], "name" => (string) $c["name"]];
            }
        }
        $this->getLogger()->info("Tienda: " . count($this->shop) . " artículos en " . count($this->shopCategories) . " secciones");
    }

    /** Crea un mundo plano vacío si no existe (el mundo libre no se construye). */
    private function ensureWorld(string $name, ?string $preset = null): void {
        $wm = $this->getServer()->getWorldManager();
        if ($wm->getWorldByName($name) !== null) {
            return;
        }
        if ($wm->isWorldGenerated($name)) {
            $wm->loadWorld($name);
            return;
        }
        $opts = WorldCreationOptions::create()->setGeneratorClass(Flat::class)->setSeed(2024);
        if ($preset !== null) {
            $opts->setGeneratorOptions($preset);
        }
        $wm->generateWorld($name, $opts);
        $this->getLogger()->info("Mundo '$name' creado.");
    }

    private function isFreeWorld(string $folder): bool {
        return in_array($folder, (array) $this->getConfig()->getNested("protection.free-worlds", ["libre"]), true);
    }

    /** Modo de juego según el mundo: libre = creativo, el resto = aventura (no se rompe nada). */
    private function applyMode(Player $player, ?Position $position = null): void {
        $position ??= $player->getPosition();
        $folder = $position->getWorld()->getFolderName();
        $mode = match (true) {
            $folder === Workshop::WORLD || $this->isFreeWorld($folder) => GameMode::CREATIVE(),
            $this->inReserve($position) => GameMode::SURVIVAL(),
            default => GameMode::ADVENTURE(),
        };
        if ($player->getGamemode() !== $mode) {
            $player->setGamemode($mode);
        }
        // Fuera de la reserva de supervivencia no hay comida que juntar: el hambre queda apagada y la panza llena.
        $hunger = $player->getHungerManager();
        $survival = $mode === GameMode::SURVIVAL();
        if ($hunger->isEnabled() !== $survival) {
            $hunger->setEnabled($survival);
        }
        if (!$survival) {
            if ($hunger->getFood() < $hunger->getMaxFood()) {
                $hunger->setFood($hunger->getMaxFood());
            }
            if ($hunger->getSaturation() < 20.0) {
                $hunger->setSaturation(20.0);
            }
        }
    }

    private function inReserve(Position $position, bool $interior = false): bool {
        $name = $position->getWorld()->getFolderName();
        if (!isset($this->layout[$name]["reserve"]) || $this->db?->getMeta("reserve:v1:" . $name) === null) {
            return false;
        }
        $x = $position->getFloorX();
        $z = $position->getFloorZ();
        if ($interior) {
            return Reserve::interior($x, $z);
        }
        return Reserve::contains($x, $z) || ($this->db->getMeta("village:v1:" . $name) === "ready"
            && Reserve::contains($x, $z, AdventureSites::RESERVE));
    }

    /** @param list<string> $msgs */
    private function tell(Player $player, array $msgs): void {
        foreach ($msgs as $m) {
            $player->sendMessage(TF::GREEN . $m);
        }
    }

    public function onDisable(): void {
        if (isset($this->rides)) {
            $this->rides->shutdown();
        }
        foreach ($this->getServer()->getOnlinePlayers() as $player) {
            $this->endPenaltyRound($player);
            $this->stadium?->clear($player);
        }
        $this->catacumbas?->shutdown();
        foreach ($this->provinceDungeons as $game) {
            $game->shutdown();
        }
        $this->pets?->shutdown();
        foreach (array_merge($this->guides, $this->wildlife, $this->pedestrians, $this->residents) as $entity) {
            if (!$entity->isClosed()) {
                $entity->close();
            }
        }
        $this->guides = [];
        $this->wildlife = [];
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
        $player->sendMessage(TF::WHITE . "Caminá hasta un portal de colores para viajar. Con /menu ves todo lo que podés hacer.");
        if ($this->challenges !== null) {
            $player->sendMessage(TF::GOLD . "Desafíos de hoy:");
            foreach ($this->challenges->lines($player) as $line) {
                if (str_starts_with($line, "§f") || str_starts_with($line, "§a")) {
                    $player->sendMessage("  " . $line);
                }
            }
        }
        foreach ($this->shop as $itemId => $it) {
            if (($it["type"] ?? "") === "title" && $db->owns($id, $itemId)) {
                $this->deliver($player, $it);
            }
        }
        if ($this->engine !== null) {
            $this->tell($player, $this->engine->onJoin($id));
        }
        $event->setJoinMessage(TF::YELLOW . $player->getName() . TF::GOLD . " llegó a ArgentinaCraft.");
    }

    public function onPlayerQuit(PlayerQuitEvent $event): void {
        $id = $event->getPlayer()->getId();
        $this->rides->finish($id, false);
        unset($this->workshopRequests[$id], $this->activeCircuits[$id]);
        $this->endPenaltyRound($event->getPlayer());
        $this->stadium?->clear($event->getPlayer());
        $this->pets?->remove($event->getPlayer());
        $this->challenges?->forget($event->getPlayer());
        $this->portals?->forget($event->getPlayer());
        $this->show?->quit($event->getPlayer());
        foreach ($this->guides as $guide) {
            $guide->forget($event->getPlayer());
        }
        $event->setQuitMessage(TF::GRAY . $event->getPlayer()->getName() . " se fue de ArgentinaCraft.");
    }

    public function onCircuitTeleport(EntityTeleportEvent $event): void {
        $entity = $event->getEntity();
        if ($entity instanceof Player) {
            $this->endPenaltyRound($entity);
        }
        if ($entity instanceof Player && isset($this->activeCircuits[$entity->getId()])) {
            unset($this->activeCircuits[$entity->getId()]);
            $entity->sendTip("Circuito interrumpido por el viaje");
        }
    }

    public function onKartInput(DataPacketReceiveEvent $event): void {
        $packet = $event->getPacket();
        $player = $event->getOrigin()->getPlayer();
        if ($player !== null && $packet instanceof PlayerAuthInputPacket) {
            $this->rides->kartInput($player, $packet);
        }
    }

    public function onPlayerMove(PlayerMoveEvent $event): void {
        $to = $event->getTo();
        $from = $event->getFrom();
        $player = $event->getPlayer();
        $world = $to->getWorld();
        if ($from->getWorld() !== $world) {
            return;
        }
        $meters = hypot($to->x - $from->x, $to->z - $from->z);
        if ($meters > 0 && $meters < 4 && !$this->rides->riding($player)) {
            $this->challenges?->walk($player, $meters);
        }
        if ($this->engine !== null && $meters > 0) {
            $this->tell($player, $this->engine->onWalk(PlayerId::of($player), $world->getFolderName(), $meters));
        }
        if ($to->getFloorX() === $from->getFloorX() && $to->getFloorY() === $from->getFloorY()
            && $to->getFloorZ() === $from->getFloorZ()) {
            return;
        }
        if ($this->engine !== null) {
            $groundY = $world->getSpawnLocation()->getFloorY() - 1;
            $this->tell($player, $this->engine->onPosition(PlayerId::of($player), $world->getFolderName(), $to->x, $to->z, null, $to->y - $groundY));
        }
        if ($this->inReserve($from) !== $this->inReserve($to)) {
            $this->applyMode($player, $to);
            $player->sendTip($this->inReserve($to) ? "Supervivencia · recolectá y construí" : "Zona turística protegida");
        }
        $this->advanceCircuit($player, $to);
        $this->show?->move($player, $to);
        $this->checkPortal($player, $to);
    }

    // ---------------------------------------------------------------- protección

    private function canBuild(Player $player): bool {
        return $this->isFreeWorld($player->getWorld()->getFolderName()) || $player->hasPermission("argentinacraft.admin");
    }

    public function onBlockBreak(BlockBreakEvent $e): void {
        $player = $e->getPlayer();
        if ($player->getWorld()->getFolderName() === Workshop::WORLD) {
            if (!$this->canEditWorkshop($player, $e->getBlock()->getPosition())) {
                $e->cancel();
            }
        } elseif (!$this->canBuild($player) && !($this->inReserve($player->getPosition()) && $this->inReserve($e->getBlock()->getPosition(), true))) {
            $e->cancel();
        }
    }

    public function onBlockPlace(BlockPlaceEvent $e): void {
        $player = $e->getPlayer();
        if ($player->getWorld()->getFolderName() === Workshop::WORLD) {
            $materials = array_map(static fn(string $id): int => Workshop::material($id)->getTypeId(), array_keys(Workshop::MATERIALS));
            foreach ($e->getTransaction()->getBlocks() as [$x, $y, $z, $block]) {
                if (!in_array($block->getTypeId(), $materials, true)
                    || !$this->canEditWorkshop($player, new Vector3($x, $y, $z))) {
                    $e->cancel();
                    return;
                }
            }
        } elseif (!$this->canBuild($player)) {
            foreach ($e->getTransaction()->getBlocks() as [$x, $y, $z]) {
                $target = new Position($x, $y, $z, $player->getWorld());
                if (!$this->inReserve($player->getPosition()) || !$this->inReserve($target, true)) {
                    $e->cancel();
                    return;
                }
            }
        }
    }

    public function onDrop(PlayerDropItemEvent $e): void {
        $player = $e->getPlayer();
        if (!$this->canBuild($player) && !$this->inReserve($player->getPosition())) {
            $e->cancel();
        }
    }

    /** Cuando cae un monstruo de las Catacumbas, el que le dio el último golpe suma para sus desafíos del día. */
    public function onMonsterDeath(EntityDeathEvent $e): void {
        $monster = $e->getEntity();
        if (!$monster instanceof Monster || $this->challenges === null) {
            return;
        }
        $cause = $monster->getLastDamageCause();
        $killer = $cause instanceof EntityDamageByEntityEvent ? $cause->getDamager() : null;
        if ($killer instanceof Projectile) {
            $killer = $killer->getOwningEntity();
        }
        if (!$killer instanceof Player) {
            return;
        }
        $this->challenges->record($killer, "monstruo");
        if ($monster instanceof Boss) {
            $this->challenges->record($killer, "jefe");
        }
    }

    /** Los jugadores no se hacen daño (ni entre ellos ni por caídas); caer al vacío los devuelve al HUB. */
    public function onDamage(EntityDamageEvent $e): void {
        $victim = $e->getEntity();
        if (!($victim instanceof Player)) {
            return;
        }
        // En las Catacumbas los monstruos y las trampas sí pegan (y si te ganan, volvés a la última sala ganada).
        if ($this->catacumbas?->handleDamage($e) === true) {
            return;
        }
        foreach ($this->provinceDungeons as $game) {
            if ($game->handleDamage($e)) {
                return;
            }
        }
        $e->cancel();
        if ($e->getCause() === EntityDamageEvent::CAUSE_VOID) {
            $this->teleportToHub($victim, true);
        }
    }

    // ---------------------------------------------------------------- quioscos del HUB

    public function onInteract(PlayerInteractEvent $e): void {
        $player = $e->getPlayer();
        if ($e->getAction() === PlayerInteractEvent::RIGHT_CLICK_BLOCK) {
            $ball = $e->getItem()->getNamedTag()->getString(Bombonera::FOOTBALL_TAG, "");
            if ($ball !== "") {
                $e->cancel();
                $this->stadium?->shoot($player, $ball, $player->getDirectionVector());
                return;
            }
            $tag = $e->getItem()->getNamedTag()->getString(PenaltyPitch::BALL_TAG, "");
            if ($tag !== "") {
                $e->cancel();
                $this->shootPenalty($player, $tag, $player->getDirectionVector());
                return;
            }
        }
        $world = $player->getWorld();
        $name = $world->getFolderName();
        $p = $e->getBlock()->getPosition();
        if ($e->getAction() === PlayerInteractEvent::RIGHT_CLICK_BLOCK
            && $this->interactAdventureSite($player, $p)) {
            $e->cancel();
            return;
        }
        if ($name === IslaDesafios::WORLD && $this->show?->interact($e) === true) {
            return;
        }
        $tile = $world->getTile($p);
        if ($name === Castle::WORLD && $tile instanceof Sign && $this->interactCastle($player, $p, $tile)) {
            $e->cancel();
            return;
        }
        if ($name === Castle::WORLD && $tile instanceof Sign && $this->catacumbas?->interactSign($player, $p, $tile) === true) {
            $e->cancel();
            return;
        }
        if ($tile instanceof Sign && isset($this->provinceDungeons[$name]) && $this->provinceDungeons[$name]->interactSign($player, $p, $tile)) {
            $e->cancel();
            return;
        }
        if ($e->getAction() === PlayerInteractEvent::RIGHT_CLICK_BLOCK && $tile instanceof Sign
            && $name === Bombonera::WORLD && $this->db?->getMeta("bombonera:v1") === "ready"
            && $p->getFloorY() === $world->getSpawnLocation()->getFloorY()) {
            $coordinates = [$p->getFloorX(), $p->getFloorZ()];
            if ($coordinates === Bombonera::BALL_BOARD || $coordinates === Bombonera::BASKET_BOARD) {
                $e->cancel();
                $this->stadium?->giveBall($player, $coordinates === Bombonera::BALL_BOARD ? "football" : "basketball");
                return;
            }
        }
        if ($name === PenaltyPitch::WORLD && $tile instanceof Sign && $this->db?->getMeta("penalty:v1") === "ready"
            && $p->getFloorX() === PenaltyPitch::BOARD[0] && $p->getFloorZ() === PenaltyPitch::BOARD[1]
            && $p->getFloorY() === $world->getSpawnLocation()->getFloorY()
            && $tile->getText()->getLines() === Wayfinding::signLines("Penales", "Tocá: jugar")) {
            $e->cancel();
            $this->showPenaltyRules($player, $p);
            return;
        }
        $course = $this->layout[$name]["circuit"] ?? null;
        if ($tile instanceof Sign && $course !== null && $this->db?->getMeta("circuit:v1:" . $name) === "ready") {
            [$x, $height, $z] = $course["board"];
            if ($p->getFloorX() === $x && $p->getFloorZ() === $z
                && $p->getFloorY() === $world->getSpawnLocation()->getFloorY() - 1 + $height
                && $tile->getText()->getLines() === Wayfinding::signLines("Circuito", "Tocá: iniciar")) {
                $e->cancel();
                $this->showCircuit($player, $name, $course, $p);
                return;
            }
        }
        if ($tile instanceof Sign && $this->db?->getMeta("interiors:v1:" . $name) === "ready") {
            foreach ($this->layout[$name]["exhibits"] ?? [] as $exhibit) {
                if ($this->isAtExhibit($p, $exhibit)
                    && $tile->getText()->getLines() === Wayfinding::signLines($exhibit["title"], "Tocá para ver")) {
                    $e->cancel();
                    $this->showExhibit($player, $name, $exhibit);
                    return;
                }
            }
        }
        if ($tile instanceof Sign && $this->inReserve($p)
            && $p->getFloorX() === Reserve::BOUNDS[0] && $p->getFloorZ() === Reserve::ENTRY[1] + 2
            && $tile->getText()->getLines() === Wayfinding::signLines("Supervivencia", "Talá y miná")) {
            $e->cancel();
            $player->sendForm(new SimpleForm("Zona de supervivencia", "Talar, minar y construir queda disponible mientras estés dentro.",
                ["Volver a la plaza", "Volver al HUB", "Cerrar"],
                function (Player $p, int $option) use ($name): void {
                    if (!$this->inReserve($p->getPosition())) {
                        return;
                    }
                    if ($option === 0) {
                        $this->teleportToProvince($p, $name);
                    } elseif ($option === 1) {
                        $this->teleportToHub($p);
                    }
                }));
            return;
        }

        if ($name === Workshop::WORLD && $tile instanceof Sign
            && $tile->getText()->getLines() === Wayfinding::signLines("Taller", "Tocá: opciones")) {
            $e->cancel();
            $id = PlayerId::of($player);
            $slot = $this->db?->getMeta("workshop:slot:" . $id);
            if ($slot !== null) {
                foreach (array_keys($this->models) as $index => $key) {
                    [$x, $z] = Workshop::origin((int) $slot, $index);
                    if ($p->getFloorX() === $x - 2 && $p->getFloorZ() === $z + 2) {
                        $floor = $this->db?->getMeta("workshop:floor:" . $id . ":" . $key);
                        if ($floor !== null && $p->getFloorY() === (int) $floor) {
                            $this->workshopActions($player, $key, $x, (int) $floor, $z, $this->models[$key]);
                            return;
                        }
                    }
                }
            }
            $this->openWorkshop($player);
            return;
        }
        foreach ($this->layout[$name]["npcs"] ?? [] as $npc) {
            [$x, $z] = VisitorStation::plaque($npc);
            if ($p->getFloorX() === $x && $p->getFloorZ() === $z
                && $p->getFloorY() === $world->getSpawnLocation()->getFloorY()
                && $tile instanceof Sign
                && $tile->getText()->getLines() === Wayfinding::signLines(explode(",", $npc["name"], 2)[0], "Tocá: hablar")) {
                $e->cancel();
                $this->talkToGuide($player);
                return;
            }
        }
        if ($name !== "hub") {
            return;
        }
        foreach (($this->layout["hub"]["kiosks"] ?? []) as $k) {
            if (abs($p->getFloorX() - (int) $k["x"]) <= 4 && abs($p->getFloorZ() - (int) $k["z"]) <= 4) {
                $e->cancel();
                $this->openKiosk($player, (string) $k["id"]);
                return;
            }
        }
    }

    private function refreshGuides(bool $loadSpawnChunks = false): void {
        $air = VanillaBlocks::AIR()->getTypeId();
        foreach ($this->layout as $name => $layout) {
            if (!is_array($layout) || empty($layout["npcs"]) || $this->db?->getMeta("built:" . $name) === null) {
                continue;
            }
            $world = $this->getServer()->getWorldManager()->getWorldByName($name);
            if ($world === null) {
                continue;
            }
            foreach ($layout["npcs"] as $npc) {
                $id = $npc["id"];
                if (isset($this->guides[$id]) && !$this->guides[$id]->isClosed()) {
                    continue;
                }
                if ($this->db->getMeta("station:v1:" . $id) === null) {
                    $built = VisitorStation::install($world, $npc);
                    $world->save(true);
                    $this->db->setMeta("station:v1:" . $id, $built ? "built" : "occupied");
                    $this->getLogger()->info("Puesto turístico " . $id . ": " . ($built ? "listo" : "sitio ocupado"));
                }
                $x = $npc["x"];
                $z = $npc["z"];
                $y = $world->getSpawnLocation()->getFloorY();
                if ($loadSpawnChunks) {
                    $world->loadChunk($x >> 4, $z >> 4);
                }
                if (!$world->isChunkLoaded($x >> 4, $z >> 4)
                    || !$world->getBlockAt($x, $y - 1, $z)->isSolid()
                    || $world->getBlockAt($x, $y, $z)->getTypeId() !== $air
                    || $world->getBlockAt($x, $y + 1, $z)->getTypeId() !== $air) {
                    continue;
                }
                $guide = new Guide(new Location($x + 0.5, $y, $z + 0.5, $world, 0, 0), $id,
                    $npc["name"], $npc["uniform"], function (Player $player) use ($npc): void {
                        if ($this->engine !== null) {
                            $messages = $this->engine->onNpcTalk(PlayerId::of($player), $npc["id"], $player->getWorld()->getFolderName());
                            $this->tell($player, $messages);
                            if ($messages !== []) {
                                $this->celebrateDiscovery($player);
                            }
                        }
                        $player->sendForm(new SimpleForm($npc["name"], $npc["greeting"], ["Qué visitar", "Dame una pista", "Mis misiones", "Taller de construcción", "Zonas de supervivencia", "Cerrar"],
                            function (Player $p, int $index) use ($npc): void {
                                if ($index === 0) {
                                    $this->openLocalGuide($p);
                                } elseif ($index === 1) {
                                    $this->infoForm($p, $npc["name"], [$npc["tip"]]);
                                } elseif ($index === 2) {
                                    $this->infoForm($p, "Tus misiones", $this->questLines($p));
                                } elseif ($index === 3) {
                                    $this->openWorkshop($p);
                                } elseif ($index === 4) {
                                    $this->openReserves($p);
                                }
                            }));
                    });
                $this->guides[$id] = $guide;
                $guide->spawnToAll();
                $this->getLogger()->info("Guía disponible: " . $id);
            }
        }
    }

    private function talkToGuide(Player $player): void {
        $name = $player->getWorld()->getFolderName();
        foreach ($this->layout[$name]["npcs"] ?? [] as $npc) {
            if (($this->guides[$npc["id"]] ?? null)?->talk($player)) {
                return;
            }
        }
        $player->sendMessage(TF::YELLOW . "Acercate al guía, cerca de la plaza de llegada.");
    }

    private function openLocalGuide(Player $player): void {
        $name = $player->getWorld()->getFolderName();
        if ($name === "hub") {
            $this->openProvinces($player);
            return;
        }
        $local = $this->layout[$name] ?? [];
        $stops = $local["landmarks"] ?? [];
        if ($stops === []) {
            return;
        }
        $keys = array_keys($stops);
        $buttons = array_map(static fn(array $place): string => $place["name"], array_values($stops));
        $player->sendForm(new SimpleForm("Qué visitar", "Elegí una parada para conocer su historia o encontrarla en el mapa.", $buttons,
            function (Player $visitor, int $index) use ($keys, $stops, $name): void {
                if ($visitor->getWorld()->getFolderName() !== $name) {
                    return;
                }
                $key = $keys[$index];
                $place = $stops[$key];
                [$x, $z] = $place["visit"] ?? [$place["x"], $place["z"]];
                $text = ($place["guide_note"] ?? "") . "\n\nPunto de llegada: X $x, Z $z";
                $visitor->sendForm(new SimpleForm($place["name"], $text, ["Ir al lugar", "Cerrar"],
                    function (Player $p, int $action) use ($key, $name): void {
                        if ($action === 0 && $p->getWorld()->getFolderName() === $name) {
                            $this->teleportToLandmark($p, $key);
                        }
                    }));
            }));
    }

    private function refreshWildlife(bool $loadHabitats = false): void {
        foreach ($this->layout as $name => $layout) {
            if (!is_array($layout) || empty($layout["habitats"]) || $this->db?->getMeta("built:" . $name) === null) {
                continue;
            }
            $world = $this->getServer()->getWorldManager()->getWorldByName($name);
            if ($world === null) {
                continue;
            }
            $y = $world->getSpawnLocation()->getFloorY();
            foreach ($layout["habitats"] as $habitat) {
                $id = $habitat["id"];
                if ($this->db->getMeta("habitat:v1:" . $id) === null) {
                    [$spawnX, $spawnZ] = $layout["spawn"];
                    $hx = $habitat["x"];
                    $hz = $habitat["z"];
                    Wayfinding::markRoute($world, $spawnX, $spawnZ, $hx, $hz, $y);
                    Habitat::decorate($world, $hx, $y, $hz, $habitat["terrain"]);
                    $world->save(true);
                    $this->db->setMeta("habitat:v1:" . $id, "1");
                }
                if ($this->db->getMeta("habitat-sign:v2:" . $id) === null) {
                    Wayfinding::placeSign($world, $habitat["x"], $y, $habitat["z"] - 3, $habitat["name"], "Tocá un animal");
                    $world->save(true);
                    $this->db->setMeta("habitat-sign:v2:" . $id, "1");
                }
                foreach (Habitat::ANIMAL_OFFSETS as $index => [$dx, $dz]) {
                    $key = $id . ":" . $index;
                    if (isset($this->wildlife[$key]) && !$this->wildlife[$key]->isClosed()) {
                        continue;
                    }
                    $x = $habitat["x"] + $dx;
                    $z = $habitat["z"] + $dz;
                    if ($loadHabitats) {
                        $world->loadChunk($x >> 4, $z >> 4);
                    }
                    if (!$world->isChunkLoaded($x >> 4, $z >> 4)
                        || !$world->getBlockAt($x, $y - 1, $z)->isSolid()
                        || $world->getBlockAt($x, $y, $z)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()
                        || $world->getBlockAt($x, $y + 1, $z)->getTypeId() !== VanillaBlocks::AIR()->getTypeId()) {
                        continue;
                    }
                    $animal = Wildlife::create($habitat["species"], new Location($x + 0.5, $y, $z + 0.5, $world, 0, 0),
                        function (Player $player) use ($habitat, $name): void {
                            $messages = $this->engine?->onAnimalObserved(PlayerId::of($player), $name, $habitat["id"]) ?? [];
                            $this->tell($player, $messages);
                            if ($messages !== []) {
                                $this->celebrateDiscovery($player);
                            }
                            $this->infoForm($player, $habitat["name"], [$habitat["fact"]]);
                        });
                    $this->wildlife[$key] = $animal;
                    $animal->spawnToAll();
                    $this->getLogger()->debug("Fauna disponible: " . $key);
                }
            }
        }
    }

    private function refreshReserves(): void {
        if ($this->db === null) {
            return;
        }
        foreach ($this->layout as $name => $layout) {
            if (!is_array($layout) || !isset($layout["reserve"]) || $this->db->getMeta("built:" . $name) === null) {
                continue;
            }
            $world = $this->getServer()->getWorldManager()->getWorldByName($name);
            if ($world === null) {
                continue;
            }
            if ($this->db->getMeta("reserve:v1:" . $name) === null) {
                if ($this->reserveBuilding !== null) {
                    continue;
                }
                $this->reserveBuilding = $name;
                BuildRunner::start($this, $world, Reserve::BOUNDS,
                    static fn(int $ground): \Generator => Reserve::ops($ground, $name),
                    function (bool $ok, string $detail) use ($world, $layout, $name): void {
                        $this->reserveBuilding = null;
                        if (!$ok) {
                            $this->getLogger()->error("Zona de supervivencia " . $name . ": " . $detail);
                            return;
                        }
                        $y = $world->getSpawnLocation()->getFloorY();
                        Wayfinding::placeSign($world, Reserve::BOUNDS[0], $y, Reserve::ENTRY[1] + 2, "Supervivencia", "Talá y miná");
                        $world->save(true);
                        $this->db?->setMeta("reserve:v1:" . $name, "1");
                        $this->getLogger()->info("Zona de supervivencia lista: " . $name);
                    });
                continue;
            }
            $y = $world->getSpawnLocation()->getFloorY();
            foreach ([[153, 5], [155, 5], [157, 5]] as $index => [$x, $z]) {
                $key = "reserve:" . $name . ":" . $index;
                $animal = $this->wildlife[$key] ?? null;
                if ($animal !== null && !$animal->isClosed()) {
                    continue;
                }
                if (($this->reserveRespawn[$key] ?? 0) > time()
                    || !$world->isChunkLoaded($x >> 4, $z >> 4)
                    || !$world->getBlockAt($x, $y - 1, $z)->isSolid()
                    || $world->getBlockAt($x, $y, $z)->isSolid()
                    || $world->getBlockAt($x, $y + 1, $z)->isSolid()) {
                    continue;
                }
                $animal = Wildlife::create($layout["reserve"]["species"], new Location($x + 0.5, $y, $z + 0.5, $world, 0, 0),
                    static function (Player $player): void { $player->sendTip("Fauna de la zona de supervivencia"); },
                    function (Player $player, Entity $target) use ($key): bool {
                        if ($player->getWorld() !== $target->getWorld() || $player->getGamemode() !== GameMode::SURVIVAL()
                            || !$this->inReserve($player->getPosition()) || !$this->inReserve($target->getPosition(), true)) {
                            return false;
                        }
                        $this->reserveRespawn[$key] = time() + 180;
                        return true;
                    });
                $this->wildlife[$key] = $animal;
                $animal->spawnToAll();
            }
        }
    }

    private function openReserves(Player $player): void {
        $worlds = array_values(array_filter(array_keys(self::PROVINCES), fn(string $name): bool => isset($this->layout[$name]["reserve"])));
        $buttons = array_map(fn(string $name): string => $this->layout[$name]["reserve"]["name"], $worlds);
        $player->sendForm(new SimpleForm("Supervivencia en provincias", "Acá podés talar, minar, fabricar, cazar y hacer tu refugio. Tu construcción queda guardada.", $buttons,
            function (Player $p, int $index) use ($worlds): void {
                $name = $worlds[$index];
                $world = $this->getServer()->getWorldManager()->getWorldByName($name);
                if ($world === null || $this->db?->getMeta("reserve:v1:" . $name) === null) {
                    $p->sendMessage(TF::YELLOW . "La zona todavía se está preparando.");
                    return;
                }
                [$x, $z] = Reserve::ENTRY;
                $world->loadChunk($x >> 4, $z >> 4);
                $y = $world->getHighestBlockAt($x, $z);
                if ($y !== null && $p->teleport(new Location($x + 0.5, $y + 1, $z + 0.5, $world, 270, 0))) {
                    $this->applyMode($p);
                    $this->recordProvinceVisit($p, $name);
                    $p->sendMessage(TF::GREEN . "Zona de supervivencia. Seguí hacia el este para visitar la aldea y la cueva.");
                }
            }));
    }

    private function refreshInteriors(): void {
        if ($this->db === null || $this->interiorsBuilding !== null || $this->reserveBuilding !== null) {
            return;
        }
        foreach (Interiors::BOUNDS as $name => $bounds) {
            if ($this->db->getMeta("built:" . $name) === null || $this->db->getMeta("interiors:v1:" . $name) !== null) {
                continue;
            }
            $world = $this->getServer()->getWorldManager()->getWorldByName($name);
            if ($world === null) {
                continue;
            }
            $this->interiorsBuilding = $name;
            BuildRunner::start($this, $world, $bounds, static fn(int $g): \Generator => Interiors::ops($name, $g),
                function (bool $ok, string $reason) use ($world, $name): void {
                    $this->interiorsBuilding = null;
                    if (!$ok) {
                        $this->getLogger()->error("Interior " . $name . ": " . $reason);
                        return;
                    }
                    $ground = $world->getSpawnLocation()->getFloorY() - 1;
                    $exhibits = $this->layout[$name]["exhibits"];
                    $count = 0;
                    foreach ($exhibits as $exhibit) {
                        if (Wayfinding::placeSign($world, $exhibit["x"], $ground + $exhibit["height"], $exhibit["z"],
                            $exhibit["title"], "Tocá para ver")) {
                            $count++;
                        }
                    }
                    $world->save(true);
                    $this->db?->setMeta("interiors:v1:" . $name, $count === count($exhibits) ? "ready" : "partial");
                    $this->getLogger()->info("Interiores de " . $name . ": " . $count . "/" . count($exhibits) . " exposiciones.");
                }, 1500);
            return;
        }
    }

    private function openCircuitMap(Player $player): void {
        $worlds = array_values(array_filter(array_keys(self::PROVINCES), fn(string $name): bool => isset($this->layout[$name]["circuit"])));
        $buttons = array_map(fn(string $name): string => $this->layout[$name]["circuit"]["name"], $worlds);
        $player->sendForm(new SimpleForm("Circuitos", "Viajá a un cartel de salida y empezá el recorrido a pie.", $buttons,
            function (Player $p, int $index) use ($worlds): void {
                $name = $worlds[$index];
                $world = $this->getServer()->getWorldManager()->getWorldByName($name);
                if ($world === null || $this->db?->getMeta("circuit:v1:" . $name) !== "ready") {
                    $p->sendMessage(TF::YELLOW . "El circuito todavía se está preparando.");
                    return;
                }
                [$x, $height, $z] = $this->layout[$name]["circuit"]["board"];
                $y = $world->getSpawnLocation()->getFloorY() - 1 + $height;
                if ($p->teleport(new Location($x + 0.5, $y, $z + 2.5, $world, 180, 0))) {
                    $this->applyMode($p);
                    $this->recordProvinceVisit($p, $name);
                    $p->sendTip("Tocá el cartel «Circuito» para empezar.");
                }
            }));
    }

    private function refreshPenaltyPitch(): void {
        if ($this->db === null || $this->penaltyBuilding || $this->db->getMeta("penalty:v1") !== null
            || $this->db->getMeta("interiors:v1:" . PenaltyPitch::WORLD) !== "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(PenaltyPitch::WORLD);
        if ($world === null) {
            return;
        }
        $this->penaltyBuilding = true;
        BuildRunner::start($this, $world, [79, 54, 91, 65], PenaltyPitch::ops(...),
            function (bool $ok, string $reason) use ($world): void {
                $this->penaltyBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("Penales: " . $reason);
                    return;
                }
                [$x, $z] = PenaltyPitch::BOARD;
                $board = Wayfinding::placeSign($world, $x, $world->getSpawnLocation()->getFloorY(), $z, "Penales", "Tocá: jugar");
                $world->save(true);
                $this->db?->setMeta("penalty:v1", $board ? "ready" : "partial");
                $this->getLogger()->info("Penales de La Bombonera: " . ($board ? "listos" : "falta el cartel"));
            });
    }

    private function visitPenaltyPitch(Player $player): void {
        $world = $this->getServer()->getWorldManager()->getWorldByName(PenaltyPitch::WORLD);
        if ($world === null || $this->db?->getMeta("penalty:v1") !== "ready") {
            $player->sendMessage(TF::YELLOW . "La cancha todavía se está preparando.");
            return;
        }
        [$x, $z] = PenaltyPitch::BOARD;
        $y = $world->getSpawnLocation()->getFloorY();
        if ($player->teleport(new Location($x + 0.5, $y, $z - 2.5, $world, 0, 0))) {
            $this->applyMode($player);
            $this->recordProvinceVisit($player, PenaltyPitch::WORLD);
            $player->sendTip("Tocá el cartel «Penales» para jugar.");
        }
    }

    private function showPenaltyRules(Player $player, Position $board): void {
        $best = $this->db?->getMeta("penalty:best:" . PlayerId::of($player));
        $text = "Cinco tiros. Parate en la luz blanca, elegí la pelota del inventario y usala mirando al arco. Los blancos azules valen 1, los celestes 2 y los dorados 3.";
        if ($best !== null) {
            $text .= "\n\nTu mejor puntaje: " . $best . "/15";
        }
        $player->sendForm(new SimpleForm("Penales en La Bombonera", $text, ["Jugar", "Cerrar"],
            function (Player $p, int $index) use ($board): void {
                if ($index !== 0 || $p->getWorld() !== $board->getWorld()
                    || $p->getPosition()->distanceSquared($board) > 36 || $p->getGamemode() !== GameMode::ADVENTURE()) {
                    return;
                }
                $this->endPenaltyRound($p);
                [$x, $z] = PenaltyPitch::SHOT;
                if (!$p->teleport(new Location($x + 0.5, $board->y, $z + 0.5, $p->getWorld(), 0, 0))) {
                    return;
                }
                $token = bin2hex(random_bytes(12));
                $ball = VanillaItems::SNOWBALL()->setCustomName("Pelota de práctica");
                $ball->getNamedTag()->setString(PenaltyPitch::BALL_TAG, $token);
                if (!$p->getInventory()->canAddItem($ball)) {
                    $p->sendMessage(TF::YELLOW . "Dejá un espacio libre en tu inventario para la pelota.");
                    return;
                }
                $p->getInventory()->addItem($ball);
                $this->penaltyRounds[$p->getId()] = ["shots" => 0, "score" => 0, "projectile" => null, "token" => $token];
                $p->sendMessage(TF::AQUA . "Elegí la Pelota de práctica y usala mirando al arco.");
            }));
    }

    public function onPenaltyBallUse(PlayerItemUseEvent $event): void {
        $ball = $event->getItem()->getNamedTag()->getString(Bombonera::FOOTBALL_TAG, "");
        if ($ball !== "") {
            $event->cancel();
            $this->stadium?->shoot($event->getPlayer(), $ball, $event->getDirectionVector());
            return;
        }
        $tag = $event->getItem()->getNamedTag()->getString(PenaltyPitch::BALL_TAG, "");
        if ($tag === "") {
            return;
        }
        $event->cancel();
        $this->shootPenalty($event->getPlayer(), $tag, $event->getDirectionVector());
    }

    private function shootPenalty(Player $player, string $tag, Vector3 $direction): void {
        $id = $player->getId();
        $round = $this->penaltyRounds[$id] ?? null;
        if ($round === null || $round["token"] !== $tag || $player->getWorld()->getFolderName() !== PenaltyPitch::WORLD
            || $player->getGamemode() !== GameMode::ADVENTURE()) {
            return;
        }
        if ($round["projectile"] !== null) {
            return;
        }
        [$x, $z] = PenaltyPitch::SHOT;
        $y = $player->getWorld()->getSpawnLocation()->getFloorY();
        if ($player->getPosition()->distanceSquared(new Vector3($x + 0.5, $y, $z + 0.5)) > 4.0) {
            $player->sendTip("Parate sobre la luz blanca para tirar");
            return;
        }
        $world = $player->getWorld();
        if ($world->loadChunk($x >> 4, PenaltyPitch::GOAL_Z >> 4) === null) {
            $player->sendTip("El arco todavía se está cargando");
            return;
        }
        $eye = $player->getEyePos();
        $location = Location::fromObject($eye, $world,
            $player->getLocation()->yaw, $player->getLocation()->pitch);
        $projectile = new Snowball($location, $player);
        $projectile->setCanSaveWithChunk(false);
        $projectile->setMotion($direction->multiply(1.45));
        $this->penaltyRounds[$id]["projectile"] = $projectile;
        $projectile->spawnToAll();

        $this->getScheduler()->scheduleDelayedTask(new \pocketmine\scheduler\ClosureTask(function () use ($player, $projectile): void {
            if (($this->penaltyRounds[$player->getId()]["projectile"] ?? null) === $projectile) {
                $this->scorePenalty($player, 0);
            }
        }), 32);
    }

    public function onPenaltyHit(ProjectileHitBlockEvent $event): void {
        $projectile = $event->getEntity();
        if ($projectile instanceof Snowball && $this->stadium?->hit($projectile, $event->getBlockHit()->getPosition())) {
            return;
        }
        $player = $projectile->getOwningEntity();
        if (!$player instanceof Player || ($this->penaltyRounds[$player->getId()]["projectile"] ?? null) !== $projectile) {
            return;
        }
        $block = $event->getBlockHit()->getPosition();
        $ground = $block->getWorld()->getSpawnLocation()->getFloorY() - 1;
        $this->scorePenalty($player, PenaltyPitch::points($block->getFloorX(), $block->getFloorY() - $ground, $block->getFloorZ()));
    }

    private function scorePenalty(Player $player, int $points): void {
        $id = $player->getId();
        $round = $this->penaltyRounds[$id];
        if (!$round["projectile"]->isClosed()) {
            $round["projectile"]->flagForDespawn();
        }
        $round["projectile"] = null;
        $round["shots"]++;
        $round["score"] += $points;
        if ($points > 0) {
            $this->challenges?->record($player, "gol");
        }
        $this->penaltyRounds[$id] = $round;
        if ($round["shots"] < PenaltyPitch::ATTEMPTS) {
            $player->sendTip(($points > 0 ? "+" . $points . " puntos" : "Tiro afuera") . " · "
                . $round["shots"] . "/5 tiros · Total: " . $round["score"]);
            return;
        }

        $this->endPenaltyRound($player);
        $xuid = PlayerId::of($player);
        $key = "penalty:best:" . $xuid;
        $best = (int) ($this->db?->getMeta($key) ?? 0);
        if ($round["score"] > $best) {
            $best = $round["score"];
            $this->db?->setMeta($key, (string) $best);
        }
        $paid = $round["score"] >= 8 && ($this->db?->award($xuid, 35, "Penales de La Bombonera", "penalty:first-eight") ?? false);
        if ($round["score"] > 0) {
            $this->celebrateDiscovery($player);
        }
        $lines = ["Puntaje: " . $round["score"] . "/15", "Mejor marca: " . $best . "/15"];
        if ($paid) {
            $lines[] = "¡Superaste los 8 puntos y ganaste 35 monedas!";
        }
        $this->infoForm($player, "Terminó la tanda", $lines);
    }

    private function endPenaltyRound(Player $player): void {
        $id = $player->getId();
        $round = $this->penaltyRounds[$id] ?? null;
        unset($this->penaltyRounds[$id]);
        if ($round === null) {
            return;
        }
        if ($round["projectile"] !== null && !$round["projectile"]->isClosed()) {
            $round["projectile"]->flagForDespawn();
        }
        $inventory = $player->getInventory();
        foreach ($inventory->getContents() as $slot => $item) {
            if ($item->getNamedTag()->getString(PenaltyPitch::BALL_TAG, "") === $round["token"]) {
                $inventory->clear($slot);
            }
        }
    }

    private function refreshCircuits(): void {
        if ($this->db === null || $this->circuitBuilding !== null || $this->interiorsBuilding !== null || $this->reserveBuilding !== null) {
            return;
        }
        foreach (array_keys(self::PROVINCES) as $name) {
            $course = $this->layout[$name]["circuit"] ?? null;
            if ($course === null || $this->db->getMeta("interiors:v1:" . $name) !== "ready"
                || $this->db->getMeta("circuit:v1:" . $name) !== null) {
                continue;
            }
            $world = $this->getServer()->getWorldManager()->getWorldByName($name);
            if ($world === null) {
                continue;
            }
            $this->circuitBuilding = $name;
            BuildRunner::start($this, $world, Circuit::bounds($course), static fn(int $ground): \Generator => Circuit::ops($ground, $course),
                function (bool $ok, string $reason) use ($world, $name, $course): void {
                    $this->circuitBuilding = null;
                    if (!$ok) {
                        $this->getLogger()->error("Circuito " . $name . ": " . $reason);
                        return;
                    }
                    [$x, $height, $z] = $course["board"];
                    $y = $world->getSpawnLocation()->getFloorY() - 1 + $height;
                    $board = Wayfinding::placeSign($world, $x, $y, $z, "Circuito", "Tocá: iniciar");
                    $world->save(true);
                    $this->db?->setMeta("circuit:v1:" . $name, $board ? "ready" : "partial");
                    $this->getLogger()->info("Circuito " . $name . ": " . ($board ? "listo" : "falta el cartel"));
                }, 800);
            return;
        }
    }

    private function showCircuit(Player $player, string $name, array $course, Position $board): void {
        $best = $this->db?->getMeta("circuit:best:" . PlayerId::of($player) . ":" . $name);
        $text = "Pisá las placas iluminadas en orden. La placa dorada es la meta. Podés repetir el circuito para mejorar tu marca.";
        if ($best !== null) {
            $text .= "\n\nTu mejor tiempo: " . Circuit::displayTime((int) $best);
        }
        $player->sendForm(new SimpleForm($course["name"], $text, ["Empezar", "Cerrar"],
            function (Player $p, int $index) use ($name, $course, $board): void {
                $position = $p->getPosition();
                if ($index !== 0 || $position->getWorld() !== $board->getWorld()
                    || $position->distanceSquared($board) > 36 || $p->getGamemode() !== GameMode::ADVENTURE()) {
                    return;
                }
                $this->activeCircuits[$p->getId()] = ["world" => $name, "next" => 0, "started" => hrtime(true)];
                [$x, , $z] = $course["checkpoints"][0];
                $p->sendMessage(TF::AQUA . "¡Ya! Primera placa: X " . $x . ", Z " . $z . ".");
            }));
    }

    private function advanceCircuit(Player $player, Position $position): void {
        $pid = $player->getId();
        $active = $this->activeCircuits[$pid] ?? null;
        if ($active === null || $this->db === null) {
            return;
        }
        $name = $active["world"];
        $elapsed = (int) ((hrtime(true) - $active["started"]) / 1_000_000);
        if ($position->getWorld()->getFolderName() !== $name || $player->getGamemode() !== GameMode::ADVENTURE() || $elapsed > 15 * 60_000) {
            unset($this->activeCircuits[$pid]);
            return;
        }
        $course = $this->layout[$name]["circuit"];
        $points = $course["checkpoints"];
        $ground = $position->getWorld()->getSpawnLocation()->getFloorY() - 1;
        $next = $active["next"];
        if (!Circuit::reaches($points[$next], $position->x, $position->y - $ground, $position->z)) {
            return;
        }
        if (isset($points[$next + 1])) {
            $this->activeCircuits[$pid]["next"] = $next + 1;
            [$x, , $z] = $points[$next + 1];
            $player->sendTip("Punto " . ($next + 1) . "/" . count($points) . " · Siguiente: X " . $x . ", Z " . $z);
            return;
        }

        unset($this->activeCircuits[$pid]);
        $id = PlayerId::of($player);
        $record = "circuit:best:" . $id . ":" . $name;
        $best = $this->db->getMeta($record);
        $improved = $best === null || $elapsed < (int) $best;
        if ($improved) {
            $this->db->setMeta($record, (string) $elapsed);
        }
        $paid = $this->db->award($id, 20, $course["name"], "circuit:" . $name);
        $this->challenges?->record($player, "circuito");
        $this->celebrateDiscovery($player);
        $time = Circuit::displayTime($elapsed);
        $lines = [$course["name"], "Tiempo: " . $time . ($improved ? " · nueva marca personal" : ""),
            $paid ? "Ganaste 20 monedas por completar este circuito por primera vez."
                : "Tu mejor marca: " . Circuit::displayTime($best === null ? $elapsed : min((int) $best, $elapsed))];
        $remaining = count(array_filter(array_keys(self::PROVINCES), fn(string $world): bool =>
            $this->db->getMeta("circuit:best:" . $id . ":" . $world) === null));
        if ($remaining === 0 && $this->db->award($id, 50, "Explorador de circuitos", "circuit:all")) {
            $lines[] = "¡Completaste los cuatro circuitos! Ganaste 50 monedas y el título Explorador de circuitos.";
        }
        if ($remaining === 0) {
            $this->db->finishQuest($id, "circuit:all");
        }
        $this->infoForm($player, "¡Llegaste a la meta!", $lines);
    }

    private function refreshArchitecturalDetail(): void {
        if ($this->db === null || $this->detailBuilding !== null || $this->interiorsBuilding !== null
            || $this->reserveBuilding !== null || $this->circuitBuilding !== null || $this->penaltyBuilding) {
            return;
        }
        foreach (ArchitecturalDetail::BOUNDS as $name => $bounds) {
            if ($this->db->getMeta("interiors:v1:" . $name) !== "ready"
                || $this->db->getMeta("architectural-detail:v1:" . $name) !== null) {
                continue;
            }
            $world = $this->getServer()->getWorldManager()->getWorldByName($name);
            if ($world === null) {
                continue;
            }
            $this->detailBuilding = $name;
            BuildRunner::start($this, $world, $bounds, static fn(int $g): \Generator => ArchitecturalDetail::ops($name, $g),
                function (bool $ok, string $reason) use ($name): void {
                    $this->detailBuilding = null;
                    if (!$ok) {
                        $this->getLogger()->error("Acabados de " . $name . ": " . $reason);
                        return;
                    }
                    $this->db?->setMeta("architectural-detail:v1:" . $name, "ready");
                    $this->getLogger()->info("Acabados de " . $name . ": listos");
                }, 1200);
            return;
        }
    }

    private function refreshCaminito(): void {
        if ($this->db === null || $this->caminitoBuilding || $this->db->getMeta("caminito:v1") !== null
            || $this->db->getMeta("architectural-detail:v1:buenos_aires") !== "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName("buenos_aires");
        if ($world === null) {
            return;
        }
        $this->caminitoBuilding = true;
        BuildRunner::start($this, $world, Caminito::BOUNDS, Caminito::ops(...),
            function (bool $ok, string $reason) use ($world): void {
                $this->caminitoBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("Caminito: " . $reason);
                    return;
                }
                $y = $world->getSpawnLocation()->getFloorY();
                $signs = 0;
                foreach ([[-21, 2, "Caminito", "Al oeste"], [21, 2, "La Bombonera", "Al este"],
                    [-72, 8, "Caminito", "Seguí la calle"], [-83, 76, "Paseo del río", "La Boca"]] as [$x, $z, $title, $detail]) {
                    if (Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                        $signs++;
                    }
                }
                $world->save(true);
                $this->db?->setMeta("caminito:v1", (string) $signs);
                $this->getLogger()->info("Caminito listo: " . $signs . "/4 carteles");
            }, 1200);
    }

    private function refreshCorrientes(): void {
        if ($this->db === null || $this->corrientesBuilding || $this->db->getMeta("caminito:v1") === null) {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName("buenos_aires");
        if ($world === null) {
            return;
        }
        if ($this->db->getMeta("corrientes:v1") === null) {
            $this->corrientesBuilding = true;
            BuildRunner::start($this, $world, Corrientes::BOUNDS, Corrientes::ops(...),
                function (bool $ok, string $reason) use ($world): void {
                    $this->corrientesBuilding = false;
                    if (!$ok) {
                        $this->getLogger()->error("Calle Corrientes: " . $reason);
                        return;
                    }
                    $y = $world->getSpawnLocation()->getFloorY();
                    $signs = 0;
                    foreach ([[43, 108, "Corrientes", "Teatros"], [58, 108, "Teatro Ópera", "Entrada"],
                        [76, 107, "Gran Rex", "Entrada"]] as [$x, $z, $title, $detail]) {
                        if (Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                            $signs++;
                        }
                    }
                    $world->save(true);
                    $this->db?->setMeta("corrientes:v1", (string) $signs);
                    $this->getLogger()->info("Calle Corrientes lista: " . $signs . "/3 carteles");
                }, 1000);
            return;
        }

        $y = $world->getSpawnLocation()->getFloorY();
        $v2 = $this->db->getMeta(BaSegundaTanda::META) === "ready";
        $walkers = $v2 ? BaSegundaTanda::WALKERS : [[48, 107, 45, 61, "b24e64"], [83, 108, 81, 92, "315e83"], [-42, 107, -45, -25, "8d633b"],
            [68, 107, 63, 75, "216252"], [94, 106, 88, 98, "6953a4"]];
        foreach ($walkers as $index => [$x, $z, $west, $east, $uniform]) {
            $key = ($v2 ? "corrientes2:" : "corrientes:") . $index;
            if ((isset($this->pedestrians[$key]) && !$this->pedestrians[$key]->isClosed())
                || !$world->isChunkLoaded($x >> 4, $z >> 4)) {
                continue;
            }
            $walker = new CityWalker(new Location($x + 0.5, $y, $z + 0.5, $world, 270, 0), $key, $uniform, $west, $east);
            $this->pedestrians[$key] = $walker;
            $walker->spawnToAll();
            $this->getLogger()->debug("Peatón disponible: " . $key);
        }
    }

    private function refreshLaBoca(): void {
        if ($this->db?->getMeta("bombonera:v1") !== "ready" || $this->laBocaBuilding
            || $this->db->getMeta("la-boca:v1") === "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(Bombonera::WORLD);
        if ($world === null) {
            return;
        }
        $this->laBocaBuilding = true;
        BuildRunner::start($this, $world, LaBoca::BOUNDS, LaBoca::ops(...),
            function (bool $ok, string $reason) use ($world): void {
                $this->laBocaBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("La Boca: " . $reason);
                    return;
                }
                $y = $world->getSpawnLocation()->getFloorY();
                foreach (LaBoca::SIGNS as [$x, $z, $title, $detail]) {
                    if (!Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                        $this->getLogger()->error("La Boca: falta el cartel de " . $title);
                        return;
                    }
                }
                $world->save(true);
                $this->db?->setMeta("la-boca:v1", "ready");
                $this->getLogger()->info("La Boca, la ribera y el transbordador: listos");
            }, 850);
    }

    private function refreshStadium(): void {
        if ($this->db === null || $this->stadiumBuilding || $this->adventureBuilding !== null
            || $this->db->getMeta("built:" . Bombonera::WORLD) === null
            || $this->db->getMeta("bombonera:v1") === "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(Bombonera::WORLD);
        if ($world === null) {
            return;
        }
        $this->stadiumBuilding = true;
        BuildRunner::start($this, $world, Bombonera::BOUNDS, Bombonera::ops(...),
            function (bool $ok, string $reason) use ($world): void {
                $this->stadiumBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("La Bombonera: " . $reason);
                    return;
                }
                $y = $world->getSpawnLocation()->getFloorY();
                foreach (Bombonera::SIGNS as [$x, $z, $title, $detail]) {
                    if (!Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                        $this->getLogger()->error("La Bombonera: falta el cartel de " . $title);
                        return;
                    }
                }
                [$home, $away] = $this->stadium?->score() ?? [0, 0];
                Bombonera::renderScore($world, $home, $away);
                $world->save(true);
                $this->db?->setMeta("bombonera:v1", "ready");
                $this->getLogger()->info("La Bombonera a escala real: lista");
            }, 850);
    }

    private function refreshAdventureSites(): void {
        if ($this->db === null || $this->adventureBuilding !== null || $this->reserveBuilding !== null) {
            return;
        }
        $worlds = $this->getServer()->getWorldManager();
        foreach (array_keys(self::PROVINCES) as $name) {
            $world = $worlds->getWorldByName($name);
            if ($world === null || $this->db->getMeta("reserve:v1:" . $name) === null) {
                continue;
            }
            $key = "village:v1:" . $name;
            if ($this->db->getMeta($key) !== "ready") {
                $this->buildAdventureSite($world, $key, false);
                return;
            }
            $y = $world->getSpawnLocation()->getFloorY();
            foreach (AdventureSites::RESIDENTS as $i => [$x, $z]) {
                $id = $name . ":" . $i;
                if ((isset($this->residents[$id]) && !$this->residents[$id]->isClosed())
                    || !$world->isChunkLoaded($x >> 4, $z >> 4)) {
                    continue;
                }
                $actor = AttractionActor::create("villager", new Location($x + 0.5, $y, $z + 0.5, $world, 0, 0),
                    function (Player $player) use ($i): void {
                        $this->infoForm($player, ["Exploradora", "Minero", "Carpintera"][$i], [
                            ["La mina queda al este. Entrá por el arco de piedra.", "Activá la palanca antes de tomar el carrito.",
                                "En la reserva vieja podés conseguir madera y fabricar herramientas."][$i],
                        ]);
                    });
                $actor->setNameTag(["Exploradora", "Minero", "Carpintera"][$i]);
                $actor->spawnToAll();
                $this->residents[$id] = $actor;
            }
        }
        $world = $worlds->getWorldByName("buenos_aires");
        if ($world !== null && $this->db->getMeta("park:v1") !== "ready"
            && $this->db->getMeta("village:v1:buenos_aires") === "ready") {
            $this->buildAdventureSite($world, "park:v1", true);
        }
    }

    private function buildAdventureSite(World $world, string $key, bool $park): void {
        $this->adventureBuilding = $key;
        $name = $world->getFolderName();
        BuildRunner::start($this, $world, $park ? AdventureSites::PARK : AdventureSites::RESERVE,
            $park ? AdventureSites::park(...) : static fn(int $g): \Generator => AdventureSites::village($name, $g),
            function (bool $ok, string $reason) use ($world, $key, $park): void {
                $this->adventureBuilding = null;
                if (!$ok) {
                    $this->getLogger()->error($key . ": " . $reason);
                    return;
                }
                $y = $world->getSpawnLocation()->getFloorY();
                $signs = true;
                foreach (AdventureSites::BOARDS as $ride => [$x, $z, $label]) {
                    if ($park === ($ride !== "cave")) {
                        $signs = Wayfinding::placeSign($world, $x, $y, $z, $label, "Tocá para subir") && $signs;
                    }
                }
                if (!$park) {
                    $signs = Wayfinding::placeSign($world, 177, $y, 1, "Aldea", "Cueva al este") && $signs;
                }
                $world->save(true);
                if ($signs) {
                    $this->db?->setMeta($key, "ready");
                    $this->getLogger()->info($key . ": listo");
                } else {
                    $this->getLogger()->error($key . ": no se pudieron colocar todos los carteles");
                }
            }, 900);
    }

    private function interactAdventureSite(Player $player, Position $position): bool {
        $world = $position->getWorld();
        $name = $world->getFolderName();
        $y = $world->getSpawnLocation()->getFloorY();
        if ($position->getFloorY() !== $y) {
            return false;
        }
        $x = $position->getFloorX();
        $z = $position->getFloorZ();
        $village = $this->db?->getMeta("village:v1:" . $name) === "ready";
        if ($village && ($x === 201 || $x === 216) && $z === 2) {
            $lever = $world->getBlock($position);
            if (!$lever instanceof \pocketmine\block\Lever) {
                return false;
            }
            $lit = !$lever->isActivated();
            foreach ([201, 216] as $switchX) {
                $world->setBlockAt($switchX, $y, 2, (clone $lever)->setActivated($lit));
            }
            foreach (AdventureSites::CAVE_LIGHTS as [$lampX, $lampZ]) {
                $world->setBlockAt($lampX, $y + 4, $lampZ, VanillaBlocks::REDSTONE_LAMP()->setLit($lit));
            }
            $player->sendTip($lit ? "Luces de la cueva encendidas" : "Luces de la cueva apagadas");
            return true;
        }
        if (!$world->getTile($position) instanceof Sign) {
            return false;
        }
        foreach (AdventureSites::BOARDS as $ride => [$boardX, $boardZ]) {
            if ($x === $boardX && $z === $boardZ && ($ride === "cave" ? $village
                : ($name === "buenos_aires" && $this->db?->getMeta("park:v1") === "ready"))) {
                $this->rides->start($player, $ride);
                return true;
            }
        }
        return false;
    }

    private function refreshCastle(): void {
        if ($this->db === null || $this->castleBuilding || $this->db->getMeta(Castle::META) === "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(Castle::WORLD);
        if ($world === null) {
            return;
        }
        $this->castleBuilding = true;
        $this->getLogger()->info("El Castillo y las Minas: empezando la construcción");
        BuildRunner::start($this, $world, Castle::BOUNDS, Castle::ops(...),
            function (bool $ok, string $reason) use ($world): void {
                $this->castleBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("El Castillo: " . $reason);
                    return;
                }
                $ground = $world->getHighestBlockAt(Castle::SPAWN[0], Castle::SPAWN[1]) ?? 63;
                $world->setSpawnLocation(new Vector3(Castle::SPAWN[0] + 0.5, $ground + 1, Castle::SPAWN[1] + 0.5));
                foreach (Castle::SIGNS as [$x, $dy, $z, $title, $detail]) {
                    if (!Wayfinding::placeSign($world, $x, $ground + 1 + $dy, $z, $title, $detail)) {
                        $this->getLogger()->warning("El Castillo: no pude poner el cartel de " . $title);
                    }
                }
                $world->save(true);
                $this->db?->setMeta(Castle::META, "ready");
                $this->getLogger()->info("El Castillo y las Minas: listo (" . $reason . ")");
            }, 2500);
    }

    private function refreshCastleGate(): void {
        if ($this->db === null || $this->castleGateBuilding || $this->db->getMeta(Castle::HUB_META) === "ready"
            || $this->db->getMeta("built:hub") === null) {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName("hub");
        if ($world === null) {
            return;
        }
        $this->castleGateBuilding = true;
        BuildRunner::start($this, $world, Castle::HUB_BOUNDS, Castle::hubGateOps(...),
            function (bool $ok, string $reason) use ($world): void {
                $this->castleGateBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("Puerta del castillo en el HUB: " . $reason);
                    return;
                }
                $y = $world->getSpawnLocation()->getFloorY();
                foreach (Castle::HUB_SIGNS as [$x, $z, $title, $detail]) {
                    if (!Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                        $this->getLogger()->warning("Puerta del castillo: no pude poner el cartel en " . $x . "," . $z);
                    }
                }
                $world->save(true);
                $this->db?->setMeta(Castle::HUB_META, "ready");
                $this->getLogger()->info("Puerta del castillo en el HUB: lista (" . $reason . ")");
            }, 2500);
    }

    /** Centro de Buenos Aires completo: se arma una sola vez, cuando todo lo demás del mundo ya está. */
    private function refreshBuenosAiresCity(): void {
        $name = BuenosAiresCity::WORLD;
        if ($this->db === null || $this->cityBuilding || $this->db->getMeta(BuenosAiresCity::META) === "ready"
            || $this->db->getMeta("night-lighting:v1:" . $name) === null
            || $this->db->getMeta("interiors:v1:" . $name) === null
            || (isset($this->layout[$name]["circuit"]) && $this->db->getMeta("circuit:v1:" . $name) === null)) {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName($name);
        if ($world === null) {
            return;
        }
        $this->cityBuilding = true;
        // Los carteles que ya están (paradas, exhibiciones, circuito) no se pisan.
        $ops = static function (int $g) use ($world): \Generator {
            foreach (BuenosAiresCity::ops($g) as $op) {
                if ($world->getBlockAt($op[0], $op[1], $op[2]) instanceof \pocketmine\block\BaseSign) {
                    continue;
                }
                yield $op;
            }
        };
        BuildRunner::start($this, $world, BuenosAiresCity::BOUNDS, $ops,
            function (bool $ok, string $reason) use ($world): void {
                $this->cityBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("Centro de Buenos Aires: " . $reason);
                    return;
                }
                $y = $world->getSpawnLocation()->getFloorY();
                $placed = 0;
                $signs = BuenosAiresCity::signs();
                foreach ($signs as [$x, $z, $title, $detail]) {
                    if (Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                        $placed++;
                    } else {
                        $this->getLogger()->warning("Centro de Buenos Aires: no pude poner el cartel de " . $title);
                    }
                }
                $world->save(true);
                $this->db?->setMeta(BuenosAiresCity::META, "ready");
                $this->getLogger()->info("Centro de Buenos Aires: listo, " . $placed . "/" . count($signs) . " carteles (" . $reason . ")");
            }, 2500);
    }

    /** Segunda tanda de Buenos Aires: Corrientes completa y los bosques de Palermo con el Planetario. */
    private function refreshBaSegundaTanda(): void {
        $name = BaSegundaTanda::WORLD;
        if ($this->db === null || $this->city2Building || $this->db->getMeta(BaSegundaTanda::META) === "ready"
            || $this->db->getMeta(BuenosAiresCity::META) !== "ready" || $this->db->getMeta("corrientes:v1") === null) {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName($name);
        if ($world === null) {
            return;
        }
        $this->city2Building = true;
        // Los carteles de afuera de la zona que se rehace no se pisan; los de la Corrientes vieja, sí.
        [$cx1, $cz1, $cx2, $cz2] = BaSegundaTanda::CLEAR;
        $ops = static function (int $g) use ($world, $cx1, $cz1, $cx2, $cz2): \Generator {
            foreach (BaSegundaTanda::ops($g) as $op) {
                [$x, $y, $z] = $op;
                $inside = $x >= $cx1 && $x <= $cx2 && $z >= $cz1 && $z <= $cz2;
                if (!$inside && $world->getBlockAt($x, $y, $z) instanceof \pocketmine\block\BaseSign) {
                    continue;
                }
                yield $op;
            }
        };
        foreach ($this->pedestrians as $key => $walker) {
            if (str_starts_with($key, "corrientes:")) {
                $walker->flagForDespawn();
                unset($this->pedestrians[$key]);
            }
        }
        BuildRunner::start($this, $world, BaSegundaTanda::BOUNDS, $ops,
            function (bool $ok, string $reason) use ($world): void {
                $this->city2Building = false;
                if (!$ok) {
                    $this->getLogger()->error("Corrientes y Planetario: " . $reason);
                    return;
                }
                $y = $world->getSpawnLocation()->getFloorY();
                $placed = 0;
                $signs = BaSegundaTanda::signs($y - 1);
                foreach ($signs as [$x, $z, $title, $detail]) {
                    if (Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                        $placed++;
                    } else {
                        $this->getLogger()->warning("Corrientes y Planetario: no pude poner el cartel de " . $title);
                    }
                }
                $world->save(true);
                $this->db?->setMeta(BaSegundaTanda::META, "ready");
                $this->getLogger()->info("Corrientes y Planetario: listo, " . $placed . "/" . count($signs) . " carteles (" . $reason . ")");
                $this->refreshBaStaff(true);
            }, 2500);
    }

    /** Mozos, acomodadores, libreros y la guía del Planetario. */
    private function refreshBaStaff(bool $load = false): void {
        if ($this->db?->getMeta(BaSegundaTanda::META) !== "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(BaSegundaTanda::WORLD);
        if ($world === null) {
            return;
        }
        $air = VanillaBlocks::AIR()->getTypeId();
        $g = $world->getSpawnLocation()->getFloorY() - 1;
        $spawned = 0;
        foreach (BaSegundaTanda::staff($g) as [$id, $x, $y, $z, $yaw, $name, $uniform, $kind]) {
            $key = "ba2:" . $id;
            if (isset($this->guides[$key]) && !$this->guides[$key]->isClosed()) {
                continue;
            }
            if ($load) {
                $world->loadChunk($x >> 4, $z >> 4);
            }
            if (!$world->isChunkLoaded($x >> 4, $z >> 4)
                || !$world->getBlockAt($x, $y - 1, $z)->isSolid()
                || $world->getBlockAt($x, $y, $z)->getTypeId() !== $air
                || $world->getBlockAt($x, $y + 1, $z)->getTypeId() !== $air) {
                continue;
            }
            $guide = new Guide(new Location($x + 0.5, $y, $z + 0.5, $world, $yaw, 0), $key, $name, $uniform,
                static function (Player $player) use ($kind, $name): void {
                    BaStaffTalk::open($player, $kind, $name);
                });
            $this->guides[$key] = $guide;
            $guide->spawnToAll();
            $spawned++;
        }
        if ($spawned > 0) {
            $this->getLogger()->info("Personal de Corrientes y el Planetario: " . $spawned . " en su puesto");
        }
    }

    /** Las Catacumbas: la mazmorra para pelear, debajo de las mazmorras del castillo. */
    private function refreshCatacumbas(): void {
        if ($this->db === null || $this->catacumbasBuilding || $this->castleBuilding
            || $this->db->getMeta(Castle::META) !== "ready" || $this->db->getMeta(Catacumbas::META) === "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(Catacumbas::WORLD);
        if ($world === null) {
            return;
        }
        $this->catacumbasBuilding = true;
        $this->getLogger()->info("Catacumbas: empezando la construcción");
        BuildRunner::start($this, $world, Catacumbas::BOUNDS, static fn(int $g): \Generator => Catacumbas::ops($g),
            function (bool $ok, string $reason) use ($world): void {
                $this->catacumbasBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("Catacumbas: " . $reason);
                    return;
                }
                $g = $world->getSpawnLocation()->getFloorY() - 1;
                $placed = 0;
                $signs = Catacumbas::signs($g);
                foreach ($signs as [$x, $y, $z, $title, $detail]) {
                    if (Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                        $placed++;
                    } else {
                        $this->getLogger()->warning("Catacumbas: no pude poner el cartel de " . $title);
                    }
                }
                $world->save(true);
                $this->db?->setMeta(Catacumbas::META, "ready");
                $this->getLogger()->info("Catacumbas: listo, " . $placed . "/" . count($signs) . " carteles (" . $reason . ")");
                $this->refreshCatacumbasStaff(true);
            }, 2500);
    }

    /** El armero de las Catacumbas, que te equipa antes de pelear. */
    private function refreshCatacumbasStaff(bool $load = false): void {
        $key = "cat:armero";
        if ($this->db?->getMeta(Catacumbas::META) !== "ready" || (isset($this->guides[$key]) && !$this->guides[$key]->isClosed())) {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(Catacumbas::WORLD);
        if ($world === null) {
            return;
        }
        [$x, $z, $yaw] = Catacumbas::ARMERO;
        $y = Catacumbas::floor($world->getSpawnLocation()->getFloorY() - 1) + 1;
        if ($load) {
            $world->loadChunk($x >> 4, $z >> 4);
        }
        if (!$world->isChunkLoaded($x >> 4, $z >> 4)) {
            return;
        }
        $guide = new Guide(new Location($x + 0.5, $y, $z + 0.5, $world, $yaw, 0), $key, "Armero", "5a5a5a",
            function (Player $player): void {
                $this->catacumbas?->armero($player);
            });
        $this->guides[$key] = $guide;
        $guide->spawnToAll();
        $this->getLogger()->info("Catacumbas: el armero está en su puesto");
    }

    /** Ciudades completas de las provincias (Córdoba: sierras, centro, Carlos Paz y las Grutas de Ongamira). */
    private function refreshProvinceCities(): void {
        if ($this->db === null || $this->provinceBuilding !== null) {
            return;
        }
        foreach (self::PROVINCE_CITIES as $city) {
            $name = $city::WORLD;
            if ($this->db->getMeta($city::META) === "ready" || $this->db->getMeta("built:" . $name) === null
                || $this->db->getMeta("night-lighting:v1:" . $name) === null
                || $this->db->getMeta("interiors:v1:" . $name) === null
                || (isset($this->layout[$name]["circuit"]) && $this->db->getMeta("circuit:v1:" . $name) === null)) {
                continue;
            }
            $world = $this->getServer()->getWorldManager()->getWorldByName($name);
            if ($world === null) {
                continue;
            }
            $this->provinceBuilding = $name;
            $this->getLogger()->info($city::NAME . " completa: empezando la construcción");
            // Los carteles que ya están (exhibiciones, circuito) no se pisan.
            $ops = static function (int $g) use ($world, $city): \Generator {
                foreach ($city::ops($g) as $op) {
                    if ($world->getBlockAt($op[0], $op[1], $op[2]) instanceof \pocketmine\block\BaseSign) {
                        continue;
                    }
                    yield $op;
                }
            };
            BuildRunner::start($this, $world, $city::BOUNDS, $ops,
                function (bool $ok, string $reason) use ($world, $city): void {
                    $this->provinceBuilding = null;
                    if (!$ok) {
                        $this->getLogger()->error($city::NAME . " completa: " . $reason);
                        return;
                    }
                    $y = $world->getSpawnLocation()->getFloorY();
                    $placed = 0;
                    $total = 0;
                    $signs = [];
                    foreach ($city::signs() as [$x, $z, $title, $detail]) {
                        $signs[] = [$x, $y, $z, $title, $detail];
                    }
                    foreach ($city::dungeon()::signs($y - 1) as $s) {
                        $signs[] = array_slice($s, 0, 5);
                    }
                    foreach ($signs as [$x, $sy, $z, $title, $detail]) {
                        $total++;
                        if (Wayfinding::placeSign($world, $x, $sy, $z, $title, $detail)) {
                            $placed++;
                        } else {
                            $this->getLogger()->warning($city::NAME . " completa: no pude poner el cartel de " . $title);
                        }
                    }
                    $world->save(true);
                    $this->db?->setMeta($city::META, "ready");
                    $this->getLogger()->info($city::NAME . " completa: listo, " . $placed . "/" . $total . " carteles (" . $reason . ")");
                    $this->refreshProvinceStaff(true);
                }, 2500);
            return;
        }
    }

    /** Guías, vendedores y el armero de cada provincia completa. */
    private function refreshProvinceStaff(bool $load = false): void {
        foreach (self::PROVINCE_CITIES as $city) {
            if ($this->db?->getMeta($city::META) !== "ready") {
                continue;
            }
            $world = $this->getServer()->getWorldManager()->getWorldByName($city::WORLD);
            if ($world === null) {
                continue;
            }
            $air = VanillaBlocks::AIR()->getTypeId();
            $g = $world->getSpawnLocation()->getFloorY() - 1;
            $plan = $city::dungeon();
            $game = $this->provinceDungeons[$city::WORLD] ?? null;
            [$ax, $az, $ayaw] = $plan::ARMERO;
            $staff = $city::staff($g);
            $staff[] = ["armero", $ax, $plan::floor($g) + 1, $az, $ayaw, $plan::ARMERO_NAME, "8b5a2b", ""];
            $spawned = 0;
            foreach ($staff as [$id, $x, $y, $z, $yaw, $name, $uniform, $kind]) {
                $key = $city::WORLD . ":" . $id;
                if (isset($this->guides[$key]) && !$this->guides[$key]->isClosed()) {
                    continue;
                }
                if ($load) {
                    $world->loadChunk($x >> 4, $z >> 4);
                }
                if (!$world->isChunkLoaded($x >> 4, $z >> 4)
                    || !$world->getBlockAt($x, $y - 1, $z)->isSolid()
                    || $world->getBlockAt($x, $y, $z)->getTypeId() !== $air
                    || $world->getBlockAt($x, $y + 1, $z)->getTypeId() !== $air) {
                    continue;
                }
                $talk = $kind === ""
                    ? static function (Player $player) use ($game): void {
                        $game?->armero($player);
                    }
                    : static function (Player $player) use ($city, $kind, $name): void {
                        $city::talk($player, $kind, $name);
                    };
                $guide = new Guide(new Location($x + 0.5, $y, $z + 0.5, $world, $yaw, 0), $key, $name, $uniform, $talk);
                $this->guides[$key] = $guide;
                $guide->spawnToAll();
                $spawned++;
            }
            if ($spawned > 0) {
                $this->getLogger()->info($city::NAME . " completa: " . $spawned . " personajes en su puesto");
            }
        }
    }

    /** Al salir de una mazmorra de provincia, quedás en la puerta, afuera de la cueva. */
    private function leaveProvinceDungeon(Player $player, string $plan): void {
        $world = $this->getServer()->getWorldManager()->getWorldByName($plan::WORLD);
        if ($world === null) {
            $this->teleportToHub($player);
            return;
        }
        [$x, $z, $yaw] = $plan::OUTSIDE;
        $y = $world->getSpawnLocation()->getFloorY();
        $player->teleport(new Location($x + 0.5, $y, $z + 0.5, $world, $yaw, 0));
    }

    /** El Reloj Cucú de Carlos Paz: marca la hora de Argentina y el pájaro sale cada 5 minutos. */
    private function tickCucu(): void {
        if ($this->db?->getMeta(CordobaCiudad::META) !== "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(CordobaCiudad::WORLD);
        [$cx, , $cz] = CarlosPaz::CLOCK;
        if ($world === null || !$world->isChunkLoaded($cx >> 4, $cz >> 4)) {
            $this->cucuMinute = "";
            return;
        }
        $g = $world->getSpawnLocation()->getFloorY() - 1;
        $now = CordobaTalk::argentinaTime();
        $h = (int) $now->format("G");
        $m = (int) $now->format("i");
        $tick = $this->getServer()->getTick();
        if ($this->cucuHideAt > 0 && $tick >= $this->cucuHideAt) {
            $this->cucuHideAt = 0;
            foreach (CarlosPaz::bird($g, false) as [$x, $y, $z, $b]) {
                $world->setBlockAt($x, $y, $z, $b);
            }
        }
        $key = $h . ":" . $m;
        if ($key === $this->cucuMinute) {
            return;
        }
        $first = $this->cucuMinute === "";
        $this->cucuMinute = $key;
        $this->drawClock($world, $g, $h, $m);
        if ($first || $m % 5 !== 0) {
            return;
        }
        foreach (CarlosPaz::bird($g, true) as [$x, $y, $z, $b]) {
            $world->setBlockAt($x, $y, $z, $b);
        }
        $this->cucuHideAt = $tick + 80;
        $times = $m === 0 ? (($h % 12) === 0 ? 12 : $h % 12) : 1;
        [$bx, $by, $bz] = CarlosPaz::BIRD;
        $center = new Vector3($bx - 1, $g + $by, $bz);
        foreach ($world->getPlayers() as $player) {
            if ($player->getPosition()->distance($center) > 40) {
                continue;
            }
            $player->sendTip(TF::YELLOW . str_repeat("¡Cucú! ", min($times, 12)));
            for ($i = 0; $i < min($times, 3); $i++) {
                $world->addSound($center, new \pocketmine\world\sound\NoteSound(\pocketmine\world\sound\NoteInstrument::FLUTE(), 19 - $i * 4), [$player]);
            }
        }
    }

    private function drawClock(World $world, int $g, int $h, int $m): void {
        foreach (CarlosPaz::hands($g, $h, $m) as [$x, $y, $z, $b]) {
            $world->setBlockAt($x, $y, $z, $b);
        }
    }

    /** La Isla de los Desafíos: se arma una sola vez. */
    private function refreshIsla(): void {
        if ($this->db === null || $this->islaBuilding || $this->db->getMeta(IslaDesafios::META) === "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(IslaDesafios::WORLD);
        if ($world === null) {
            return;
        }
        $this->islaBuilding = true;
        $this->getLogger()->info("La Isla de los Desafíos: empezando la construcción");
        BuildRunner::start($this, $world, IslaDesafios::BOUNDS, IslaDesafios::ops(...),
            function (bool $ok, string $reason) use ($world): void {
                $this->islaBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("La Isla de los Desafíos: " . $reason);
                    return;
                }
                // el piso de la plaza (dos pasos al norte del punto de llegada, donde no hay nada encima)
                $ground = $world->getHighestBlockAt(IslaDesafios::SPAWN[0], IslaDesafios::SPAWN[1] - 2) ?? 63;
                $world->setSpawnLocation(new Vector3(IslaDesafios::SPAWN[0] + 0.5, $ground + 1, IslaDesafios::SPAWN[1] + 0.5));
                $signs = [];
                foreach (IslaDesafios::SIGNS as [$x, $dy, $z, $title, $detail]) {
                    $signs[] = [$x, $ground + 1 + $dy, $z, $title, $detail];
                }
                foreach (ColiseoZombis::signs($ground) as $s) {
                    $signs[] = array_slice($s, 0, 5);
                }
                $placed = 0;
                foreach ($signs as [$x, $y, $z, $title, $detail]) {
                    if (Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                        $placed++;
                    } else {
                        $this->getLogger()->warning("La Isla de los Desafíos: no pude poner el cartel de " . $title . " en " . $x . "," . $z);
                    }
                }
                $world->save(true);
                $this->db?->setMeta(IslaDesafios::META, "ready");
                $this->getLogger()->info("La Isla de los Desafíos: lista, " . $placed . "/" . count($signs) . " carteles (" . $reason . ")");
                $this->refreshIslaStaff(true);
            }, 2500);
    }

    private function refreshIslaGate(): void {
        if ($this->db === null || $this->islaGateBuilding || $this->db->getMeta(IslaDesafios::HUB_META) === "ready"
            || $this->db->getMeta("built:hub") === null) {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName("hub");
        if ($world === null) {
            return;
        }
        $this->islaGateBuilding = true;
        BuildRunner::start($this, $world, IslaDesafios::HUB_BOUNDS, IslaDesafios::hubGateOps(...),
            function (bool $ok, string $reason) use ($world): void {
                $this->islaGateBuilding = false;
                if (!$ok) {
                    $this->getLogger()->error("Portal de la isla en el HUB: " . $reason);
                    return;
                }
                $y = $world->getSpawnLocation()->getFloorY();
                foreach (IslaDesafios::HUB_SIGNS as [$x, $z, $title, $detail]) {
                    if (!Wayfinding::placeSign($world, $x, $y, $z, $title, $detail)) {
                        $this->getLogger()->warning("Portal de la isla: no pude poner el cartel en " . $x . "," . $z);
                    }
                }
                $world->save(true);
                $this->db?->setMeta(IslaDesafios::HUB_META, "ready");
                $this->getLogger()->info("Portal de la isla en el HUB: listo (" . $reason . ")");
            }, 2500);
    }

    /** Rulo, el presentador, en el escenario; y el Entrenador del Coliseo. */
    private function refreshIslaStaff(bool $load = false): void {
        if ($this->db?->getMeta(IslaDesafios::META) !== "ready") {
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName(IslaDesafios::WORLD);
        if ($world === null) {
            return;
        }
        $air = VanillaBlocks::AIR()->getTypeId();
        $g = $world->getSpawnLocation()->getFloorY() - 1;
        $game = $this->provinceDungeons[IslaDesafios::WORLD] ?? null;
        [$ax, $az, $ayaw] = ColiseoZombis::ARMERO;
        [$rx, $ry, $rz, $ryaw] = IslaDesafios::PRESENTER;
        $show = $this->show;
        $staff = [
            ["rulo", $rx, $g + $ry, $rz, $ryaw, "Rulo, el presentador", "e53935",
                static function (Player $player) use ($show): void {
                    $show?->showHelp($player);
                }],
            ["entrenador", $ax, ColiseoZombis::floor($g) + 1, $az, $ayaw, ColiseoZombis::ARMERO_NAME, "8b5a2b",
                static function (Player $player) use ($game): void {
                    $game?->armero($player);
                }],
        ];
        $spawned = 0;
        foreach ($staff as [$id, $x, $y, $z, $yaw, $name, $uniform, $talk]) {
            $key = IslaDesafios::WORLD . ":" . $id;
            if (isset($this->guides[$key]) && !$this->guides[$key]->isClosed()) {
                continue;
            }
            if ($load) {
                $world->loadChunk($x >> 4, $z >> 4);
            }
            if (!$world->isChunkLoaded($x >> 4, $z >> 4)
                || !$world->getBlockAt($x, $y - 1, $z)->isSolid()
                || $world->getBlockAt($x, $y, $z)->getTypeId() !== $air
                || $world->getBlockAt($x, $y + 1, $z)->getTypeId() !== $air) {
                continue;
            }
            $guide = new Guide(new Location($x + 0.5, $y, $z + 0.5, $world, $yaw, 0), $key, $name, $uniform, $talk);
            $this->guides[$key] = $guide;
            $guide->spawnToAll();
            $spawned++;
        }
        if ($spawned > 0) {
            $this->getLogger()->info("La Isla de los Desafíos: " . $spawned . " personajes en su puesto");
        }
    }

    public function teleportToIsla(Player $player): void {
        $world = $this->getServer()->getWorldManager()->getWorldByName(IslaDesafios::WORLD);
        if ($world === null || $this->db?->getMeta(IslaDesafios::META) !== "ready") {
            $player->sendMessage(TF::YELLOW . "La Isla de los Desafíos todavía se está construyendo. Probá de nuevo en un ratito.");
            return;
        }
        $spawn = $world->getSpawnLocation();
        if (!$player->teleport(new Location($spawn->x, $spawn->y, $spawn->z, $world, 180, 0))) {
            $player->sendMessage(TF::YELLOW . "No pudiste viajar en este momento.");
            return;
        }
        $this->applyMode($player);
        $this->portals?->mark($player, microtime(true));
        $medals = $this->show?->medalCount($player) ?? 0;
        $player->sendTitle(TF::GOLD . "Isla de los Desafíos", TF::WHITE . "6 pruebas · 6 medallas · 1 bóveda", 10, 70, 20);
        $player->sendMessage(TF::GOLD . "¡Bienvenido a la Isla de los Desafíos!" . TF::RESET
            . " Ganá las 6 pruebas para abrir la Bóveda del Millón. Tenés " . $medals . " de 6 medallas. Hablá con Rulo en el escenario si querés saber cómo se juega.");
    }

    public function teleportToCastle(Player $player): void {
        $world = $this->getServer()->getWorldManager()->getWorldByName(Castle::WORLD);
        if ($world === null || $this->db?->getMeta(Castle::META) !== "ready") {
            $player->sendMessage(TF::YELLOW . "El castillo todavía se está construyendo. Probá de nuevo en un ratito.");
            return;
        }
        $spawn = $world->getSpawnLocation();
        if (!$player->teleport(new Location($spawn->x, $spawn->y, $spawn->z, $world, 180, 0))) {
            $player->sendMessage(TF::YELLOW . "No pudiste viajar en este momento.");
            return;
        }
        $this->applyMode($player);
        $this->portals?->mark($player, microtime(true));
        $this->challenges?->record($player, "castillo");
        $player->sendMessage(TF::GOLD . "El Castillo y las Minas" . TF::RESET . " · Cruzá el puente, subí a las torres y bajá a las minas por la escalera del patio.");
        if ($this->db?->getMeta(Catacumbas::META) === "ready") {
            $player->sendMessage(TF::RED . "¿Te animás a pelear?" . TF::RESET . " En el fondo de las mazmorras hay una escalera que baja a las Catacumbas.");
        }
    }

    private function interactCastle(Player $player, Position $position, Sign $tile): bool {
        if ($this->db?->getMeta(Castle::META) !== "ready") {
            return false;
        }
        $world = $position->getWorld();
        $ground = $world->getSpawnLocation()->getFloorY() - 1;
        foreach (Castle::SIGNS as [$x, $dy, $z, $title, $detail, $action]) {
            if ($action === "" || $position->getFloorX() !== $x || $position->getFloorZ() !== $z
                || $position->getFloorY() !== $ground + 1 + $dy
                || $tile->getText()->getLines() !== Wayfinding::signLines($title, $detail)) {
                continue;
            }
            match ($action) {
                "hub" => $this->teleportToHub($player),
                "ride" => $this->rides->start($player, Castle::RIDE),
                "treasure" => $this->claimCastleTreasure($player),
            };
            return true;
        }
        return false;
    }

    private function claimCastleTreasure(Player $player): void {
        $id = PlayerId::of($player);
        $paid = $this->db?->award($id, Castle::TREASURE_REWARD, "Tesoro del Rey", "castle:treasure") ?? false;
        if ($paid) {
            $player->sendMessage(TF::GOLD . "¡Encontraste el Tesoro del Rey! +" . Castle::TREASURE_REWARD . " monedas.");
            $this->celebrateDiscovery($player);
        } else {
            $player->sendTip("Este tesoro ya lo encontraste. ¡Buscá más aventuras!");
        }
    }

    private function openAmusementPark(Player $player): void {
        $world = $this->getServer()->getWorldManager()->getWorldByName("buenos_aires");
        if ($world === null || $this->db?->getMeta("park:v1") !== "ready") {
            $player->sendMessage("El parque todavía se está preparando.");
            return;
        }
        if ($player->teleport(new Location(227.5, $world->getSpawnLocation()->getFloorY(), 17.5, $world, 0, 0))) {
            $this->applyMode($player);
            $this->recordProvinceVisit($player, "buenos_aires");
            $player->sendMessage("Parque de diversiones · Tocá el cartel del juego para subir.");
        }
    }

    private function refreshNightLighting(): void {
        if ($this->db === null || $this->nightLightingBuilding || $this->corrientesBuilding
            || $this->db->getMeta("corrientes:v1") === null) {
            return;
        }
        foreach (NightLighting::BOUNDS as $name => $bounds) {
            if ($this->db->getMeta("built:" . $name) === null || $this->db->getMeta("night-lighting:v1:" . $name) !== null
                || ($name !== "hub" && $this->db->getMeta("architectural-detail:v1:" . $name) !== "ready")) {
                continue;
            }
            $world = $this->getServer()->getWorldManager()->getWorldByName($name);
            if ($world === null) {
                continue;
            }
            $this->nightLightingBuilding = true;
            BuildRunner::start($this, $world, $bounds, static fn(int $g): \Generator => NightLighting::ops($name, $g),
                function (bool $ok, string $reason) use ($name): void {
                    $this->nightLightingBuilding = false;
                    if (!$ok) {
                        $this->getLogger()->error("Iluminación de " . $name . ": " . $reason);
                        return;
                    }
                    $this->db?->setMeta("night-lighting:v1:" . $name, "ready");
                    $this->getLogger()->info("Iluminación de " . $name . ": lista");
                }, 300);
            return;
        }
    }

    private function isAtExhibit(Position $position, array $exhibit): bool {
        $ground = $position->getWorld()->getSpawnLocation()->getFloorY() - 1;
        return $position->getFloorX() === $exhibit["x"] && $position->getFloorZ() === $exhibit["z"]
            && $position->getFloorY() === $ground + $exhibit["height"];
    }

    private function showExhibit(Player $player, string $worldName, array $exhibit): void {
        $question = $exhibit["fact"] . "\n\n" . $exhibit["question"];
        $options = array_merge($exhibit["options"], ["Cerrar"]);
        $player->sendForm(new SimpleForm($exhibit["title"], $question, $options,
            function (Player $p, int $choice) use ($worldName, $exhibit): void {
                $position = $p->getPosition();
                $floor = $position->getWorld()->getSpawnLocation()->getFloorY() - 1;
                $plaque = new Vector3($exhibit["x"] + 0.5, $floor + $exhibit["height"], $exhibit["z"] + 0.5);
                if ($position->getWorld()->getFolderName() !== $worldName || $position->distanceSquared($plaque) > 36
                    || !isset($exhibit["options"][$choice]) || $this->db === null) {
                    return;
                }
                if ($choice !== $exhibit["answer"]) {
                    $this->infoForm($p, "Probá otra vez", [$exhibit["fact"], "Tocá el cartel para volver a intentar."]);
                    return;
                }
                $id = PlayerId::of($p);
                $ref = "exhibit:" . $worldName . ":" . $exhibit["id"];
                $paid = $this->db->award($id, 12, $exhibit["title"], $ref);
                $this->db->finishQuest($id, $ref);
                if ($paid) {
                    $this->celebrateDiscovery($p);
                }
                $this->infoForm($p, "¡Descubrimiento registrado!", [$exhibit["title"],
                    $paid ? "Ganaste 12 monedas. Tu visita quedó en el pasaporte." : "Ya registraste esta exposición."]);
            }));
    }

    private function celebrateDiscovery(Player $player): void {
        $center = $player->getPosition();
        $blue = new DustParticle(new Color(116, 199, 244));
        $white = new DustParticle(new Color(255, 246, 209));
        for ($i = 0; $i < 12; $i++) {
            $angle = $i * M_PI / 6;
            $center->getWorld()->addParticle($center->add(cos($angle), 1.3, sin($angle)), $i % 2 === 0 ? $blue : $white, [$player]);
        }
    }

    private function openKiosk(Player $player, string $id): void {
        match ($id) {
            "pasaporte" => $this->infoForm($player, "Tu pasaporte", $this->passportLines($player)),
            "tienda"    => $this->openShop($player),
            "logros"    => $this->infoForm($player, "Tus logros", $this->achievementLines($player)),
            default     => $this->infoForm($player, "Guía de ArgentinaCraft", [
                "Caminá por los portales para viajar. Cada provincia tiene un portal de vuelta.",
                "Seguí los senderos y leé los carteles para encontrar los lugares turísticos.",
                "Usá /misiones para ver tu próximo objetivo y /pasaporte para ver tu progreso.",
                "Con /hub podés volver a la plaza en cualquier momento.",
            ]),
        };
    }

    // ---------------------------------------------------------------- portales

    private function checkPortal(Player $player, Position $position): void {
        if ($this->portals === null) {
            return;
        }
        $world = $position->getWorld();
        $groundY = $world->getSpawnLocation()->getFloorY() - 1;
        $portal = $this->portals->portalAt($world->getFolderName(), $position->x, $position->y, $position->z, $groundY);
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
        } elseif ($portal["dest"] === Castle::WORLD) {
            $this->teleportToCastle($player);
        } elseif ($portal["dest"] === IslaDesafios::WORLD) {
            $this->teleportToIsla($player);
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
        if (!$player->teleport($world->getSpawnLocation())) {
            $player->sendMessage(TF::YELLOW . "No pudiste viajar en este momento.");
            return;
        }
        $this->applyMode($player);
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
        if (!$player->teleport($world->getSpawnLocation())) {
            $player->sendMessage(TF::YELLOW . "No pudiste viajar en este momento.");
            return;
        }
        $this->applyMode($player);
        $this->portals->mark($player, microtime(true));
        $player->sendMessage($color . "Llegaste a " . $nombre . ". " . TF::WHITE . $desc);

        $this->recordProvinceVisit($player, $province);
    }

    private function recordProvinceVisit(Player $player, string $province): void {
        if (!isset(self::PROVINCES[$province])) {
            return;
        }
        $this->challenges?->record($player, "provincia", 1, $province);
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
        if ($key === "la_bombonera" && $this->db?->getMeta("bombonera:v1") !== "ready") {
            $player->sendMessage(TF::YELLOW . "El estadio todavía se está construyendo.");
            return;
        }
        if ($this->db?->getMeta("la-boca:v1") !== "ready") {
            if ($key === "caminito") {
                [$vx, $vz] = [-70, 8];
            } elseif (in_array($key, ["vuelta_de_rocha", "puente_transbordador", "rio_de_la_plata"], true)) {
                $player->sendMessage(TF::YELLOW . "La ribera todavía se está construyendo.");
                return;
            }
        }
        $world->loadChunk($vx >> 4, $vz >> 4);
        $y = $world->getSpawnLocation()->getFloorY();
        $fromWorld = $player->getWorld();
        if (!$player->teleport(new Position($vx + 0.5, $y, $vz + 0.5, $world))) {
            $player->sendMessage(TF::YELLOW . "No pudiste viajar en este momento.");
            return;
        }
        $this->applyMode($player);
        $this->portals?->mark($player, microtime(true));
        $player->sendMessage(TF::AQUA . "Llegaste a " . $lm["name"] . ".");

        if ($world !== $fromWorld) {
            $this->recordProvinceVisit($player, $worldName);
        }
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
        if ($cmd === "acdesafios") {
            // prueba automática: arma los desafíos de hoy para un jugador de prueba y completa uno
            if ($this->challenges === null || $this->db === null) {
                return true;
            }
            $id = "prueba:desafios:" . time();
            $this->db->touchPlayer($id, "Prueba");
            $day = DailyChallenges::today();
            $picked = $this->challenges->pick($id, false, $day);
            [, $goal, , $event, $distinct] = DailyChallenges::POOL[$picked[0]];
            $notes = [];
            for ($i = 0; $i < $goal; $i++) {
                $notes = $this->challenges->advance($id, $event, 1, $distinct ? "x" . $i : "", false, $day);
            }
            $done = array_filter($notes, static fn(array $n): bool => $n[0] === "cumplido");
            $sender->sendMessage("desafios hoy=" . count($picked) . " cumplido=" . count($done));
            return true;
        }
        if ($cmd === "actienda") {
            // prueba automática: arma cada artículo de la tienda sin jugador y hace aparecer cada mascota en el castillo
            return $this->cmdShopProbe($sender, $args[0] ?? "armar");
        }
        if ($cmd === "accatacumbas") {
            // prueba automática: /accatacumbas <sala> <pelear|herir|ganar|estado>
            $game = $this->catacumbas;
            if ($game === null || count($args) !== 2) {
                $sender->sendMessage("Uso: /accatacumbas <cripta|pasillo|aranas|rey> <pelear|herir|ganar|estado>");
                return true;
            }
            $out = match ($args[1]) {
                "pelear" => $game->debugFight($args[0], false),
                "ganar" => $game->debugFight($args[0], true),
                "herir" => $game->debugHurtKing(),
                default => "",
            };
            $game->debugSettle($args[0]);
            $state = [];
            foreach ($game->debugState() as $room => $v) {
                $state[] = $room . "=" . $v;
            }
            $sender->sendMessage("catacumbas " . $out . " | " . implode(" ", $state));
            return true;
        }
        if ($cmd === "acisla") {
            // prueba automática: /acisla <piso COLOR|piso todo|abrir|estado>
            $sender->sendMessage("isla " . ($this->show?->debugCommand($args) ?? "sin juego"));
            return true;
        }
        if ($cmd === "acmazmorra") {
            // prueba automática: /acmazmorra <provincia> <sala> <pelear|herir|ganar|estado>  ;  /acmazmorra cordoba reloj <h> <m>
            if (($args[0] ?? "") === CordobaCiudad::WORLD && ($args[1] ?? "") === "reloj" && count($args) === 4) {
                $world = $this->getServer()->getWorldManager()->getWorldByName(CordobaCiudad::WORLD);
                if ($world === null) {
                    return true;
                }
                [$cx, $cy, $cz] = CarlosPaz::CLOCK;
                $world->loadChunk($cx >> 4, $cz >> 4);
                $g = $world->getSpawnLocation()->getFloorY() - 1;
                $this->drawClock($world, $g, (int) $args[2], (int) $args[3]);
                $name = static fn(int $dy, int $dz): string => $world->getBlockAt($cx - 1, $g + $cy + $dy, $cz + $dz)->getName();
                $sender->sendMessage("reloj centro=" . $name(0, 0) . " arriba=" . $name(3, 0) . " norte=" . $name(0, -2));
                $this->cucuMinute = "";
                return true;
            }
            $game = $this->provinceDungeons[$args[0] ?? ""] ?? null;
            if ($game === null || count($args) !== 3) {
                $sender->sendMessage("Uso: /acmazmorra <" . implode("|", array_keys($this->provinceDungeons)) . "> <sala> <pelear|herir|ganar|estado>");
                return true;
            }
            $out = match ($args[2]) {
                "pelear" => $game->debugFight($args[1], false),
                "ganar" => $game->debugFight($args[1], true),
                "herir" => $game->debugHurtKing(),
                default => "",
            };
            $game->debugSettle($args[1]);
            $state = [];
            foreach ($game->debugState() as $room => $v) {
                $state[] = $room . "=" . $v;
            }
            $sender->sendMessage("mazmorra " . $args[0] . " " . $out . " | " . implode(" ", $state));
            return true;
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
                $this->say($sender, $this->passportLines($sender));
                return true;
            case "monedas":
                $sender->sendMessage(TF::GOLD . "Tenés " . ($this->db?->coins(PlayerId::of($sender)) ?? 0) . " monedas.");
                return true;
            case "logros":
                $this->say($sender, $this->achievementLines($sender));
                return true;
            case "misiones":
                $this->say($sender, $this->questLines($sender));
                return true;
            case "guia":
                $this->talkToGuide($sender);
                return true;
            case "menu":
                $this->openMenu($sender);
                return true;
            case "tienda":
                $this->openShop($sender);
                return true;
            case "libre":
                $this->teleportToFree($sender);
                return true;
            case "castillo":
                $this->teleportToCastle($sender);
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

    /** @param list<string> $lines */
    private function say(Player $player, array $lines): void {
        foreach ($lines as $l) {
            $player->sendMessage($l);
        }
    }

    /** @param list<string> $lines */
    private function infoForm(Player $player, string $title, array $lines): void {
        $text = implode("\n", array_map(fn(string $l): string => $l, $lines));
        $player->sendForm(new SimpleForm($title, $text, ["Cerrar"], function (Player $p, int $i): void {}));
    }

    /** @return list<string> */
    private function passportLines(Player $player): array {
        $id = PlayerId::of($player);
        $stamps = $this->db?->stamps($id) ?? [];
        $lines = [TF::YELLOW . "Pasaporte de " . $player->getName()];
        foreach (self::PROVINCES as $key => [$nombre]) {
            $lines[] = in_array($key, $stamps, true) ? TF::GREEN . "[sello] " . $nombre : TF::GRAY . "[vacío] " . $nombre;
        }
        if ($this->engine !== null) {
            $rewards = $this->engine->passportRewards($id);
            $lines[] = TF::AQUA . "Experiencia turística: " . $rewards["experience"];
            foreach ($rewards["titles"] as $title) {
                $lines[] = TF::GOLD . "Título: " . $title;
            }
            foreach ($rewards["stamps"] as $stamp) {
                $lines[] = TF::GREEN . "Sello turístico: " . match ($stamp) {
                    "obelisco" => "Obelisco",
                    "iguazu" => "Iguazú",
                    default => $stamp,
                };
            }
        }
        $visited = 0;
        $total = 0;
        foreach ($this->layout as $world => $layout) {
            foreach (is_array($layout) ? ($layout["exhibits"] ?? []) : [] as $exhibit) {
                $total++;
                if ($this->db?->questDone($id, "exhibit:" . $world . ":" . $exhibit["id"])) {
                    $visited++;
                }
            }
        }
        foreach (array_keys(self::PROVINCES) as $world) {
            $course = $this->layout[$world]["circuit"] ?? null;
            $best = $this->db?->getMeta("circuit:best:" . $id . ":" . $world);
            if ($course !== null && $best !== null) {
                $lines[] = TF::AQUA . $course["name"] . ": " . Circuit::displayTime((int) $best);
            }
        }
        if ($this->db?->questDone($id, "circuit:all")) {
            $lines[] = TF::GOLD . "Título: Explorador de circuitos";
        }
        $penalties = $this->db?->getMeta("penalty:best:" . $id);
        if ($penalties !== null) {
            $lines[] = TF::AQUA . "Penales en La Bombonera: " . $penalties . "/15";
        }
        $lines[] = TF::AQUA . "Exposiciones: " . $visited . " de " . $total;
        $lines[] = TF::GOLD . "Monedas: " . ($this->db?->coins($id) ?? 0);
        return $lines;
    }

    /** @return list<string> */
    private function achievementLines(Player $player): array {
        if ($this->catalog === null || $this->db === null) {
            return [];
        }
        $mine = $this->db->achievements(PlayerId::of($player));
        $all = $this->catalog->achievements();
        $lines = [TF::GOLD . "Logros: " . count($mine) . " de " . count($all)];
        foreach ($all as $id => $a) {
            $name = $this->engine?->cleanText((string) $a["name"]) ?? $id;
            if (in_array($id, $mine, true)) {
                $lines[] = TF::GREEN . "[listo] " . $name;
            } elseif (empty($a["hidden"])) {
                $lines[] = TF::GRAY . "[ ] " . $name . ": " . $a["description"];
            }
        }
        return $lines;
    }

    /** @return list<string> */
    private function questLines(Player $player): array {
        if ($this->engine === null || $this->catalog === null) {
            return [];
        }
        $id = PlayerId::of($player);
        $lines = [TF::GOLD . "Tus misiones:"];
        $any = false;
        foreach ($this->engine->active($id, false) as $q) {
            $step = $this->engine->currentStep($id, $q["id"]);
            if ($step === null) {
                continue;
            }
            $any = true;
            $lines[] = TF::YELLOW . "- " . $this->engine->cleanText((string) $q["name"]) . TF::WHITE . ": " . $step["description"];
            if ($step["hint"] !== "") {
                $lines[] = TF::GRAY . "  " . $this->engine->cleanText($step["hint"]);
            }
        }
        if (!$any) {
            $lines[] = TF::GRAY . "No hay misiones nuevas por ahora. ¡Pronto habrá más provincias!";
        }
        $d = $this->engine->daily();
        if ($d !== null) {
            $lines[] = TF::AQUA . "Misión del día: visitá " . $d["name"] . " (/landmark " . $d["key"] . ")";
        }
        return $lines;
    }

    // ---------------------------------------------------------------- menús (formularios)

    private function openMenu(Player $player): void {
        $actions = ["desafios", "provincias", "pasaporte", "misiones", "fauna", "logros", "tienda", "taller", "supervivencia", "circuitos", "penales", "estadio", "parque", "castillo", "isla", "libre", "hub"];
        $labels  = ["Desafíos de hoy", "Viajar a una provincia", "Mi pasaporte", "Mis misiones", "Bitácora de fauna", "Mis logros", "Tienda", "Taller de construcción", "Supervivencia en provincias", "Circuitos", "Desafío de penales", "Visitar La Bombonera", "Parque de diversiones", "El Castillo y las Minas", "La Isla de los Desafíos", "Mundo libre (construir)", "Volver al HUB"];
        $player->sendForm(new SimpleForm("ArgentinaCraft", "¿Qué querés hacer?", $labels, function (Player $p, int $i) use ($actions): void {
            match ($actions[$i]) {
                "desafios"   => $this->infoForm($p, "Desafíos de hoy", $this->challenges?->lines($p) ?? []),
                "provincias" => $this->openProvinces($p),
                "pasaporte"  => $this->infoForm($p, "Tu pasaporte", $this->passportLines($p)),
                "misiones"   => $this->infoForm($p, "Tus misiones", $this->questLines($p)),
                "fauna"     => $this->infoForm($p, "Bitácora de fauna", $this->wildlifeLines($p)),
                "logros"     => $this->infoForm($p, "Tus logros", $this->achievementLines($p)),
                "tienda"     => $this->openShop($p),
                "taller"    => $this->openWorkshop($p),
                "supervivencia" => $this->openReserves($p),
                "estadio" => $this->teleportToLandmark($p, "la_bombonera"),
                "parque" => $this->openAmusementPark($p),
                "castillo" => $this->teleportToCastle($p),
                "isla"     => $this->teleportToIsla($p),
                "circuitos" => $this->openCircuitMap($p),
                "penales"   => $this->visitPenaltyPitch($p),
                "libre"      => $this->teleportToFree($p),
                "hub"        => $this->teleportToHub($p),
            };
        }));
    }

    private function openWorkshop(Player $player): void {
        if ($this->db === null || $this->models === []) {
            return;
        }
        $models = array_keys($this->models);
        $id = PlayerId::of($player);
        $buttons = [];
        foreach ($this->models as $key => $model) {
            $buttons[] = $model["name"] . ($this->db->questDone($id, "build:" . $key) ? " ✓" : "");
        }
        $buttons[] = "Volver al HUB";
        $player->sendForm(new SimpleForm("Taller de construcción", "Elegí un modelo. Tenés una parcela propia, materiales y una referencia para copiar.", $buttons,
            function (Player $p, int $index) use ($models): void {
                if (!isset($models[$index])) {
                    $this->teleportToHub($p);
                    return;
                }
                $this->visitWorkshop($p, $index, $models[$index]);
            }));
    }

    private function visitWorkshop(Player $player, int $index, string $key): void {
        if ($this->db === null) {
            return;
        }
        $this->ensureWorld(Workshop::WORLD);
        $world = $this->getServer()->getWorldManager()->getWorldByName(Workshop::WORLD);
        if ($world === null) {
            return;
        }
        $id = PlayerId::of($player);
        $slotKey = "workshop:slot:" . $id;
        $slot = $this->db->getMeta($slotKey);
        if ($slot === null) {
            $slot = $this->db->getMeta("workshop:next") ?? "0";
            $this->db->setMeta("workshop:next", (string) ((int) $slot + 1));
            $this->db->setMeta($slotKey, $slot);
        }
        [$x, $z] = Workshop::origin((int) $slot, $index);
        $model = $this->models[$key];
        if (isset($this->workshopRequests[$player->getId()])) {
            return;
        }
        $this->workshopRequests[$player->getId()] = true;
        $source = $player->getWorld();
        $world->requestChunkPopulation($x >> 4, $z >> 4, null)->onCompletion(
            function () use ($player, $source, $world, $x, $z, $id, $model, $key): void {
                unset($this->workshopRequests[$player->getId()]);
                if (!$player->isConnected() || $player->getWorld() !== $source || $this->db === null) {
                    return;
                }
                $suffix = $id . ":" . $key;
                $floor = $this->db->getMeta("workshop:floor:" . $suffix);
                $y = $floor === null ? Workshop::groundY($world, $x, $z) : (int) $floor;
                if ($y === null) {
                    $player->sendMessage(TF::YELLOW . "No se encontró el suelo del taller.");
                    return;
                }
                $ready = "workshop:ready:" . $suffix;
                if ($this->db->getMeta($ready) === null) {
                    $this->db->setMeta("workshop:floor:" . $suffix, (string) $y);
                    Workshop::prepare($world, $x, $y, $z, $model);
                    $world->save(true);
                    $this->db->setMeta($ready, "1");
                }
                if ($player->teleport(new Location($x - 1.5, $y, $z + 2.5, $world, 270, 0))) {
                    $this->applyMode($player);
                    $this->workshopActions($player, $key, $x, $y, $z, $model);
                }
            },
            function () use ($player): void {
                unset($this->workshopRequests[$player->getId()]);
                if ($player->isConnected()) {
                    $player->sendMessage(TF::YELLOW . "No se pudo preparar la parcela. Probá de nuevo.");
                }
            }
        );
    }

    private function canEditWorkshop(Player $player, Vector3 $position): bool {
        $id = PlayerId::of($player);
        $slot = $this->db?->getMeta("workshop:slot:" . $id);
        if ($slot === null) {
            return false;
        }
        foreach (array_keys($this->models) as $index => $key) {
            [$x, $z] = Workshop::origin((int) $slot, $index);
            $floor = $this->db?->getMeta("workshop:floor:" . $id . ":" . $key);
            if ($floor === null) {
                continue;
            }
            $y = (int) $floor;
            if ($position->getFloorX() >= $x && $position->getFloorX() < $x + 9
                && $position->getFloorZ() >= $z - 1 && $position->getFloorZ() <= $z + 1
                && $position->getFloorY() >= $y && $position->getFloorY() < $y + 9
                && $this->db?->getMeta("workshop:ready:" . $id . ":" . $key) !== null) {
                return true;
            }
        }
        return false;
    }

    private function workshopActions(Player $player, string $key, int $x, int $y, int $z, array $model): void {
        $text = $model["lesson"] . "\n\nCopiá la muestra sobre la base clara, desde el bloque de la izquierda.";
        $player->sendForm(new SimpleForm($model["name"], $text, ["Tomar materiales", "Revisar construcción", "Otros modelos", "Cerrar"],
            function (Player $p, int $option) use ($key, $x, $y, $z, $model): void {
                if ($p->getWorld()->getFolderName() !== Workshop::WORLD
                    || $p->getPosition()->distanceSquared(new Vector3($x, $y, $z)) > 20 * 20) {
                    return;
                }
                if ($option === 0) {
                    $counts = array_count_values(str_split(implode("", $model["rows"])));
                    unset($counts["."]);
                    foreach ($counts as $material => $count) {
                        $p->getInventory()->addItem(Workshop::material($material)->asItem()->setCount($count));
                    }
                    $p->sendMessage(TF::GREEN . "Revisá tu inventario creativo para ver los materiales.");
                } elseif ($option === 1) {
                    $this->reviewWorkshop($p, $key, $x, $y, $z, $model);
                } elseif ($option === 2) {
                    $this->openWorkshop($p);
                }
            }));
    }

    private function reviewWorkshop(Player $player, string $key, int $x, int $y, int $z, array $model): void {
        $world = $player->getWorld();
        $byState = [VanillaBlocks::AIR()->getStateId() => "."];
        foreach (Workshop::MATERIALS as $symbol => $label) {
            $byState[Workshop::material($symbol)->getStateId()] = $symbol;
        }
        $errors = Workshop::inspect($model, static function (int $dx, int $dy) use ($world, $x, $y, $z, $byState): string {
            $block = $world->getBlockAt($x + $dx, $y + $dy, $z);
            // Las vallas cambian de estado según sus bloques vecinos.
            if ($block->getTypeId() === VanillaBlocks::OAK_FENCE()->getTypeId()) {
                return "F";
            }
            return $byState[$block->getStateId()] ?? "?";
        });
        if ($errors !== []) {
            $this->infoForm($player, "Todavía faltan " . count($errors) . " ajustes", array_slice($errors, 0, 6));
            return;
        }
        $id = PlayerId::of($player);
        $reward = (int) $model["reward"];
        $paid = $this->db?->award($id, $reward, $model["name"], "build:" . $key) ?? false;
        $this->db?->finishQuest($id, "build:" . $key);
        if ($paid) {
            $this->celebrateDiscovery($player);
        }
        $this->infoForm($player, "¡Construcción completa!", [$model["name"], $paid ? "Ganaste $reward monedas." : "La recompensa de este modelo ya está registrada."]);
    }

    /** @return list<string> */
    private function wildlifeLines(Player $player): array {
        $id = PlayerId::of($player);
        $lines = ["Seguí los senderos y tocá un animal para registrar el avistamiento.", ""];
        foreach (self::PROVINCES as $name => [$label]) {
            foreach ($this->layout[$name]["habitats"] ?? [] as $habitat) {
                $seen = $this->db?->questDone($id, $habitat["id"] . "_observation") ?? false;
                $lines[] = ($seen ? TF::GREEN . "Visto: " : TF::YELLOW . "Por descubrir: ")
                    . $habitat["name"] . TF::WHITE . " · " . $label
                    . " (X " . $habitat["x"] . ", Z " . $habitat["z"] . ")";
            }
        }
        return $lines;
    }

    private function openProvinces(Player $player): void {
        $keys = array_keys(self::PROVINCES);
        $labels = array_map(fn(string $k): string => self::PROVINCES[$k][0] . (($this->portals?->isBuilt($k) ?? false) ? "" : " (en construcción)"), $keys);
        $player->sendForm(new SimpleForm("Provincias", "Elegí a dónde viajar", $labels, function (Player $p, int $i) use ($keys): void {
            $this->teleportToProvince($p, $keys[$i]);
        }));
    }

    public function teleportToFree(Player $player): void {
        $this->ensureWorld("libre");
        $world = $this->getServer()->getWorldManager()->getWorldByName("libre");
        if ($world === null) {
            $player->sendMessage(TF::RED . "El mundo libre no está disponible ahora.");
            return;
        }
        if (!$player->teleport($world->getSpawnLocation())) {
            $player->sendMessage(TF::YELLOW . "No pudiste viajar en este momento.");
            return;
        }
        $this->applyMode($player);
        $this->portals?->mark($player, microtime(true));
        $player->sendMessage(TF::GREEN . "Mundo libre: acá podés construir lo que quieras. Con /hub volvés.");
    }

    // ---------------------------------------------------------------- tienda (armas, armaduras, mascotas y cosas para lucir)

    private function openShop(Player $player, ?string $category = null): void {
        if ($this->db === null || $this->shop === []) {
            $player->sendMessage(TF::RED . "La tienda no está disponible.");
            return;
        }
        $id = PlayerId::of($player);
        $coins = $this->db->coins($id);
        if ($category === null && $this->shopCategories !== []) {
            $labels = array_map(static fn(array $c): string => $c["name"], $this->shopCategories);
            $cats = array_map(static fn(array $c): string => $c["id"], $this->shopCategories);
            $content = "Tenés " . $coins . " monedas. Las ganás haciendo misiones, visitando lugares y venciendo al Rey de las Catacumbas.";
            $player->sendForm(new SimpleForm("Tienda", $content, $labels, function (Player $p, int $i) use ($cats): void {
                $this->openShop($p, $cats[$i]);
            }));
            return;
        }
        $ids = [];
        $labels = [];
        $actions = [];
        foreach ($this->shop as $itemId => $it) {
            if ($category !== null && ($it["category"] ?? "lucir") !== $category) {
                continue;
            }
            $name = $this->engine?->cleanText((string) $it["name"]) ?? $itemId;
            $owned = $this->db->owns($id, $itemId);
            if (($it["type"] ?? "") === "pet" && $owned) {
                $label = $name . ($this->pets?->active($player) === $itemId ? " (paseando)" : " (sacar a pasear)");
            } else {
                $label = $owned ? $name . " (ya lo tenés)" : $name . " - " . $it["cost"] . " monedas";
            }
            $desc = (string) ($it["description"] ?? "");
            $labels[] = $desc === "" ? $label : $label . "\n" . TF::DARK_GRAY . $desc;
            $ids[] = $itemId;
            $actions[] = "item";
        }
        if ($category === "mascotas" && $this->pets?->active($player) !== null) {
            $labels[] = "Guardar mi mascota";
            $ids[] = "";
            $actions[] = "guardar";
        }
        if ($this->shopCategories !== []) {
            $labels[] = "Volver";
            $ids[] = "";
            $actions[] = "volver";
        }
        $title = "Tienda";
        foreach ($this->shopCategories as $c) {
            if ($c["id"] === $category) {
                $title = "Tienda · " . $c["name"];
            }
        }
        $player->sendForm(new SimpleForm($title, "Tenés " . $coins . " monedas.", $labels, function (Player $p, int $i) use ($ids, $actions, $category): void {
            match ($actions[$i]) {
                "item" => $this->buyItem($p, $ids[$i]),
                "guardar" => $this->storePet($p),
                "volver" => $this->openShop($p),
            };
        }));
    }

    private function cmdShopProbe(CommandSender $sender, string $what): bool {
        if ($what === "mascotas") {
            $world = $this->getServer()->getWorldManager()->getWorldByName(Castle::WORLD);
            if ($world === null) {
                $sender->sendMessage("tienda sin castillo");
                return true;
            }
            $spawn = $world->getSpawnLocation();
            $world->loadChunk($spawn->getFloorX() >> 4, $spawn->getFloorZ() >> 4);
            $i = 0;
            foreach (\ArgentinaCraft\Core\Entity\Pet::SPECIES as $species => $_) {
                $pet = \ArgentinaCraft\Core\Entity\Pet::make($species, new Location($spawn->x + $i * 2, $spawn->y + 1, $spawn->z, $world, 0, 0), null, $species);
                $pet->spawnToAll();
                $this->probePets[] = $pet;
                $i++;
            }
            $sender->sendMessage("tienda mascotas=" . $i);
            return true;
        }
        if ($what === "vivas") {
            $alive = count(array_filter($this->probePets, static fn(Entity $e): bool => !$e->isClosed()));
            foreach ($this->probePets as $pet) {
                $pet->close();
            }
            $this->probePets = [];
            $sender->sendMessage("tienda vivas=" . $alive);
            return true;
        }
        $ok = 0;
        $bad = [];
        foreach ($this->shop as $itemId => $it) {
            if (($it["type"] ?? "") === "pet") {
                isset(\ArgentinaCraft\Core\Entity\Pet::SPECIES[(string) ($it["pet"] ?? "")]) ? $ok++ : $bad[] = $itemId;
                continue;
            }
            if (($it["type"] ?? "") === "title") {
                $ok++;
                continue;
            }
            foreach ((array) ($it["items"] ?? [$it["item"] ?? ""]) as $string) {
                if (StringToItemParser::getInstance()->parse((string) $string) === null) {
                    $bad[] = $itemId;
                    continue 2;
                }
            }
            foreach ((array) ($it["enchant"] ?? []) as $ench => $level) {
                if (StringToEnchantmentParser::getInstance()->parse((string) $ench) === null) {
                    $bad[] = $itemId;
                    continue 2;
                }
            }
            $ok++;
        }
        $sender->sendMessage("tienda articulos=" . $ok . " malos=" . implode(",", $bad));
        return true;
    }

    private function storePet(Player $player): void {
        $this->pets?->choose($player, null);
        $player->sendMessage(TF::YELLOW . "Guardaste tu mascota. Cuando quieras, sacala a pasear desde la tienda.");
    }

    private function buyItem(Player $player, string $itemId): void {
        $it = $this->shop[$itemId] ?? null;
        if ($it === null || $this->db === null) {
            return;
        }
        $id = PlayerId::of($player);
        $name = $this->engine?->cleanText((string) $it["name"]) ?? $itemId;
        $res = $this->db->buy($id, $itemId, (int) $it["cost"]);
        if ($res === "ok") {
            $player->sendMessage(TF::GREEN . "¡Compraste " . $name . "! Te quedan " . $this->db->coins($id) . " monedas.");
            $this->deliver($player, $it);
            $this->celebrateDiscovery($player);
        } elseif ($res === "ya_lo_tiene") {
            if (($it["type"] ?? "") === "pet") {
                $this->deliver($player, $it);
                return;
            }
            $this->deliver($player, $it, true);
            $player->sendMessage(TF::YELLOW . "Ya tenías " . $name . ". Si lo perdiste, te lo volvimos a dar.");
        } elseif ($res === "pobre") {
            $player->sendMessage(TF::YELLOW . "Te faltan " . ((int) $it["cost"] - $this->db->coins($id)) . " monedas para " . $name
                . " (cuesta " . $it["cost"] . "). Ganás monedas con misiones, lugares nuevos y venciendo al Rey de las Catacumbas.");
        }
    }

    /** Entrega el artículo comprado. Los títulos se muestran sobre el nombre; la armadura se pone sola. */
    private function deliver(Player $player, array $it, bool $onlyIfMissing = false): void {
        $type = (string) ($it["type"] ?? "");
        if ($type === "title") {
            $player->setNameTag($this->engine?->cleanText((string) ($it["title_text"] ?? "")) . "\n" . $player->getName());
            return;
        }
        if ($type === "pet") {
            $this->pets?->choose($player, (string) $it["id"]);
            $player->sendMessage(TF::AQUA . (string) ($it["pet_name"] ?? "Tu mascota") . " sale a pasear con vos. Tocala para hacerle mimos.");
            return;
        }
        $name = (string) $it["name"];
        $items = [];
        foreach ((array) ($it["items"] ?? [$it["item"] ?? ""]) as $string) {
            $item = StringToItemParser::getInstance()->parse((string) $string);
            if ($item === null) {
                continue;
            }
            if ($type === "gear") {
                $item->setCustomName($name);
                $item->setLore([TF::GRAY . "Comprado en la tienda de ArgentinaCraft"]);
                foreach ((array) ($it["enchant"] ?? []) as $ench => $level) {
                    $e = StringToEnchantmentParser::getInstance()->parse((string) $ench);
                    if ($e !== null) {
                        $item->addEnchantment(new EnchantmentInstance($e, max(1, (int) $level)));
                    }
                }
            }
            $items[] = $item;
        }
        foreach ($items as $item) {
            if ($onlyIfMissing && $this->hasShopItem($player, $item)) {
                continue;
            }
            if ($item instanceof Armor) {
                $slot = $item->getArmorSlot();
                $old = $player->getArmorInventory()->getItem($slot);
                $player->getArmorInventory()->setItem($slot, $item);
                if (!$old->isNull()) {
                    $player->getInventory()->addItem($old);
                }
                continue;
            }
            $player->getInventory()->addItem($item);
        }
        if ($type === "gear" && !$onlyIfMissing) {
            $player->sendMessage(TF::GRAY . "Sirve para pelear en las Catacumbas del castillo.");
        }
    }

    private function hasShopItem(Player $player, Item $item): bool {
        foreach ([...$player->getInventory()->getContents(), ...$player->getArmorInventory()->getContents()] as $have) {
            if ($have->getTypeId() === $item->getTypeId() && $have->getCustomName() === $item->getCustomName()) {
                return true;
            }
        }
        return false;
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
        $buildable = array_merge(["hub", "buenos_aires"], ProvinceBlueprints::WORLDS);
        if (!in_array($name, $buildable, true)) {
            $sender->sendMessage(TF::YELLOW . "Uso: /acbuild <" . implode("|", $buildable) . ">");
            return true;
        }
        $sender->sendMessage(TF::YELLOW . "Construyendo " . $name . "... (por lotes, el servidor sigue activo)");
        $this->startBuild($name, function (bool $ok, string $msg) use ($sender, $name): void {
            $sender->sendMessage($ok ? TF::GREEN . "Listo " . $name . ": " . $msg . "." : TF::RED . "Falló la construcción de " . $name . ": " . $msg);
        });
        return true;
    }

    /**
     * Construye un mundo de forma procedural a partir de content/worlds/layout.json.
     * @param \Closure(bool,string):void $done
     */
    private function startBuild(string $name, \Closure $done): void {
        $layout = $this->loadLayout();
        $world = $this->getServer()->getWorldManager()->getWorldByName($name);
        if ($layout === null || !isset($layout[$name]) || !is_array($layout[$name]) || $world === null) {
            $done(false, "falta el layout o el mundo");
            return;
        }
        $groundY = 0;
        if ($name === "hub") {
            $bounds  = HubBlueprint::bounds();
            $factory = function (int $gy) use ($layout, &$groundY): \Generator {
                $groundY = $gy;
                return HubBlueprint::ops($gy, $layout["hub"]);
            };
        } elseif ($name === "buenos_aires") {
            $bounds  = BuenosAiresBlueprint::bounds();
            $factory = function (int $gy) use ($layout, &$groundY): \Generator {
                $groundY = $gy;
                return BuenosAiresBlueprint::ops($gy, $layout["buenos_aires"]);
            };
        } else {
            $bounds  = ProvinceBlueprints::bounds($name);
            $factory = function (int $gy) use ($layout, $name, &$groundY): \Generator {
                $groundY = $gy;
                return ProvinceBlueprints::ops($name, $gy, $layout[$name]);
            };
        }
        $log = $this->getLogger();
        $log->info("Construcción iniciada: " . $name);
        BuildRunner::start($this, $world, $bounds, $factory, function (bool $ok, string $msg) use ($done, $name, $layout, $world, &$groundY, $log): void {
            if (!$ok) {
                $log->error("Construcción de " . $name . " falló: " . $msg);
                $done(false, $msg);
                return;
            }
            [$sx, $sz] = $layout[$name]["spawn"];
            $world->setSpawnLocation(new Vector3((int)$sx, $groundY + 1, (int)$sz));
            $this->installWayfinding($name);
            $this->db?->setMeta("built:" . $name, (string) time());
            $log->info("Construcción de " . $name . " lista (" . $msg . "), suelo y=" . $groundY);
            $done(true, $msg);
        });
    }

    /** Primer arranque: construye en orden los mundos que todavía no se construyeron (una sola vez, queda registrado). */
    private function autoBuild(): void {
        if ($this->db === null) {
            return;
        }
        $queue = array_values(array_filter(
            array_merge(["hub", "buenos_aires"], ProvinceBlueprints::WORLDS),
            fn(string $w): bool => $this->db->getMeta("built:" . $w) === null
        ));
        foreach (array_diff(array_merge(["hub", "buenos_aires"], ProvinceBlueprints::WORLDS), $queue) as $name) {
            if ($this->db->getMeta("wayfinding:v2:" . $name) === null) {
                $this->installWayfinding($name);
            }
        }
        if ($queue === []) {
            return;
        }
        $this->getLogger()->info("Primer arranque: se van a construir " . count($queue) . " mundos (" . implode(", ", $queue) . ").");
        $next = null;
        $next = function () use (&$queue, &$next): void {
            $w = array_shift($queue);
            if ($w === null) {
                $this->getLogger()->info("Construcción automática terminada.");
                return;
            }
            $this->startBuild($w, function (bool $ok, string $msg) use ($w, &$next): void {
                if (!$ok) {
                    $this->getLogger()->error("Construcción automática: $w falló ($msg). Se puede reintentar con /acbuild $w.");
                }
                $next();
            });
        };
        $next();
    }

    private function installWayfinding(string $name): void {
        $world = $this->getServer()->getWorldManager()->getWorldByName($name);
        if ($world === null || !isset($this->layout[$name])) {
            return;
        }
        $signs = Wayfinding::install($world, $this->layout[$name]);
        $world->save(true);
        $this->db?->setMeta("wayfinding:v2:" . $name, (string) time());
        $this->getLogger()->info("Señalización de " . $name . ": " . $signs . " carteles.");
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
            try {
                $sender->sendMessage("top y=" . var_export($world->getHighestBlockAt((int)$args[1], (int)$args[2]), true));
            } catch (\Throwable $e) {
                $sender->sendMessage("top y=desconocido (chunk sin generar)");
            }
            return true;
        }
        $world->loadChunk((int)$args[1] >> 4, (int)$args[3] >> 4);
        $sender->sendMessage("block=" . $world->getBlockAt((int)$args[1], (int)$args[2], (int)$args[3])->getName());
        return true;
    }
}
