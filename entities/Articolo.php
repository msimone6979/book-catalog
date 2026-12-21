<?php

namespace entities;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Base class of every catalog article (book, film, album).
 *
 * Class Table Inheritance: common data in the "articolo" table, specific data
 * in one table per type, joined by id. The "tipo" discriminator tells the type.
 */
#[ORM\Entity]
#[ORM\Table(name: 'articolo')]
#[ORM\InheritanceType('JOINED')]
#[ORM\DiscriminatorColumn(name: 'tipo', type: 'string', length: 20)]
#[ORM\DiscriminatorMap(['volume' => Volume::class, 'film' => Film::class, 'album' => Album::class])]
#[ORM\UniqueConstraint(name: 'uniq_articolo_tipo_titolo', columns: ['tipo', 'titolo'])]
abstract class Articolo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[ORM\Column(type: 'string')]
    protected string $titolo = '';

    #[ORM\Column(type: 'string', nullable: true)]
    protected ?string $sottotitolo = null;

    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $descrizione = null;

    #[ORM\Column(type: 'string', nullable: true)]
    protected ?string $genere = null;

    #[ORM\Column(type: 'string', nullable: true)]
    protected ?string $immagine = null;

    #[ORM\Column(type: 'float', nullable: true, options: ['default' => 0])]
    protected ?float $prezzo = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    protected ?int $anno = null;

    #[ORM\Column(type: 'string', nullable: true)]
    protected ?string $lingua = null;

    /** Read / watched / listened */
    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    protected bool $completato = false;

    /** False while the article is only in the wish lists (see Desiderio) */
    #[ORM\Column(type: 'boolean', options: ['default' => 1])]
    protected bool $inCatalogo = true;

    /** @var Collection<int, ArticoloPersona> */
    #[ORM\OneToMany(targetEntity: ArticoloPersona::class, mappedBy: 'articolo', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['ordine' => 'ASC'])]
    protected Collection $contributi;

    public function __construct()
    {
        $this->contributi = new ArrayCollection();
    }

    /**
     * Type of the article, as stored in the discriminator column.
     */
    abstract public function getTipo(): string;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitolo(): string
    {
        return $this->titolo;
    }

    public function setTitolo(?string $titolo): static
    {
        $this->titolo = trim((string) $titolo);
        return $this;
    }

    public function getSottotitolo(): ?string
    {
        return $this->sottotitolo;
    }

    public function setSottotitolo(?string $sottotitolo): static
    {
        $this->sottotitolo = $sottotitolo;
        return $this;
    }

    public function getDescrizione(): ?string
    {
        return $this->descrizione;
    }

    public function setDescrizione(?string $descrizione): static
    {
        $this->descrizione = $descrizione;
        return $this;
    }

    public function getGenere(): ?string
    {
        return $this->genere;
    }

    public function setGenere(?string $genere): static
    {
        $this->genere = $genere;
        return $this;
    }

    public function getImmagine(): ?string
    {
        return $this->immagine;
    }

    public function setImmagine(?string $immagine): static
    {
        $this->immagine = $immagine;
        return $this;
    }

    public function getPrezzo(): ?float
    {
        return $this->prezzo;
    }

    public function setPrezzo($prezzo): static
    {
        $this->prezzo = ($prezzo === null || $prezzo === '') ? null : (float) $prezzo;
        return $this;
    }

    public function getAnno(): ?int
    {
        return $this->anno;
    }

    public function setAnno($anno): static
    {
        $this->anno = ($anno === null || $anno === '') ? null : (int) $anno;
        return $this;
    }

    public function getLingua(): ?string
    {
        return $this->lingua;
    }

    public function setLingua(?string $lingua): static
    {
        $this->lingua = $lingua;
        return $this;
    }

    public function isCompletato(): bool
    {
        return $this->completato;
    }

    public function setCompletato($completato): static
    {
        $this->completato = self::toBool($completato);
        return $this;
    }

    public function isInCatalogo(): bool
    {
        return $this->inCatalogo;
    }

    public function setInCatalogo(bool $inCatalogo): static
    {
        $this->inCatalogo = $inCatalogo;
        return $this;
    }

    /**
     * @return Collection<int, ArticoloPersona>
     */
    public function getContributi(): Collection
    {
        return $this->contributi;
    }

    /**
     * People of the article, optionally only with the given role.
     *
     * @return Persona[]
     */
    public function getPersone(?RuoloPersona $ruolo = null): array
    {
        $persone = [];
        foreach ($this->contributi as $contributo) {
            if ($ruolo === null || $contributo->getRuolo() === $ruolo) {
                $persone[] = $contributo->getPersona();
            }
        }
        return $persone;
    }

    public function addPersona(Persona $persona, RuoloPersona $ruolo): static
    {
        foreach ($this->contributi as $contributo) {
            if ($contributo->getPersona() === $persona && $contributo->getRuolo() === $ruolo) {
                return $this;
            }
        }

        $this->contributi->add(new ArticoloPersona($this, $persona, $ruolo, $this->contributi->count()));
        return $this;
    }

    public function removePersona(Persona $persona, ?RuoloPersona $ruolo = null): static
    {
        foreach ($this->contributi as $contributo) {
            if ($contributo->getPersona() === $persona && ($ruolo === null || $contributo->getRuolo() === $ruolo)) {
                $this->contributi->removeElement($contributo);
            }
        }
        return $this;
    }

    /**
     * Replace all the people having the given role.
     *
     * @param Persona[] $persone
     */
    public function setPersone(RuoloPersona $ruolo, array $persone): static
    {
        $persone = array_values($persone);

        // Keep the links that stay: removing and re-adding the same person
        // would insert a duplicate before the old row is deleted
        foreach ($this->contributi->toArray() as $contributo) {
            if ($contributo->getRuolo() === $ruolo && !in_array($contributo->getPersona(), $persone, true)) {
                $this->contributi->removeElement($contributo);
            }
        }
        foreach ($persone as $persona) {
            $this->addPersona($persona, $ruolo);
        }
        return $this;
    }

    protected static function toBool($value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
