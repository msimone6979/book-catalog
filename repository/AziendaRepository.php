<?php
require_once __DIR__ . '/../bootstrap.php';

use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use entities\Azienda;

class AziendaRepository
{
    private const ORDER_FIELDS = ['denominazione', 'nazione'];

    private $em;

    function __construct()
    {
        global $entity_manager;
        $this->em = $entity_manager;
    }

    /**
     * @return Azienda[]
     */
    function getList($sort = null, $orderField = null, $denominazione = null, $nazione = null): array
    {
        $queryBuilder = $this->em->createQueryBuilder();
        $queryBuilder->select('a')->from(Azienda::class, 'a');

        if ($denominazione) {
            $queryBuilder->andWhere('a.denominazione LIKE :denominazione')->setParameter('denominazione', '%' . $denominazione . '%');
        }
        if ($nazione) {
            $queryBuilder->andWhere('a.nazione LIKE :nazione')->setParameter('nazione', '%' . $nazione . '%');
        }

        $direction = strtoupper(trim((string) $sort)) === 'DESC' ? 'DESC' : 'ASC';
        $field = in_array($orderField, self::ORDER_FIELDS, true) ? $orderField : 'denominazione';
        $queryBuilder->orderBy('a.' . $field, $direction);

        return $queryBuilder->getQuery()->getResult();
    }

    function findById($id): ?Azienda
    {
        return $this->em->find(Azienda::class, (int) $id);
    }

    function save(Azienda $azienda): int
    {
        try {
            $this->em->persist($azienda);
            $this->em->flush();
            return $azienda->getId();
        } catch (UniqueConstraintViolationException $e) {
            throw new Exception("Esiste gi&agrave; un'azienda con la denominazione specificata");
        }
    }

    function update(Azienda $azienda): void
    {
        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException $e) {
            throw new Exception("Esiste gi&agrave; un'azienda con la denominazione specificata");
        }
    }

    function delete(Azienda $azienda): void
    {
        try {
            $this->em->remove($azienda);
            $this->em->flush();
        } catch (ForeignKeyConstraintViolationException $e) {
            throw new Exception("Impossibile cancellare l'azienda selezionata, eliminare prima gli articoli ad essa associati");
        }
    }
}
