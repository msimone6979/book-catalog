<?php
require_once __DIR__ . '/../bootstrap.php';

use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use entities\Persona;

class PersonaRepository
{
    private const ORDER_FIELDS = ['nome', 'cognome', 'nazionalita'];

    private $em;

    function __construct()
    {
        global $entity_manager;
        $this->em = $entity_manager;
    }

    /**
     * @return Persona[]
     */
    function getList($sort = null, $orderField = null, $nome = null, $cognome = null, $nazionalita = null): array
    {
        $queryBuilder = $this->em->createQueryBuilder();
        $queryBuilder->select('p')->from(Persona::class, 'p');

        if ($nome) {
            $queryBuilder->andWhere('p.nome LIKE :nome')->setParameter('nome', '%' . $nome . '%');
        }
        if ($cognome) {
            $queryBuilder->andWhere('p.cognome LIKE :cognome')->setParameter('cognome', '%' . $cognome . '%');
        }
        if ($nazionalita) {
            $queryBuilder->andWhere('p.nazionalita LIKE :nazionalita')->setParameter('nazionalita', '%' . $nazionalita . '%');
        }

        $direction = strtoupper(trim((string) $sort)) === 'DESC' ? 'DESC' : 'ASC';
        if (in_array($orderField, self::ORDER_FIELDS, true)) {
            $queryBuilder->orderBy('p.' . $orderField, $direction);
        } else {
            $queryBuilder->orderBy('p.cognome', $direction)->addOrderBy('p.nome', $direction);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    function findById($id): ?Persona
    {
        return $this->em->find(Persona::class, (int) $id);
    }

    function save(Persona $persona): int
    {
        try {
            $this->em->persist($persona);
            $this->em->flush();
            return $persona->getId();
        } catch (UniqueConstraintViolationException $e) {
            throw new Exception("Esiste gi&agrave; una persona con il nome e cognome specificato");
        }
    }

    function update(Persona $persona): void
    {
        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException $e) {
            throw new Exception("Esiste gi&agrave; una persona con il nome e cognome specificato");
        }
    }

    function delete(Persona $persona): void
    {
        try {
            $this->em->remove($persona);
            $this->em->flush();
        } catch (ForeignKeyConstraintViolationException $e) {
            throw new Exception("Impossibile cancellare la persona selezionata, eliminare prima gli articoli ad essa associati");
        }
    }
}
