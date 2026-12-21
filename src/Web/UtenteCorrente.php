<?php

namespace App\Web;

/**
 * Logged in user of the web pages, from the session filled by authenticate.php.
 */
final class UtenteCorrente
{
    public static function id(): int
    {
        $id = (int) ($_SESSION['user']['id'] ?? 0);
        if ($id <= 0) {
            throw new \LogicException('No logged in user: include inc/inc.pagina.php first');
        }

        return $id;
    }
}
