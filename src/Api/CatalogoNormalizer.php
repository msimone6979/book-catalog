<?php

namespace App\Api;

use entities\Album;
use entities\Articolo;
use entities\Azienda;
use entities\Film;
use entities\Persona;
use entities\Volume;

/**
 * Converts catalog entities to the arrays returned by the JSON API.
 *
 * Keys are snake_case, as produced by the previous JMS serializer, so the
 * existing web pages keep working.
 */
final class CatalogoNormalizer
{
    public static function persona(?Persona $persona): ?array
    {
        if ($persona === null) {
            return null;
        }

        return [
            'id' => $persona->getId(),
            'nome' => $persona->getNome(),
            'cognome' => $persona->getCognome(),
            'note' => $persona->getNote(),
            'nazionalita' => $persona->getNazionalita(),
        ];
    }

    public static function azienda(?Azienda $azienda): ?array
    {
        if ($azienda === null) {
            return null;
        }

        return [
            'id' => $azienda->getId(),
            'denominazione' => $azienda->getDenominazione(),
            'nazione' => $azienda->getNazione(),
            'url' => $azienda->getUrl(),
        ];
    }

    /**
     * Common data of every article.
     *
     * @param bool $isWish whether it is in the wish list of the current user
     */
    public static function articolo(Articolo $articolo, bool $isWish = false): array
    {
        $persone = [];
        foreach ($articolo->getContributi() as $contributo) {
            $persone[] = self::persona($contributo->getPersona()) + ['ruolo' => $contributo->getRuolo()->value];
        }

        return [
            'id' => $articolo->getId(),
            'tipo' => $articolo->getTipo(),
            'titolo' => $articolo->getTitolo(),
            'sottotitolo' => $articolo->getSottotitolo(),
            'descrizione' => $articolo->getDescrizione(),
            'genere' => $articolo->getGenere(),
            'immagine' => $articolo->getImmagine(),
            'prezzo' => $articolo->getPrezzo(),
            'anno' => $articolo->getAnno(),
            'lingua' => $articolo->getLingua(),
            'completato' => $articolo->isCompletato(),
            'in_catalogo' => $articolo->isInCatalogo(),
            'is_wish' => $isWish,
            'persone' => $persone,
        ];
    }

    public static function volume(Volume $volume, bool $isWish = false): array
    {
        return self::articolo($volume, $isWish) + [
            'pagine' => $volume->getPagine(),
            'letto' => $volume->getLetto(),
            'formato_ebook' => $volume->getFormatoEbook(),
            'formato_cartaceo' => $volume->getFormatoCartaceo(),
            'autore' => self::persona($volume->getAutore()),
            'autori' => array_map([self::class, 'persona'], $volume->getAutori()),
            'casa_editrice' => self::azienda($volume->getCasaEditrice()),
        ];
    }

    public static function film(Film $film, bool $isWish = false): array
    {
        return self::articolo($film, $isWish) + [
            'durata' => $film->getDurata(),
            'supporto' => $film->getSupporto(),
            'paese' => $film->getPaese(),
            'visto' => $film->getVisto(),
            'registi' => array_map([self::class, 'persona'], $film->getRegisti()),
            'attori' => array_map([self::class, 'persona'], $film->getAttori()),
            'sceneggiatori' => array_map([self::class, 'persona'], $film->getSceneggiatori()),
            'casa_produzione' => self::azienda($film->getCasaProduzione()),
        ];
    }

    public static function album(Album $album, bool $isWish = false): array
    {
        return self::articolo($album, $isWish) + [
            'tracce' => $album->getTracce(),
            'durata' => $album->getDurata(),
            'supporto' => $album->getSupporto(),
            'ascoltato' => $album->getAscoltato(),
            'artisti' => array_map([self::class, 'persona'], $album->getArtisti()),
            'compositori' => array_map([self::class, 'persona'], $album->getCompositori()),
            'produttori' => array_map([self::class, 'persona'], $album->getProduttori()),
            'etichetta' => self::azienda($album->getEtichetta()),
        ];
    }

    /**
     * Articles of any type, each with the data of its own type.
     *
     * @param iterable<Articolo> $articoli
     * @param int[] $desiderati ids of the articles in the wish list of the current user
     */
    public static function articoli(iterable $articoli, array $desiderati): array
    {
        $result = [];
        foreach ($articoli as $articolo) {
            $isWish = in_array($articolo->getId(), $desiderati, true);
            $result[] = match (true) {
                $articolo instanceof Volume => self::volume($articolo, $isWish),
                $articolo instanceof Film => self::film($articolo, $isWish),
                $articolo instanceof Album => self::album($articolo, $isWish),
                default => self::articolo($articolo, $isWish),
            };
        }
        return $result;
    }

    /**
     * @param iterable $items
     */
    public static function collection(iterable $items, callable $normalizer): array
    {
        $result = [];
        foreach ($items as $item) {
            $result[] = $normalizer($item);
        }
        return $result;
    }
}
