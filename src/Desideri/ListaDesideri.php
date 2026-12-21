<?php

namespace App\Desideri;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use entities\Articolo;
use entities\Desiderio;
use entities\Utente;

/**
 * Wish lists of the users.
 *
 * The catalog is shared: Articolo::isInCatalogo() tells whether an article is
 * there. An article still to buy is out of the catalog and stays in the
 * database as long as it is in the wish list of at least one user.
 */
final class ListaDesideri
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * Limit a list of articles to the catalog or, with the isWish filter, to
     * the wish list of the user in the idUtente filter.
     *
     * @param array<string, mixed> $filtri
     */
    public static function filtra(QueryBuilder $queryBuilder, string $alias, array $filtri): void
    {
        if (!filter_var($filtri['isWish'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $queryBuilder->andWhere("$alias.inCatalogo = true");
            return;
        }

        $queryBuilder
            ->andWhere('EXISTS (SELECT d.id FROM ' . Desiderio::class . " d WHERE d.articolo = $alias AND d.utente = :idUtente)")
            ->setParameter('idUtente', (int) ($filtri['idUtente'] ?? 0));
    }

    /**
     * Articles of every type wished by a user, by title.
     *
     * @return Articolo[]
     */
    public function articoli(int $idUtente): array
    {
        $queryBuilder = $this->em->createQueryBuilder()->select('a')->from(Articolo::class, 'a')->orderBy('a.titolo');
        self::filtra($queryBuilder, 'a', ['isWish' => true, 'idUtente' => $idUtente]);

        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * @return list<int> ids of the articles wished by a user
     */
    public function idArticoli(int $idUtente): array
    {
        return $this->ids('d.utente = :idUtente', $idUtente);
    }

    /**
     * @return list<int> ids of the articles wished by the other users
     */
    public function idArticoliDegliAltri(int $idUtente): array
    {
        return $this->ids('d.utente <> :idUtente', $idUtente);
    }

    public function contiene(int $idUtente, Articolo $articolo): bool
    {
        return $this->trova($idUtente, $articolo) !== null;
    }

    /**
     * Save a new article with the given callback: in the catalog or, when it
     * is wished, only in the wish list of the user.
     *
     * @param callable(): mixed $salva
     */
    public function salvaNuovo(int $idUtente, Articolo $articolo, bool $desiderato, callable $salva): void
    {
        $articolo->setInCatalogo(!$desiderato);
        if (!$desiderato) {
            $salva();
            return;
        }

        // Together, or the article would be left out of every list
        $this->em->wrapInTransaction(function () use ($idUtente, $articolo, $salva): void {
            $salva();
            $this->aggiungi($idUtente, $articolo);
        });
    }

    public function aggiungi(int $idUtente, Articolo $articolo): void
    {
        if ($this->contiene($idUtente, $articolo)) {
            return;
        }
        $utente = $this->em->find(Utente::class, $idUtente);
        if (!$utente) {
            throw new \DomainException("Nessun utente trovato con id $idUtente");
        }
        $this->em->persist(new Desiderio($utente, $articolo));
        $this->em->flush();
    }

    /**
     * Remove an article from the wish list of a user. When it is not in the
     * catalog and nobody else wishes it, the article is deleted too.
     *
     * @return bool whether the article was deleted
     */
    public function rimuovi(int $idUtente, Articolo $articolo): bool
    {
        $desiderio = $this->trova($idUtente, $articolo);
        if (!$desiderio) {
            return false;
        }
        $elimina = !$articolo->isInCatalogo()
            && !in_array($articolo->getId(), $this->idArticoliDegliAltri($idUtente), true);

        $this->em->remove($desiderio);
        if ($elimina) {
            $this->em->remove($articolo);
        }
        $this->em->flush();

        return $elimina;
    }

    /**
     * The user bought the article: it goes in the shared catalog and out of
     * their wish list. The other users keep it in theirs.
     */
    public function compra(int $idUtente, Articolo $articolo): void
    {
        $articolo->setInCatalogo(true);
        $desiderio = $this->trova($idUtente, $articolo);
        if ($desiderio) {
            $this->em->remove($desiderio);
        }
        $this->em->flush();
    }

    private function trova(int $idUtente, Articolo $articolo): ?Desiderio
    {
        return $this->em->getRepository(Desiderio::class)->findOneBy(['utente' => $idUtente, 'articolo' => $articolo]);
    }

    /**
     * @return list<int>
     */
    private function ids(string $condizione, int $idUtente): array
    {
        $ids = $this->em->createQueryBuilder()
            ->select('DISTINCT IDENTITY(d.articolo)')
            ->from(Desiderio::class, 'd')
            ->where($condizione)
            ->setParameter('idUtente', $idUtente)
            ->getQuery()
            ->getSingleColumnResult();

        return array_values(array_map('intval', $ids));
    }
}
