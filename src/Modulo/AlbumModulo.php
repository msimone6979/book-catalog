<?php

namespace App\Modulo;

use App\Catalogo\AlbumData;
use App\Database\Database;
use App\Web\Pagine;
use entities\Articolo;
use entities\Album;
use AlbumRepository;

/**
 * Music module (albums): pages in musica/.
 */
final class AlbumModulo extends Modulo
{
    private ?AlbumRepository $repository = null;

    public function cartella(): string
    {
        return 'musica';
    }

    public function titolo(): string
    {
        return 'Album';
    }

    public function titoloDesideri(): string
    {
        return 'Album desiderati';
    }

    public function nomeArticolo(): string
    {
        return 'album';
    }

    public function nomeConArticolo(): string
    {
        return "l'album";
    }

    public function filtri(): array
    {
        return [
            'titolo' => ['etichetta' => 'Titolo'],
            'artista' => ['etichetta' => 'Artista'],
            'compositore' => ['etichetta' => 'Compositore'],
            'genere' => ['etichetta' => 'Genere'],
            'anno' => ['etichetta' => 'Anno'],
            'supporto' => ['etichetta' => 'Supporto', 'opzioni' => Album::SUPPORTI],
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
            ['etichetta' => 'Artisti'],
            ['etichetta' => 'Genere', 'campo' => 'genere'],
            ['etichetta' => 'Anno', 'campo' => 'anno'],
            ['etichetta' => 'Tracce', 'campo' => 'tracce'],
            ['etichetta' => 'Supporto', 'campo' => 'supporto'],
            ['etichetta' => 'Ascoltato'],
        ];
    }

    public function celle(Articolo $articolo): array
    {
        $album = self::album($articolo);

        return [
            $album->getTitolo(),
            Pagine::nomi($album->getArtisti()),
            $album->getGenere(),
            $album->getAnno(),
            $album->getTracce(),
            $album->getSupporto(),
            self::siNo($album->getAscoltato()),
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
        return new Album();
    }

    public function compila(Articolo $articolo, array $dati): Articolo
    {
        return (new AlbumData(Database::entityManager()))->fill(self::album($articolo), $dati);
    }

    public function salva(Articolo $articolo, bool $nuovo): void
    {
        $nuovo ? $this->repository()->save(self::album($articolo)) : $this->repository()->update(self::album($articolo));
    }

    public function elimina(Articolo $articolo): void
    {
        $this->repository()->delete(self::album($articolo));
    }

    public function compra(Articolo $articolo): void
    {
        $this->repository()->buy(self::album($articolo));
    }

    public function templateModifica(): string
    {
        return 'musica/modifica.html.twig';
    }

    public function valori(Articolo $articolo): array
    {
        $album = self::album($articolo);

        return [
            'ascoltato' => $album->getAscoltato(),
            'tracce' => $album->getTracce(),
            'durata' => $album->getDurata(),
            'supporto' => $album->getSupporto(),
            'idEtichetta' => $album->getEtichetta()?->getId(),
            'idArtisti' => array_map(fn ($p) => $p->getId(), $album->getArtisti()),
            'idCompositori' => array_map(fn ($p) => $p->getId(), $album->getCompositori()),
            'idProduttori' => array_map(fn ($p) => $p->getId(), $album->getProduttori()),
        ];
    }

    public function campiScheda(Articolo $articolo): array
    {
        $album = self::album($articolo);

        return [
            'Artisti' => Pagine::nomi($album->getArtisti()),
            'Compositori' => Pagine::nomi($album->getCompositori()),
            'Produzione' => Pagine::nomi($album->getProduttori()),
            'Etichetta' => $album->getEtichetta()?->getDenominazione(),
            'Genere' => $album->getGenere(),
            'Anno' => $album->getAnno(),
            'Tracce' => $album->getTracce(),
            'Durata' => self::minuti($album->getDurata()),
            'Lingua' => $album->getLingua(),
            'Supporto' => $album->getSupporto(),
            'Prezzo' => self::prezzo($album->getPrezzo()),
            'Ascoltato' => self::siNo($album->getAscoltato()),
        ];
    }

    public function datiModifica(): array
    {
        return ['supporti' => array_combine(Album::SUPPORTI, Album::SUPPORTI)];
    }

    private function repository(): AlbumRepository
    {
        require_once dirname(__DIR__, 2) . '/repository/AlbumRepository.php';

        return $this->repository ??= new AlbumRepository();
    }

    private static function album(Articolo $articolo): Album
    {
        if (!$articolo instanceof Album) {
            throw new \InvalidArgumentException('Expected an Album, got ' . $articolo::class);
        }

        return $articolo;
    }
}
