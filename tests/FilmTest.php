<?php

declare(strict_types=1);

require_once __DIR__ . '/../repository/FilmRepository.php';

use App\Catalogo\FilmData;
use entities\Azienda;
use entities\Film;
use entities\Desiderio;
use entities\Persona;
use entities\RuoloPersona;
use entities\Utente;
use PHPUnit\Framework\TestCase;

final class FilmTest extends TestCase
{
    private $em;

    protected function setUp(): void
    {
        global $entity_manager;
        $this->em = $entity_manager;
        if (!$this->em->isOpen()) {
            $this->em = $GLOBALS['entity_manager'] = new \Doctrine\ORM\EntityManager($this->em->getConnection(), $this->em->getConfiguration());
        }
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $connection = $this->em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        $this->em->clear();
    }

    private function persona(string $nome, string $cognome): Persona
    {
        $persona = (new Persona())->setNome($nome)->setCognome($cognome);
        $this->em->persist($persona);
        return $persona;
    }

    private function persistito(Film $film): Film
    {
        $this->em->persist($film);
        return $film;
    }

    private function newFilm(string $titolo): Film
    {
        return (new Film())->setTitolo($titolo)->setGenere('Test');
    }

    public function testSaveWithPeopleAndReload(): void
    {
        $regista = $this->persona('Regista', 'Di Prova');
        $attore = $this->persona('Attore', 'Di Prova');
        $azienda = (new Azienda())->setDenominazione('Produzione di prova');
        $this->em->persist($azienda);

        $film = $this->newFilm('Film con persone')
            ->setDurata(120)
            ->setSupporto('DVD')
            ->setCasaProduzione($azienda)
            ->setRegisti([$regista])
            ->setAttori([$attore]);
        (new FilmRepository())->save($film);
        $id = $film->getId();
        $this->em->clear();

        $reloaded = (new FilmRepository())->findById($id);
        $this->assertSame('Film con persone', $reloaded->getTitolo());
        $this->assertSame(120, $reloaded->getDurata());
        $this->assertSame('DVD', $reloaded->getSupporto());
        $this->assertSame('Produzione di prova', $reloaded->getCasaProduzione()->getDenominazione());
        $this->assertSame('Di Prova', $reloaded->getRegisti()[0]->getCognome());
        $this->assertSame('Attore', $reloaded->getAttori()[0]->getNome());
        $this->assertSame('film', $this->em->getConnection()->fetchOne('SELECT tipo FROM articolo WHERE id = ?', [$id]));
    }

    public function testFilmsAndVolumesAreListedSeparately(): void
    {
        $this->em->persist($this->newFilm('Titolo in comune'));
        $this->em->persist((new \entities\Volume())->setTitolo('Titolo in comune'));
        $this->em->flush();

        $list = (new FilmRepository())->getList(null, null, ['titolo' => 'Titolo in comune']);

        $this->assertCount(1, $list);
        $this->assertSame('film', $list[0]->getTipo());
    }

    public function testFilterByDirectorAndActor(): void
    {
        $regista = $this->persona('Qwerty', 'Zzyzx');
        $attore = $this->persona('Asdfg', 'Yyxxw');
        $this->em->persist($this->newFilm('Film del regista')->setRegisti([$regista])->setAttori([$attore]));
        // Same person, but as actor: not matched by the director filter
        $this->em->persist($this->newFilm('Film con il regista come attore')->setAttori([$regista]));
        $this->em->flush();

        $repository = new FilmRepository();

        $perRegista = $repository->getList(null, null, ['regista' => 'Qwerty Zzy']);
        $this->assertSame(['Film del regista'], array_map(fn ($f) => $f->getTitolo(), $perRegista));

        $perAttore = $repository->getList(null, null, ['attore' => 'zzyzx']);
        $this->assertSame(['Film con il regista come attore'], array_map(fn ($f) => $f->getTitolo(), $perAttore));

        $entrambi = $repository->getList(null, null, ['regista' => 'Zzyzx', 'attore' => 'Yyxxw']);
        $this->assertCount(1, $entrambi);
    }

    public function testWishlistFilterAndSort(): void
    {
        $utente = (new Utente())->setNome('Lista')->setCognome('Desideri')->setUsername('lista-film')->setPassword('x')->setLivello(0);
        $this->em->persist($utente);
        $this->em->persist(new Desiderio($utente, $this->persistito($this->newFilm('Zzz film desiderato B')->setInCatalogo(false)->setDurata(90))));
        $this->em->persist(new Desiderio($utente, $this->persistito($this->newFilm('Zzz film desiderato A')->setInCatalogo(false)->setDurata(150))));
        $this->em->persist($this->newFilm('Zzz film posseduto'));
        $this->em->flush();

        $list = (new FilmRepository())->getList('DESC', 'durata', ['titolo' => 'Zzz film', 'isWish' => '1', 'idUtente' => $utente->getId()]);

        $this->assertSame(['Zzz film desiderato A', 'Zzz film desiderato B'], array_map(fn ($f) => $f->getTitolo(), $list));
    }

    public function testUnsafeSortAndUnknownSupportoAreIgnored(): void
    {
        $this->em->persist($this->newFilm('Film con filtri ignorati'));
        $this->em->flush();

        $list = (new FilmRepository())->getList('DESC; DROP TABLE film', 'titolo, (SELECT 1)', ['supporto' => "' OR 1=1"]);
        $this->assertNotEmpty($list);
    }

    public function testDuplicateTitleIsReported(): void
    {
        $repository = new FilmRepository();
        $repository->save($this->newFilm('Film doppio'));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Esiste già un film');
        $repository->save($this->newFilm('Film doppio'));
    }

    public function testDeletingAFilmKeepsItsPeople(): void
    {
        $regista = $this->persona('Da', 'Tenere');
        $film = $this->newFilm('Film da cancellare')->setRegisti([$regista]);
        $repository = new FilmRepository();
        $repository->save($film);
        $id = $film->getId();

        $repository->delete($film);

        $connection = $this->em->getConnection();
        $this->assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM articolo WHERE id = ?', [$id]));
        $this->assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM articolo_persona WHERE articolo_id = ?', [$id]));
        $this->assertNotNull($this->em->find(Persona::class, $regista->getId()));
    }

    public function testFilmDataFillsEverything(): void
    {
        $regista = $this->persona('Data', 'Regista');
        $attore = $this->persona('Data', 'Attore');
        $azienda = (new Azienda())->setDenominazione('Data Produzione');
        $this->em->persist($azienda);
        $this->em->flush();

        $film = (new FilmData($this->em))->fill(new Film(), [
            'titolo' => '  Film dal form  ',
            'genere' => 'Commedia',
            'anno' => '1999',
            'durata' => '95',
            'prezzo' => '9,90',
            'supporto' => 'Blu-ray',
            'paese' => '',
            'visto' => '1',
            'idCasaProduzione' => (string) $azienda->getId(),
            'idRegisti' => [(string) $regista->getId()],
            'idAttori' => [(string) $attore->getId(), (string) $attore->getId(), ''],
        ]);

        $this->assertSame('Film dal form', $film->getTitolo());
        $this->assertSame(1999, $film->getAnno());
        $this->assertSame(95, $film->getDurata());
        $this->assertSame(9.9, $film->getPrezzo());
        $this->assertNull($film->getPaese());
        $this->assertTrue($film->getVisto());
        $this->assertSame($azienda, $film->getCasaProduzione());
        $this->assertSame([$regista], $film->getRegisti());
        $this->assertSame([$attore], $film->getAttori());
        $this->assertSame([], $film->getSceneggiatori());
    }

    /**
     * @dataProvider invalidData
     */
    public function testFilmDataRejectsInvalidData(array $data, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        (new FilmData($this->em))->fill(new Film(), $data + ['titolo' => 'Film non valido']);
    }

    public static function invalidData(): array
    {
        return [
            'no title' => [['titolo' => '  '], 'Il titolo è obbligatorio'],
            'bad year' => [['anno' => 'abc'], 'anno'],
            'bad duration' => [['durata' => '-5'], 'durata'],
            'bad price' => [['prezzo' => 'gratis'], 'prezzo'],
            'bad support' => [['supporto' => 'Laserdisc'], 'Supporto non valido'],
            'unknown person' => [['idRegisti' => ['999999999']], 'Nessuna persona'],
            'unknown company' => [['idCasaProduzione' => '999999999'], 'Nessuna casa di produzione'],
        ];
    }
}
