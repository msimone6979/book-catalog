<?php
/**
 * One-off migration: hash every user password still stored in clear text.
 *
 * Usage: php bin/hash-passwords.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../repository/UtenteRepository.php';

$utenteRepository = new UtenteRepository();
$count = $utenteRepository->hashLegacyPasswords();

echo "Passwords hashed: $count" . PHP_EOL;
