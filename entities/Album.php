<?php

namespace entities;

use Doctrine\ORM\Mapping as ORM;

/**
 * A music album of the "Musica" module.
 */
#[ORM\Entity]
#[ORM\Table(name: 'album')]
class Album extends Articolo
{
    public const TIPO = 'album';

    /** Allowed values of the "supporto" field */
    public const SUPPORTI = ['CD', 'Vinile', 'Musicassetta', 'Digitale', 'SACD'];

    /** Number of tracks */
    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $tracce = null;

    /** Running time in minutes */
    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $durata = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $supporto = null;

    /** Record label */
    #[ORM\ManyToOne(targetEntity: Azienda::class)]
    #[ORM\JoinColumn(name: 'etichetta_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Azienda $etichetta = null;

    public function getTipo(): string
    {
        return self::TIPO;
    }

    public function getTracce(): ?int
    {
        return $this->tracce;
    }

    public function setTracce($tracce): self
    {
        $this->tracce = ($tracce === null || $tracce === '') ? null : (int) $tracce;
        return $this;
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

    public function getEtichetta(): ?Azienda
    {
        return $this->etichetta;
    }

    public function setEtichetta(?Azienda $etichetta): self
    {
        $this->etichetta = $etichetta;
        return $this;
    }

    /**
     * Performers: singers, bands, soloists.
     *
     * @return Persona[]
     */
    public function getArtisti(): array
    {
        return $this->getPersone(RuoloPersona::ARTISTA);
    }

    /**
     * @param Persona[] $artisti
     */
    public function setArtisti(array $artisti): self
    {
        return $this->setPersone(RuoloPersona::ARTISTA, $artisti);
    }

    /**
     * @return Persona[]
     */
    public function getCompositori(): array
    {
        return $this->getPersone(RuoloPersona::COMPOSITORE);
    }

    /**
     * @param Persona[] $compositori
     */
    public function setCompositori(array $compositori): self
    {
        return $this->setPersone(RuoloPersona::COMPOSITORE, $compositori);
    }

    /**
     * @return Persona[]
     */
    public function getProduttori(): array
    {
        return $this->getPersone(RuoloPersona::PRODUTTORE);
    }

    /**
     * @param Persona[] $produttori
     */
    public function setProduttori(array $produttori): self
    {
        return $this->setPersone(RuoloPersona::PRODUTTORE, $produttori);
    }

    /** An album is "completed" when listened to. */
    public function getAscoltato(): bool
    {
        return $this->isCompletato();
    }

    public function setAscoltato($ascoltato): self
    {
        return $this->setCompletato($ascoltato);
    }
}
