<?php

require_once __DIR__ . '/../bootstrap.php';

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use entities\ArticoloPersona;
use entities\Film;
use entities\RuoloPersona;

class FilmRepository
{
    public const ORDER_FIELDS = ['titolo', 'genere', 'anno', 'durata', 'prezzo', 'lingua', 'supporto'];

    private $em;

    function __construct()
    {
        global $entity_manager;
        $this->em = $entity_manager;
    }

    /**
     * @param array $filtri titolo, genere, anno, supporto, regista, attore, isWish
     * @return Film[]
     */
    function getList($sort = null, $orderField = null, array $filtri = []): array
    {
        $queryBuilder = $this->em->createQueryBuilder();
        $queryBuilder->select('f')->from(Film::class, 'f');

        if (!empty($filtri['titolo'])) {
            $queryBuilder->andWhere('f.titolo LIKE :titolo')->setParameter('titolo', '%' . $filtri['titolo'] . '%');
        }
        if (!empty($filtri['genere'])) {
            $queryBuilder->andWhere('f.genere LIKE :genere')->setParameter('genere', '%' . $filtri['genere'] . '%');
        }
        if (!empty($filtri['anno'])) {
            $queryBuilder->andWhere('f.anno = :anno')->setParameter('anno', (int) $filtri['anno']);
        }
        if (!empty($filtri['supporto']) && in_array($filtri['supporto'], Film::SUPPORTI, true)) {
            $queryBuilder->andWhere('f.supporto = :supporto')->setParameter('supporto', $filtri['supporto']);
        }

        // People filters: "Nome Cognome" or part of it, on the people with that role
        $ruoli = ['regista' => RuoloPersona::REGISTA, 'attore' => RuoloPersona::ATTORE];
        foreach ($ruoli as $filtro => $ruolo) {
            if (empty($filtri[$filtro])) {
                continue;
            }
            $persone = $this->em->createQueryBuilder()
                ->select('1')
                ->from(ArticoloPersona::class, "c_$filtro")
                ->join("c_$filtro.persona", "p_$filtro")
                ->where("c_$filtro.articolo = f")
                ->andWhere("c_$filtro.ruolo = :ruolo_$filtro")
                ->andWhere("CONCAT(p_$filtro.nome, ' ', p_$filtro.cognome) LIKE :nome_$filtro");
            $queryBuilder->andWhere($queryBuilder->expr()->exists($persone->getDQL()))
                ->setParameter("ruolo_$filtro", $ruolo->value)
                ->setParameter("nome_$filtro", '%' . $filtri[$filtro] . '%');
        }

        $queryBuilder->andWhere('f.isWish = :isWish')
            ->setParameter('isWish', filter_var($filtri['isWish'] ?? false, FILTER_VALIDATE_BOOLEAN));

        $direction = strtoupper(trim((string) $sort)) === 'DESC' ? 'DESC' : 'ASC';
        $field = in_array($orderField, self::ORDER_FIELDS, true) ? $orderField : 'titolo';
        $queryBuilder->orderBy('f.' . $field, $direction);
        if ($field !== 'titolo') {
            $queryBuilder->addOrderBy('f.titolo', 'ASC');
        }

        return $queryBuilder->getQuery()->getResult();
    }

    function findById($id): ?Film
    {
        return $this->em->find(Film::class, (int) $id);
    }

    function buy(Film $film): void
    {
        $film->setIsWish(false);
        $this->em->flush();
    }

    function delete(Film $film): void
    {
        $this->em->remove($film);
        $this->em->flush();
    }

    function update(Film $film): void
    {
        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException $e) {
            throw self::uniqueError($e);
        }
    }

    function save(Film $film): void
    {
        try {
            $this->em->persist($film);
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
            return new DomainException("Esiste già un film con il titolo specificato", 0, $e);
        }
        return new DomainException("La stessa persona è già associata al film con questo ruolo", 0, $e);
    }
}
