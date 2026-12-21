<?php

namespace App\Catalogo;

use Doctrine\ORM\EntityManagerInterface;
use entities\Azienda;
use entities\Album;
use entities\Persona;

/**
 * Copies the data sent by the API or by the web form on an album.
 *
 * Keys are the same for both: titolo, sottotitolo, descrizione, genere, anno,
 * lingua, prezzo, immagine, isWish, ascoltato, tracce, durata, supporto,
 * idEtichetta, idArtisti, idCompositori, idProduttori (lists of ids).
 */
final class AlbumData
{
    private const PERSONE = [
        'idArtisti' => 'setArtisti',
        'idCompositori' => 'setCompositori',
        'idProduttori' => 'setProduttori',
    ];

    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @throws \InvalidArgumentException when the data are not valid
     */
    public function fill(Album $album, array $data): Album
    {
        $titolo = trim((string) ($data['titolo'] ?? ''));
        if ($titolo === '') {
            throw new \InvalidArgumentException('Il titolo è obbligatorio');
        }

        foreach (['anno', 'tracce', 'durata'] as $campo) {
            $valore = $data[$campo] ?? null;
            if ($valore !== null && $valore !== '' && (!is_numeric($valore) || (int) $valore < 0 || (int) $valore > 32767)) {
                throw new \InvalidArgumentException("Valore non valido per il campo $campo");
            }
        }
        $prezzo = $data['prezzo'] ?? null;
        if ($prezzo !== null && $prezzo !== '' && !is_numeric(str_replace(',', '.', (string) $prezzo))) {
            throw new \InvalidArgumentException('Valore non valido per il campo prezzo');
        }

        $album
            ->setTitolo($titolo)
            ->setSottotitolo(self::text($data, 'sottotitolo'))
            ->setDescrizione(self::text($data, 'descrizione'))
            ->setGenere(self::text($data, 'genere'))
            ->setAnno($data['anno'] ?? null)
            ->setLingua(self::text($data, 'lingua'))
            ->setPrezzo($prezzo === null || $prezzo === '' ? null : str_replace(',', '.', (string) $prezzo))
            ->setImmagine(self::text($data, 'immagine'))
            ->setIsWish($data['isWish'] ?? false)
            ->setAscoltato($data['ascoltato'] ?? false)
            ->setTracce($data['tracce'] ?? null)
            ->setDurata($data['durata'] ?? null)
            ->setSupporto(self::text($data, 'supporto'))
            ->setEtichetta($this->azienda($data['idEtichetta'] ?? null));

        foreach (self::PERSONE as $chiave => $setter) {
            $album->$setter($this->persone($data[$chiave] ?? []));
        }

        return $album;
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
            throw new \InvalidArgumentException("Nessuna etichetta trovata con id $id");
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
