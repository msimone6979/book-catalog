<?php

declare(strict_types=1);

require_once __DIR__ . '/../repository/VolumeRepository.php';
require_once __DIR__ . '/../repository/PersonaRepository.php';
require_once __DIR__ . '/../repository/AziendaRepository.php';

use entities\Azienda;
use entities\Persona;
use entities\RuoloPersona;
use entities\Volume;
use PHPUnit\Framework\TestCase;

/**
 * Database tests: every test runs in a transaction rolled back at the end.
 */
final class VolumeTest extends TestCase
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

    private function newVolume(string $titolo): Volume
    {
        return (new Volume())->setTitolo($titolo)->setGenere('Test');
    }

    public function testGetList(): void
    {
        $this->em->persist($this->newVolume('Volume di prova lista'));
        $this->em->flush();

        $list = (new VolumeRepository())->getList();
        $this->assertNotEmpty($list);
        $this->assertContainsOnlyInstancesOf(Volume::class, $list);
    }

    public function testSaveWithAuthorsAndReload(): void
    {
        $autore = (new Persona())->setNome('Nome Test')->setCognome('Cognome Test');
        $this->em->persist($autore);

        $volume = $this->newVolume('Volume con autore')->addPersona($autore, RuoloPersona::AUTORE);
        $this->em->persist($volume);
        $this->em->flush();
        $id = $volume->getId();
        $this->em->clear();

        $reloaded = (new VolumeRepository())->findById($id);
        $this->assertSame('Volume con autore', $reloaded->getTitolo());
        $this->assertSame('Cognome Test', $reloaded->getAutore()->getCognome());
        $this->assertSame(RuoloPersona::AUTORE, $reloaded->getContributi()->first()->getRuolo());
    }

    public function testUpdateWithTheSameAuthor(): void
    {
        $autore = (new Persona())->setNome('Stesso')->setCognome('Autore');
        $this->em->persist($autore);
        $volume = $this->newVolume('Volume da modificare')->setAutore($autore);
        $this->em->persist($volume);
        $this->em->flush();

        $volume->setTitolo('Volume modificato')->setAutore($autore);
        (new VolumeRepository())->update($volume);

        $this->em->clear();
        $reloaded = (new VolumeRepository())->findById($volume->getId());
        $this->assertSame('Volume modificato', $reloaded->getTitolo());
        $this->assertSame('Autore', $reloaded->getAutore()->getCognome());
    }

    public function testFilterByAuthor(): void
    {
        $autore = (new Persona())->setNome('Filtro')->setCognome('Zzyzx');
        $this->em->persist($autore);
        $this->em->persist($this->newVolume('Volume filtrato')->addPersona($autore, RuoloPersona::AUTORE));
        $this->em->persist($this->newVolume('Volume escluso'));
        $this->em->flush();

        $list = (new VolumeRepository())->getList(null, null, ['cognome' => 'Zzyzx']);

        $this->assertCount(1, $list);
        $this->assertSame('Volume filtrato', $list[0]->getTitolo());
    }

    public function testFilterByAuthorFullName(): void
    {
        $autore = (new Persona())->setNome('Nomeprova')->setCognome('Qwxyz');
        $this->em->persist($autore);
        $this->em->persist($this->newVolume('Volume per nome completo')->addPersona($autore, RuoloPersona::AUTORE));
        $this->em->persist($this->newVolume('Volume senza autore'));
        $this->em->flush();

        $list = (new VolumeRepository())->getList(null, null, ['autore' => 'Nomeprova Qwx']);

        $this->assertCount(1, $list);
        $this->assertSame('Volume per nome completo', $list[0]->getTitolo());
    }

    public function testFilterByPublisherAndAuthor(): void
    {
        $editore = (new Azienda())->setDenominazione("Edizioni L'Orizzonte");
        $altro = (new Azienda())->setDenominazione('Altre edizioni');
        $autore = (new Persona())->setNome('Ada')->setCognome('Prova')->setNazionalita('Italiana');
        $this->em->persist($editore);
        $this->em->persist($altro);
        $this->em->persist($autore);

        $volume = $this->newVolume('Libro con autore')->setAutore($autore)->setCasaEditrice($editore);
        $senzaEditore = $this->newVolume('Libro senza editore')->setAutore($autore);
        $this->em->persist($volume);
        $this->em->persist($senzaEditore);
        $this->em->persist($this->newVolume('Libro di altro editore')->setAutore($autore)->setCasaEditrice($altro));
        $this->em->persist($this->newVolume('Libro senza autore')->setCasaEditrice($editore));
        $this->em->flush();

        $repository = new VolumeRepository();
        $filtri = ['casaEditrice' => "L'Orizz"];
        $this->assertCount(2, $repository->getList(null, null, $filtri));
        $filtri += ['autore' => 'Ada Prova', 'nazionalita' => 'Italiana'];
        $this->assertSame([$volume], $repository->getList(null, null, $filtri));
        $this->assertContains($senzaEditore, $repository->getList(null, null, ['casaEditrice' => '']));
    }

    public function testDuplicateTitleIsADomainError(): void
    {
        $this->em->persist($this->newVolume('Volume doppio'));
        $this->em->flush();

        $this->expectException(\DomainException::class);
        (new VolumeRepository())->save($this->newVolume('Volume doppio'));
    }

    public function testArticlesOfAPersonAndACompany(): void
    {
        $autore = (new Persona())->setNome('Legami')->setCognome('Persona');
        $editore = (new Azienda())->setDenominazione('Editore dei legami');
        $this->em->persist($autore);
        $this->em->persist($editore);
        $this->em->persist($this->newVolume('Volume collegato')->addPersona($autore, RuoloPersona::AUTORE)->setCasaEditrice($editore));
        $this->em->flush();

        $contributi = (new PersonaRepository())->articoli($autore);
        $this->assertCount(1, $contributi);
        $this->assertSame('Volume collegato', $contributi[0]->getArticolo()->getTitolo());
        $this->assertSame(RuoloPersona::AUTORE, $contributi[0]->getRuolo());

        $articoli = (new AziendaRepository())->articoli($editore);
        $this->assertCount(1, $articoli);
        $this->assertSame('Casa editrice', $articoli[0]['ruolo']);
    }

    public function testAPersonWithArticlesCannotBeDeleted(): void
    {
        $autore = (new Persona())->setNome('Non')->setCognome('Cancellabile');
        $this->em->persist($autore);
        $this->em->persist($this->newVolume('Volume che blocca')->addPersona($autore, RuoloPersona::AUTORE));
        $this->em->flush();

        $this->expectException(\DomainException::class);
        (new PersonaRepository())->delete($autore);
    }

    public function testUnsafeOrderFieldIsIgnored(): void
    {
        $this->em->persist($this->newVolume('Volume con ordinamento ignorato'));
        $this->em->flush();

        $list = (new VolumeRepository())->getList('DESC; DROP TABLE volume', 'titolo, (SELECT 1)');
        $this->assertNotEmpty($list);
    }

    public function testTitleIsUniquePerType(): void
    {
        $connection = $this->em->getConnection();
        $connection->insert('articolo', ['tipo' => 'volume', 'titolo' => 'Titolo condiviso', 'completato' => 0, 'inCatalogo' => 1]);

        // Same title for another type is allowed
        $connection->insert('articolo', ['tipo' => 'film', 'titolo' => 'Titolo condiviso', 'completato' => 0, 'inCatalogo' => 1]);

        // Same title for the same type is not
        $this->expectException(\Doctrine\DBAL\Exception\UniqueConstraintViolationException::class);
        $connection->insert('articolo', ['tipo' => 'volume', 'titolo' => 'Titolo condiviso', 'completato' => 0, 'inCatalogo' => 1]);
    }

    public function testDeletingAVolumeRemovesItsPeopleLinks(): void
    {
        $autore = (new Persona())->setNome('Da')->setCognome('Cancellare');
        $this->em->persist($autore);
        $volume = $this->newVolume('Volume da cancellare')->addPersona($autore, RuoloPersona::AUTORE);
        $this->em->persist($volume);
        $this->em->flush();
        $id = $volume->getId();

        (new VolumeRepository())->delete($volume);

        $links = $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM articolo_persona WHERE articolo_id = ?', [$id]);
        $this->assertSame(0, (int) $links);
        $this->assertNotNull($this->em->find(Persona::class, $autore->getId()));
    }
}
