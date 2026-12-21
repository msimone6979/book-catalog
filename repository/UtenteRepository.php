<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../entities/Utente.php';

use entities\Utente;

class UtenteRepository
{

    private $em;

    function __construct()
    {
        global $entity_manager;
        $this->em = $entity_manager;
    }

    /**
     * Authenticate a user by username and clear text password.
     *
     * Legacy clear text passwords are rehashed on successful login.
     *
     * @return Utente|null the authenticated user, null if credentials are invalid
     */
    function authenticate(string $username, string $password): ?Utente
    {
        /** @var Utente|null $utente */
        $utente = $this->em->getRepository(Utente::class)
            ->findOneBy(['username' => $username]);

        if ($utente === null || !$utente->verifyPassword($password)) {
            return null;
        }

        if ($utente->passwordNeedsRehash()) {
            $utente->setPassword($password);
            $this->em->flush();
        }

        return $utente;
    }

    /**
     * List users without sensitive data (password hash excluded).
     */
    function getList(): array
    {
        $query = $this->em->createQuery(
            'SELECT u.id, u.nome, u.cognome, u.username, u.livello,
                u.dataPrimoAccesso, u.dataUltimoAccesso, u.dataUltimoAggiornamento
            FROM entities\Utente u'
        );
        return $query->getArrayResult();
    }

    /**
     * Hash every password still stored in clear text.
     *
     * @return int number of updated users
     */
    function hashLegacyPasswords(): int
    {
        $count = 0;
        /** @var Utente $utente */
        foreach ($this->em->getRepository(Utente::class)->findAll() as $utente) {
            $stored = (string) $utente->getPassword();
            if ($stored !== '' && password_get_info($stored)['algo'] === null) {
                $utente->setPassword($stored);
                $count++;
            }
        }
        $this->em->flush();

        return $count;
    }
}
