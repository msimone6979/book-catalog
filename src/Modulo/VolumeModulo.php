<?php

namespace App\Modulo;

use App\Catalogo\VolumeData;
use App\Database\Database;
use App\Web\Pagine;
use entities\Articolo;
use entities\Volume;
use VolumeRepository;

/**
 * Books module: pages in libri/.
 */
final class VolumeModulo extends Modulo
{
    private ?VolumeRepository $repository = null;

    public function cartella(): string
    {
        return 'libri';
    }

    public function titolo(): string
    {
        return 'Libri';
    }

    public function titoloDesideri(): string
    {
        return 'Libri desiderati';
    }

    public function nomeArticolo(): string
    {
        return 'libro';
    }

    public function nomeConArticolo(): string
    {
        return 'il libro';
    }

    public function filtri(): array
    {
        return [
            'titolo' => ['etichetta' => 'Titolo'],
            'autore' => ['etichetta' => "Nominativo dell'autore"],
            'nazionalita' => ['etichetta' => "Nazionalità dell'autore"],
            'casaEditrice' => ['etichetta' => 'Casa editrice'],
            'genere' => ['etichetta' => 'Genere'],
            'anno' => ['etichetta' => 'Anno'],
        ];
    }

    public function campiOrdinabili(): array
    {
        return $this->repository()::ORDER_FIELDS;
    }

    public function colonne(): array
    {
        return [
            ['etichetta' => 'Titolo', 'campo' => 'titolo'],
            ['etichetta' => 'Autori'],
            ['etichetta' => 'Casa editrice'],
            ['etichetta' => 'Genere', 'campo' => 'genere'],
            ['etichetta' => 'Anno', 'campo' => 'anno'],
            ['etichetta' => 'Pagine', 'campo' => 'pagine'],
            ['etichetta' => 'Formato'],
            ['etichetta' => 'Letto'],
        ];
    }

    public function celle(Articolo $articolo): array
    {
        $volume = self::volume($articolo);

        return [
            $volume->getTitolo(),
            Pagine::nomi($volume->getAutori()),
            $volume->getCasaEditrice()?->getDenominazione(),
            $volume->getGenere(),
            $volume->getAnno(),
            $volume->getPagine(),
            self::formato($volume),
            self::siNo($volume->getLetto()),
        ];
    }

    public function elenco(string $verso, string $campo, array $filtri): array
    {
        return $this->repository()->getList($verso, $campo, $filtri);
    }

    public function trova(int $id): ?Articolo
    {
        return $this->repository()->findById($id);
    }

    public function nuovo(): Articolo
    {
        return new Volume();
    }

    public function compila(Articolo $articolo, array $dati): Articolo
    {
        return (new VolumeData(Database::entityManager()))->fill(self::volume($articolo), $dati);
    }

    public function salva(Articolo $articolo, bool $nuovo): void
    {
        $nuovo ? $this->repository()->save(self::volume($articolo)) : $this->repository()->update(self::volume($articolo));
    }

    public function elimina(Articolo $articolo): void
    {
        $this->repository()->delete(self::volume($articolo));
    }

    public function templateModifica(): string
    {
        return 'libri/modifica.html.twig';
    }

    public function valori(Articolo $articolo): array
    {
        $volume = self::volume($articolo);

        return [
            'letto' => $volume->getLetto(),
            'pagine' => $volume->getPagine(),
            'formatoCartaceo' => $volume->getFormatoCartaceo(),
            'formatoEbook' => $volume->getFormatoEbook(),
            'idCasaEditrice' => $volume->getCasaEditrice()?->getId(),
            'idAutori' => array_map(fn ($p) => $p->getId(), $volume->getAutori()),
        ];
    }

    public function campiScheda(Articolo $articolo): array
    {
        $volume = self::volume($articolo);

        return [
            'Autori' => Pagine::nomi($volume->getAutori()),
            'Casa editrice' => $volume->getCasaEditrice()?->getDenominazione(),
            'Genere' => $volume->getGenere(),
            'Anno' => $volume->getAnno(),
            'Pagine' => $volume->getPagine(),
            'Lingua' => $volume->getLingua(),
            'Formato' => self::formato($volume),
            'Prezzo' => self::prezzo($volume->getPrezzo()),
            'Letto' => self::siNo($volume->getLetto()),
        ];
    }


    /**
     * "Cartaceo, eBook", or null when no format is set.
     */
    private static function formato(Volume $volume): ?string
    {
        $formati = array_keys(array_filter([
            'Cartaceo' => $volume->getFormatoCartaceo(),
            'eBook' => $volume->getFormatoEbook(),
        ]));

        return $formati ? implode(', ', $formati) : null;
    }

    private function repository(): VolumeRepository
    {
        require_once dirname(__DIR__, 2) . '/repository/VolumeRepository.php';

        return $this->repository ??= new VolumeRepository();
    }

    private static function volume(Articolo $articolo): Volume
    {
        if (!$articolo instanceof Volume) {
            throw new \InvalidArgumentException('Expected a Volume, got ' . $articolo::class);
        }

        return $articolo;
    }
}
