<?php
/**
 * Data of the end-to-end tests, which recognise what is theirs by its name:
 * users "e2e-...", articles, people and companies "[e2e] ...".
 *
 * Usage: php tests/e2e/dati.php crea-utente <username> <password>
 *        php tests/e2e/dati.php pulisci
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use App\Database\Database;
use entities\Utente;

$entityManager = Database::entityManager();
$comando = $argv[1] ?? '';

if ($comando === 'crea-utente' && isset($argv[2], $argv[3]) && str_starts_with($argv[2], 'e2e-')) {
    $utente = (new Utente())
        ->setNome('Prova')
        ->setCognome('Automatica')
        ->setUsername($argv[2])
        ->setPassword($argv[3])
        ->setLivello(0);
    $entityManager->persist($utente);
    $entityManager->flush();
    exit(0);
}

if ($comando === 'pulisci') {
    $connection = $entityManager->getConnection();

    foreach ($connection->fetchFirstColumn("SELECT foto FROM utente WHERE username LIKE 'e2e-%' AND foto IS NOT NULL") as $foto) {
        $file = dirname(__DIR__, 2) . '/upload/profili/' . basename((string) $foto);
        if (is_file($file)) {
            unlink($file);
        }
    }

    // Articles first: people and companies in use cannot be deleted
    $connection->executeStatement("DELETE FROM articolo WHERE titolo LIKE '[e2e]%'");
    $connection->executeStatement("DELETE FROM persona WHERE cognome LIKE '[e2e]%'");
    $connection->executeStatement("DELETE FROM azienda WHERE denominazione LIKE '[e2e]%'");
    $connection->executeStatement("DELETE FROM utente WHERE username LIKE 'e2e-%'");
    exit(0);
}

fwrite(STDERR, "Usage: php tests/e2e/dati.php crea-utente <e2e-username> <password> | pulisci\n");
exit(1);
