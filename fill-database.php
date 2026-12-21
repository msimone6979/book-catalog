<?php
/**
 * Fill the database with fake data for development.
 *
 * Usage: php fill-database.php (after create-utente.php, or the wish lists
 * stay empty)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/bootstrap.php';

use App\Database\Database;
use entities\Album;
use entities\Articolo;
use entities\Azienda;
use entities\Desiderio;
use entities\Film;
use entities\Persona;
use entities\RuoloPersona;
use entities\Utente;
use entities\Volume;

$entityManager = Database::entityManager();

$faker = Faker\Factory::create('it_IT');

// Some articles are not in the catalog yet, but in the wish list of one or more users
$utenti = $entityManager->getRepository(Utente::class)->findAll();
$desidera = function (Articolo $articolo) use ($entityManager, $faker, $utenti): void {
    if (!$utenti || !$faker->boolean(25)) {
        return;
    }
    $articolo->setInCatalogo(false);
    foreach ($faker->randomElements($utenti, $faker->numberBetween(1, min(2, count($utenti)))) as $utente) {
        $entityManager->persist(new Desiderio($utente, $articolo));
    }
};

// Persone
$persone = [];
for ($i = 0, $n = rand(5, 20); $i < $n; $i++) {
    $persona = (new Persona())
        ->setNome($faker->unique()->firstName)
        ->setCognome($faker->lastName)
        ->setNote($faker->text(25))
        ->setNazionalita($faker->country);
    $entityManager->persist($persona);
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
    $entityManager->persist($azienda);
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
        ->setFormatoCartaceo($faker->boolean)
        ->setFormatoEbook($faker->boolean)
        ->setCasaEditrice($faker->randomElement($aziende));

    foreach ($faker->randomElements($persone, $faker->numberBetween(1, 2)) as $autore) {
        $volume->addPersona($autore, RuoloPersona::AUTORE);
    }
    if ($faker->boolean(20)) {
        $volume->addPersona($faker->randomElement($persone), RuoloPersona::TRADUTTORE);
    }

    $entityManager->persist($volume);
    $desidera($volume);
}
$entityManager->flush();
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
        ->setCasaProduzione($faker->randomElement($aziende))
        ->setRegisti([$faker->randomElement($persone)])
        ->setAttori($faker->randomElements($persone, min(count($persone), $faker->numberBetween(2, 4))));

    $entityManager->persist($film);
    $desidera($film);
}
$entityManager->flush();
echo "Generati $n film\n";

// Album
$n = rand(10, 30);
for ($i = 0; $i < $n; $i++) {
    $album = (new Album())
        ->setTitolo(rtrim($faker->unique()->sentence(3), '.'))
        ->setDescrizione($faker->paragraph(3, true))
        ->setGenere($faker->randomElement(['Rock', 'Jazz', 'Pop', 'Classica', 'Elettronica', 'Cantautorato']))
        ->setPrezzo($faker->randomFloat(2, 5, 40))
        ->setAnno($faker->numberBetween(1950, 2026))
        ->setTracce($faker->numberBetween(6, 20))
        ->setDurata($faker->numberBetween(30, 80))
        ->setLingua($faker->randomElement(['Italiano', 'Inglese', 'Strumentale']))
        ->setSupporto($faker->randomElement(Album::SUPPORTI))
        ->setAscoltato($faker->boolean)
        ->setEtichetta($faker->randomElement($aziende))
        ->setArtisti([$faker->randomElement($persone)])
        ->setCompositori($faker->randomElements($persone, min(count($persone), $faker->numberBetween(1, 2))));

    $entityManager->persist($album);
    $desidera($album);
}
$entityManager->flush();
echo "Generati $n album\n";
