<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/** Lo que cuenta y lo que te da cada personaje de Misiones. */
final class MisionesTalk {

    public static function open(Player $player, string $kind, string $name): void {
        CordobaTalk::show($player, $name, self::menu($kind));
    }

    /** @return array{string, list<array{string,string,?\Closure}>} */
    private static function menu(string $kind): array {
        return match ($kind) {
            "guardaparque" => ["¡Bienvenido al Parque Nacional Iguazú! Estás frente a las Cataratas.", [
                ["¿Cuántos saltos hay?", "Son unos 275 saltos de agua, en forma de herradura. El río Iguazú cae de golpe por un escalón de roca de basalto, la piedra que dejaron volcanes de hace millones de años.", null],
                ["¿Qué es la Garganta del Diablo?", "El salto más grande, allá al fondo: un hueco donde el agua cae por todos lados. Subí por la escalera del este y seguí el paseo de arriba hasta el balcón: el ruido es tremendo.", null],
                ["¿Y la cueva detrás del agua?", "Por el paseo de abajo, el del lado oeste, se llega a una cortina de agua. Atrás hay una cueva... los guaraníes dicen que ahí vive el Pombero. Si entrás, andá con espada.", null],
                ["¿Son una maravilla?", "Sí: en 2011 las eligieron una de las Siete Maravillas Naturales del mundo. Las comparten la Argentina y Brasil.", null],
                ["Dame algo para el calor", "Tomá un jugo de naranja bien fresco. En la selva hace calor y hay mucha humedad.", CordobaTalk::named(VanillaItems::HONEY_BOTTLE(), "Jugo de naranja misionera")],
            ]],
            "pasarelas" => ["¡Llegaste a la Garganta del Diablo! Agarrate fuerte de la baranda.", [
                ["¿Cuánta agua cae?", "Muchísima: en un día normal, más de mil metros cúbicos por segundo. Es como vaciar media pileta olímpica cada segundo. Cuando llueve mucho, todavía más.", null],
                ["¿Por qué hay arcoíris?", "El agua que cae levanta una nube de gotitas. El sol las atraviesa y se separa en colores. Mirá para el pozo, que casi siempre hay uno.", null],
                ["¿Qué son esos pájaros?", "Son vencejos. Hacen sus nidos en la roca detrás de las cascadas y atraviesan el agua volando. Son los únicos que se animan.", null],
                ["Regalame algo", "Tomá una pluma de vencejo que encontré en la baranda.", CordobaTalk::named(VanillaItems::FEATHER(), "Pluma de vencejo")],
            ]],
            "guiaruinas" => ["Bienvenido a San Ignacio Miní, una de las misiones jesuíticas de los guaraníes.", [
                ["¿Qué era este lugar?", "Un pueblo entero, hace más de 300 años. Acá vivían unos 4.000 guaraníes con unos pocos sacerdotes jesuitas. Trabajaban la tierra, hacían música, tallaban la piedra y criaban ganado.", null],
                ["¿Por qué está en ruinas?", "En 1767 el rey de España echó a los jesuitas de América. Los pueblos se fueron vaciando y la selva se los fue comiendo. Hoy son Patrimonio de la Humanidad.", null],
                ["¿Qué hay para ver?", "La iglesia con su fachada tallada, el colegio con el claustro de arcos, y las hileras de casas donde vivían las familias. Todo alrededor de esta plaza.", null],
                ["Dame un mapa", "Tomá, una brújula para no perderte en la selva.", CordobaTalk::named(VanillaItems::COMPASS(), "Brújula de la misión")],
            ]],
            "arqueologa" => ["¡Hola! Estoy estudiando las piedras de la iglesia.", [
                ["¿Quién talló la fachada?", "Los artistas guaraníes. Mezclaron lo que enseñaban los jesuitas con cosas de la selva: si mirás bien, hay ángeles, pero también hojas, flores y animales de acá.", null],
                ["¿De qué es la piedra?", "Es arenisca roja de la zona. La cortaban en bloques y los subían sin máquinas, con poleas y bueyes.", null],
                ["¿Qué buscás?", "Cosas que la gente dejó: pedazos de vasijas, herramientas, monedas. Cada cosa cuenta un poquito de cómo vivían.", null],
                ["¿Puedo ayudarte?", "¡Claro! Tomá esta pala chica. Cavá con cuidado, que todo es frágil.", CordobaTalk::named(VanillaItems::IRON_SHOVEL(), "Pala de arqueóloga")],
            ]],
            "musico" => ["♪ En las misiones se hacía muchísima música.", [
                ["¿Qué tocaban?", "Violines, arpas, flautas y hasta órganos. Los guaraníes construían sus propios instrumentos y cantaban en coros. Los europeos que venían de visita no lo podían creer.", null],
                ["¿Y la música de ahora?", "En Misiones se toca el chamamé y la polca paraguaya, con acordeón y guitarra. Y el arpa paraguaya, que viene de esa época.", null],
                ["Tocá algo", "Tomá este disco, ponelo en una tocadiscos y bailamos.", CordobaTalk::named(VanillaItems::RECORD_CAT(), "Disco de chamamé")],
            ]],
            "yerbatero" => ["¡Buenas! Esta es mi chacra. Acá hacemos yerba mate.", [
                ["¿Cómo se hace la yerba?", "Primero se cosechan las hojas en el yerbal. Después se pasan rápido por el fuego, eso es el zapecado. Se secan en el barbacuá, se muelen, y se dejan estacionar un año en bolsas antes de venderla.", null],
                ["¿Qué es el barbacuá?", "El secadero de al lado: un catre de palos arriba del fuego. Las hojas se secan con el calor y el humo. Por eso la yerba tiene ese gusto.", null],
                ["¿Quién inventó el mate?", "Los guaraníes. Ellos ya tomaban la yerba hace muchísimo. Después los jesuitas aprendieron a plantarla en hileras, como este yerbal.", null],
                ["Convidame un mate", "Tomá, mate cocido con leche, para que no te quemes la lengua.", CordobaTalk::named(VanillaItems::HONEY_BOTTLE(), "Mate cocido")],
            ]],
            "tarefero" => ["¡Hola! Soy tarefero: cosecho la yerba a mano.", [
                ["¿Cómo se cosecha?", "Se cortan las ramas con tijera y se van juntando las hojas en el raído, esa bolsa grande de lona. Un raído lleno pesa como cien kilos.", null],
                ["¿Cuándo se cosecha?", "Entre abril y septiembre, cuando la planta descansa. Después se la deja crecer de nuevo.", null],
                ["Prestame la tijera", "Tomá, pero cuidado con los dedos.", CordobaTalk::named(VanillaItems::SHEARS(), "Tijera de tarefero")],
            ]],
            "chipera" => ["¡Chipá calentito, recién salido del horno!", [
                ["Dame chipá", "Tomá, de queso, crocante afuera y blandito adentro.", CordobaTalk::named(VanillaItems::BREAD(), "Chipá", 4)],
                ["¿De qué está hecho?", "Almidón de mandioca, queso, huevo y un poquito de grasa. No lleva harina de trigo. Es comida guaraní, como la sopa paraguaya y el mbeyú.", null],
                ["¿Qué es la mandioca?", "Una raíz que crece en toda la selva. Se cocina, se hace harina y almidón. Los guaraníes la plantaban mucho antes de que llegaran los españoles.", null],
            ]],
            "hito" => ["Estás en el Hito Tres Fronteras.", [
                ["¿Qué significa?", "Acá se juntan tres países: la Argentina, Brasil y Paraguay. El río Iguazú separa a la Argentina de Brasil, y el Paraná separa a los dos de Paraguay.", null],
                ["¿Por qué tienen colores?", "Cada hito está pintado con los colores de la bandera de su país: el nuestro celeste y blanco, el de Brasil verde y amarillo, y el de Paraguay rojo, blanco y azul.", null],
                ["¿Puedo ir a Brasil?", "Cruzá el puentecito sobre el Iguazú y llegás al hito brasileño. Para el de Paraguay vas a tener que nadar el Paraná.", null],
                ["Dame algo", "Tomá un pescado del Paraná: un dorado, recién asado.", CordobaTalk::named(VanillaItems::COOKED_FISH(), "Dorado asado", 2)],
            ]],
            default => ["¡Hola!", []],
        };
    }
}
