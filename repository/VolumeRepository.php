<?php

require_once __DIR__ . '/../bootstrap.php';

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use entities\RuoloPersona;
use entities\Volume;

class VolumeRepository
{
    private const ORDER_FIELDS = ['titolo', 'genere', 'prezzo', 'anno', 'pagine', 'lingua'];

    private $em;

    function __construct()
    {
        global $entity_manager;
        $this->em = $entity_manager;
    }

    /**
     * @return Volume[]
     */
    function getList($sort = null, $orderField = null, $titolo = null, $genere = null, $anno = null, $nome = null, $cognome = null, $nazionalita = null, $isWish = false): array
    {
        $queryBuilder = $this->em->createQueryBuilder();
        $queryBuilder->select('v')->from(Volume::class, 'v');

        if ($titolo) {
            $queryBuilder->andWhere('v.titolo LIKE :titolo')->setParameter('titolo', '%' . $titolo . '%');
        }
        if ($genere) {
            $queryBuilder->andWhere('v.genere LIKE :genere')->setParameter('genere', '%' . $genere . '%');
        }
        if ($anno) {
            $queryBuilder->andWhere('v.anno = :anno')->setParameter('anno', (int) $anno);
        }

        // Filters on the authors: the book must have at least one matching author
        if ($nome || $cognome || $nazionalita) {
            $authors = $this->em->createQueryBuilder()
                ->select('1')
                ->from(\entities\ArticoloPersona::class, 'c')
                ->join('c.persona', 'p')
                ->where('c.articolo = v')
                ->andWhere('c.ruolo = :ruoloAutore');
            if ($nome) {
                $authors->andWhere('p.nome LIKE :nome');
                $queryBuilder->setParameter('nome', '%' . $nome . '%');
            }
            if ($cognome) {
                $authors->andWhere('p.cognome LIKE :cognome');
                $queryBuilder->setParameter('cognome', '%' . $cognome . '%');
            }
            if ($nazionalita) {
                $authors->andWhere('p.nazionalita LIKE :nazionalita');
                $queryBuilder->setParameter('nazionalita', '%' . $nazionalita . '%');
            }
            $queryBuilder->andWhere($queryBuilder->expr()->exists($authors->getDQL()))
                ->setParameter('ruoloAutore', RuoloPersona::AUTORE->value);
        }

        $queryBuilder->andWhere('v.isWish = :isWish')
            ->setParameter('isWish', filter_var($isWish, FILTER_VALIDATE_BOOLEAN));

        $direction = strtoupper(trim((string) $sort)) === 'DESC' ? 'DESC' : 'ASC';
        $field = in_array($orderField, self::ORDER_FIELDS, true) ? $orderField : 'titolo';
        $queryBuilder->orderBy('v.' . $field, $direction);

        return $queryBuilder->getQuery()->getResult();
    }

    function findById($id): ?Volume
    {
        return $this->em->find(Volume::class, (int) $id);
    }

    function buy(Volume $volume): void
    {
        $volume->setIsWish(false);
        $this->em->flush();
    }

    function delete(Volume $volume): void
    {
        $this->em->remove($volume);
        $this->em->flush();
    }

    function update(Volume $volume): void
    {
        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException $e) {
            throw self::uniqueError($e);
        }
    }

    function save(Volume $volume): void
    {
        try {
            $this->em->persist($volume);
            $this->em->flush();
        } catch (UniqueConstraintViolationException $e) {
            throw self::uniqueError($e);
        }
    }

    private static function uniqueError(UniqueConstraintViolationException $e): Exception
    {
        if (str_contains($e->getMessage(), 'uniq_articolo_tipo_titolo')) {
            return new Exception("Esiste già un volume con il titolo specificato");
        }
        return new Exception("La stessa persona è già associata al volume con questo ruolo");
    }
}
