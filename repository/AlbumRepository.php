<?php

require_once __DIR__ . '/../bootstrap.php';

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use entities\ArticoloPersona;
use entities\Album;
use entities\RuoloPersona;

class AlbumRepository
{
    public const ORDER_FIELDS = ['titolo', 'genere', 'anno', 'durata', 'tracce', 'prezzo', 'supporto'];

    private $em;

    function __construct()
    {
        global $entity_manager;
        $this->em = $entity_manager;
    }

    /**
     * @param array $filtri titolo, genere, anno, supporto, artista, compositore, isWish
     * @return Album[]
     */
    function getList($sort = null, $orderField = null, array $filtri = []): array
    {
        $queryBuilder = $this->em->createQueryBuilder();
        $queryBuilder->select('a')->from(Album::class, 'a');

        if (!empty($filtri['titolo'])) {
            $queryBuilder->andWhere('a.titolo LIKE :titolo')->setParameter('titolo', '%' . $filtri['titolo'] . '%');
        }
        if (!empty($filtri['genere'])) {
            $queryBuilder->andWhere('a.genere LIKE :genere')->setParameter('genere', '%' . $filtri['genere'] . '%');
        }
        if (!empty($filtri['anno'])) {
            $queryBuilder->andWhere('a.anno = :anno')->setParameter('anno', (int) $filtri['anno']);
        }
        if (!empty($filtri['supporto']) && in_array($filtri['supporto'], Album::SUPPORTI, true)) {
            $queryBuilder->andWhere('a.supporto = :supporto')->setParameter('supporto', $filtri['supporto']);
        }

        // People filters: "Nome Cognome" or part of it, on the people with that role
        $ruoli = ['artista' => RuoloPersona::ARTISTA, 'compositore' => RuoloPersona::COMPOSITORE];
        foreach ($ruoli as $filtro => $ruolo) {
            if (empty($filtri[$filtro])) {
                continue;
            }
            $persone = $this->em->createQueryBuilder()
                ->select('1')
                ->from(ArticoloPersona::class, "c_$filtro")
                ->join("c_$filtro.persona", "p_$filtro")
                ->where("c_$filtro.articolo = a")
                ->andWhere("c_$filtro.ruolo = :ruolo_$filtro")
                ->andWhere("CONCAT(p_$filtro.nome, ' ', p_$filtro.cognome) LIKE :nome_$filtro");
            $queryBuilder->andWhere($queryBuilder->expr()->exists($persone->getDQL()))
                ->setParameter("ruolo_$filtro", $ruolo->value)
                ->setParameter("nome_$filtro", '%' . $filtri[$filtro] . '%');
        }

        $queryBuilder->andWhere('a.isWish = :isWish')
            ->setParameter('isWish', filter_var($filtri['isWish'] ?? false, FILTER_VALIDATE_BOOLEAN));

        $direction = strtoupper(trim((string) $sort)) === 'DESC' ? 'DESC' : 'ASC';
        $field = in_array($orderField, self::ORDER_FIELDS, true) ? $orderField : 'titolo';
        $queryBuilder->orderBy('a.' . $field, $direction);
        if ($field !== 'titolo') {
            $queryBuilder->addOrderBy('a.titolo', 'ASC');
        }

        return $queryBuilder->getQuery()->getResult();
    }

    function findById($id): ?Album
    {
        return $this->em->find(Album::class, (int) $id);
    }

    function buy(Album $album): void
    {
        $album->setIsWish(false);
        $this->em->flush();
    }

    function delete(Album $album): void
    {
        $this->em->remove($album);
        $this->em->flush();
    }

    function update(Album $album): void
    {
        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException $e) {
            throw self::uniqueError($e);
        }
    }

    function save(Album $album): void
    {
        try {
            $this->em->persist($album);
            $this->em->flush();
        } catch (UniqueConstraintViolationException $e) {
            throw self::uniqueError($e);
        }
    }

    /**
     * Duplicates are reported as DomainException, so callers can tell them
     * from the other database errors.
     */
    private static function uniqueError(UniqueConstraintViolationException $e): DomainException
    {
        if (str_contains($e->getMessage(), 'uniq_articolo_tipo_titolo')) {
            return new DomainException("Esiste già un album con il titolo specificato", 0, $e);
        }
        return new DomainException("La stessa persona è già associata all'album con questo ruolo", 0, $e);
    }
}
