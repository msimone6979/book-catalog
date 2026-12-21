<?php

namespace App\Catalogo;

use Doctrine\ORM\EntityManagerInterface;
use entities\Azienda;
use entities\Film;
use entities\Persona;

/**
 * Copies the data sent by the API or by the web form on a film.
 *
 * Keys are the same for both: titolo, sottotitolo, descrizione, genere, anno,
 * lingua, prezzo, immagine, isWish, visto, durata, supporto, paese,
 * idCasaProduzione, idRegisti, idAttori, idSceneggiatori (lists of ids).
 */
final class FilmData
{
    private const PERSONE = [
        'idRegisti' => 'setRegisti',
        'idAttori' => 'setAttori',
        'idSceneggiatori' => 'setSceneggiatori',
    ];

    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @throws \InvalidArgumentException when the data are not valid
     */
    public function fill(Film $film, array $data): Film
    {
        $titolo = trim((string) ($data['titolo'] ?? ''));
        if ($titolo === '') {
            throw new \InvalidArgumentException('Il titolo è obbligatorio');
        }

        foreach (['anno', 'durata'] as $campo) {
            $valore = $data[$campo] ?? null;
            if ($valore !== null && $valore !== '' && (!is_numeric($valore) || (int) $valore < 0 || (int) $valore > 32767)) {
                throw new \InvalidArgumentException("Valore non valido per il campo $campo");
            }
        }
        $prezzo = $data['prezzo'] ?? null;
        if ($prezzo !== null && $prezzo !== '' && !is_numeric(str_replace(',', '.', (string) $prezzo))) {
            throw new \InvalidArgumentException('Valore non valido per il campo prezzo');
        }

        $film
            ->setTitolo($titolo)
            ->setSottotitolo(self::text($data, 'sottotitolo'))
            ->setDescrizione(self::text($data, 'descrizione'))
            ->setGenere(self::text($data, 'genere'))
            ->setAnno($data['anno'] ?? null)
            ->setLingua(self::text($data, 'lingua'))
            ->setPrezzo($prezzo === null || $prezzo === '' ? null : str_replace(',', '.', (string) $prezzo))
            ->setImmagine(self::text($data, 'immagine'))
            ->setIsWish($data['isWish'] ?? false)
            ->setVisto($data['visto'] ?? false)
            ->setDurata($data['durata'] ?? null)
            ->setSupporto(self::text($data, 'supporto'))
            ->setPaese(self::text($data, 'paese'))
            ->setCasaProduzione($this->azienda($data['idCasaProduzione'] ?? null));

        foreach (self::PERSONE as $chiave => $setter) {
            $film->$setter($this->persone($data[$chiave] ?? []));
        }

        return $film;
    }

    private static function text(array $data, string $key): ?string
    {
        $value = isset($data[$key]) ? trim((string) $data[$key]) : '';
        return $value === '' ? null : $value;
    }

    private function azienda($id): ?Azienda
    {
        if (!$id) {
            return null;
        }
        $azienda = $this->em->find(Azienda::class, (int) $id);
        if (!$azienda) {
            throw new \InvalidArgumentException("Nessuna casa di produzione trovata con id $id");
        }
        return $azienda;
    }

    /**
     * @return Persona[]
     */
    private function persone($ids): array
    {
        $persone = [];
        foreach (array_unique(array_filter(array_map('intval', (array) $ids))) as $id) {
            $persona = $this->em->find(Persona::class, $id);
            if (!$persona) {
                throw new \InvalidArgumentException("Nessuna persona trovata con id $id");
            }
            $persone[] = $persona;
        }
        return $persone;
    }
}
