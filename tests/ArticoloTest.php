<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Api\CatalogoNormalizer;
use entities\Azienda;
use entities\Persona;
use entities\RuoloPersona;
use entities\Volume;
use PHPUnit\Framework\TestCase;

/**
 * Model tests, no database needed.
 */
final class ArticoloTest extends TestCase
{
    private function persona(string $nome, string $cognome): Persona
    {
        return (new Persona())->setNome($nome)->setCognome($cognome);
    }

    public function testVolumeIsAnArticoloOfTypeVolume(): void
    {
        $volume = new Volume();

        $this->assertInstanceOf(\entities\Articolo::class, $volume);
        $this->assertSame('volume', $volume->getTipo());
    }

    public function testPeopleWithRoles(): void
    {
        $eco = $this->persona('Umberto', 'Eco');
        $weaver = $this->persona('William', 'Weaver');

        $volume = (new Volume())
            ->addPersona($eco, RuoloPersona::AUTORE)
            ->addPersona($weaver, RuoloPersona::TRADUTTORE)
            ->addPersona($eco, RuoloPersona::AUTORE); // duplicate ignored

        $this->assertCount(2, $volume->getContributi());
        $this->assertSame([$eco], $volume->getAutori());
        $this->assertSame([$weaver], $volume->getPersone(RuoloPersona::TRADUTTORE));
        $this->assertSame([$eco, $weaver], $volume->getPersone());
    }

    public function testSetAutoreReplacesOnlyTheAuthors(): void
    {
        $a = $this->persona('A', 'Uno');
        $b = $this->persona('B', 'Due');
        $t = $this->persona('T', 'Traduttore');

        $volume = (new Volume())
            ->addPersona($a, RuoloPersona::AUTORE)
            ->addPersona($t, RuoloPersona::TRADUTTORE)
            ->setAutore($b);

        $this->assertSame($b, $volume->getAutore());
        $this->assertSame([$t], $volume->getPersone(RuoloPersona::TRADUTTORE));

        $volume->setAutore(null);
        $this->assertNull($volume->getAutore());
        $this->assertCount(1, $volume->getContributi());
    }

    public function testSetAutoreKeepsTheExistingLinkForTheSamePerson(): void
    {
        $a = $this->persona('A', 'Uno');
        $volume = (new Volume())->setAutore($a);
        $link = $volume->getContributi()->first();

        $volume->setAutore($a);

        $this->assertCount(1, $volume->getContributi());
        $this->assertSame($link, $volume->getContributi()->first());
    }

    public function testFormValuesAreConverted(): void
    {
        $volume = (new Volume())
            ->setLetto('true')
            ->setIsWish('false')
            ->setFormatoEbook('1')
            ->setPrezzo('12.50')
            ->setAnno('')
            ->setPagine('320');

        $this->assertTrue($volume->getLetto());
        $this->assertTrue($volume->isCompletato());
        $this->assertFalse($volume->getIsWish());
        $this->assertTrue($volume->getFormatoEbook());
        $this->assertSame(12.5, $volume->getPrezzo());
        $this->assertNull($volume->getAnno());
        $this->assertSame(320, $volume->getPagine());
    }

    public function testNormalizerKeepsTheKeysUsedByThePages(): void
    {
        $volume = (new Volume())
            ->setTitolo('Il nome della rosa')
            ->setFormatoCartaceo(true)
            ->setCasaEditrice((new Azienda())->setDenominazione('Bompiani'))
            ->addPersona($this->persona('Umberto', 'Eco'), RuoloPersona::AUTORE);

        $data = CatalogoNormalizer::volume($volume);

        foreach (['id', 'titolo', 'letto', 'formato_ebook', 'formato_cartaceo', 'is_wish', 'autore', 'casa_editrice'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }
        $this->assertSame('volume', $data['tipo']);
        $this->assertSame('Eco', $data['autore']['cognome']);
        $this->assertSame('Bompiani', $data['casa_editrice']['denominazione']);
        $this->assertSame('autore', $data['persone'][0]['ruolo']);
    }
}
