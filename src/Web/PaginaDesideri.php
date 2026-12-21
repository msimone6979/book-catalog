<?php

namespace App\Web;

use App\Database\Database;
use App\View\ViewFactory;
use entities\Album;
use entities\Articolo;
use entities\Film;
use entities\Volume;

/**
 * Wish list of every module in one page (desideri/): books, films and albums
 * still to buy, with a link to their detail page and the total price.
 */
final class PaginaDesideri
{
    public static function mostra(): void
    {
        /** @var Articolo[] $articoli */
        $articoli = Database::entityManager()->createQueryBuilder()
            ->select('a')
            ->from(Articolo::class, 'a')
            ->where('a.isWish = true')
            ->orderBy('a.titolo')
            ->getQuery()
            ->getResult();

        $righe = [];
        $totale = 0.0;
        foreach ($articoli as $articolo) {
            $righe[] = [
                'id' => $articolo->getId(),
                'url' => Pagine::urlArticolo($articolo),
                'scheda' => Pagine::urlScheda($articolo),
                'tipo' => Pagine::tipoArticolo($articolo),
                'titolo' => $articolo->getTitolo(),
                'persone' => Pagine::nomi(self::persone($articolo)),
                'anno' => $articolo->getAnno(),
                'prezzo' => $articolo->getPrezzo(),
                'immagine' => Pagine::urlImmagine($articolo->getImmagine()),
            ];
            $totale += $articolo->getPrezzo() ?? 0;
        }

        echo ViewFactory::render('desideri.html.twig', [
            'righe' => $righe,
            'totale' => $totale,
            'nuovi' => [
                ['etichetta' => 'Libro', 'url' => Url::to('libri/scheda.php?action=new&isWish=1')],
                ['etichetta' => 'Film', 'url' => Url::to('film/scheda.php?action=new&isWish=1')],
                ['etichetta' => 'Album', 'url' => Url::to('musica/scheda.php?action=new&isWish=1')],
            ],
            'csrf_token' => Csrf::token(),
            'messaggio' => Pagine::prendiMessaggio(),
        ]);
    }

    /**
     * Main people of an article: authors, directors or artists.
     *
     * @return \entities\Persona[]
     */
    private static function persone(Articolo $articolo): array
    {
        return match (true) {
            $articolo instanceof Volume => $articolo->getAutori(),
            $articolo instanceof Film => $articolo->getRegisti(),
            $articolo instanceof Album => $articolo->getArtisti(),
            default => [],
        };
    }
}
