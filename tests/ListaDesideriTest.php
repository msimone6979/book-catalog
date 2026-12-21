<?php

declare(strict_types=1);

require_once __DIR__ . '/../repository/FilmRepository.php';

use App\Desideri\ListaDesideri;
use entities\Album;
use entities\Articolo;
use entities\Film;
use entities\Utente;
use entities\Volume;
use PHPUnit\Framework\TestCase;

final class ListaDesideriTest extends TestCase
{
    private $em;
    private ListaDesideri $lista;
    private int $anna;
    private int $bruno;

    protected function setUp(): void
    {
        global $entity_manager;
        $this->em = $entity_manager;
        if (!$this->em->isOpen()) {
            $this->em = $GLOBALS['entity_manager'] = new \Doctrine\ORM\EntityManager($this->em->getConnection(), $this->em->getConfiguration());
        }
        $this->em->getConnection()->beginTransaction();

        $this->lista = new ListaDesideri($this->em);
        $this->anna = $this->utente('test-anna');
        $this->bruno = $this->utente('test-bruno');
    }

    protected function tearDown(): void
    {
        $connection = $this->em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        $this->em->clear();
    }

    private function utente(string $username): int
    {
        $utente = (new Utente())->setNome('Test')->setCognome('Test')->setUsername($username)->setPassword('x')->setLivello(0);
        $this->em->persist($utente);
        $this->em->flush();
        return $utente->getId();
    }

    private function nuovo(Articolo $articolo, string $titolo, ?int $desideratoDa = null): Articolo
    {
        $articolo->setTitolo($titolo);
        $this->lista->salvaNuovo($desideratoDa ?? $this->anna, $articolo, $desideratoDa !== null, function () use ($articolo): void {
            $this->em->persist($articolo);
            $this->em->flush();
        });
        return $articolo;
    }

    /** @return string[] */
    private function titoli(int $idUtente): array
    {
        return array_map(fn (Articolo $a) => $a->getTitolo(), $this->lista->articoli($idUtente));
    }

    public function testEachUserHasTheirOwnListOfEveryType(): void
    {
        $this->nuovo(new Volume(), 'Zzz libro', $this->anna);
        $this->nuovo(new Album(), 'Zzz album', $this->anna);
        $film = $this->nuovo(new Film(), 'Zzz film', $this->bruno);

        $this->assertSame(['Zzz album', 'Zzz libro'], $this->titoli($this->anna));
        $this->assertSame(['Zzz film'], $this->titoli($this->bruno));
        $this->assertFalse($this->lista->contiene($this->anna, $film));
        $this->assertSame([$film->getId()], $this->lista->idArticoli($this->bruno));
    }

    public function testModuleListsSeparateCatalogAndWishLists(): void
    {
        $this->nuovo(new Film(), 'Zzz in catalogo');
        $this->nuovo(new Film(), 'Zzz di Anna', $this->anna);
        $this->nuovo(new Film(), 'Zzz di Bruno', $this->bruno);

        $elenco = fn (array $filtri) => array_map(
            fn (Film $f) => $f->getTitolo(),
            (new FilmRepository())->getList(null, null, ['titolo' => 'Zzz'] + $filtri)
        );

        $this->assertSame(['Zzz in catalogo'], $elenco(['idUtente' => $this->anna]));
        $this->assertSame(['Zzz di Anna'], $elenco(['isWish' => true, 'idUtente' => $this->anna]));
        $this->assertSame([], $elenco(['isWish' => true]));
    }

    public function testAddingTwiceKeepsOneWish(): void
    {
        $film = $this->nuovo(new Film(), 'Zzz due volte', $this->anna);

        $this->lista->aggiungi($this->anna, $film);

        $this->assertSame(['Zzz due volte'], $this->titoli($this->anna));
    }

    public function testBuyingMovesToTheCatalogAndKeepsTheOtherWishes(): void
    {
        $film = $this->nuovo(new Film(), 'Zzz comprato', $this->anna);
        $this->lista->aggiungi($this->bruno, $film);

        $this->lista->compra($this->anna, $film);

        $this->assertTrue($film->isInCatalogo());
        $this->assertSame([], $this->titoli($this->anna));
        $this->assertSame(['Zzz comprato'], $this->titoli($this->bruno));
    }

    public function testRemovingDeletesOnlyWhatNobodyElseNeeds(): void
    {
        $film = $this->nuovo(new Film(), 'Zzz condiviso', $this->anna);
        $id = $film->getId();
        $this->lista->aggiungi($this->bruno, $film);

        // Not in the list of a user who never added it: nothing happens
        $altro = $this->nuovo(new Film(), 'Zzz di un altro', $this->bruno);
        $this->assertFalse($this->lista->rimuovi($this->anna, $altro));
        $this->assertTrue($this->lista->contiene($this->bruno, $altro));

        $this->assertFalse($this->lista->rimuovi($this->anna, $film));
        $this->assertSame([], $this->titoli($this->anna));
        $this->assertTrue($this->lista->contiene($this->bruno, $film));

        $this->assertTrue($this->lista->rimuovi($this->bruno, $film));
        $this->assertNull($this->em->find(Articolo::class, $id));
    }

    public function testRemovingKeepsArticlesInTheCatalog(): void
    {
        $film = $this->nuovo(new Film(), 'Zzz posseduto');
        $this->lista->aggiungi($this->anna, $film);

        $this->assertFalse($this->lista->rimuovi($this->anna, $film));
        $this->assertNotNull($this->em->find(Articolo::class, $film->getId()));
    }

    public function testDeletingAUserOrAnArticleRemovesTheWishes(): void
    {
        $film = $this->nuovo(new Film(), 'Zzz da eliminare', $this->anna);
        $this->lista->aggiungi($this->bruno, $film);
        $connection = $this->em->getConnection();
        $conta = fn () => (int) $connection->fetchOne('SELECT COUNT(*) FROM desiderio WHERE articolo_id = ?', [$film->getId()]);

        $connection->executeStatement('DELETE FROM utente WHERE id = ?', [$this->bruno]);
        $this->assertSame(1, $conta());

        $connection->executeStatement('DELETE FROM articolo WHERE id = ?', [$film->getId()]);
        $this->assertSame(0, $conta());
    }
}
