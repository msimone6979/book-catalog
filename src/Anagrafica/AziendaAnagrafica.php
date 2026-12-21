<?php

namespace App\Anagrafica;

use AziendaRepository;
use entities\Azienda;

/**
 * Companies: publishers, labels, production companies of every module.
 *
 * @extends Anagrafica<Azienda>
 */
final class AziendaAnagrafica extends Anagrafica
{
    private ?AziendaRepository $repository = null;

    public function paginaElenco(): string
    {
        return 'anagrafiche/aziende.php';
    }

    public function paginaScheda(): string
    {
        return 'anagrafiche/azienda.php';
    }

    public function titolo(): string
    {
        return 'Aziende';
    }

    public function nome(): string
    {
        return 'azienda';
    }

    public function nomeConArticolo(): string
    {
        return "l'azienda";
    }

    public function filtri(): array
    {
        return ['denominazione' => 'Denominazione', 'nazione' => 'Nazione'];
    }

    public function campiOrdinabili(): array
    {
        return $this->repository()::ORDER_FIELDS;
    }

    public function colonne(): array
    {
        return [
            ['etichetta' => 'Denominazione', 'campo' => 'denominazione'],
            ['etichetta' => 'Nazione', 'campo' => 'nazione'],
            ['etichetta' => 'Sito'],
        ];
    }

    public function celle(object $voce): array
    {
        return [$voce->getDenominazione(), $voce->getNazione(), $voce->getUrl()];
    }

    public function campi(): array
    {
        return [
            ['nome' => 'denominazione', 'etichetta' => 'Denominazione *', 'attributi' => 'required maxlength="255"'],
            ['nome' => 'nazione', 'etichetta' => 'Nazione', 'attributi' => 'maxlength="255"'],
            ['nome' => 'url', 'etichetta' => 'Sito web', 'tipo' => 'url', 'attributi' => 'maxlength="255"'],
        ];
    }

    public function elenco(string $verso, string $campo, array $filtri): array
    {
        return $this->repository()->getList($verso, $campo, $filtri['denominazione'] ?? null, $filtri['nazione'] ?? null);
    }

    public function trova(int $id): ?object
    {
        return $this->repository()->findById($id);
    }

    public function nuovo(): object
    {
        return new Azienda();
    }

    public function compila(object $voce, array $dati): void
    {
        $denominazione = self::testo($dati, 'denominazione');
        if ($denominazione === null) {
            throw new \InvalidArgumentException('La denominazione è obbligatoria');
        }
        $url = self::testo($dati, 'url');
        if ($url !== null && !preg_match('#^https?://#i', $url)) {
            throw new \InvalidArgumentException('Il sito web deve iniziare con http:// o https://');
        }

        $voce->setDenominazione($denominazione)
            ->setNazione(self::testo($dati, 'nazione'))
            ->setUrl($url);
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
        return $voce->getDenominazione();
    }

    public function etichettaScelta(object $voce): string
    {
        return $voce->getDenominazione();
    }

    public function valori(object $voce): array
    {
        return [
            'denominazione' => $voce->getDenominazione(),
            'nazione' => $voce->getNazione(),
            'url' => $voce->getUrl(),
        ];
    }

    public function campiScheda(object $voce): array
    {
        return [
            'Denominazione' => $voce->getDenominazione(),
            'Nazione' => $voce->getNazione(),
            'Sito web' => $voce->getUrl(),
        ];
    }

    public function articoli(object $voce): array
    {
        return $this->repository()->articoli($voce);
    }

    private function repository(): AziendaRepository
    {
        require_once dirname(__DIR__, 2) . '/repository/AziendaRepository.php';

        return $this->repository ??= new AziendaRepository();
    }
}
