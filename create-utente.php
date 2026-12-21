<?php
/**
 * Create the development user (msimone / password).
 *
 * Usage: php create-utente.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/bootstrap.php';

use entities\Utente;

$u = new Utente();
$u->setNome('Matteo');
$u->setCognome('Simone');
$u->setUsername('msimone');
$u->setPassword('password');
$u->setLivello(1);

$entity_manager->persist($u);
$entity_manager->flush();

echo "Utente creato: msimone\n";
