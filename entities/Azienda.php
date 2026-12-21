<?php

namespace entities;

use Doctrine\ORM\Mapping as ORM;

/**
 * A company: publisher, record label, production company...
 */
#[ORM\Entity]
#[ORM\Table(name: 'azienda')]
class Azienda
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', unique: true)]
    private string $denominazione = '';

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $nazione = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $url = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDenominazione(): string
    {
        return $this->denominazione;
    }

    public function setDenominazione(?string $denominazione): self
    {
        $this->denominazione = trim((string) $denominazione);
        return $this;
    }

    public function getNazione(): ?string
    {
        return $this->nazione;
    }

    public function setNazione(?string $nazione): self
    {
        $this->nazione = $nazione;
        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): self
    {
        $this->url = $url;
        return $this;
    }
}
