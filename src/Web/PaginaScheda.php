<?php

namespace App\Web;

use App\Anagrafica\AziendaAnagrafica;
use App\Anagrafica\PersonaAnagrafica;
use App\Database\Database;
use App\Desideri\ListaDesideri;
use App\Modulo\Modulo;
use App\View\ViewFactory;
use entities\Articolo;

/**
 * Detail page of a catalog module (film/scheda.php, musica/scheda.php...).
 *
 * The action in the query string picks what it does:
 * - view (default): detail of the article
 * - new, edit: edit form, saved with a POST to the same URL
 * - delete, buy, wish, unwish: POST only, then back to the list or the detail;
 *   the last three work on the wish list of the logged in user
 */
final class PaginaScheda
{
    public static function mostra(Modulo $modulo): void
    {
        $elenco = Url::to($modulo->cartella() . '/');
        $scheda = Url::to($modulo->cartella() . '/scheda.php');
        $nome = $modulo->nomeArticolo();

        $action = (string) ($_GET['action'] ?? 'view');
        $id = (int) ($_GET['id'] ?? 0);

        $articolo = $id > 0 ? $modulo->trova($id) : null;
        if ($action !== 'new' && !$articolo) {
            Pagine::messaggio("Nessun $nome trovato per l'id specificato", 'danger');
            Pagine::redirect($elenco);
        }

        $lista = new ListaDesideri(Database::entityManager());
        $idUtente = UtenteCorrente::id();

        $errore = null;
        $esistente = null;
        $dati = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
                http_response_code(400);
                exit('Richiesta non valida: ricarica la pagina e riprova.');
            }

            if ($action === 'delete') {
                $modulo->elimina($articolo);
                Pagine::messaggio(ucfirst($nome) . ' eliminato');
                Pagine::redirect($elenco);
            }

            if ($action === 'buy') {
                $lista->compra($idUtente, $articolo);
                Pagine::messaggio(ucfirst($nome) . ' spostato nel catalogo');
                Pagine::redirect($scheda . '?id=' . $articolo->getId());
            }

            if ($action === 'wish') {
                $lista->aggiungi($idUtente, $articolo);
                Pagine::messaggio(ucfirst($nome) . ' aggiunto alla tua lista dei desideri');
                Pagine::redirect($scheda . '?id=' . $articolo->getId());
            }

            if ($action === 'unwish') {
                $lista->rimuovi($idUtente, $articolo);
                Pagine::messaggio(ucfirst($nome) . ' tolto dalla tua lista dei desideri');
                Pagine::redirect(Url::to('desideri/'));
            }

            if ($action === 'new' || $action === 'edit') {
                $dati = $_POST;
                try {
                    $immagine = (new ImageUpload(IMG_PATH_ROOT . '/copertine', MAX_FILE_MB * 1000000))->save($_FILES['file_immagine'] ?? null);
                    if ($immagine !== null) {
                        $dati['immagine'] = $immagine;
                    } elseif (!empty($dati['rimuovi_immagine'])) {
                        $dati['immagine'] = null;
                    } else {
                        $dati['immagine'] = $articolo?->getImmagine();
                    }

                    $articolo = $modulo->compila($articolo ?? $modulo->nuovo(), $dati);
                    if ($action === 'new') {
                        $lista->salvaNuovo($idUtente, $articolo, !empty($dati['isWish']), fn () => $modulo->salva($articolo, true));
                    } else {
                        $modulo->salva($articolo, false);
                    }

                    Pagine::messaggio(ucfirst($nome) . ' salvato');
                    Pagine::redirect($scheda . '?id=' . $articolo->getId());
                } catch (\InvalidArgumentException | \DomainException $exception) {
                    // The form is shown again with the values just sent
                    $errore = $exception->getMessage();
                    $esistente = self::stessoTitolo($articolo ?? $modulo->nuovo(), (string) ($dati['titolo'] ?? ''));
                    if ($action === 'new') {
                        $articolo = null;
                    }
                }
            }
        }

        $comuni = [
            'pagina' => $elenco,
            'scheda' => $scheda,
            'nome_articolo' => $nome,
            'nome_con_articolo' => $modulo->nomeConArticolo(),
            'csrf_token' => Csrf::token(),
            'messaggio' => Pagine::prendiMessaggio(),
        ];

        if ($action === 'new' || $action === 'edit') {
            $valori = $dati ?? ($articolo ? self::valori($modulo, $articolo) : ['isWish' => !empty($_GET['isWish'])]);

            echo ViewFactory::render($modulo->templateModifica(), $comuni + $modulo->datiModifica() + [
                'titolo' => $articolo ? "Modifica $nome" : "Nuovo $nome",
                'action' => $action,
                'id' => $articolo?->getId(),
                'valori' => $valori,
                'url_immagine' => Pagine::urlImmagine($valori['immagine'] ?? null),
                'errore' => $errore,
                'url_esistente' => $esistente ? $scheda . '?id=' . $esistente : null,
                'persone' => self::persone(),
                'aziende' => self::aziende(),
                // Quick-add popups for people and companies
                'url_aggiungi' => Url::to('anagrafiche/aggiungi.php'),
                'campi_persona' => (new PersonaAnagrafica())->campi(),
                'campi_azienda' => (new AziendaAnagrafica())->campi(),
            ]);
            return;
        }

        echo ViewFactory::render('articolo/scheda.html.twig', $comuni + [
            'titolo' => $articolo->getTitolo(),
            'id' => $articolo->getId(),
            'sottotitolo' => $articolo->getSottotitolo(),
            'descrizione' => $articolo->getDescrizione(),
            'immagine' => Pagine::urlImmagine($articolo->getImmagine()),
            'is_wish' => $lista->contiene($idUtente, $articolo),
            'in_catalogo' => $articolo->isInCatalogo(),
            'desiderato_da_altri' => in_array($articolo->getId(), $lista->idArticoliDegliAltri($idUtente), true),
            'campi' => $modulo->campiScheda($articolo),
        ]);
    }

    /**
     * Another article of the same type with this title. It can be out of the
     * lists of the user, when only somebody else wishes it: the form links to
     * it, so that the user can add it to their own wish list.
     */
    private static function stessoTitolo(Articolo $articolo, string $titolo): ?int
    {
        // Plain SQL: a failed save closes the entity manager
        $id = Database::entityManager()->getConnection()->fetchOne(
            'SELECT id FROM articolo WHERE tipo = ? AND titolo = ? AND id <> ?',
            [$articolo->getTipo(), trim($titolo), (int) $articolo->getId()]
        );

        return $id === false ? null : (int) $id;
    }

    /**
     * Values of the edit form for an article already saved.
     *
     * @return array<string, mixed>
     */
    private static function valori(Modulo $modulo, Articolo $articolo): array
    {
        return [
            'titolo' => $articolo->getTitolo(),
            'sottotitolo' => $articolo->getSottotitolo(),
            'descrizione' => $articolo->getDescrizione(),
            'genere' => $articolo->getGenere(),
            'anno' => $articolo->getAnno(),
            'lingua' => $articolo->getLingua(),
            'prezzo' => $articolo->getPrezzo(),
            'immagine' => $articolo->getImmagine(),
        ] + $modulo->valori($articolo);
    }

    /**
     * @return array<int, string> people for the selects, by id
     */
    private static function persone(): array
    {
        require_once dirname(__DIR__, 2) . '/repository/PersonaRepository.php';

        $persone = [];
        foreach ((new \PersonaRepository())->getList('ASC', 'cognome') as $persona) {
            $persone[$persona->getId()] = trim($persona->getCognome() . ' ' . $persona->getNome());
        }
        return $persone;
    }

    /**
     * @return array<int, string> companies for the selects, by id
     */
    private static function aziende(): array
    {
        require_once dirname(__DIR__, 2) . '/repository/AziendaRepository.php';

        $aziende = [];
        foreach ((new \AziendaRepository())->getList() as $azienda) {
            $aziende[$azienda->getId()] = $azienda->getDenominazione();
        }
        return $aziende;
    }
}
