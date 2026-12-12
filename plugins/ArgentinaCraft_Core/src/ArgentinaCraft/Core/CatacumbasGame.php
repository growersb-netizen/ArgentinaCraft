<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core;

use ArgentinaCraft\Core\Build\Catacumbas;
use ArgentinaCraft\Core\Build\Wayfinding;
use ArgentinaCraft\Core\Entity\CatKing;
use ArgentinaCraft\Core\Entity\Monster;
use ArgentinaCraft\Core\Storage\Database;
use ArgentinaCraft\Core\Storage\PlayerId;
use pocketmine\block\tile\Sign;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\Location;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\TextFormat as TF;
use pocketmine\world\Position;
use pocketmine\world\sound\BlazeShootSound;
use pocketmine\world\sound\BowShootSound;
use pocketmine\world\sound\DoorSound;
use pocketmine\world\sound\TotemUseSound;
use pocketmine\world\sound\XpLevelUpSound;
use pocketmine\world\World;

/**
 * Lo que se mueve en las Catacumbas: aparecen los monstruos cuando entrás a una sala, la reja se abre cuando
 * los vencés, las calaveras del pasillo tiran flechas y el Rey llama a sus guardias. Si te ganan no te morís:
 * volvés a la última sala que ganaste. Cuando no queda nadie abajo por un minuto, todo vuelve a empezar.
 * Se llama cada 10 ticks (medio segundo).
 */
final class CatacumbasGame {

    private const EMPTY_RESET = 60.0;
    private const ROOM_GIVE_UP = 25.0;
    private const GUARD_NAME = "§fEspada del guardia";
    private const KING_SWORD = "§6Espada del Rey";
    private const KING_CROWN = "§6Corona del Rey";

    /** @var array<string, list<Monster>> */
    private array $monsters = [];
    /** @var array<string, string> sala => idle|fight|clear */
    private array $state = [];
    /** @var array<string, float> */
    private array $roomEmptySince = [];
    /** @var array<string, string> jugador => sala donde vuelve */
    private array $checkpoint = [];
    /** @var array<string, float> */
    private array $runStart = [];
    /** @var array<string, string> */
    private array $lastRoom = [];
    /** @var array<int, int> */
    private array $trapReady = [];
    private float $zoneEmptySince = 0.0;
    private bool $dirty = true;
    private int $guardsCalled = 0;
    private int $ticks = 0;

    /**
     * @param \Closure(Player): void $celebrate
     * @param \Closure(Player): void $toCastle
     * @param \Closure(Player): void $openShop
     */
    public function __construct(
        private PluginBase $plugin,
        private Database $db,
        private \Closure $celebrate,
        private \Closure $toCastle,
        private \Closure $openShop,
    ) {
    }

    private function world(): ?World {
        if ($this->db->getMeta(Catacumbas::META) !== "ready") {
            return null;
        }
        return $this->plugin->getServer()->getWorldManager()->getWorldByName(Catacumbas::WORLD);
    }

    private static function ground(World $world): int {
        return $world->getSpawnLocation()->getFloorY() - 1;
    }

    public function tick(): void {
        $world = $this->world();
        if ($world === null) {
            return;
        }
        $g = self::ground($world);
        $this->ticks++;
        $now = microtime(true);
        $inside = [];
        foreach ($world->getPlayers() as $player) {
            $p = $player->getPosition();
            if ($player->isAlive() && $player->getGamemode() !== GameMode::SPECTATOR()
                && Catacumbas::inZone($g, $p->x, $p->y, $p->z)) {
                $inside[] = $player;
            }
        }
        if ($inside === []) {
            if ($this->zoneEmptySince === 0.0) {
                $this->zoneEmptySince = $now;
            }
            if ($this->dirty && $now - $this->zoneEmptySince >= ($this->ticks <= 2 ? 0.0 : self::EMPTY_RESET)) {
                $this->resetAll($world, $g);
            }
            return;
        }
        $this->zoneEmptySince = 0.0;
        $this->dirty = true;

        /** @var array<string, list<Player>> $occupied */
        $occupied = [];
        foreach ($inside as $player) {
            $p = $player->getPosition();
            $room = Catacumbas::roomAt($g, $p->x, $p->y, $p->z);
            if ($room === null) {
                continue;
            }
            $occupied[$room][] = $player;
            $id = PlayerId::of($player);
            if (($this->lastRoom[$id] ?? null) !== $room) {
                $this->lastRoom[$id] = $room;
                $this->enterRoom($player, $room);
            }
            if (in_array($room, Catacumbas::SAFE, true)) {
                $this->checkpoint[$id] = $room;
                if ($player->getHealth() < $player->getMaxHealth()) {
                    $player->setHealth(min($player->getMaxHealth(), $player->getHealth() + 1));
                }
            }
        }

        foreach (Catacumbas::WAVES as $room => $wave) {
            $state = $this->state[$room] ?? "idle";
            $here = $occupied[$room] ?? [];
            if ($state === "idle") {
                if ($here !== []) {
                    $this->startFight($world, $g, $room, $here);
                }
                continue;
            }
            if ($state !== "fight") {
                continue;
            }
            if ($room === "rey") {
                $this->kingTick($world, $g, $here);
            }
            $alive = array_values(array_filter($this->monsters[$room] ?? [],
                static fn(Monster $m): bool => $m->isAlive() && !$m->isClosed()));
            // un monstruo que desapareció sin que lo vencieran (se descargó esa parte del mapa) no cuenta como ganado
            $vanished = array_filter($this->monsters[$room] ?? [], static fn(Monster $m): bool => $m->isAlive() && $m->isClosed());
            $this->monsters[$room] = $alive;
            if ($vanished !== []) {
                $this->despawn($room);
                $this->state[$room] = "idle";
                unset($this->roomEmptySince[$room]);
            } elseif ($alive === []) {
                $this->clearRoom($world, $g, $room, $here, $inside);
            } elseif ($here === []) {
                $this->roomEmptySince[$room] ??= $now;
                if ($now - $this->roomEmptySince[$room] >= self::ROOM_GIVE_UP) {
                    $this->despawn($room);
                    $this->state[$room] = "idle";
                    unset($this->roomEmptySince[$room]);
                }
            } else {
                unset($this->roomEmptySince[$room]);
            }
        }
        $this->traps($world, $g, $occupied["pasillo"] ?? []);
    }

    private function enterRoom(Player $player, string $room): void {
        $id = PlayerId::of($player);
        $cleared = ($this->state[$room] ?? "idle") === "clear";
        $sub = match ($room) {
            "armeria" => "Hablá con el armero para equiparte",
            "cripta" => $cleared ? "Ya la ganaste" : "¡Vencé a todos para abrir la reja!",
            "pasillo" => $cleared ? "Ya la ganaste" : "¡Cuidado con las flechas de las calaveras!",
            "aranas" => $cleared ? "Ya la ganaste" : "¡Vencé a las arañas para seguir!",
            "antesala" => "Descansá: acá te curás",
            "rey" => $cleared ? "El Rey ya cayó" : "El jefe final. ¡Mucha suerte!",
            "tesoro" => "¡Lo lograste!",
            default => "",
        };
        $player->sendTitle(TF::GOLD . Catacumbas::ROOMS[$room][0], TF::WHITE . $sub, 5, 50, 10);
        if ($room === "cripta" && !isset($this->runStart[$id])) {
            $this->runStart[$id] = microtime(true);
        }
    }

    /** @param list<Player> $players */
    private function startFight(World $world, int $g, string $room, array $players): void {
        $f = Catacumbas::floor($g);
        $this->monsters[$room] = [];
        foreach (Catacumbas::WAVES[$room] as [$kind, $x, $z]) {
            $this->spawn($world, $f, $room, $kind, $x, $z);
        }
        $this->state[$room] = "fight";
        $this->guardsCalled = $room === "rey" ? 0 : $this->guardsCalled;
        $world->addSound(new Vector3(-18, $f + 2, Catacumbas::CHECKPOINTS[$room][1]), new BlazeShootSound());
        if ($room === "rey") {
            foreach ($players as $player) {
                $player->sendMessage(TF::RED . "¡El Rey de las Catacumbas se levantó de su trono!");
            }
        }
    }

    private function spawn(World $world, int $f, string $room, string $kind, int $x, int $z): void {
        $world->loadChunk($x >> 4, $z >> 4);
        $monster = Monster::create($kind, new Location($x + 0.5, $f + 1, $z + 0.5, $world, 0, 0), $room, Catacumbas::ARENAS[$room]);
        $monster->spawnToAll();
        $this->monsters[$room][] = $monster;
    }

    /** @param list<Player> $here */
    private function kingTick(World $world, int $g, array $here): void {
        $king = null;
        foreach ($this->monsters["rey"] ?? [] as $m) {
            if ($m instanceof CatKing) {
                $king = $m;
            }
        }
        if ($king === null || !$king->isAlive() || $king->isClosed()) {
            // cayó el rey: sus guardias se van con él
            foreach ($this->monsters["rey"] ?? [] as $m) {
                if ($m->isAlive() && !$m->isClosed()) {
                    $m->kill();
                }
            }
            return;
        }
        $share = $king->getHealth() / CatKing::MAX;
        $want = $share <= 1 / 3 ? 2 : ($share <= 2 / 3 ? 1 : 0);
        if ($want > $this->guardsCalled) {
            $f = Catacumbas::floor($g);
            for (; $this->guardsCalled < $want; $this->guardsCalled++) {
                foreach (Catacumbas::ROYAL_GUARD as [$kind, $x, $z]) {
                    $this->spawn($world, $f, "rey", $kind, $x, $z);
                }
            }
            foreach ($here as $player) {
                $player->sendTitle(" ", TF::RED . "¡El Rey llama a sus guardias!", 2, 40, 10);
            }
        }
    }

    /**
     * @param list<Player> $here
     * @param list<Player> $inside
     */
    private function clearRoom(World $world, int $g, string $room, array $here, array $inside): void {
        $this->state[$room] = "clear";
        unset($this->roomEmptySince[$room]);
        foreach (Catacumbas::gateCells($g, $room) as [$x, $y, $z]) {
            $world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
        }
        $f = Catacumbas::floor($g);
        $world->addSound(new Vector3(-18, $f + 2, Catacumbas::CHECKPOINTS[$room][1]), new DoorSound());
        foreach ($here as $player) {
            $player->setHealth($player->getMaxHealth());
            $this->checkpoint[PlayerId::of($player)] = $room;
        }
        if ($room === "rey") {
            $this->victory($world, $here === [] ? $inside : $here);
            return;
        }
        foreach ($inside as $player) {
            $player->sendTitle(TF::GREEN . "¡Sala superada!", TF::WHITE . "La reja se abrió. ¡Seguí adelante!", 5, 40, 10);
            $world->addSound($player->getPosition(), new XpLevelUpSound(10), [$player]);
        }
    }

    /** @param list<Player> $players */
    private function victory(World $world, array $players): void {
        foreach ($players as $player) {
            $id = PlayerId::of($player);
            $time = isset($this->runStart[$id]) ? (int) round(microtime(true) - $this->runStart[$id]) : null;
            unset($this->runStart[$id]);
            $best = $this->db->getMeta("catacumbas:mejor:" . $id);
            $record = $time !== null && ($best === null || $time < (int) $best);
            if ($record) {
                $this->db->setMeta("catacumbas:mejor:" . $id, (string) $time);
            }
            $wins = (int) ($this->db->getMeta("catacumbas:victorias:" . $id) ?? "0") + 1;
            $this->db->setMeta("catacumbas:victorias:" . $id, (string) $wins);
            $coins = 0;
            if ($this->db->award($id, 100, "Rey de las Catacumbas", "catacumbas:rey")) {
                $coins = 100;
            } elseif ($this->db->award($id, 20, "Rey de las Catacumbas", "catacumbas:rey:" . date("Ymd"))) {
                $coins = 20;
            }
            $gifts = $this->giveKingGifts($player);
            $player->sendTitle(TF::GOLD . "¡VENCISTE AL REY!", $time !== null ? TF::WHITE . "Tiempo: " . self::clock($time) : "", 5, 80, 20);
            $player->sendMessage(TF::GOLD . "¡Venciste al Rey de las Catacumbas!" . ($time !== null ? " Tardaste " . self::clock($time) . "." : ""));
            if ($record) {
                $player->sendMessage(TF::YELLOW . "¡Es tu mejor tiempo! Probá superarlo la próxima.");
            } elseif ($best !== null) {
                $player->sendMessage(TF::YELLOW . "Tu mejor tiempo sigue siendo " . self::clock((int) $best) . ".");
            }
            if ($gifts !== []) {
                $player->sendMessage(TF::AQUA . "Te llevás: " . implode(" y ", $gifts) . ".");
            }
            if ($coins > 0) {
                $player->sendMessage(TF::GOLD . "+" . $coins . " monedas.");
            }
            $player->sendMessage(TF::GREEN . "Pasá al tesoro: la reja detrás del trono está abierta.");
            $player->sendMessage(TF::AQUA . "Con tus monedas comprá armas, armaduras o una mascota: hablale al armero o abrí la Tienda en el menú.");
            $world->addSound($player->getPosition(), new TotemUseSound(), [$player]);
            ($this->celebrate)($player);
        }
    }

    /** @return list<string> */
    private function giveKingGifts(Player $player): array {
        $gifts = [];
        if (!$this->hasNamed($player, self::KING_SWORD)) {
            $sword = VanillaItems::DIAMOND_SWORD()->setCustomName(self::KING_SWORD)
                ->setLore([TF::GRAY . "Se la ganaste al Rey de las Catacumbas"]);
            $sword->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), 3));
            $player->getInventory()->addItem($sword);
            $gifts[] = "la Espada del Rey";
        }
        if (!$this->hasNamed($player, self::KING_CROWN)) {
            $crown = VanillaItems::GOLDEN_HELMET()->setCustomName(self::KING_CROWN);
            $crown->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PROTECTION(), 2));
            if ($player->getArmorInventory()->getHelmet()->isNull()
                || $player->getArmorInventory()->getHelmet()->getTypeId() === VanillaItems::IRON_HELMET()->getTypeId()) {
                $player->getArmorInventory()->setHelmet($crown);
            } else {
                $player->getInventory()->addItem($crown);
            }
            $gifts[] = "la Corona del Rey";
        }
        return $gifts;
    }

    private function hasNamed(Player $player, string $name): bool {
        foreach ([...$player->getInventory()->getContents(), ...$player->getArmorInventory()->getContents()] as $item) {
            if ($item->hasCustomName() && $item->getCustomName() === $name) {
                return true;
            }
        }
        return false;
    }

    /** @param list<Player> $players */
    private function traps(World $world, int $g, array $players): void {
        if ($players === [] || ($this->state["pasillo"] ?? "idle") === "clear") {
            return;
        }
        $f = Catacumbas::floor($g);
        foreach (Catacumbas::TRAPS as $i => [$tx, $tz, $dir]) {
            if (($this->trapReady[$i] ?? 0) > $this->ticks) {
                continue;
            }
            $near = false;
            foreach ($players as $player) {
                if (abs($player->getPosition()->z - ($tz + 0.5)) <= 2.5) {
                    $near = true;
                }
            }
            if (!$near) {
                continue;
            }
            $this->trapReady[$i] = $this->ticks + 3 + mt_rand(0, 2);
            $start = new Vector3($tx + 0.5 + $dir * 0.8, $f + 2.5, $tz + 0.5);
            $arrow = new Arrow(Location::fromObject($start, $world, $dir > 0 ? 270.0 : 90.0, 0.0), null, false);
            $arrow->setPickupMode(Arrow::PICKUP_NONE);
            $arrow->setBaseDamage(1.0);
            $arrow->setMotion(new Vector3($dir * 1.3, 0.03, 0));
            $arrow->spawnToAll();
            $world->addSound($start, new BowShootSound());
        }
    }

    // ------------------------------------------------------------------ daño, derrota, armero, carteles

    /**
     * Decide el daño a un jugador dentro de las catacumbas. Devuelve true si lo resolvió (lo dejó pasar o lo
     * rescató); false si no tiene nada que ver con las catacumbas.
     */
    public function handleDamage(EntityDamageEvent $e): bool {
        $victim = $e->getEntity();
        if (!$victim instanceof Player || !in_array($e->getCause(), [EntityDamageEvent::CAUSE_ENTITY_ATTACK, EntityDamageEvent::CAUSE_PROJECTILE], true)
            || !$e instanceof EntityDamageByEntityEvent) {
            return false;
        }
        $world = $this->world();
        if ($world === null || $victim->getWorld() !== $world) {
            return false;
        }
        $from = $e->getDamager();
        $monsterHit = $e instanceof EntityDamageByChildEntityEvent ? $from instanceof Monster
            : ($from instanceof Monster || ($from instanceof Arrow && $from->getOwningEntity() === null));
        $p = $victim->getPosition();
        if (!$monsterHit || !Catacumbas::inZone(self::ground($world), $p->x, $p->y, $p->z)) {
            return false;
        }
        if ($e->getFinalDamage() >= $victim->getHealth()) {
            $e->cancel();
            $this->defeat($victim, $world);
        }
        return true;
    }

    private function defeat(Player $player, World $world): void {
        $room = $this->checkpoint[PlayerId::of($player)] ?? "armeria";
        [$x, $z, $yaw] = Catacumbas::CHECKPOINTS[$room];
        $f = Catacumbas::floor(self::ground($world));
        $player->setHealth($player->getMaxHealth());
        $player->extinguish();
        $player->teleport(new Location($x + 0.5, $f + 1, $z + 0.5, $world, $yaw, 0));
        $this->lastRoom[PlayerId::of($player)] = $room;
        $player->sendTitle(TF::RED . "¡Te ganaron!", TF::WHITE . "Volvés a " . Catacumbas::ROOMS[$room][0] . ". ¡Probá de nuevo!", 5, 50, 10);
        $player->sendMessage(TF::YELLOW . "Consejo: comé una manzana dorada cuando te quede poca vida, y usá el arco desde lejos.");
    }

    public function armero(Player $player): void {
        $given = [];
        $inv = $player->getInventory();
        if (!$this->hasNamed($player, self::GUARD_NAME) && !$this->hasNamed($player, self::KING_SWORD)) {
            $inv->addItem(VanillaItems::IRON_SWORD()->setCustomName(self::GUARD_NAME));
            $given[] = "una espada";
        }
        if (!$inv->contains(VanillaItems::BOW())) {
            $inv->addItem(VanillaItems::BOW()->setCustomName("§fArco del guardia"));
            $given[] = "un arco";
        }
        $arrows = 0;
        $apples = 0;
        foreach ($inv->getContents() as $item) {
            if ($item->getTypeId() === VanillaItems::ARROW()->getTypeId()) {
                $arrows += $item->getCount();
            } elseif ($item->getTypeId() === VanillaItems::GOLDEN_APPLE()->getTypeId()) {
                $apples += $item->getCount();
            }
        }
        if ($arrows < 32) {
            $inv->addItem(VanillaItems::ARROW()->setCount(32 - $arrows));
            $given[] = "flechas";
        }
        if ($apples < 3) {
            $inv->addItem(VanillaItems::GOLDEN_APPLE()->setCount(3 - $apples));
            $given[] = "manzanas doradas";
        }
        $armor = $player->getArmorInventory();
        $pieces = false;
        foreach ([
            [$armor->getHelmet(...), $armor->setHelmet(...), VanillaItems::IRON_HELMET()],
            [$armor->getChestplate(...), $armor->setChestplate(...), VanillaItems::IRON_CHESTPLATE()],
            [$armor->getLeggings(...), $armor->setLeggings(...), VanillaItems::IRON_LEGGINGS()],
            [$armor->getBoots(...), $armor->setBoots(...), VanillaItems::IRON_BOOTS()],
        ] as [$get, $set, $piece]) {
            /** @var Item $current */
            $current = $get();
            if ($current->isNull()) {
                $set($piece);
                $pieces = true;
            }
        }
        if ($pieces) {
            $given[] = "armadura de hierro";
        }
        $player->sendMessage(TF::GOLD . "Armero: " . TF::WHITE . ($given === []
            ? "¡Ya estás listo, valiente! Si te faltan flechas o manzanas, volvé a hablarme."
            : "¡Bienvenido, valiente! Te doy " . self::joinList($given) . "."));
        $player->sendMessage(TF::GRAY . "Adelante hay 4 salas: zombis, flechas, arañas y el Rey. Cada reja se abre cuando vencés a todos.");
        $player->sendMessage(TF::GRAY . "Si te ganan no perdés nada: volvés a la última sala que ganaste. Comé manzana dorada si te queda poca vida.");
        $this->checkpoint[PlayerId::of($player)] ??= "armeria";
        $coins = $this->db->coins(PlayerId::of($player));
        if ($coins >= 100) {
            $player->sendMessage(TF::GOLD . "Armero: " . TF::WHITE . "Tenés " . $coins . " monedas. ¿Querés algo mejor? Mirá lo que vendo.");
            ($this->openShop)($player);
        }
    }

    public function interactSign(Player $player, Position $position, Sign $tile): bool {
        $world = $this->world();
        if ($world === null || $position->getWorld() !== $world) {
            return false;
        }
        foreach (Catacumbas::signs(self::ground($world)) as [$x, $y, $z, $title, $detail, $action]) {
            if ($action === "" || $position->getFloorX() !== $x || $position->getFloorY() !== $y || $position->getFloorZ() !== $z
                || $tile->getText()->getLines() !== Wayfinding::signLines($title, $detail)) {
                continue;
            }
            if ($action === "salida") {
                ($this->toCastle)($player);
            } else {
                $id = PlayerId::of($player);
                $best = $this->db->getMeta("catacumbas:mejor:" . $id);
                $wins = (int) ($this->db->getMeta("catacumbas:victorias:" . $id) ?? "0");
                $player->sendMessage(TF::GOLD . "Tus récords en las Catacumbas");
                $player->sendMessage(TF::WHITE . "Veces que venciste al Rey: " . $wins);
                $player->sendMessage(TF::WHITE . "Mejor tiempo: " . ($best === null ? "todavía ninguno" : self::clock((int) $best)));
            }
            return true;
        }
        return false;
    }

    // ------------------------------------------------------------------ reinicio

    private function resetAll(World $world, int $g): void {
        foreach (array_keys($this->monsters) as $room) {
            $this->despawn($room);
        }
        foreach (array_keys(Catacumbas::WAVES) as $room) {
            foreach (Catacumbas::gateCells($g, $room) as [$x, $y, $z]) {
                if ($world->isChunkLoaded($x >> 4, $z >> 4) || $world->loadChunk($x >> 4, $z >> 4) !== null) {
                    $world->setBlockAt($x, $y, $z, VanillaBlocks::IRON_BARS());
                }
            }
        }
        $this->state = [];
        $this->roomEmptySince = [];
        $this->checkpoint = [];
        $this->runStart = [];
        $this->lastRoom = [];
        $this->trapReady = [];
        $this->guardsCalled = 0;
        $this->dirty = false;
    }

    private function despawn(string $room): void {
        foreach ($this->monsters[$room] ?? [] as $m) {
            if (!$m->isClosed()) {
                $m->flagForDespawn();
            }
        }
        $this->monsters[$room] = [];
    }

    public function shutdown(): void {
        foreach (array_keys($this->monsters) as $room) {
            $this->despawn($room);
        }
    }

    /** Para la prueba automática: estado de cada sala y monstruos vivos. */
    public function debugState(): array {
        $out = [];
        foreach (array_keys(Catacumbas::WAVES) as $room) {
            $alive = count(array_filter($this->monsters[$room] ?? [], static fn(Monster $m): bool => $m->isAlive() && !$m->isClosed()));
            $out[$room] = ($this->state[$room] ?? "idle") . ":" . $alive;
        }
        return $out;
    }

    /** Para la prueba automática: arma la pelea de una sala sin jugadores y después vence a todos. */
    public function debugFight(string $room, bool $win): string {
        $world = $this->world();
        if ($world === null || !isset(Catacumbas::WAVES[$room])) {
            return "sin mundo";
        }
        $g = self::ground($world);
        if ($win) {
            foreach ($this->monsters[$room] ?? [] as $m) {
                if ($m->isAlive() && !$m->isClosed()) {
                    $m->kill();
                }
            }
            return "vencidos";
        }
        $this->startFight($world, $g, $room, []);
        $this->dirty = true;
        $this->zoneEmptySince = microtime(true);
        return "pelea: " . count($this->monsters[$room] ?? []);
    }

    /** Para la prueba automática: le saca al Rey casi toda la vida (para ver que llama a sus guardias). */
    public function debugHurtKing(): string {
        foreach ($this->monsters["rey"] ?? [] as $m) {
            if ($m instanceof CatKing && $m->isAlive()) {
                $m->setHealth(CatKing::MAX * 0.3);
                return "rey herido";
            }
        }
        return "sin rey";
    }

    /** Para la prueba automática: corre la lógica de la sala como si hubiera alguien adentro. */
    public function debugSettle(string $room): void {
        $world = $this->world();
        if ($world === null) {
            return;
        }
        $g = self::ground($world);
        if ($room === "rey") {
            $this->kingTick($world, $g, []);
        }
        $alive = array_values(array_filter($this->monsters[$room] ?? [], static fn(Monster $m): bool => $m->isAlive() && !$m->isClosed()));
        $this->monsters[$room] = $alive;
        if ($alive === [] && ($this->state[$room] ?? "idle") === "fight") {
            $this->clearRoom($world, $g, $room, [], []);
        }
    }

    private static function clock(int $seconds): string {
        return sprintf("%d:%02d", intdiv($seconds, 60), $seconds % 60);
    }

    /** @param list<string> $items */
    private static function joinList(array $items): string {
        if (count($items) === 1) {
            return $items[0];
        }
        $last = array_pop($items);
        return implode(", ", $items) . " y " . $last;
    }
}
