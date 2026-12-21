<?php

namespace entities;

use Doctrine\ORM\Mapping as ORM;

require_once __DIR__ . '/../entities/Volume.php';

#[ORM\Entity]
#[ORM\Table(name: 'autore')]
#[ORM\UniqueConstraint(name: 'name_unique', columns: ['nome', 'cognome'])]
class Autore
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'smallint')]
    public $id;

    #[ORM\ManyToOne(targetEntity: 'entities\Volume')]
    public $volume;

    #[ORM\Column(name: 'nome', type: 'string')]
    public $nome;

    #[ORM\Column(name: 'cognome', type: 'string')]
    public $cognome;

    #[ORM\Column(type: 'text', nullable: true)]
    public $note;

    #[ORM\Column(type: 'string', nullable: true)]
    public $nazionalita;

    /**
     * Get the value of id
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Get the value of nome
     */
    public function getNome()
    {
        return $this->nome;
    }

    /**
     * Set the value of nome
     *
     * @return  self
     */
    public function setNome($nome)
    {
        $this->nome = $nome;

        return $this;
    }

    /**
     * Get the value of cognome
     */
    public function getCognome()
    {
        return $this->cognome;
    }

    /**
     * Set the value of cognome
     *
     * @return  self
     */
    public function setCognome($cognome)
    {
        $this->cognome = $cognome;

        return $this;
    }

    /**
     * Get the value of note
     */
    public function getNote()
    {
        return $this->note;
    }

    /**
     * Set the value of note
     *
     * @return  self
     */
    public function setNote($note)
    {
        $this->note = $note;

        return $this;
    }

    /**
     * Get the value of nazionalita
     */
    public function getNazionalita()
    {
        return $this->nazionalita;
    }

    /**
     * Set the value of nazionalita
     *
     * @return  self
     */
    public function setNazionalita($nazionalita)
    {
        $this->nazionalita = $nazionalita;

        return $this;
    }
}
