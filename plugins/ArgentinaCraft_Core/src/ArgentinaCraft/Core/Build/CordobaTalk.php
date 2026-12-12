<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use ArgentinaCraft\Core\Forms\SimpleForm;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;

/** Lo que cuenta y lo que te da cada personaje de Córdoba. */
final class CordobaTalk {

    public static function open(Player $player, string $kind, string $name): void {
        self::show($player, $name, self::menu($kind));
    }

    /**
     * Muestra la charla de un personaje (de cualquier provincia).
     * @param array{string, list<array{string,string,?\Closure}>} $menu
     */
    public static function show(Player $player, string $name, array $menu): void {
        [$text, $options] = $menu;
        $labels = array_map(static fn(array $o): string => $o[0], $options);
        $labels[] = "Gracias, chau";
        $player->sendForm(new SimpleForm($name, $text, $labels, static function (Player $p, int $i) use ($options, $name): void {
            if (!isset($options[$i])) {
                return;
            }
            [, $answer, $gift] = $options[$i];
            if ($gift !== null) {
                $item = $gift();
                if ($p->getInventory()->canAddItem($item)) {
                    $p->getInventory()->addItem($item);
                    $answer .= "\n\n" . TF::GREEN . "Te dio: " . $item->getCustomName();
                } else {
                    $answer .= "\n\n" . TF::YELLOW . "Tenés el inventario lleno, hacé lugar y volvé.";
                }
            }
            $p->sendForm(new SimpleForm($name, $answer, ["Cerrar"], static function (Player $q, int $j): void {}));
        }));
    }

    public static function named(Item $item, string $name, int $count = 1): \Closure {
        return static fn(): Item => (clone $item)->setCount($count)->setCustomName($name);
    }

    /** La hora de Argentina, como la marca el Reloj Cucú. */
    public static function argentinaTime(): \DateTimeImmutable {
        return new \DateTimeImmutable("now", new \DateTimeZone("America/Argentina/Buenos_Aires"));
    }

    /** @return array{string, list<array{string,string,?\Closure}>} */
    private static function menu(string $kind): array {
        return match ($kind) {
            "catedral" => ["¡Bienvenido a la Catedral de Córdoba! Pasá despacito, que adentro se habla bajo.", [
                ["¿Es muy vieja?", "Muchísimo. Tardaron casi 200 años en terminarla: la consagraron en 1784. Por eso mezcla estilos, como si la hubieran hecho varias generaciones.", null],
                ["¿Qué hay arriba?", "Una cúpula con ventanas alrededor, que desde adentro se ve altísima. Entrá y mirá para arriba en el medio de la iglesia.", null],
                ["¿Y las torres?", "Tienen campanas. Fijate en el reloj de la torre que mira a la plaza.", null],
                ["¿Qué es lo dorado del fondo?", "Es el retablo del altar mayor: madera tallada y cubierta de oro.", null],
            ]],
            "cabildo" => ["Este es el Cabildo de Córdoba. Acá se reunían los que gobernaban la ciudad en tiempos de la colonia.", [
                ["¿Qué son los arcos de afuera?", "Es la recova: una galería con arcos para caminar a la sombra y protegerse de la lluvia. Arriba hay otra galería igual: subí por la escalera del rincón.", null],
                ["¿Qué hay en el patio?", "Un aljibe: ahí se juntaba el agua de lluvia para tomar. Y naranjos, como en las casas de antes.", null],
                ["¿Qué pasa arriba?", "En la sala de arriba se hacían las reuniones del Cabildo. Está la mesa, los bancos y la bandera.", null],
            ]],
            "compania" => ["Esta es la Iglesia de la Compañía de Jesús. Es la iglesia más antigua del país que sigue en pie.", [
                ["¿Por qué el techo es de madera?", "Lo diseñó un hermano jesuita que antes había sido constructor de barcos. Por eso la bóveda parece el casco de un barco dado vuelta. Entrá y mirá para arriba.", null],
                ["¿Qué es la Manzana Jesuítica?", "La iglesia, la Universidad y el colegio que armaron los jesuitas en esta manzana. Desde el año 2000 es Patrimonio de la Humanidad.", null],
                ["¿Y la calle de al lado?", "Es Obispo Trejo, por el obispo que ayudó a fundar la Universidad en 1613. Por eso a Córdoba le dicen la Docta.", null],
            ]],
            "cuarteto" => ["¡Eeeh, qué hacés! ¿Bailamos un cuartetazo?", [
                ["¿Qué es el cuarteto?", "La música de Córdoba. Nació acá en los años cuarenta. Se baila en ronda y con el ritmo del tunga-tunga.", null],
                ["Enseñame un paso", "Fácil: un pasito para un lado, otro para el otro, y vas girando en ronda con todos. ¡Subite al tablado!", null],
                ["Dame un disco", "Tomá, ponelo en la rocola del tablado y que suene.", self::named(VanillaItems::RECORD_CHIRP(), "Disco de cuarteto")],
            ]],
            "alfajores" => ["¡Hola! ¿Querés probar un alfajor cordobés? Son los más ricos del lago.", [
                ["Dame uno", "Alfajor cordobés: masa blanda, relleno de dulce de frutas y bañado en glasé de azúcar. ¡Llevate dos!", self::named(VanillaItems::COOKIE(), "Alfajor cordobés", 2)],
                ["¿En qué se diferencia?", "El de Córdoba tiene relleno de fruta y glasé blanco que cruje. El de Buenos Aires suele ser de chocolate con dulce de leche.", null],
                ["¿Qué hay para hacer acá?", "Pasear por la costanera, subir al paseo del dique San Roque, mirar el Reloj Cucú y andar en los botes cisne.", null],
            ]],
            "helados" => ["¡Hace calor! ¿Un heladito?", [
                ["Uno de dulce de leche", "Dulce de leche granizado, el más pedido de la Argentina.", self::named(VanillaItems::HONEY_BOTTLE(), "Helado de dulce de leche")],
                ["Uno de frutilla", "Frutilla a la crema, bien frío.", self::named(VanillaItems::SWEET_BERRIES(), "Helado de frutilla", 3)],
                ["¿Qué es ese lago?", "El lago San Roque. Se formó cuando hicieron el dique: el primero en 1891 y el actual en 1944.", null],
            ]],
            "reloj" => self::relojero(),
            "guardaparque" => ["Hola, soy guardaparque de las sierras. ¿Vas a subir al cerro?", [
                ["¿Por dónde subo?", "Por el portón de troncos, al pie del cerro, sale el sendero. Da vueltas alrededor del cerro hasta la cumbre, donde hay una cruz y un banco para mirar todo.", null],
                ["¿Cuál es el cerro más alto de Córdoba?", "El Champaquí: 2790 metros. Se sube en dos o tres días caminando, con baqueanos.", null],
                ["¿Hay cóndores?", "Sí, en la Quebrada del Condorito, acá en las sierras. Son las aves voladoras más grandes del mundo y planean sin mover las alas.", null],
                ["¿Qué árboles son estos?", "Algarrobos, con la copa ancha y chata, y espinillos, que tienen flores amarillas con perfume. Si subís, no los cortes.", null],
            ]],
            "pinturas" => ["Shh... Estás en el alero de las pinturas. Miralas de lejos, sin tocarlas.", [
                ["¿Quién las pintó?", "Los comechingones, que vivían en estas sierras mucho antes de que llegaran los españoles. Las más famosas de Córdoba están en Cerro Colorado.", null],
                ["¿Qué son los huecos en la piedra?", "Morteros: ahí molían maíz y algarroba con otra piedra. Todavía se ven en muchos lugares de las sierras.", null],
                ["¿Qué dibujaban?", "Manos, soles, guanacos, personas y figuras que todavía no sabemos qué significan. Hay que cuidarlas: tienen cientos de años.", null],
            ]],
            default => ["¡Hola!", []],
        };
    }

    /** @return array{string, list<array{string,string,?\Closure}>} */
    private static function relojero(): array {
        $now = self::argentinaTime();
        $next = 5 - ((int) $now->format("i") % 5);
        return ["¡Bienvenido al Reloj Cucú! Yo le doy cuerda todos los días.", [
            ["¿Qué hora es?", "Son las " . $now->format("H:i") . ", hora de Argentina. Mirá las agujas del reloj: marcan lo mismo.", null],
            ["¿Cuándo sale el pájaro?", "Acá el cucú sale cada 5 minutos, y a la hora en punto canta tantas veces como la hora. Ahora falta" . ($next === 1 ? " 1 minuto." : "n " . $next . " minutos."), null],
            ["¿Por qué es famoso?", "Es el símbolo de Villa Carlos Paz. Es una casa con forma de reloj de cuco gigante, como los de las montañas de Alemania.", null],
            ["¿Qué son las piñas que cuelgan?", "Son las pesas. En los relojes de cuco de verdad, bajan despacito y hacen andar el reloj.", null],
        ]];
    }
}
