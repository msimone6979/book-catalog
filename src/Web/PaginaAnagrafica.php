<?php

namespace App\Web;

use App\Anagrafica\Anagrafica;
use App\View\ViewFactory;

/**
 * List and detail pages of a registry shared by the modules (people,
 * companies), in anagrafiche/.
 *
 * The detail page takes the action from the query string: view (default),
 * new and edit (form, saved with a POST to the same URL), delete (POST only).
 * aggiungi() answers the quick-add popups of the article forms.
 */
final class PaginaAnagrafica
{
    public static function elenco(Anagrafica $anagrafica): void
    {
        $filtri = [];
        foreach (array_keys($anagrafica->filtri()) as $nome) {
            $filtri[$nome] = trim((string) ($_GET[$nome] ?? ''));
        }

        $campi = $anagrafica->campiOrdinabili();
        $ordinamento = [
            'campo' => in_array($_GET['ordina'] ?? '', $campi, true) ? $_GET['ordina'] : $campi[0],
            'verso' => strtoupper((string) ($_GET['verso'] ?? '')) === 'DESC' ? 'DESC' : 'ASC',
        ];

        $righe = [];
        foreach ($anagrafica->elenco($ordinamento['verso'], $ordinamento['campo'], $filtri) as $voce) {
            $righe[] = ['id' => $anagrafica->id($voce), 'celle' => $anagrafica->celle($voce)];
        }

        $campiFiltro = [];
        foreach ($anagrafica->filtri() as $nome => $etichetta) {
            $campiFiltro[] = ['nome' => $nome, 'etichetta' => $etichetta, 'valore' => $filtri[$nome]];
        }

        echo ViewFactory::render('articolo/elenco.html.twig', [
            'titolo' => $anagrafica->titolo(),
            'pagina' => Url::to($anagrafica->paginaElenco()),
            'scheda' => Url::to($anagrafica->paginaScheda()),
            'nome_articolo' => $anagrafica->nome(),
            'nome_con_articolo' => $anagrafica->nomeConArticolo(),
            'immagini' => false,
            'current_page' => $anagrafica->paginaElenco(),
            'filtri' => $campiFiltro,
            'colonne' => $anagrafica->colonne(),
            'righe' => $righe,
            'ordinamento' => $ordinamento,
            'query' => array_filter($filtri),
            'csrf_token' => Csrf::token(),
            'messaggio' => Pagine::prendiMessaggio(),
        ]);
    }

    public static function scheda(Anagrafica $anagrafica): void
    {
        $elenco = Url::to($anagrafica->paginaElenco());
        $scheda = Url::to($anagrafica->paginaScheda());
        $nome = $anagrafica->nome();

        $action = (string) ($_GET['action'] ?? 'view');
        $id = (int) ($_GET['id'] ?? 0);

        $voce = $id > 0 ? $anagrafica->trova($id) : null;
        if ($action !== 'new' && !$voce) {
            Pagine::messaggio("Nessuna $nome trovata per l'id specificato", 'danger');
            Pagine::redirect($elenco);
        }

        $errore = null;
        $dati = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
                http_response_code(400);
                exit('Richiesta non valida: ricarica la pagina e riprova.');
            }

            if ($action === 'delete') {
                try {
                    $anagrafica->elimina($voce);
                    Pagine::messaggio(ucfirst($nome) . ' eliminata');
                    Pagine::redirect($elenco);
                } catch (\DomainException $exception) {
                    Pagine::messaggio($exception->getMessage(), 'danger');
                    Pagine::redirect($scheda . '?id=' . $id);
                }
            }

            if ($action === 'new' || $action === 'edit') {
                $dati = $_POST;
                try {
                    $voce ??= $anagrafica->nuovo();
                    $anagrafica->compila($voce, $dati);
                    $anagrafica->salva($voce, $action === 'new');

                    Pagine::messaggio(ucfirst($nome) . ' salvata');
                    Pagine::redirect($scheda . '?id=' . $anagrafica->id($voce));
                } catch (\InvalidArgumentException | \DomainException $exception) {
                    // The form is shown again with the values just sent
                    $errore = $exception->getMessage();
                }
            }
        }

        $comuni = [
            'pagina' => $elenco,
            'scheda' => $scheda,
            'elenco_titolo' => $anagrafica->titolo(),
            // Highlight the list in the menu
            'current_page' => $anagrafica->paginaElenco(),
            'nome_articolo' => $nome,
            'nome_con_articolo' => $anagrafica->nomeConArticolo(),
            'csrf_token' => Csrf::token(),
            'messaggio' => Pagine::prendiMessaggio(),
        ];

        if ($action === 'new' || $action === 'edit') {
            $id = $action === 'edit' ? $id : null;
            echo ViewFactory::render('anagrafica/modifica.html.twig', $comuni + [
                'titolo' => $id ? "Modifica $nome" : "Nuova $nome",
                'action' => $action,
                'id' => $id,
                'titolo_voce' => $id ? $anagrafica->titoloScheda($voce) : null,
                'campi' => $anagrafica->campi(),
                'valori' => $dati ?? ($id ? $anagrafica->valori($voce) : []),
                'errore' => $errore,
            ]);
            return;
        }

        $articoli = [];
        foreach ($anagrafica->articoli($voce) as $legame) {
            $articoli[] = [
                'titolo' => $legame['articolo']->getTitolo(),
                'url' => Pagine::urlArticolo($legame['articolo']),
                'tipo' => Pagine::tipoArticolo($legame['articolo']),
                'ruolo' => $legame['ruolo'],
            ];
        }

        echo ViewFactory::render('anagrafica/scheda.html.twig', $comuni + [
            'titolo' => $anagrafica->titoloScheda($voce),
            'id' => $anagrafica->id($voce),
            'campi' => $anagrafica->campiScheda($voce),
            'articoli' => $articoli,
        ]);
    }

    /**
     * Quick add from the popups of the article forms: POST with the fields of
     * the registry picked by ?tipo=, answers JSON {id, testo} or {errore}.
     *
     * @param array<string, Anagrafica> $anagrafiche by tipo
     */
    public static function aggiungi(array $anagrafiche): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $anagrafica = $anagrafiche[(string) ($_GET['tipo'] ?? '')] ?? null;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $anagrafica === null) {
            http_response_code(400);
            echo json_encode(['errore' => 'Richiesta non valida']);
            return;
        }
        if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
            http_response_code(400);
            echo json_encode(['errore' => 'Richiesta non valida: ricarica la pagina e riprova.']);
            return;
        }

        try {
            $voce = $anagrafica->nuovo();
            $anagrafica->compila($voce, $_POST);
            $anagrafica->salva($voce, true);
        } catch (\InvalidArgumentException | \DomainException $exception) {
            http_response_code(422);
            echo json_encode(['errore' => $exception->getMessage()]);
            return;
        }

        http_response_code(201);
        echo json_encode(['id' => $anagrafica->id($voce), 'testo' => $anagrafica->etichettaScelta($voce)]);
    }
}
