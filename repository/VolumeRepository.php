<?php

require_once __DIR__ . '/../bootstrap.php';

use App\Desideri\ListaDesideri;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use entities\RuoloPersona;
use entities\Volume;

class VolumeRepository
{
    public const ORDER_FIELDS = ['titolo', 'genere', 'prezzo', 'anno', 'pagine', 'lingua'];

    private $em;

    function __construct()
    {
        global $entity_manager;
        $this->em = $entity_manager;
    }

    /**
     * @param array $filtri titolo, genere, anno, autore ("Nome Cognome" or part
     *                      of it), nome, cognome, nazionalita (of an author),
     *                      casaEditrice (publisher name or part of it), isWish
     *                      with idUtente (wish list of that user)
     * @return Volume[]
     */
    function getList($sort = null, $orderField = null, array $filtri = []): array
    {
        $queryBuilder = $this->em->createQueryBuilder();
        $queryBuilder->select('v', 'editore')
            ->from(Volume::class, 'v')
            ->leftJoin('v.casaEditrice', 'editore');

        if (!empty($filtri['titolo'])) {
            $queryBuilder->andWhere('v.titolo LIKE :titolo')->setParameter('titolo', '%' . $filtri['titolo'] . '%');
        }
        if (!empty($filtri['genere'])) {
            $queryBuilder->andWhere('v.genere LIKE :genere')->setParameter('genere', '%' . $filtri['genere'] . '%');
        }
        if (!empty($filtri['anno'])) {
            $queryBuilder->andWhere('v.anno = :anno')->setParameter('anno', (int) $filtri['anno']);
        }
        if (!empty($filtri['casaEditrice'])) {
            $queryBuilder->andWhere('editore.denominazione LIKE :casaEditrice')
                ->setParameter('casaEditrice', '%' . $filtri['casaEditrice'] . '%');
        }

        // Filters on the authors: the book must have at least one matching author
        $condizioni = [
            'autore' => "CONCAT(p.nome, ' ', p.cognome) LIKE :autore",
            'nome' => 'p.nome LIKE :nome',
            'cognome' => 'p.cognome LIKE :cognome',
            'nazionalita' => 'p.nazionalita LIKE :nazionalita',
        ];
        $autori = $this->em->createQueryBuilder()
            ->select('1')
            ->from(\entities\ArticoloPersona::class, 'c')
            ->join('c.persona', 'p')
            ->where('c.articolo = v')
            ->andWhere('c.ruolo = :ruoloAutore');
        $filtraAutori = false;
        foreach ($condizioni as $filtro => $condizione) {
            if (!empty($filtri[$filtro])) {
                $autori->andWhere($condizione);
                $queryBuilder->setParameter($filtro, '%' . $filtri[$filtro] . '%');
                $filtraAutori = true;
            }
        }
        if ($filtraAutori) {
            $queryBuilder->andWhere($queryBuilder->expr()->exists($autori->getDQL()))
                ->setParameter('ruoloAutore', RuoloPersona::AUTORE->value);
        }

        ListaDesideri::filtra($queryBuilder, 'v', $filtri);

        $direction = strtoupper(trim((string) $sort)) === 'DESC' ? 'DESC' : 'ASC';
        $field = in_array($orderField, self::ORDER_FIELDS, true) ? $orderField : 'titolo';
        $queryBuilder->orderBy('v.' . $field, $direction);

        return $queryBuilder->getQuery()->getResult();
    }

    function findById($id): ?Volume
    {
        return $this->em->find(Volume::class, (int) $id);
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

    private static function uniqueError(UniqueConstraintViolationException $e): DomainException
    {
        if (str_contains($e->getMessage(), 'uniq_articolo_tipo_titolo')) {
            return new DomainException("Esiste già un volume con il titolo specificato");
        }
        return new DomainException("La stessa persona è già associata al volume con questo ruolo");
    }
}
