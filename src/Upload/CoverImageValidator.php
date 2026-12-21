<?php

namespace App\Upload;

/**
 * Validates a cover image uploaded through $_FILES before it is stored.
 *
 * The original file name is kept, because the pages save it as the article's
 * "immagine" field, but it must be a plain name with an image extension and
 * the content must really be an image of that type.
 */
class CoverImageValidator
{
    /** Allowed extensions and the MIME type the content must have. */
    public const ALLOWED_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    /** Extensions a web server may execute or render, rejected anywhere in the name. */
    private const DANGEROUS_SEGMENTS = '/^(php\d?|phtml|phar|pht|phps|inc|cgi|pl|py|sh|asp|aspx|jsp|shtml|html?|svgz?|htaccess|user)$/';

    private const MAX_NAME_LENGTH = 200;

    public function __construct(private int $maxBytes)
    {
    }

    /**
     * @param array $file one entry of $_FILES
     * @return string the file name to store the image under
     * @throws InvalidUploadException
     */
    public function validate(array $file): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new InvalidUploadException("Hai dimenticato di inserire l'immagine, riprova.");
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidUploadException($this->sizeMessage());
        }
        if ($error !== UPLOAD_ERR_OK || !isset($file['tmp_name'], $file['name']) || !is_file($file['tmp_name'])) {
            throw new InvalidUploadException("Errore in fase di caricamento dell'immagine.");
        }

        $size = (int) ($file['size'] ?? filesize($file['tmp_name']));
        if ($size <= 0 || $size > $this->maxBytes) {
            throw new InvalidUploadException($this->sizeMessage());
        }

        $name = $this->safeName((string) $file['name']);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($mime !== self::ALLOWED_TYPES[$extension] || $imageInfo === false
            || $imageInfo['mime'] !== self::ALLOWED_TYPES[$extension]) {
            throw new InvalidUploadException('Il file non è un\'immagine valida.');
        }

        return $name;
    }

    private function safeName(string $originalName): string
    {
        // Drop any client supplied path, on both separators
        $name = trim(basename(str_replace('\\', '/', $originalName)));

        if ($name === '' || $name[0] === '.' || mb_strlen($name) > self::MAX_NAME_LENGTH
            || !preg_match('/^[\p{L}\p{N} ._()\-]+$/u', $name)) {
            throw new InvalidUploadException(
                'Nome del file non valido: usa solo lettere, numeri, spazi, punti, trattini e parentesi.'
            );
        }

        $segments = explode('.', strtolower($name));
        $extension = array_pop($segments);
        if (count($segments) === 0 || !isset(self::ALLOWED_TYPES[$extension])) {
            throw new InvalidUploadException(
                'Formato non supportato: sono ammessi solo ' . implode(', ', array_keys(self::ALLOWED_TYPES)) . '.'
            );
        }
        foreach ($segments as $segment) {
            if (preg_match(self::DANGEROUS_SEGMENTS, $segment)) {
                throw new InvalidUploadException('Nome del file non valido.');
            }
        }

        return $name;
    }

    private function sizeMessage(): string
    {
        return 'La dimensione massima del file è ' . round($this->maxBytes / 1000000, 1) . ' MB.';
    }
}
