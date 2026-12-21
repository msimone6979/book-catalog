<?php

namespace App\Web;

/**
 * Builds the URLs of the application pages, so that links and assets work from
 * the pages in the module folders (film/, musica/...) as well as from the root,
 * whether the application is served at the domain root or in a subfolder.
 */
final class Url
{
    /**
     * Path of the application root on the web server: "" at the domain root,
     * "/catalogo" when it is served from a subfolder.
     */
    public static function base(): string
    {
        $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $relativo = self::paginaCorrente();
        if ($relativo === null || !str_ends_with($scriptName, '/' . $relativo)) {
            return '';
        }

        return substr($scriptName, 0, -strlen('/' . $relativo));
    }

    /**
     * URL of a page or asset, given its path from the application root.
     */
    public static function to(string $percorso = ''): string
    {
        return self::base() . '/' . ltrim($percorso, '/');
    }

    /**
     * Path of the running script from the application root, such as
     * "film/index.php", or null outside the application (CLI, tests).
     */
    public static function paginaCorrente(): ?string
    {
        $file = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $root = realpath(dirname(__DIR__, 2));
        if ($file === false || $root === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($root) + 1));
    }

    /**
     * Section of the menu the running page belongs to: "film/" for every page
     * in film/, the file name for the pages in the root.
     */
    public static function sezioneCorrente(): string
    {
        $pagina = self::paginaCorrente() ?? basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $cartella = dirname($pagina);

        return $cartella === '.' ? $pagina : $cartella . '/';
    }
}
