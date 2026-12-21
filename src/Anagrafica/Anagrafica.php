<?php

namespace App\Anagrafica;

/**
 * Describes a registry shared by every catalog module (people, companies) for
 * the pages in App\Web\PaginaAnagrafica: what to filter and show, and how to
 * load and save its entries. The pages live in anagrafiche/, one for the list
 * and one for the detail and edit page of each registry.
 *
 * @template T of object
 */
abstract class Anagrafica
{
    /**
     * List page, from the application root: "anagrafiche/persone.php".
     */
    abstract public function paginaElenco(): string;

    /**
     * Detail and edit page, from the application root: "anagrafiche/persona.php".
     */
    abstract public function paginaScheda(): string;

    /**
     * Title of the list: "Persone".
     */
    abstract public function titolo(): string;

    /**
     * Name of one entry: "persona". Both registries have feminine names, used
     * as such in the messages ("Persona salvata").
     */
    abstract public function nome(): string;

    /**
     * Name with its definite article: "la persona", "l'azienda".
     */
    abstract public function nomeConArticolo(): string;

    /**
     * Text filters of the list, label by name.
     *
     * @return array<string, string>
     */
    abstract public function filtri(): array;

    /**
     * Fields the list can be sorted by (the first one is the default).
     *
     * @return list<string>
     */
    abstract public function campiOrdinabili(): array;

    /**
     * @return list<array{etichetta: string, campo?: string}>
     */
    abstract public function colonne(): array;

    /**
     * @param T $voce
     * @return list<mixed>
     */
    abstract public function celle(object $voce): array;

    /**
     * Fields of the edit form.
     *
     * @return list<array{nome: string, etichetta: string, tipo?: string, attributi?: string}>
     */
    abstract public function campi(): array;

    /**
     * @param array<string, string> $filtri
     * @return list<T>
     */
    abstract public function elenco(string $verso, string $campo, array $filtri): array;

    /**
     * @return T|null
     */
    abstract public function trova(int $id): ?object;

    /**
     * @return T
     */
    abstract public function nuovo(): object;

    /**
     * @param T $voce
     * @param array<string, mixed> $dati
     * @throws \InvalidArgumentException when a value is not valid
     */
    abstract public function compila(object $voce, array $dati): void;

    /**
     * @param T $voce
     * @throws \DomainException when the entry already exists
     */
    abstract public function salva(object $voce, bool $nuovo): void;

    /**
     * @param T $voce
     * @throws \DomainException when articles still use the entry
     */
    abstract public function elimina(object $voce): void;

    /**
     * @param T $voce
     */
    abstract public function id(object $voce): ?int;

    /**
     * @param T $voce
     */
    abstract public function titoloScheda(object $voce): string;

    /**
     * Text of the entry in the selects of the article forms: "Cognome Nome".
     *
     * @param T $voce
     */
    abstract public function etichettaScelta(object $voce): string;

    /**
     * Values of the edit form, by field name.
     *
     * @param T $voce
     * @return array<string, mixed>
     */
    abstract public function valori(object $voce): array;

    /**
     * Fields shown in the detail page, by label: empty values are left out.
     *
     * @param T $voce
     * @return array<string, mixed>
     */
    abstract public function campiScheda(object $voce): array;

    /**
     * Articles that use the entry, with the role it has in each.
     *
     * @param T $voce
     * @return list<array{articolo: \entities\Articolo, ruolo: string}>
     */
    abstract public function articoli(object $voce): array;

    /**
     * Trimmed text of a form field, null when empty.
     *
     * @param array<string, mixed> $dati
     */
    protected static function testo(array $dati, string $campo): ?string
    {
        $valore = trim((string) ($dati[$campo] ?? ''));
        return $valore === '' ? null : $valore;
    }
}
