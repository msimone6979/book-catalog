<?php

namespace App\Web;

/**
 * Version of the application, read from package.json: the only place to update
 * when a new version is released.
 */
final class Versione
{
    /**
     * The version, such as "1.0.0", or null when the file is missing or has no
     * valid version: the pages must work anyway.
     */
    public static function corrente(?string $file = null): ?string
    {
        $file ??= dirname(__DIR__, 2) . '/package.json';
        if (!is_file($file)) {
            return null;
        }

        $dati = json_decode((string) file_get_contents($file), true);
        $versione = is_array($dati) ? ($dati['version'] ?? null) : null;

        return is_string($versione) && $versione !== '' ? $versione : null;
    }
}
