<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Anagrafica\AziendaAnagrafica;
use App\Anagrafica\PersonaAnagrafica;
use entities\Azienda;
use entities\Persona;
use PHPUnit\Framework\TestCase;

/**
 * Form data of the registries: no database needed.
 */
final class AnagraficaTest extends TestCase
{
    public function testPersonFromForm(): void
    {
        $persona = new Persona();
        (new PersonaAnagrafica())->compila($persona, ['nome' => ' Italo ', 'cognome' => 'Calvino', 'nazionalita' => '', 'note' => 'Scrittore']);

        $this->assertSame('Italo', $persona->getNome());
        $this->assertSame('Calvino', $persona->getCognome());
        $this->assertNull($persona->getNazionalita());
        $this->assertSame('Calvino Italo', (new PersonaAnagrafica())->etichettaScelta($persona));
    }

    public function testPersonNeedsNameAndSurname(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PersonaAnagrafica())->compila(new Persona(), ['nome' => 'Italo', 'cognome' => ' ']);
    }

    public function testCompanyFromForm(): void
    {
        $azienda = new Azienda();
        (new AziendaAnagrafica())->compila($azienda, ['denominazione' => 'Einaudi', 'nazione' => 'Italia', 'url' => 'https://www.einaudi.it']);

        $this->assertSame('Einaudi', $azienda->getDenominazione());
        $this->assertSame('https://www.einaudi.it', $azienda->getUrl());
    }

    public function testCompanyNeedsAName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AziendaAnagrafica())->compila(new Azienda(), ['denominazione' => '']);
    }

    public function testCompanyWebsiteMustBeHttp(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AziendaAnagrafica())->compila(new Azienda(), ['denominazione' => 'Einaudi', 'url' => 'javascript:alert(1)']);
    }
}
