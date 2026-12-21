<?php

namespace App\Utente;

use entities\Utente;

/**
 * Strength of a password, not counting common words and the data of the user.
 *
 * templates/profilo.html.twig applies the same rules while the user types:
 * change them together.
 */
final class RobustezzaPassword
{
    public const DEBOLE = 'debole';
    public const MEDIA = 'media';
    public const SICURA = 'sicura';

    private const COMUNI = ['password', 'qwerty', 'asdf', 'zxcv', 'abc', '12345678', '123456', '12345', '1234', '123',
        'admin', 'benvenuto', 'welcome', 'letmein', 'iloveyou', 'tiamo', 'amore', 'ciao', 'juventus', 'catalogo'];

    /**
     * Words that add nothing to the strength of the password of a user.
     *
     * @return list<string> in lower case, longer first
     */
    public static function prevedibili(Utente $utente): array
    {
        $dati = array_map(
            fn ($valore) => mb_strtolower(trim((string) $valore)),
            [$utente->getNome(), $utente->getCognome(), $utente->getUsername()]
        );

        $parole = array_merge(array_filter($dati, fn (string $valore) => mb_strlen($valore) >= 3), self::COMUNI);
        // Longer first, or removing "anna" would hide "anna.rossi"
        usort($parole, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));

        return $parole;
    }

    /**
     * @param list<string> $prevedibili see prevedibili()
     * @return self::DEBOLE|self::MEDIA|self::SICURA
     */
    public static function valuta(string $password, array $prevedibili): string
    {
        $resto = $password;
        foreach ($prevedibili as $parola) {
            while (($inizio = mb_stripos($resto, $parola)) !== false) {
                $resto = mb_substr($resto, 0, $inizio) . mb_substr($resto, $inizio + mb_strlen($parola));
            }
        }

        $lunghezza = mb_strlen($resto);
        if ($lunghezza < Profilo::PASSWORD_MIN || count(array_unique(mb_str_split($resto))) < 5) {
            return self::DEBOLE;
        }

        $tipi = 0;
        foreach (['/[a-z]/', '/[A-Z]/', '/[0-9]/', '/[^a-zA-Z0-9]/'] as $tipo) {
            $tipi += (int) preg_match($tipo, $resto);
        }
        if ($lunghezza >= 16 || ($lunghezza >= 12 && $tipi >= 3)) {
            return self::SICURA;
        }

        return $lunghezza >= 12 || $tipi >= 2 ? self::MEDIA : self::DEBOLE;
    }
}
