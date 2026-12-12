<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use ArgentinaCraft\Core\Forms\SimpleForm;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;

/** Lo que dice y lo que te da cada persona que atiende en Corrientes y en el Planetario. */
final class BaStaffTalk {

    public static function open(Player $player, string $kind, string $name): void {
        [$text, $options] = self::menu($kind);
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

    private static function named(Item $item, string $name, int $count = 1): \Closure {
        return static fn(): Item => (clone $item)->setCount($count)->setCustomName($name);
    }

    /** @return array{string, list<array{string,string,?\Closure}>} */
    private static function menu(string $kind): array {
        if (str_starts_with($kind, "teatro:")) {
            return self::theater(substr($kind, 7));
        }
        return match ($kind) {
            "pizza" => ["¡Buenas! ¿Qué te sirvo? Acá se come de parado en la barra o sentado en el salón.", [
                ["Una porción de muzza", "Muzzarella al molde, bien alta y con mucho queso. ¡Cuidado que quema!", self::named(VanillaItems::PUMPKIN_PIE(), "Porción de muzza")],
                ["Una de fainá", "Fainá de harina de garbanzos: se pone arriba de la porción y se come junto. Eso es pizza a caballo.", self::named(VanillaItems::BREAD(), "Fainá")],
                ["Contame de Güerrín", "Güerrín abrió en 1932 acá en Corrientes. Las pizzas se hacen en los hornos de ladrillo del fondo, mirá el fuego.", null],
            ]],
            "confiteria" => ["Bienvenido a La Ideal. Abajo, café con masas; arriba, el salón de baile.", [
                ["Una medialuna", "Medialuna de manteca, recién salida. Para mojar en el café con leche.", self::named(VanillaItems::BREAD(), "Medialuna", 2)],
                ["Masas finas", "Una bandejita de masas finas, como se pedían hace cien años.", self::named(VanillaItems::COOKIE(), "Masa fina", 3)],
                ["Contame de La Ideal", "La Ideal abrió en 1912 en la esquina de Suipacha y Corrientes. Mirá el vitral del techo y las columnas de mármol.", null],
            ]],
            "tango" => ["¿Venís a la milonga? Acá se baila tango desde hace más de cien años.", [
                ["¿Cómo se baila?", "Se camina abrazados, al ritmo de la orquesta. Paso a la izquierda, ocho adelante y pausa. ¡Probá en la pista de madera!", null],
                ["¿Qué es una milonga?", "Así se llama el baile de tango, y también un ritmo más rápido y alegre que el tango.", null],
                ["¿Quién tocaba acá?", "Orquestas típicas: bandoneón, violines, piano y contrabajo. La orquesta toca en el escenario del fondo.", null],
            ]],
            "cafe" => ["¡Buenas! Sentate donde quieras. ¿Qué tomás?", [
                ["Un cortado y una medialuna", "Cortado en jarrito y medialuna. El clásico de los cafés de Corrientes.", self::named(VanillaItems::BREAD(), "Medialuna")],
                ["Un tostado", "Tostado de jamón y queso, bien crocante.", self::named(VanillaItems::BAKED_POTATO(), "Tostado")],
                ["¿Por qué tantos cafés?", "Corrientes era la calle de los teatros, las librerías y los cafés abiertos toda la noche. Por eso le dicen la calle que nunca duerme.", null],
            ]],
            "libro" => ["Pasá y mirá tranquilo, hay libros hasta el techo. Arriba está la sala de lectura.", [
                ["Recomendame un libro", "Llevate este, de Borges. Cuentos cortos con laberintos, espejos y tigres.", self::named(VanillaItems::BOOK(), "El Aleph, de Borges")],
                ["Uno de aventuras", "Este de Quiroga: cuentos de la selva de Misiones, con animales que hablan.", self::named(VanillaItems::BOOK(), "Cuentos de la selva, de Quiroga")],
                ["¿Por qué hay tantas librerías?", "En Corrientes las librerías abren hasta tarde, para la gente que sale del teatro. Algunas venden libros usados muy baratos.", null],
            ]],
            "discos" => ["¡Hola! Tenemos tango, folclore y rock nacional. Probalos en las rocolas.", [
                ["Un disco de tango", "Gardel y Piazzolla, lo mejor del tango. Ponelo en una rocola y escuchalo.", self::named(VanillaItems::RECORD_CAT(), "Disco de tango")],
                ["Un disco de rock nacional", "Rock argentino para escuchar fuerte. Ponelo en la rocola de arriba.", self::named(VanillaItems::RECORD_13(), "Disco de rock nacional")],
                ["¿Qué hay arriba?", "Arriba está la sala para escuchar discos en sillones, y más arriba un estudio de grabación.", null],
            ]],
            "kiosco" => ["¡Hola! ¿Qué llevás?", [
                ["Un alfajor", "Alfajor de chocolate con dulce de leche. El mejor amigo del porteño.", self::named(VanillaItems::COOKIE(), "Alfajor", 2)],
                ["Unos caramelos", "Unos caramelos para el camino.", self::named(VanillaItems::COOKIE(), "Caramelo", 4)],
                ["¿Cuándo cierran?", "Los kioscos de Corrientes no cierran casi nunca. Siempre hay uno abierto.", null],
            ]],
            "paseo" => ["¡Bienvenido al Paseo La Plaza! Hay salas chicas a los costados y un café en el fondo.", [
                ["¿Qué obras hay?", "En las dos salitas hay funciones todo el día. Entrá a la de la izquierda o a la de la derecha y sentate.", null],
                ["¿Qué es este lugar?", "Es un pasaje con jardín, fuente, teatros y cafés, en el medio de Corrientes.", null],
            ]],
            "planetario" => ["¡Hola! Soy la guía del Planetario Galileo Galilei. Subí la escalera y sentate a mirar el cielo.", [
                ["¿Dónde está la Cruz del Sur?", "Mirá hacia el sur dentro de la cúpula: las cuatro estrellas más brillantes en cruz. Sirve para encontrar el sur de noche.", null],
                ["¿Y las Tres Marías?", "Son tres estrellas en fila, del lado norte de la cúpula. Forman parte de la constelación de Orión.", null],
                ["¿Qué es el aparato del medio?", "Es el proyector de estrellas: tiene dos bochas que proyectan el cielo del hemisferio norte y del sur.", null],
                ["¿Y la piedra de afuera?", "Es un meteorito de Campo del Cielo, en el Chaco. Cayó del espacio hace miles de años.", null],
            ]],
            default => ["¡Hola!", []],
        };
    }

    /** @return array{string, list<array{string,string,?\Closure}>} */
    private static function theater(string $key): array {
        $about = match ($key) {
            "rex" => "El Gran Rex es uno de los teatros más grandes de Corrientes. Acá tocan bandas y hay grandes espectáculos.",
            "sanmartin" => "El San Martín es el teatro de la ciudad. Arriba del hall hay una torre con salas de fotos, oficinas y una terraza mirador.",
            "opera" => "El Ópera tiene la fachada blanca de estilo art decó y un letrero que se ve desde toda la cuadra.",
            "astral" => "El Astral es un teatro clásico de Corrientes, de comedias musicales.",
            default => "El Lola Membrives lleva el nombre de una actriz muy famosa del teatro argentino.",
        };
        return ["¡Buenas! ¿Tenés entrada? Pasá, la función está por empezar.", [
            ["¿Dónde me siento?", "Platea abajo, entrando derecho. Pullman arriba: subí por las escaleras del hall. Desde el pullman se ve todo el escenario.", null],
            ["Quiero un programa", "Acá tenés el programa de la función.", self::named(VanillaItems::PAPER(), "Programa de la función")],
            ["Contame del teatro", $about, null],
        ]];
    }
}
