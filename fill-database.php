<?php
/**
 * Fill the database with fake data for development.
 *
 * Usage: php fill-database.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/bootstrap.php';

use entities\Azienda;
use entities\Film;
use entities\Persona;
use entities\RuoloPersona;
use entities\Volume;

$faker = Faker\Factory::create('it_IT');

// Persone
$persone = [];
for ($i = 0, $n = rand(5, 20); $i < $n; $i++) {
    $persona = (new Persona())
        ->setNome($faker->unique()->firstName)
        ->setCognome($faker->lastName)
        ->setNote($faker->text(25))
        ->setNazionalita($faker->country);
    $entity_manager->persist($persona);
    $persone[] = $persona;
}
echo "Generate " . count($persone) . " persone\n";

// Aziende (case editrici)
$aziende = [];
for ($i = 0, $n = rand(3, 15); $i < $n; $i++) {
    $azienda = (new Azienda())
        ->setDenominazione($faker->unique()->company)
        ->setNazione($faker->country)
        ->setUrl($faker->url);
    $entity_manager->persist($azienda);
    $aziende[] = $azienda;
}
echo "Generate " . count($aziende) . " aziende\n";

// Volumi
$n = rand(10, 40);
for ($i = 0; $i < $n; $i++) {
    $volume = (new Volume())
        ->setTitolo(rtrim($faker->unique()->sentence(3), '.'))
        ->setDescrizione($faker->paragraph(3, true))
        ->setGenere($faker->randomElement(['Romanzo', 'Saggio', 'Giallo', 'Fantascienza', 'Biografia']))
        ->setPrezzo($faker->randomFloat(2, 5, 40))
        ->setAnno($faker->year)
        ->setPagine($faker->numberBetween(100, 800))
        ->setLingua($faker->randomElement(['Italiano', 'Inglese', 'Francese']))
        ->setLetto($faker->boolean)
        ->setIsWish($faker->boolean(20))
        ->setFormatoCartaceo($faker->boolean)
        ->setFormatoEbook($faker->boolean)
        ->setCasaEditrice($faker->randomElement($aziende));

    foreach ($faker->randomElements($persone, $faker->numberBetween(1, 2)) as $autore) {
        $volume->addPersona($autore, RuoloPersona::AUTORE);
    }
    if ($faker->boolean(20)) {
        $volume->addPersona($faker->randomElement($persone), RuoloPersona::TRADUTTORE);
    }

    $entity_manager->persist($volume);
}
$entity_manager->flush();
echo "Generati $n volumi\n";

// Film
$n = rand(10, 30);
for ($i = 0; $i < $n; $i++) {
    $film = (new Film())
        ->setTitolo(rtrim($faker->unique()->sentence(3), '.'))
        ->setDescrizione($faker->paragraph(3, true))
        ->setGenere($faker->randomElement(['Drammatico', 'Commedia', 'Thriller', 'Fantascienza', 'Animazione', 'Documentario']))
        ->setPrezzo($faker->randomFloat(2, 5, 30))
        ->setAnno($faker->numberBetween(1940, 2026))
        ->setDurata($faker->numberBetween(75, 200))
        ->setLingua($faker->randomElement(['Italiano', 'Inglese', 'Francese']))
        ->setPaese($faker->country)
        ->setSupporto($faker->randomElement(Film::SUPPORTI))
        ->setVisto($faker->boolean)
        ->setIsWish($faker->boolean(20))
        ->setCasaProduzione($faker->randomElement($aziende))
        ->setRegisti([$faker->randomElement($persone)])
        ->setAttori($faker->randomElements($persone, min(count($persone), $faker->numberBetween(2, 4))));

    $entity_manager->persist($film);
}
$entity_manager->flush();
echo "Generati $n film\n";
