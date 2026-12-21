<?php

namespace App\Catalogo;

use Doctrine\ORM\EntityManagerInterface;
use entities\Azienda;
use entities\Persona;
use entities\RuoloPersona;
use entities\Volume;

/**
 * Copies the data sent by the web form on a book.
 *
 * Keys: titolo, sottotitolo, descrizione, genere, anno, lingua, prezzo,
 * immagine, isWish, letto, pagine, formatoCartaceo, formatoEbook,
 * idCasaEditrice, idAutori (list of ids).
 */
final class VolumeData
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @throws \InvalidArgumentException when the data are not valid
     */
    public function fill(Volume $volume, array $data): Volume
    {
        $titolo = trim((string) ($data['titolo'] ?? ''));
        if ($titolo === '') {
            throw new \InvalidArgumentException('Il titolo è obbligatorio');
        }

        foreach (['anno', 'pagine'] as $campo) {
            $valore = $data[$campo] ?? null;
            if ($valore !== null && $valore !== '' && (!is_numeric($valore) || (int) $valore < 0 || (int) $valore > 32767)) {
                throw new \InvalidArgumentException("Valore non valido per il campo $campo");
            }
        }
        $prezzo = $data['prezzo'] ?? null;
        if ($prezzo !== null && $prezzo !== '' && !is_numeric(str_replace(',', '.', (string) $prezzo))) {
            throw new \InvalidArgumentException('Valore non valido per il campo prezzo');
        }

        $volume
            ->setTitolo($titolo)
            ->setSottotitolo(self::text($data, 'sottotitolo'))
            ->setDescrizione(self::text($data, 'descrizione'))
            ->setGenere(self::text($data, 'genere'))
            ->setAnno($data['anno'] ?? null)
            ->setLingua(self::text($data, 'lingua'))
            ->setPrezzo($prezzo === null || $prezzo === '' ? null : str_replace(',', '.', (string) $prezzo))
            ->setImmagine(self::text($data, 'immagine'))
            ->setIsWish($data['isWish'] ?? false)
            ->setLetto($data['letto'] ?? false)
            ->setPagine($data['pagine'] ?? null)
            ->setFormatoCartaceo($data['formatoCartaceo'] ?? false)
            ->setFormatoEbook($data['formatoEbook'] ?? false)
            ->setCasaEditrice($this->azienda($data['idCasaEditrice'] ?? null))
            ->setPersone(RuoloPersona::AUTORE, $this->persone($data['idAutori'] ?? []));

        return $volume;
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
            throw new \InvalidArgumentException("Nessuna casa editrice trovata con id $id");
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
