<?php

namespace App\Modulo;

use entities\Articolo;

/**
 * Describes a catalog module (books, films, music) for the generic list and
 * detail pages in App\Web: what to filter and show, and how to load and save
 * its articles. Each module lives in its own folder (film/, musica/...) with an
 * index.php for the list and a scheda.php for the detail and edit pages.
 */
abstract class Modulo
{
    /**
     * Folder of the module pages, from the application root: "film".
     */
    abstract public function cartella(): string;

    /**
     * Title of the list: "Film", "Album".
     */
    abstract public function titolo(): string;

    /**
     * Title of the list filtered on the wish list: "Film desiderati".
     */
    abstract public function titoloDesideri(): string;

    /**
     * Name of one article, used in the messages: "film", "album".
     */
    abstract public function nomeArticolo(): string;

    /**
     * Name with its definite article: "il film", "l'album".
     */
    abstract public function nomeConArticolo(): string;

    /**
     * Text filters of the list besides the wish list one, by name.
     *
     * @return array<string, array{etichetta: string, opzioni?: list<string>}>
     */
    abstract public function filtri(): array;

    /**
     * Fields the list can be sorted by (the first one is the default).
     *
     * @return list<string>
     */
    abstract public function campiOrdinabili(): array;

    /**
     * Columns of the list after the cover; those with a campo can be sorted.
     *
     * @return list<array{etichetta: string, campo?: string}>
     */
    abstract public function colonne(): array;

    /**
     * Values of the columns for one article.
     *
     * @return list<mixed>
     */
    abstract public function celle(Articolo $articolo): array;

    /**
     * @param array<string, mixed> $filtri
     * @return Articolo[]
     */
    abstract public function elenco(string $verso, string $campo, array $filtri): array;

    abstract public function trova(int $id): ?Articolo;

    abstract public function nuovo(): Articolo;

    /**
     * Fill an article with the values sent by the edit form.
     *
     * @param array<string, mixed> $dati
     * @throws \InvalidArgumentException|\DomainException when a value is not valid
     */
    abstract public function compila(Articolo $articolo, array $dati): Articolo;

    /**
     * @throws \DomainException when the title is already in the catalog
     */
    abstract public function salva(Articolo $articolo, bool $nuovo): void;

    abstract public function elimina(Articolo $articolo): void;

    /**
     * Move an article from the wish list to the catalog.
     */
    abstract public function compra(Articolo $articolo): void;

    /**
     * Template of the edit page, which extends articolo/modifica.html.twig.
     */
    abstract public function templateModifica(): string;

    /**
     * Values of the fields of this module in the edit form; the common ones
     * (titolo, anno, prezzo...) are added by the page.
     *
     * @return array<string, mixed>
     */
    abstract public function valori(Articolo $articolo): array;

    /**
     * Fields shown in the detail page, by label: empty values are left out.
     *
     * @return array<string, mixed>
     */
    abstract public function campiScheda(Articolo $articolo): array;

    /**
     * Extra data the edit template needs, such as the choices of a select.
     *
     * @return array<string, mixed>
     */
    public function datiModifica(): array
    {
        return [];
    }

    protected static function prezzo(?float $prezzo): ?string
    {
        return $prezzo !== null ? number_format($prezzo, 2, ',', '.') . ' €' : null;
    }

    protected static function minuti(?int $minuti): ?string
    {
        return $minuti ? $minuti . ' minuti' : null;
    }

    protected static function siNo(bool $valore): string
    {
        return $valore ? 'Sì' : 'No';
    }
}
