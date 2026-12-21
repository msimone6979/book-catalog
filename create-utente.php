<?php
/**
 * Create the development users: msimone and ospite (password: password).
 * Two users, to try the wish lists. Those already there are left as they are.
 *
 * Usage: php create-utente.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/bootstrap.php';

use App\Database\Database;
use entities\Utente;

$entityManager = Database::entityManager();

foreach ([['Matteo', 'Simone', 'msimone', 1], ['Utente', 'Ospite', 'ospite', 0]] as [$nome, $cognome, $username, $livello]) {
    if ($entityManager->getRepository(Utente::class)->findOneBy(['username' => $username])) {
        echo "Utente già presente: $username\n";
        continue;
    }

    $utente = (new Utente())
        ->setNome($nome)
        ->setCognome($cognome)
        ->setUsername($username)
        ->setPassword('password')
        ->setLivello($livello);
    $entityManager->persist($utente);
    echo "Utente creato: $username\n";
}
$entityManager->flush();
