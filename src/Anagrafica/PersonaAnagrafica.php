<?php

namespace App\Anagrafica;

use entities\Persona;
use PersonaRepository;

/**
 * People: authors, directors, artists... of every module.
 *
 * @extends Anagrafica<Persona>
 */
final class PersonaAnagrafica extends Anagrafica
{
    private ?PersonaRepository $repository = null;

    public function paginaElenco(): string
    {
        return 'anagrafiche/persone.php';
    }

    public function paginaScheda(): string
    {
        return 'anagrafiche/persona.php';
    }

    public function titolo(): string
    {
        return 'Persone';
    }

    public function nome(): string
    {
        return 'persona';
    }

    public function nomeConArticolo(): string
    {
        return 'la persona';
    }

    public function filtri(): array
    {
        return ['nome' => 'Nome', 'cognome' => 'Cognome', 'nazionalita' => 'Nazionalità'];
    }

    public function campiOrdinabili(): array
    {
        return $this->repository()::ORDER_FIELDS;
    }

    public function colonne(): array
    {
        return [
            ['etichetta' => 'Cognome', 'campo' => 'cognome'],
            ['etichetta' => 'Nome', 'campo' => 'nome'],
            ['etichetta' => 'Nazionalità', 'campo' => 'nazionalita'],
        ];
    }

    public function celle(object $voce): array
    {
        return [$voce->getCognome(), $voce->getNome(), $voce->getNazionalita()];
    }

    public function campi(): array
    {
        return [
            ['nome' => 'nome', 'etichetta' => 'Nome *', 'attributi' => 'required maxlength="255"'],
            ['nome' => 'cognome', 'etichetta' => 'Cognome *', 'attributi' => 'required maxlength="255"'],
            ['nome' => 'nazionalita', 'etichetta' => 'Nazionalità', 'attributi' => 'maxlength="255"'],
            ['nome' => 'note', 'etichetta' => 'Note', 'tipo' => 'textarea'],
        ];
    }

    public function elenco(string $verso, string $campo, array $filtri): array
    {
        return $this->repository()->getList($verso, $campo, $filtri['nome'] ?? null, $filtri['cognome'] ?? null, $filtri['nazionalita'] ?? null);
    }

    public function trova(int $id): ?object
    {
        return $this->repository()->findById($id);
    }

    public function nuovo(): object
    {
        return new Persona();
    }

    public function compila(object $voce, array $dati): void
    {
        $nome = self::testo($dati, 'nome');
        $cognome = self::testo($dati, 'cognome');
        if ($nome === null || $cognome === null) {
            throw new \InvalidArgumentException('Nome e cognome sono obbligatori');
        }

        $voce->setNome($nome)
            ->setCognome($cognome)
            ->setNazionalita(self::testo($dati, 'nazionalita'))
            ->setNote(self::testo($dati, 'note'));
    }

    public function salva(object $voce, bool $nuovo): void
    {
        $nuovo ? $this->repository()->save($voce) : $this->repository()->update($voce);
    }

    public function elimina(object $voce): void
    {
        $this->repository()->delete($voce);
    }

    public function id(object $voce): ?int
    {
        return $voce->getId();
    }

    public function titoloScheda(object $voce): string
    {
        return $voce->getNomeCompleto();
    }

    public function etichettaScelta(object $voce): string
    {
        return trim($voce->getCognome() . ' ' . $voce->getNome());
    }

    public function valori(object $voce): array
    {
        return [
            'nome' => $voce->getNome(),
            'cognome' => $voce->getCognome(),
            'nazionalita' => $voce->getNazionalita(),
            'note' => $voce->getNote(),
        ];
    }

    public function campiScheda(object $voce): array
    {
        return [
            'Nome' => $voce->getNome(),
            'Cognome' => $voce->getCognome(),
            'Nazionalità' => $voce->getNazionalita(),
            'Note' => $voce->getNote(),
        ];
    }

    public function articoli(object $voce): array
    {
        $articoli = [];
        foreach ($this->repository()->articoli($voce) as $contributo) {
            $articoli[] = ['articolo' => $contributo->getArticolo(), 'ruolo' => $contributo->getRuolo()->etichetta()];
        }
        return $articoli;
    }

    private function repository(): PersonaRepository
    {
        require_once dirname(__DIR__, 2) . '/repository/PersonaRepository.php';

        return $this->repository ??= new PersonaRepository();
    }
}
