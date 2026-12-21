<?php

namespace App\Web;

use App\Database\Database;
use App\Desideri\ListaDesideri;
use App\Utente\Profilo;
use App\View\ViewFactory;
use entities\Utente;

/**
 * Profile page of the logged in user (profilo/): personal data and password.
 *
 * The two forms are saved with a POST to the same page, with ?action=dati or
 * ?action=password. The user is always the one in the session, never an id
 * from the request.
 */
final class PaginaProfilo
{
    public static function mostra(): void
    {
        $em = Database::entityManager();
        $pagina = Url::to('profilo/');

        $utente = $em->find(Utente::class, UtenteCorrente::id());
        if ($utente === null) {
            // Deleted while still logged in
            Pagine::redirect(Url::to('logout.php'));
        }

        $action = (string) ($_GET['action'] ?? '');
        $valori = [
            'nome' => $utente->getNome(),
            'cognome' => $utente->getCognome(),
            'username' => $utente->getUsername(),
        ];
        $errori = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
                http_response_code(400);
                exit('Richiesta non valida: ricarica la pagina e riprova.');
            }

            $profilo = new Profilo($em);
            try {
                if ($action === 'dati') {
                    $valori = ['nome' => self::campo('nome'), 'cognome' => self::campo('cognome'), 'username' => self::campo('username')];
                    $profilo->aggiornaDati($utente, ...$valori);
                    UtenteCorrente::imposta($utente);
                    Pagine::messaggio('Profilo aggiornato');
                    Pagine::redirect($pagina);
                }
                if ($action === 'password') {
                    $profilo->cambiaPassword(
                        $utente,
                        self::campo('password_attuale'),
                        self::campo('password_nuova'),
                        self::campo('password_conferma')
                    );
                    session_regenerate_id(true);
                    Pagine::messaggio('Password cambiata');
                    Pagine::redirect($pagina);
                }
            } catch (\InvalidArgumentException $exception) {
                // The form is shown again, with the data just sent but never the passwords
                $errori[$action] = $exception->getMessage();
            }
        }

        echo ViewFactory::render('profilo.html.twig', [
            'pagina' => $pagina,
            'valori' => $valori,
            'errori' => $errori,
            'password_min' => Profilo::PASSWORD_MIN,
            'desideri' => count((new ListaDesideri($em))->idArticoli(UtenteCorrente::id())),
            'aggiornato' => $utente->getDataUltimoAggiornamento(),
            'csrf_token' => Csrf::token(),
            'messaggio' => Pagine::prendiMessaggio(),
        ]);
    }

    /**
     * Text field of the form, empty when missing or sent as an array.
     */
    private static function campo(string $nome): string
    {
        $valore = $_POST[$nome] ?? '';

        return is_string($valore) ? $valore : '';
    }
}
