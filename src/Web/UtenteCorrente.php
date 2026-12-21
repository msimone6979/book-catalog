<?php

namespace App\Web;

use entities\Utente;

/**
 * Logged in user of the web pages, kept in the session.
 */
final class UtenteCorrente
{
    /**
     * Store the user in the session: at login and when their data change.
     */
    public static function imposta(Utente $utente): void
    {
        $_SESSION['user'] = [
            'nome' => $utente->getNome(),
            'cognome' => $utente->getCognome(),
            'username' => $utente->getUsername(),
            'id' => $utente->getId(),
            'foto' => $utente->getFoto(),
        ];
    }

    public static function id(): int
    {
        $id = (int) ($_SESSION['user']['id'] ?? 0);
        if ($id <= 0) {
            throw new \LogicException('No logged in user: include inc/inc.pagina.php first');
        }

        return $id;
    }
}
