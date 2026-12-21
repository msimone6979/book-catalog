<?php

namespace entities;

use Doctrine\ORM\Mapping as ORM;

/**
 * A book of the "Libri" module.
 */
#[ORM\Entity]
#[ORM\Table(name: 'volume')]
class Volume extends Articolo
{
    public const TIPO = 'volume';

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $pagine = null;

    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private bool $formatoEbook = false;

    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private bool $formatoCartaceo = false;

    #[ORM\ManyToOne(targetEntity: Azienda::class)]
    #[ORM\JoinColumn(name: 'casa_editrice_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Azienda $casaEditrice = null;

    public function getTipo(): string
    {
        return self::TIPO;
    }

    public function getPagine(): ?int
    {
        return $this->pagine;
    }

    public function setPagine($pagine): self
    {
        $this->pagine = ($pagine === null || $pagine === '') ? null : (int) $pagine;
        return $this;
    }

    public function getFormatoEbook(): bool
    {
        return $this->formatoEbook;
    }

    public function setFormatoEbook($formatoEbook): self
    {
        $this->formatoEbook = self::toBool($formatoEbook);
        return $this;
    }

    public function getFormatoCartaceo(): bool
    {
        return $this->formatoCartaceo;
    }

    public function setFormatoCartaceo($formatoCartaceo): self
    {
        $this->formatoCartaceo = self::toBool($formatoCartaceo);
        return $this;
    }

    public function getCasaEditrice(): ?Azienda
    {
        return $this->casaEditrice;
    }

    public function setCasaEditrice(?Azienda $casaEditrice): self
    {
        $this->casaEditrice = $casaEditrice;
        return $this;
    }

    /**
     * @return Persona[]
     */
    public function getAutori(): array
    {
        return $this->getPersone(RuoloPersona::AUTORE);
    }

    /**
     * First author: the web pages still handle one author per book.
     */
    public function getAutore(): ?Persona
    {
        return $this->getAutori()[0] ?? null;
    }

    /**
     * Set a single author (replaces the current authors).
     */
    public function setAutore(?Persona $autore): self
    {
        return $this->setPersone(RuoloPersona::AUTORE, $autore ? [$autore] : []);
    }

    /** Alias kept for the web pages: a book is "completed" when read. */
    public function getLetto(): bool
    {
        return $this->isCompletato();
    }

    public function setLetto($letto): self
    {
        return $this->setCompletato($letto);
    }
}
