<?php

namespace entities;

use Doctrine\ORM\Mapping as ORM;

/**
 * An article in the wish list of a user. The catalog is shared, the wish list
 * is not: the same article can be in the lists of several users.
 */
#[ORM\Entity]
#[ORM\Table(name: 'desiderio')]
#[ORM\UniqueConstraint(name: 'uniq_desiderio_utente_articolo', columns: ['utente_id', 'articolo_id'])]
class Desiderio
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Utente::class)]
    #[ORM\JoinColumn(name: 'utente_id', nullable: false, onDelete: 'CASCADE')]
    private Utente $utente;

    #[ORM\ManyToOne(targetEntity: Articolo::class)]
    #[ORM\JoinColumn(name: 'articolo_id', nullable: false, onDelete: 'CASCADE')]
    private Articolo $articolo;

    public function __construct(Utente $utente, Articolo $articolo)
    {
        $this->utente = $utente;
        $this->articolo = $articolo;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtente(): Utente
    {
        return $this->utente;
    }

    public function getArticolo(): Articolo
    {
        return $this->articolo;
    }
}
