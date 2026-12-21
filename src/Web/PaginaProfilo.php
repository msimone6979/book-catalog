<?php

namespace App\Web;

use App\Database\Database;
use App\Desideri\ListaDesideri;
use App\Utente\Profilo;
use App\Utente\RobustezzaPassword;
use App\View\ViewFactory;
use entities\Utente;

/**
 * Profile page of the logged in user (profilo/): personal data, password and photo.
 *
 * The forms are saved with a POST to the same page, with ?action=dati,
 * password, foto or rimuovi_foto. The user is always the one in the session, never an id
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
                if ($action === 'foto') {
                    $foto = (new ImageUpload(self::cartellaFoto(), MAX_FILE_MB * 1000000))->save($_FILES['file_foto'] ?? null);
                    if ($foto === null) {
                        throw new \InvalidArgumentException('Scegli la foto da caricare');
                    }
                    self::sostituisciFoto($profilo, $utente, $foto);
                    Pagine::messaggio('Foto aggiornata');
                    Pagine::redirect($pagina);
                }
                if ($action === 'rimuovi_foto') {
                    self::sostituisciFoto($profilo, $utente, null);
                    Pagine::messaggio('Foto rimossa');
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
            'ha_foto' => $utente->getFoto() !== null,
            'password_min' => Profilo::PASSWORD_MIN,
            'parole_prevedibili' => RobustezzaPassword::prevedibili($utente),
            'desideri' => count((new ListaDesideri($em))->idArticoli(UtenteCorrente::id())),
            'aggiornato' => $utente->getDataUltimoAggiornamento(),
            'csrf_token' => Csrf::token(),
            'messaggio' => Pagine::prendiMessaggio(),
        ]);
    }

    private static function sostituisciFoto(Profilo $profilo, Utente $utente, ?string $foto): void
    {
        $precedente = $profilo->cambiaFoto($utente, $foto);
        UtenteCorrente::imposta($utente);

        $file = self::cartellaFoto() . '/' . basename((string) $precedente);
        if ($precedente !== null && is_file($file)) {
            unlink($file);
        }
    }

    private static function cartellaFoto(): string
    {
        return IMG_PATH_ROOT . '/profili';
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
