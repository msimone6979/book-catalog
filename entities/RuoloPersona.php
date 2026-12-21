<?php

namespace entities;

/**
 * Role of a person in an article (book, film, album).
 */
enum RuoloPersona: string
{
    // Libri
    case AUTORE = 'autore';
    case CURATORE = 'curatore';
    case TRADUTTORE = 'traduttore';
    case ILLUSTRATORE = 'illustratore';

    // Film
    case REGISTA = 'regista';
    case SCENEGGIATORE = 'sceneggiatore';
    case ATTORE = 'attore';

    // Musica
    case ARTISTA = 'artista';
    case COMPOSITORE = 'compositore';

    // Comuni
    case PRODUTTORE = 'produttore';

    public function etichetta(): string
    {
        return ucfirst($this->value);
    }
}
