# Changelog

## 2.0.0 - 2026-12-21

Il catalogo di libri diventa un'unica applicazione per libri, film e album
musicali. È la prima release pubblicata su GitHub e raccoglie le PR #57-#80.

### Novità

- **Film**: elenco con filtri, scheda, inserimento e modifica, con registi, attori e sceneggiatori (#64).
- **Musica**: album con artisti, compositori, produttori, etichetta e supporto (#67).
- **Libri**: nuove pagine e più autori per ogni libro (#72).
- **Persone e aziende** in comune tra i moduli, con creazione rapida da popup nei form (#62, #73).
- **Lista dei desideri per utente**, per tutti i tipi di articolo (#74, #75).
- **Profilo utente**: dati personali, foto e cambio password con indicatore di robustezza (#76, #77).
- **Versione dell'applicazione** nel footer (#80).

### Sicurezza

- Password salvate con hash e non più restituite dalle API (#58).
- Le API richiedono l'accesso (#59).
- Le immagini si caricano solo dopo l'accesso e ne viene controllato il tipo (#65, #74).

### Modifiche non compatibili con la 1.0.0

- Serve PHP 8.2 (#57).
- `vendor/` e `node_modules/` non sono più nel repository (#57).
- Lo schema del database è gestito con Doctrine Migrations ed è cambiato (#60, #62).
- Gli indirizzi delle pagine sono cambiati (`libri/`, `film/`, `musica/`, `anagrafiche/`, `desideri/`), senza redirect dai vecchi (#71-#74).
- Le API rispondono 401 senza accesso (#59).

### Sviluppo

- Test PHPUnit, PHPStan livello 5 e test end-to-end con Playwright, eseguiti su GitHub Actions (#66, #68, #69, #70, #78, #79).
- `CLAUDE.md` e agenti di sviluppo e test (#63).

### Installazione

Le migrazioni partono da un database vuoto: non aggiornano un database creato con la 1.0.0.

1. Copiare `inc/inc.conf-sample.php` in `inc/inc.conf.php` e compilarlo.
2. `composer install --no-dev`
3. `npm ci --omit=dev`
4. `php bin/console migrations:migrate`
