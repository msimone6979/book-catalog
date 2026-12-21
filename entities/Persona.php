<?php

namespace entities;

use Doctrine\ORM\Mapping as ORM;

/**
 * A person involved in articles: author, director, artist...
 */
#[ORM\Entity]
#[ORM\Table(name: 'persona')]
#[ORM\UniqueConstraint(name: 'uniq_persona_nome_cognome', columns: ['nome', 'cognome'])]
class Persona
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string')]
    private string $nome = '';

    #[ORM\Column(type: 'string')]
    private string $cognome = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $nazionalita = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function setNome(?string $nome): self
    {
        $this->nome = trim((string) $nome);
        return $this;
    }

    public function getCognome(): string
    {
        return $this->cognome;
    }

    public function setCognome(?string $cognome): self
    {
        $this->cognome = trim((string) $cognome);
        return $this;
    }

    public function getNomeCompleto(): string
    {
        return trim($this->nome . ' ' . $this->cognome);
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): self
    {
        $this->note = $note;
        return $this;
    }

    public function getNazionalita(): ?string
    {
        return $this->nazionalita;
    }

    public function setNazionalita(?string $nazionalita): self
    {
        $this->nazionalita = $nazionalita;
        return $this;
    }
}
