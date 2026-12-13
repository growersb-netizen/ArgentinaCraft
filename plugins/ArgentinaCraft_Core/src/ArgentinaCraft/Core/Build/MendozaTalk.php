<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Build;

use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/** Lo que cuenta y lo que te da cada personaje de Mendoza. */
final class MendozaTalk {

    public static function open(Player $player, string $kind, string $name): void {
        CordobaTalk::show($player, $name, self::menu($kind));
    }

    /** @return array{string, list<array{string,string,?\Closure}>} */
    private static function menu(string $kind): array {
        return match ($kind) {
            "bodeguero" => ["¡Bienvenido a la bodega! Acá las uvas se convierten en vino. Para vos tengo jugo de uva, recién exprimido.", [
                ["Dame un jugo de uva", "Jugo de uva Malbec, sin nada agregado. Las uvas son de las hileras de acá al lado.", CordobaTalk::named(VanillaItems::HONEY_BOTTLE(), "Jugo de uva")],
                ["¿Cómo se hace el vino?", "Primero se cosechan las uvas, se muelen y el jugo va a los tanques de acero. Ahí fermenta unos días. Después se pasa a los barriles de roble para que descanse, y al final se embotella y se guarda en la cava.", null],
                ["¿Qué hay abajo?", "La cava: un sótano fresco y oscuro, donde las botellas esperan acostadas. Bajá por la escalera del fondo, a la derecha.", null],
                ["¿Qué es el Malbec?", "Una uva que vino de Francia y en Mendoza se dio mejor que en ningún lado. Hoy es la uva bandera de la Argentina. Su día es el 17 de abril.", null],
            ]],
            "vendimiador" => ["¡Hola! Estamos en plena vendimia, cosechando las uvas a mano.", [
                ["Dame un racimo", "Tomá, uvas recién cortadas. Las violetas son Malbec y las verdes son Torrontés, una uva blanca bien argentina.", CordobaTalk::named(VanillaItems::SWEET_BERRIES(), "Racimo de uvas", 4)],
                ["¿Por qué hay rosas en la punta?", "Es una costumbre de los viñedos: las rosas se enferman antes que la vid, entonces avisan si viene una plaga.", null],
                ["¿Cómo se riega si acá llueve poco?", "Con el agua del deshielo de la cordillera. Baja por ríos y canales hasta las acequias, que llevan el agua a cada finca.", null],
                ["¿Qué es la vendimia?", "La cosecha de la uva, entre febrero y abril. Al final se festeja con la Fiesta de la Vendimia en el Teatro Griego del parque.", null],
            ]],
            "empanadas" => ["¡Empanadas mendocinas, calentitas del horno de barro!", [
                ["Dame dos", "Carne cortada a cuchillo, cebolla, huevo y aceituna. Cuidado que queman.", CordobaTalk::named(VanillaItems::BAKED_POTATO(), "Empanada mendocina", 2)],
                ["¿Qué tienen de especial?", "Llevan bastante cebolla y una aceituna adentro, y se hacen en horno de barro. Acá se comen con una ensalada de tomate y cebolla que se llama la chilena.", null],
            ]],
            "heladero" => ["¿Un helado para el calor mendocino?", [
                ["Uno de dulce de leche", "Dulce de leche con nueces, como lo piden acá.", CordobaTalk::named(VanillaItems::HONEY_BOTTLE(), "Helado de dulce de leche")],
                ["Uno de uva", "Sorbete de uva Malbec, sin alcohol: rico y bien violeta.", CordobaTalk::named(VanillaItems::GLOW_BERRIES(), "Helado de uva", 3)],
            ]],
            "plaza" => ["Esta es la Plaza Independencia, el corazón de Mendoza.", [
                ["¿Por qué hay tantas plazas?", "En 1861 un terremoto destruyó la ciudad vieja. La volvieron a hacer acá, con calles anchas y cuatro plazas alrededor de esta, para que la gente tuviera adonde escapar si temblaba otra vez.", null],
                ["¿Qué son esas zanjas con agua?", "Son las acequias. Riegan los árboles de todas las calles. Sin ellas, Mendoza sería un desierto: llueve muy poco.", null],
                ["¿Qué es el edificio de columnas?", "El Teatro Independencia, de 1925. Entrá: tiene escenario, butacas rojas y palcos.", null],
                ["¿Adónde voy ahora?", "Por la calle del este está la peatonal Sarmiento, llena de negocios. Al sur, la Plaza España con sus azulejos. Y por la avenida hacia el oeste llegás a los portones del Parque San Martín.", null],
            ]],
            "reina" => ["¡Hola! Soy la Reina de la Vendimia. Este es el Teatro Griego, donde se hace la fiesta más grande de Mendoza.", [
                ["¿Qué pasa en la fiesta?", "Hay bailes, música, luces y fuegos artificiales. Cada departamento de Mendoza elige su reina, y al final de la noche se elige a la Reina Nacional de la Vendimia.", null],
                ["¿Desde cuándo se hace?", "La Fiesta Nacional de la Vendimia se hace desde 1936. En estas gradas entran miles y miles de personas.", null],
                ["Regalame algo", "Tomá un racimo de la cosecha, para que te traiga suerte.", CordobaTalk::named(VanillaItems::SWEET_BERRIES(), "Racimo de la Reina", 3)],
            ]],
            "gloria" => ["Llegaste a la cima del Cerro de la Gloria. Desde acá se ve toda la ciudad y la cordillera.", [
                ["¿Qué es el monumento?", "Es el monumento al Ejército de los Andes. Lo inauguraron en 1914 para recordar el cruce de la cordillera del general San Martín.", null],
                ["¿Qué hizo San Martín?", "En 1817 cruzó los Andes con miles de soldados, a pie y a caballo, para liberar a Chile y después al Perú. Fue una de las hazañas más grandes de la historia.", null],
                ["¿Quién está arriba de todo?", "La Libertad, con las cadenas rotas en las manos. Más abajo está el cóndor con las alas abiertas, y adelante San Martín a caballo.", null],
                ["¿Y los dibujos de bronce?", "Cuentan cómo se preparó el ejército: las mujeres cosiendo uniformes, los herreros, la gente donando lo que tenía. Toda Mendoza ayudó.", null],
            ]],
            "parque" => ["¡Bienvenido al Parque General San Martín!", [
                ["¿Qué hay para ver?", "El lago con su puente, el rosedal, el Teatro Griego y, al fondo, el Cerro de la Gloria. Seguí el camino de ladrillo.", null],
                ["¿Y estos portones?", "Son de hierro forjado y se hicieron en Inglaterra. Son la entrada más famosa del parque.", null],
                ["¿Quién lo hizo?", "Lo diseñó Carlos Thays, el mismo que hizo muchos parques de Buenos Aires. Plantaron miles de árboles en un lugar que era puro desierto.", null],
            ]],
            "guardaparque" => ["Bienvenido al Parque Provincial Aconcagua. Antes de subir, escuchá bien.", [
                ["¿Qué tan alto es?", "El Aconcagua tiene 6.961 metros. Es la montaña más alta de América y de todo el mundo fuera de Asia.", null],
                ["¿Cómo subo?", "Seguí el sendero de piedra: da la vuelta a la montaña subiendo despacio. A mitad de camino está Plaza de Mulas, el campamento base. Ahí descansás antes de la cumbre.", null],
                ["Dame algo para el frío", "Tomá un chocolate. Arriba hace muchísimo frío y viento.", CordobaTalk::named(VanillaItems::COOKIE(), "Chocolate de montaña", 3)],
                ["¿Y las minas?", "Las Minas de Paramillos están adentro de la montaña, la entrada es por el lado de la ciudad. Dicen que en la cueva helada vive un gigante. Llevá espada.", null],
            ]],
            "andinista" => ["¡Llegaste a Plaza de Mulas! Este es el campamento base del Aconcagua.", [
                ["¿Falta mucho?", "Un buen tramo. El sendero sigue dando vueltas hasta la cumbre. Arriba hay una cruz, una bandera y un cofre para los que llegan.", null],
                ["¿Para qué es la H?", "Es el helipuerto: si alguien se siente mal por la altura, lo bajan en helicóptero.", null],
                ["¿Qué es el apunamiento?", "El mal de altura. Arriba hay menos oxígeno y el cuerpo se cansa. Por eso los andinistas suben de a poco y descansan varios días acá.", null],
                ["Prestame algo", "Tomá mi largavista, para ver la cumbre desde acá.", CordobaTalk::named(VanillaItems::SPYGLASS(), "Largavista del andinista")],
            ]],
            default => ["¡Hola!", []],
        };
    }
}
