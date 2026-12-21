<?php

namespace App\Web;

use App\Modulo\Modulo;
use App\View\ViewFactory;

/**
 * List page of a catalog module (film/index.php, musica/index.php...): filters
 * from the query string, sorting limited to the module fields.
 */
final class PaginaElenco
{
    public static function mostra(Modulo $modulo): void
    {
        $filtri = [];
        foreach (array_keys($modulo->filtri()) as $nome) {
            $filtri[$nome] = trim((string) ($_GET[$nome] ?? ''));
        }
        $filtri['isWish'] = !empty($_GET['isWish']);

        $query = array_filter($filtri);
        $filtri['idUtente'] = UtenteCorrente::id();

        $campi = $modulo->campiOrdinabili();
        $ordinamento = [
            'campo' => in_array($_GET['ordina'] ?? '', $campi, true) ? $_GET['ordina'] : $campi[0],
            'verso' => strtoupper((string) ($_GET['verso'] ?? '')) === 'DESC' ? 'DESC' : 'ASC',
        ];

        $righe = [];
        foreach ($modulo->elenco($ordinamento['verso'], $ordinamento['campo'], $filtri) as $articolo) {
            $righe[] = [
                'id' => $articolo->getId(),
                'immagine' => Pagine::urlImmagine($articolo->getImmagine()),
                'celle' => $modulo->celle($articolo),
            ];
        }

        $campiFiltro = [];
        foreach ($modulo->filtri() as $nome => $filtro) {
            $campiFiltro[] = ['nome' => $nome, 'valore' => $filtri[$nome]] + $filtro;
        }
        $campiFiltro[] = ['nome' => 'isWish', 'etichetta' => 'Solo la mia lista dei desideri', 'valore' => $filtri['isWish'], 'tipo' => 'checkbox'];

        echo ViewFactory::render('articolo/elenco.html.twig', [
            'titolo' => $filtri['isWish'] ? $modulo->titoloDesideri() : $modulo->titolo(),
            'pagina' => Url::to($modulo->cartella() . '/'),
            'scheda' => Url::to($modulo->cartella() . '/scheda.php'),
            'nome_articolo' => $modulo->nomeArticolo(),
            'nome_con_articolo' => $modulo->nomeConArticolo(),
            'filtri' => $campiFiltro,
            'colonne' => $modulo->colonne(),
            'righe' => $righe,
            'ordinamento' => $ordinamento,
            'query' => $query,
            'csrf_token' => Csrf::token(),
            'messaggio' => Pagine::prendiMessaggio(),
        ]);
    }
}
