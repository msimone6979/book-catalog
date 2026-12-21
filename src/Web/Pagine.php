<?php

namespace App\Web;

use entities\Articolo;
use entities\Persona;

/**
 * Small helpers shared by the web pages of the catalog modules.
 */
final class Pagine
{
    private const MESSAGGIO = 'messaggio_flash';

    /** Folder of the module pages and label, by article type */
    private const MODULI = [
        'volume' => ['libri', 'Libro'],
        'film' => ['film', 'Film'],
        'album' => ['musica', 'Album'],
    ];

    /**
     * URL of the detail page of an article, in the folder of its module.
     */
    public static function urlArticolo(Articolo $articolo): string
    {
        return self::urlScheda($articolo) . '?id=' . $articolo->getId();
    }

    /**
     * URL of the detail page of the module of an article, without the id.
     */
    public static function urlScheda(Articolo $articolo): string
    {
        return Url::to(self::MODULI[$articolo->getTipo()][0] . '/scheda.php');
    }

    /**
     * "Libro", "Film", "Album".
     */
    public static function tipoArticolo(Articolo $articolo): string
    {
        return self::MODULI[$articolo->getTipo()][1] ?? ucfirst($articolo->getTipo());
    }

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
     * Public URL of the photo of a user, a placeholder when there is none.
     */
    public static function urlFoto(?string $foto): string
    {
        if ($foto === null || $foto === '') {
            return Url::to('images/img.jpg');
        }
        return (defined('IMG_URL_BASE') ? IMG_URL_BASE : '/upload/') . 'profili/' . rawurlencode($foto);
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
