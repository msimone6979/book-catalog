<?php

namespace App\Modulo;

use App\Catalogo\FilmData;
use App\Database\Database;
use App\Web\Pagine;
use entities\Articolo;
use entities\Film;
use FilmRepository;

/**
 * Films module: pages in film/.
 */
final class FilmModulo extends Modulo
{
    private ?FilmRepository $repository = null;

    public function cartella(): string
    {
        return 'film';
    }

    public function titolo(): string
    {
        return 'Film';
    }

    public function titoloDesideri(): string
    {
        return 'Film desiderati';
    }

    public function nomeArticolo(): string
    {
        return 'film';
    }

    public function nomeConArticolo(): string
    {
        return 'il film';
    }

    public function filtri(): array
    {
        return [
            'titolo' => ['etichetta' => 'Titolo'],
            'regista' => ['etichetta' => 'Regista'],
            'attore' => ['etichetta' => 'Attore'],
            'genere' => ['etichetta' => 'Genere'],
            'anno' => ['etichetta' => 'Anno'],
            'supporto' => ['etichetta' => 'Supporto', 'opzioni' => Film::SUPPORTI],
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
            ['etichetta' => 'Regia'],
            ['etichetta' => 'Genere', 'campo' => 'genere'],
            ['etichetta' => 'Anno', 'campo' => 'anno'],
            ['etichetta' => 'Durata', 'campo' => 'durata'],
            ['etichetta' => 'Supporto', 'campo' => 'supporto'],
            ['etichetta' => 'Visto'],
        ];
    }

    public function celle(Articolo $articolo): array
    {
        $film = self::film($articolo);

        return [
            $film->getTitolo(),
            Pagine::nomi($film->getRegisti()),
            $film->getGenere(),
            $film->getAnno(),
            $film->getDurata() ? $film->getDurata() . ' min' : null,
            $film->getSupporto(),
            self::siNo($film->getVisto()),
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
        return new Film();
    }

    public function compila(Articolo $articolo, array $dati): Articolo
    {
        return (new FilmData(Database::entityManager()))->fill(self::film($articolo), $dati);
    }

    public function salva(Articolo $articolo, bool $nuovo): void
    {
        $nuovo ? $this->repository()->save(self::film($articolo)) : $this->repository()->update(self::film($articolo));
    }

    public function elimina(Articolo $articolo): void
    {
        $this->repository()->delete(self::film($articolo));
    }

    public function compra(Articolo $articolo): void
    {
        $this->repository()->buy(self::film($articolo));
    }

    public function templateModifica(): string
    {
        return 'film/modifica.html.twig';
    }

    public function valori(Articolo $articolo): array
    {
        $film = self::film($articolo);

        return [
            'visto' => $film->getVisto(),
            'durata' => $film->getDurata(),
            'supporto' => $film->getSupporto(),
            'paese' => $film->getPaese(),
            'idCasaProduzione' => $film->getCasaProduzione()?->getId(),
            'idRegisti' => array_map(fn ($p) => $p->getId(), $film->getRegisti()),
            'idAttori' => array_map(fn ($p) => $p->getId(), $film->getAttori()),
            'idSceneggiatori' => array_map(fn ($p) => $p->getId(), $film->getSceneggiatori()),
        ];
    }

    public function campiScheda(Articolo $articolo): array
    {
        $film = self::film($articolo);

        return [
            'Regia' => Pagine::nomi($film->getRegisti()),
            'Cast' => Pagine::nomi($film->getAttori()),
            'Sceneggiatura' => Pagine::nomi($film->getSceneggiatori()),
            'Casa di produzione' => $film->getCasaProduzione()?->getDenominazione(),
            'Genere' => $film->getGenere(),
            'Anno' => $film->getAnno(),
            'Paese' => $film->getPaese(),
            'Durata' => self::minuti($film->getDurata()),
            'Lingua' => $film->getLingua(),
            'Supporto' => $film->getSupporto(),
            'Prezzo' => self::prezzo($film->getPrezzo()),
            'Visto' => self::siNo($film->getVisto()),
        ];
    }

    public function datiModifica(): array
    {
        return ['supporti' => array_combine(Film::SUPPORTI, Film::SUPPORTI)];
    }

    private function repository(): FilmRepository
    {
        require_once dirname(__DIR__, 2) . '/repository/FilmRepository.php';

        return $this->repository ??= new FilmRepository();
    }

    private static function film(Articolo $articolo): Film
    {
        if (!$articolo instanceof Film) {
            throw new \InvalidArgumentException('Expected a Film, got ' . $articolo::class);
        }

        return $articolo;
    }
}
