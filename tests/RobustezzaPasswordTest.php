<?php

declare(strict_types=1);

use App\Utente\RobustezzaPassword;
use entities\Utente;
use PHPUnit\Framework\TestCase;

final class RobustezzaPasswordTest extends TestCase
{
    /**
     * @dataProvider password
     */
    public function testStrength(string $password, string $attesa): void
    {
        $utente = (new Utente())->setNome('Niccolò')->setCognome('Li')->setUsername('ospite');

        $this->assertSame($attesa, RobustezzaPassword::valuta($password, RobustezzaPassword::prevedibili($utente)));
    }

    public function password(): array
    {
        return [
            'empty' => ['', 'debole'],
            'short' => ['Ab1!', 'debole'],
            'common words' => ['Password123!', 'debole'],
            'username' => ['Ospite2026!', 'debole'],
            'name with an accent' => ['NICCOLÒ2026!', 'debole'],
            'surname too short to count' => ['Limone-7', 'media'],
            'same character' => ['aaaaaaaaaaaaaaaaaa', 'debole'],
            'one type' => ['tavolino', 'debole'],
            'two types' => ['tavolino7', 'media'],
            'long, one type' => ['tavolinoverde', 'media'],
            'long, three types' => ['Verde-Luna-48', 'sicura'],
            'long sentence' => ['cavallo pila graffetta', 'sicura'],
            'accents count once' => ['èàùòìéè', 'debole'],
        ];
    }
}
