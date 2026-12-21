<?php
session_start(['read_and_close' => true]);
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/inc/inc.func.php';
require_once __DIR__ . '/inc/inc.conf.php';

use App\Upload\CoverImageValidator;
use App\Upload\InvalidUploadException;

header('Content-Type: application/json');

function uploadResponse(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

if (!isUserLoggedIn()) {
    uploadResponse(401, ['error' => 'Sessione scaduta: effettua di nuovo il login.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['immagine']) || !is_array($_FILES['immagine'])) {
    uploadResponse(400, ['error' => "Errore in fase di caricamento dell'immagine."]);
}

$file = $_FILES['immagine'];

// The cover field accepts a single file
if (is_array($file['name'])) {
    uploadResponse(400, ['error' => 'Puoi caricare una sola immagine alla volta.']);
}

try {
    $name = (new CoverImageValidator(MAX_FILE_MB * 1000000))->validate($file);
} catch (InvalidUploadException $e) {
    // Status 200 so the upload widget shows the message instead of a generic error
    uploadResponse(200, ['error' => $e->getMessage()]);
}

$directory = IMG_PATH_ROOT . '/copertine';
if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
    uploadResponse(500, ['error' => "Errore in fase di salvataggio dell'immagine."]);
}

if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
    uploadResponse(500, ['error' => "Errore in fase di salvataggio dell'immagine."]);
}

uploadResponse(200, ['success' => 'File caricato correttamente.']);
