<?php

namespace App\Web;

/**
 * Saves an image (cover, user photo) uploaded with a web form.
 *
 * Only real images are accepted, and the file gets a random name, so an
 * upload can never overwrite another file or be run as a script.
 */
final class ImageUpload
{
    private const TYPES = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];

    public function __construct(private string $directory, private int $maxBytes)
    {
    }

    /**
     * @param array|null $file one entry of $_FILES
     * @return string|null name of the saved file, null when nothing was uploaded
     * @throws \InvalidArgumentException when the file is not a valid image
     */
    public function save(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE) {
            // Refused by PHP, whose limit can be lower than ours
            throw new \InvalidArgumentException('Immagine troppo grande (massimo ' . ini_get('upload_max_filesize') . 'B)');
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new \InvalidArgumentException("Errore durante il caricamento dell'immagine");
        }
        if ($file['size'] > $this->maxBytes) {
            throw new \InvalidArgumentException('Immagine troppo grande (massimo ' . round($this->maxBytes / 1000000) . ' MB)');
        }

        $info = @getimagesize($file['tmp_name']);
        $extension = $info ? (self::TYPES[$info[2]] ?? null) : null;
        if ($extension === null) {
            throw new \InvalidArgumentException("Il file caricato non è un'immagine JPEG, PNG, GIF o WebP");
        }

        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true)) {
            throw new \RuntimeException("Impossibile creare la cartella delle immagini");
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], $this->directory . '/' . $name)) {
            throw new \RuntimeException("Impossibile salvare l'immagine");
        }

        return $name;
    }
}
