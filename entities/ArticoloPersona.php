<?php

namespace entities;

use Doctrine\ORM\Mapping as ORM;

/**
 * Link between an article and a person, with the person's role.
 */
#[ORM\Entity]
#[ORM\Table(name: 'articolo_persona')]
#[ORM\UniqueConstraint(name: 'uniq_articolo_persona_ruolo', columns: ['articolo_id', 'persona_id', 'ruolo'])]
class ArticoloPersona
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Articolo::class, inversedBy: 'contributi')]
    #[ORM\JoinColumn(name: 'articolo_id', nullable: false, onDelete: 'CASCADE')]
    private Articolo $articolo;

    #[ORM\ManyToOne(targetEntity: Persona::class)]
    #[ORM\JoinColumn(name: 'persona_id', nullable: false, onDelete: 'RESTRICT')]
    private Persona $persona;

    #[ORM\Column(type: 'string', length: 30, enumType: RuoloPersona::class)]
    private RuoloPersona $ruolo;

    #[ORM\Column(type: 'smallint', options: ['default' => 0])]
    private int $ordine = 0;

    public function __construct(Articolo $articolo, Persona $persona, RuoloPersona $ruolo, int $ordine = 0)
    {
        $this->articolo = $articolo;
        $this->persona = $persona;
        $this->ruolo = $ruolo;
        $this->ordine = $ordine;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArticolo(): Articolo
    {
        return $this->articolo;
    }

    public function getPersona(): Persona
    {
        return $this->persona;
    }

    public function getRuolo(): RuoloPersona
    {
        return $this->ruolo;
    }

    public function getOrdine(): int
    {
        return $this->ordine;
    }
}
