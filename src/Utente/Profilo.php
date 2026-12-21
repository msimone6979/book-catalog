<?php

namespace App\Utente;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use entities\Utente;

/**
 * Changes a user makes to their own account: personal data, password and photo.
 *
 * Everything is checked before touching the entity, so a refused change
 * leaves it as it was.
 */
final class Profilo
{
    public const PASSWORD_MIN = 8;

    /** bcrypt ignores what comes after the first 72 bytes */
    private const PASSWORD_MAX_BYTES = 72;

    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @throws \InvalidArgumentException when a value is missing, too long or already taken
     */
    public function aggiornaDati(Utente $utente, string $nome, string $cognome, string $username): void
    {
        $nome = trim($nome);
        $cognome = trim($cognome);
        $username = trim($username);

        foreach (['nome' => $nome, 'cognome' => $cognome, 'username' => $username] as $campo => $valore) {
            if ($valore === '') {
                throw new \InvalidArgumentException("Il campo $campo è obbligatorio");
            }
            if (mb_strlen($valore) > 255) {
                throw new \InvalidArgumentException("Il campo $campo è troppo lungo (massimo 255 caratteri)");
            }
        }

        $omonimo = $this->em->getRepository(Utente::class)->findOneBy(['username' => $username]);
        if ($omonimo !== null && $omonimo !== $utente) {
            throw self::usernameOccupato();
        }

        $utente->setNome($nome)
            ->setCognome($cognome)
            ->setUsername($username)
            ->setDataUltimoAggiornamento(new \DateTime());
        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            // Taken by someone else after the check above
            throw self::usernameOccupato();
        }
    }

    /**
     * @throws \InvalidArgumentException when the current password is wrong or the new one is not valid
     */
    public function cambiaPassword(Utente $utente, string $attuale, string $nuova, string $conferma): void
    {
        if (!$utente->verifyPassword($attuale)) {
            throw new \InvalidArgumentException('La password attuale non è corretta');
        }
        if (mb_strlen($nuova) < self::PASSWORD_MIN) {
            throw new \InvalidArgumentException('La nuova password deve avere almeno ' . self::PASSWORD_MIN . ' caratteri');
        }
        if (strlen($nuova) > self::PASSWORD_MAX_BYTES) {
            throw new \InvalidArgumentException('La nuova password è troppo lunga (massimo ' . self::PASSWORD_MAX_BYTES . ' byte)');
        }
        if ($nuova !== $conferma) {
            throw new \InvalidArgumentException('Le due nuove password non coincidono');
        }

        if (RobustezzaPassword::valuta($nuova, RobustezzaPassword::prevedibili($utente)) === RobustezzaPassword::DEBOLE) {
            throw new \InvalidArgumentException('La nuova password è troppo debole: usa più caratteri di tipo diverso, senza parole comuni né i tuoi dati');
        }

        $utente->setPassword($nuova)->setDataUltimoAggiornamento(new \DateTime());
        $this->em->flush();
    }

    /**
     * @param string|null $foto name of the saved file, null to remove the photo
     * @return string|null name of the previous file, no longer used
     */
    public function cambiaFoto(Utente $utente, ?string $foto): ?string
    {
        $precedente = $utente->getFoto();
        $utente->setFoto($foto)->setDataUltimoAggiornamento(new \DateTime());
        $this->em->flush();

        return $precedente;
    }

    private static function usernameOccupato(): \InvalidArgumentException
    {
        return new \InvalidArgumentException('Username già usato da un altro utente');
    }
}
