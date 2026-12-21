<?php

declare(strict_types=1);

require_once __DIR__ . '/../repository/AlbumRepository.php';

use App\Catalogo\AlbumData;
use entities\Album;
use entities\Azienda;
use entities\Desiderio;
use entities\Persona;
use entities\Utente;
use PHPUnit\Framework\TestCase;

final class AlbumTest extends TestCase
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

    private function persistito(Album $album): Album
    {
        $this->em->persist($album);
        return $album;
    }

    private function newAlbum(string $titolo): Album
    {
        return (new Album())->setTitolo($titolo)->setGenere('Test');
    }

    public function testSaveWithPeopleAndReload(): void
    {
        $artista = $this->persona('Artista', 'Di Prova');
        $compositore = $this->persona('Compositore', 'Di Prova');
        $azienda = (new Azienda())->setDenominazione('Etichetta di prova');
        $this->em->persist($azienda);

        $album = $this->newAlbum('Album con persone')
            ->setTracce(12)
            ->setDurata(48)
            ->setSupporto('Vinile')
            ->setEtichetta($azienda)
            ->setArtisti([$artista])
            ->setCompositori([$compositore]);
        (new AlbumRepository())->save($album);
        $id = $album->getId();
        $this->em->clear();

        $reloaded = (new AlbumRepository())->findById($id);
        $this->assertSame('Album con persone', $reloaded->getTitolo());
        $this->assertSame(12, $reloaded->getTracce());
        $this->assertSame(48, $reloaded->getDurata());
        $this->assertSame('Vinile', $reloaded->getSupporto());
        $this->assertSame('Etichetta di prova', $reloaded->getEtichetta()->getDenominazione());
        $this->assertSame('Di Prova', $reloaded->getArtisti()[0]->getCognome());
        $this->assertSame('Compositore', $reloaded->getCompositori()[0]->getNome());
        $this->assertSame('album', $this->em->getConnection()->fetchOne('SELECT tipo FROM articolo WHERE id = ?', [$id]));
    }

    public function testAlbumsFilmsAndVolumesAreListedSeparately(): void
    {
        $this->em->persist($this->newAlbum('Titolo in comune'));
        $this->em->persist((new \entities\Film())->setTitolo('Titolo in comune'));
        $this->em->persist((new \entities\Volume())->setTitolo('Titolo in comune'));
        $this->em->flush();

        $list = (new AlbumRepository())->getList(null, null, ['titolo' => 'Titolo in comune']);

        $this->assertCount(1, $list);
        $this->assertSame('album', $list[0]->getTipo());
    }

    public function testFilterByArtistAndComposer(): void
    {
        $artista = $this->persona('Qwerty', 'Zzyzx');
        $compositore = $this->persona('Asdfg', 'Yyxxw');
        $this->em->persist($this->newAlbum("Album dell'artista")->setArtisti([$artista])->setCompositori([$compositore]));
        // Same person, but as composer: not matched by the artist filter
        $this->em->persist($this->newAlbum("Album con l'artista come compositore")->setCompositori([$artista]));
        $this->em->flush();

        $repository = new AlbumRepository();

        $perArtista = $repository->getList(null, null, ['artista' => 'Qwerty Zzy']);
        $this->assertSame(["Album dell'artista"], array_map(fn ($a) => $a->getTitolo(), $perArtista));

        $perCompositore = $repository->getList(null, null, ['compositore' => 'zzyzx']);
        $this->assertSame(["Album con l'artista come compositore"], array_map(fn ($a) => $a->getTitolo(), $perCompositore));

        $entrambi = $repository->getList(null, null, ['artista' => 'Zzyzx', 'compositore' => 'Yyxxw']);
        $this->assertCount(1, $entrambi);
    }

    public function testWishlistFilterAndSort(): void
    {
        $utente = (new Utente())->setNome('Lista')->setCognome('Desideri')->setUsername('lista-album')->setPassword('x')->setLivello(0);
        $this->em->persist($utente);
        $this->em->persist(new Desiderio($utente, $this->persistito($this->newAlbum('Zzz album desiderato B')->setInCatalogo(false)->setTracce(8))));
        $this->em->persist(new Desiderio($utente, $this->persistito($this->newAlbum('Zzz album desiderato A')->setInCatalogo(false)->setTracce(14))));
        $this->em->persist($this->newAlbum('Zzz album posseduto'));
        $this->em->flush();

        $list = (new AlbumRepository())->getList('DESC', 'tracce', ['titolo' => 'Zzz album', 'isWish' => '1', 'idUtente' => $utente->getId()]);

        $this->assertSame(['Zzz album desiderato A', 'Zzz album desiderato B'], array_map(fn ($a) => $a->getTitolo(), $list));
    }

    public function testUnsafeSortAndUnknownSupportoAreIgnored(): void
    {
        $this->em->persist($this->newAlbum('Album con filtri ignorati'));
        $this->em->flush();

        $list = (new AlbumRepository())->getList('DESC; DROP TABLE album', 'titolo, (SELECT 1)', ['supporto' => "' OR 1=1"]);
        $this->assertNotEmpty($list);
    }

    public function testDuplicateTitleIsReported(): void
    {
        $repository = new AlbumRepository();
        $repository->save($this->newAlbum('Album doppio'));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Esiste già un album');
        $repository->save($this->newAlbum('Album doppio'));
    }

    public function testDeletingAnAlbumKeepsItsPeople(): void
    {
        $artista = $this->persona('Da', 'Tenere');
        $album = $this->newAlbum('Album da cancellare')->setArtisti([$artista]);
        $repository = new AlbumRepository();
        $repository->save($album);
        $id = $album->getId();

        $repository->delete($album);

        $connection = $this->em->getConnection();
        $this->assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM articolo WHERE id = ?', [$id]));
        $this->assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM articolo_persona WHERE articolo_id = ?', [$id]));
        $this->assertNotNull($this->em->find(Persona::class, $artista->getId()));
    }

    public function testAlbumDataFillsEverything(): void
    {
        $artista = $this->persona('Data', 'Artista');
        $compositore = $this->persona('Data', 'Compositore');
        $azienda = (new Azienda())->setDenominazione('Data Etichetta');
        $this->em->persist($azienda);
        $this->em->flush();

        $album = (new AlbumData($this->em))->fill(new Album(), [
            'titolo' => '  Album dal form  ',
            'genere' => 'Jazz',
            'anno' => '1959',
            'tracce' => '5',
            'durata' => '46',
            'prezzo' => '19,90',
            'supporto' => 'CD',
            'lingua' => '',
            'ascoltato' => '1',
            'idEtichetta' => (string) $azienda->getId(),
            'idArtisti' => [(string) $artista->getId()],
            'idCompositori' => [(string) $compositore->getId(), (string) $compositore->getId(), ''],
        ]);

        $this->assertSame('Album dal form', $album->getTitolo());
        $this->assertSame(1959, $album->getAnno());
        $this->assertSame(5, $album->getTracce());
        $this->assertSame(46, $album->getDurata());
        $this->assertSame(19.9, $album->getPrezzo());
        $this->assertNull($album->getLingua());
        $this->assertTrue($album->getAscoltato());
        $this->assertSame($azienda, $album->getEtichetta());
        $this->assertSame([$artista], $album->getArtisti());
        $this->assertSame([$compositore], $album->getCompositori());
        $this->assertSame([], $album->getProduttori());
    }

    /**
     * @dataProvider invalidData
     */
    public function testAlbumDataRejectsInvalidData(array $data, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        (new AlbumData($this->em))->fill(new Album(), $data + ['titolo' => 'Album non valido']);
    }

    public static function invalidData(): array
    {
        return [
            'no title' => [['titolo' => '  '], 'Il titolo è obbligatorio'],
            'bad year' => [['anno' => 'abc'], 'anno'],
            'bad tracks' => [['tracce' => 'dieci'], 'tracce'],
            'bad duration' => [['durata' => '-5'], 'durata'],
            'bad price' => [['prezzo' => 'gratis'], 'prezzo'],
            'bad support' => [['supporto' => 'Minidisc'], 'Supporto non valido'],
            'unknown person' => [['idArtisti' => ['999999999']], 'Nessuna persona'],
            'unknown company' => [['idEtichetta' => '999999999'], 'Nessuna etichetta'],
        ];
    }
}
