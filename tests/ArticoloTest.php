<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Api\CatalogoNormalizer;
use entities\Album;
use entities\Azienda;
use entities\Film;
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

    public function testFilmIsAnArticoloOfTypeFilm(): void
    {
        $film = new Film();

        $this->assertInstanceOf(\entities\Articolo::class, $film);
        $this->assertSame('film', $film->getTipo());
    }

    public function testFilmPeopleByRole(): void
    {
        $regista = $this->persona('Federico', 'Fellini');
        $attore = $this->persona('Marcello', 'Mastroianni');
        $attrice = $this->persona('Anita', 'Ekberg');

        $film = (new Film())
            ->setRegisti([$regista])
            ->setAttori([$attore, $attrice])
            ->setSceneggiatori([$regista]);

        $this->assertSame([$regista], $film->getRegisti());
        $this->assertSame([$attore, $attrice], $film->getAttori());
        $this->assertSame([$regista], $film->getSceneggiatori());
        $this->assertCount(4, $film->getContributi());

        // Replacing the cast leaves the director alone
        $film->setAttori([$attrice]);
        $this->assertSame([$attrice], $film->getAttori());
        $this->assertSame([$regista], $film->getRegisti());
    }

    public function testFilmFormValuesAreConverted(): void
    {
        $film = (new Film())
            ->setVisto('1')
            ->setDurata('174')
            ->setSupporto('Blu-ray')
            ->setAnno('1960');

        $this->assertTrue($film->getVisto());
        $this->assertTrue($film->isCompletato());
        $this->assertSame(174, $film->getDurata());
        $this->assertSame('Blu-ray', $film->getSupporto());
        $this->assertSame(1960, $film->getAnno());

        $film->setDurata('')->setSupporto('');
        $this->assertNull($film->getDurata());
        $this->assertNull($film->getSupporto());
    }

    public function testFilmRejectsAnUnknownSupporto(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Film())->setSupporto('Laserdisc');
    }

    public function testFilmNormalizer(): void
    {
        $film = (new Film())
            ->setTitolo('La dolce vita')
            ->setDurata(174)
            ->setCasaProduzione((new Azienda())->setDenominazione('Riama Film'))
            ->setRegisti([$this->persona('Federico', 'Fellini')])
            ->setAttori([$this->persona('Marcello', 'Mastroianni')]);

        $data = CatalogoNormalizer::film($film);

        $this->assertSame('film', $data['tipo']);
        $this->assertSame(174, $data['durata']);
        $this->assertFalse($data['visto']);
        $this->assertSame('Fellini', $data['registi'][0]['cognome']);
        $this->assertSame('Mastroianni', $data['attori'][0]['cognome']);
        $this->assertSame([], $data['sceneggiatori']);
        $this->assertSame('Riama Film', $data['casa_produzione']['denominazione']);
        $this->assertSame(['regista', 'attore'], array_column($data['persone'], 'ruolo'));
    }

    public function testAlbumIsAnArticoloOfTypeAlbum(): void
    {
        $album = new Album();

        $this->assertInstanceOf(\entities\Articolo::class, $album);
        $this->assertSame('album', $album->getTipo());
    }

    public function testAlbumPeopleByRole(): void
    {
        $artista = $this->persona('Miles', 'Davis');
        $sassofonista = $this->persona('John', 'Coltrane');
        $produttore = $this->persona('Teo', 'Macero');

        $album = (new Album())
            ->setArtisti([$artista, $sassofonista])
            ->setCompositori([$artista])
            ->setProduttori([$produttore]);

        $this->assertSame([$artista, $sassofonista], $album->getArtisti());
        $this->assertSame([$artista], $album->getCompositori());
        $this->assertSame([$produttore], $album->getProduttori());
        $this->assertCount(4, $album->getContributi());

        // Replacing the artists leaves the composers alone
        $album->setArtisti([$sassofonista]);
        $this->assertSame([$sassofonista], $album->getArtisti());
        $this->assertSame([$artista], $album->getCompositori());
    }

    public function testAlbumFormValuesAreConverted(): void
    {
        $album = (new Album())
            ->setAscoltato('1')
            ->setTracce('5')
            ->setDurata('46')
            ->setSupporto('Vinile');

        $this->assertTrue($album->getAscoltato());
        $this->assertTrue($album->isCompletato());
        $this->assertSame(5, $album->getTracce());
        $this->assertSame(46, $album->getDurata());
        $this->assertSame('Vinile', $album->getSupporto());

        $album->setTracce('')->setDurata('')->setSupporto('');
        $this->assertNull($album->getTracce());
        $this->assertNull($album->getDurata());
        $this->assertNull($album->getSupporto());
    }

    public function testAlbumRejectsAnUnknownSupporto(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Album())->setSupporto('Minidisc');
    }

    public function testAlbumNormalizer(): void
    {
        $album = (new Album())
            ->setTitolo('Kind of Blue')
            ->setTracce(5)
            ->setEtichetta((new Azienda())->setDenominazione('Columbia'))
            ->setArtisti([$this->persona('Miles', 'Davis')])
            ->setProduttori([$this->persona('Teo', 'Macero')]);

        $data = CatalogoNormalizer::album($album);

        $this->assertSame('album', $data['tipo']);
        $this->assertSame(5, $data['tracce']);
        $this->assertFalse($data['ascoltato']);
        $this->assertSame('Davis', $data['artisti'][0]['cognome']);
        $this->assertSame([], $data['compositori']);
        $this->assertSame('Macero', $data['produttori'][0]['cognome']);
        $this->assertSame('Columbia', $data['etichetta']['denominazione']);
        $this->assertSame(['artista', 'produttore'], array_column($data['persone'], 'ruolo'));
    }
}
