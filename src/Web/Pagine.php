<?php

namespace App\Web;

use entities\Persona;

/**
 * Small helpers shared by the web pages of the catalog modules.
 */
final class Pagine
{
    private const MESSAGGIO = 'messaggio_flash';

    /**
     * Public URL of a cover image: a full URL is kept as it is, a file name
     * points to the uploaded covers.
     */
    public static function urlImmagine(?string $immagine): ?string
    {
        if ($immagine === null || $immagine === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $immagine)) {
            return $immagine;
        }
        return (defined('IMG_URL_BASE') ? IMG_URL_BASE : '/upload/') . 'copertine/' . rawurlencode($immagine);
    }

    /**
     * "Nome Cognome, Nome Cognome"
     *
     * @param Persona[] $persone
     */
    public static function nomi(array $persone): ?string
    {
        $nomi = array_map(fn (Persona $p) => trim($p->getNome() . ' ' . $p->getCognome()), $persone);
        return $nomi ? implode(', ', $nomi) : null;
    }

    /**
     * Message shown once on the next page (after a redirect).
     */
    public static function messaggio(string $testo, string $tipo = 'success'): void
    {
        $_SESSION[self::MESSAGGIO] = ['testo' => $testo, 'tipo' => $tipo];
    }

    public static function prendiMessaggio(): ?array
    {
        $messaggio = $_SESSION[self::MESSAGGIO] ?? null;
        unset($_SESSION[self::MESSAGGIO]);
        return $messaggio;
    }

    public static function redirect(string $url): never
    {
        header('Location: ' . $url, true, 303);
        exit;
    }
}
