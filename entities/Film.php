<?php

namespace entities;

use Doctrine\ORM\Mapping as ORM;

/**
 * A film of the "Film" module.
 */
#[ORM\Entity]
#[ORM\Table(name: 'film')]
class Film extends Articolo
{
    public const TIPO = 'film';

    /** Allowed values of the "supporto" field */
    public const SUPPORTI = ['DVD', 'Blu-ray', '4K UHD', 'Digitale', 'VHS'];

    /** Running time in minutes */
    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $durata = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $supporto = null;

    /** Country of production */
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $paese = null;

    #[ORM\ManyToOne(targetEntity: Azienda::class)]
    #[ORM\JoinColumn(name: 'casa_produzione_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Azienda $casaProduzione = null;

    public function getTipo(): string
    {
        return self::TIPO;
    }

    public function getDurata(): ?int
    {
        return $this->durata;
    }

    public function setDurata($durata): self
    {
        $this->durata = ($durata === null || $durata === '') ? null : (int) $durata;
        return $this;
    }

    public function getSupporto(): ?string
    {
        return $this->supporto;
    }

    /**
     * @throws \InvalidArgumentException when the value is not one of SUPPORTI
     */
    public function setSupporto(?string $supporto): self
    {
        $supporto = ($supporto === null || trim($supporto) === '') ? null : trim($supporto);
        if ($supporto !== null && !in_array($supporto, self::SUPPORTI, true)) {
            throw new \InvalidArgumentException("Supporto non valido: $supporto");
        }
        $this->supporto = $supporto;
        return $this;
    }

    public function getPaese(): ?string
    {
        return $this->paese;
    }

    public function setPaese(?string $paese): self
    {
        $this->paese = $paese;
        return $this;
    }

    public function getCasaProduzione(): ?Azienda
    {
        return $this->casaProduzione;
    }

    public function setCasaProduzione(?Azienda $casaProduzione): self
    {
        $this->casaProduzione = $casaProduzione;
        return $this;
    }

    /**
     * @return Persona[]
     */
    public function getRegisti(): array
    {
        return $this->getPersone(RuoloPersona::REGISTA);
    }

    /**
     * @param Persona[] $registi
     */
    public function setRegisti(array $registi): self
    {
        return $this->setPersone(RuoloPersona::REGISTA, $registi);
    }

    /**
     * @return Persona[]
     */
    public function getAttori(): array
    {
        return $this->getPersone(RuoloPersona::ATTORE);
    }

    /**
     * @param Persona[] $attori
     */
    public function setAttori(array $attori): self
    {
        return $this->setPersone(RuoloPersona::ATTORE, $attori);
    }

    /**
     * @return Persona[]
     */
    public function getSceneggiatori(): array
    {
        return $this->getPersone(RuoloPersona::SCENEGGIATORE);
    }

    /**
     * @param Persona[] $sceneggiatori
     */
    public function setSceneggiatori(array $sceneggiatori): self
    {
        return $this->setPersone(RuoloPersona::SCENEGGIATORE, $sceneggiatori);
    }

    /** A film is "completed" when watched. */
    public function getVisto(): bool
    {
        return $this->isCompletato();
    }

    public function setVisto($visto): self
    {
        return $this->setCompletato($visto);
    }
}
