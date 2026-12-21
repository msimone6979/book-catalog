# book-catalog

Applicazione PHP per la gestione di un catalogo di articoli: libri, film e album
musicali. Una sola applicazione con un nucleo comune (login,
utenti, API, wishlist, layout) e un modulo per tipo di articolo.

## Lingua

- Con Matteo si parla in italiano.
- Codice, commenti nel codice, messaggi di commit e titoli delle PR in inglese.
- Il dominio resta in italiano (`Articolo`, `Volume`, `Persona`, `Azienda`...):
  non tradurre i nomi di entità, tabelle e route esistenti.

## Stack

- PHP 8.2 (`config.platform.php` in `composer.json`), MySQL/MariaDB.
- Doctrine ORM 2.20 con attributi PHP 8 (`#[ORM\...]`), niente annotazioni.
- Doctrine Migrations per lo schema: mai `orm:schema-tool:update`.
- Slim 4 per le API in `public/index.php`, Twig 3 per le pagine.
- PHPUnit 9 per i test.

## Struttura

| Percorso | Contenuto |
|---|---|
| `entities/` | Entità Doctrine (namespace `entities\`) |
| `repository/` | Repository, inclusi con `require_once` |
| `src/` | Codice nuovo, namespace `App\` (PSR-4): auth, middleware, API, view |
| `public/index.php` | App Slim con tutte le route API |
| `templates/` | Template Twig; il layout comune è `layout/base.html.twig` |
| `migrations/` | Migrazioni Doctrine (namespace `Migrations\`) |
| `tests/` | Test PHPUnit; in `tests/e2e/` quelli end-to-end con Playwright (config in `playwright.config.js`) |
| `bin/console` | Console unica Doctrine ORM + Migrations |
| `libri/`, `film/`, `musica/` | Pagine dei moduli: `index.php` (elenco) e `scheda.php` (scheda, nuovo, modifica), di poche righe |
| `anagrafiche/` | Persone e aziende condivise dai moduli: `persone.php`/`persona.php`, `aziende.php`/`azienda.php`, e `aggiungi.php` per i popup di creazione rapida nei form degli articoli |
| `src/Anagrafica/` | `PersonaAnagrafica` e `AziendaAnagrafica`: campi, filtri e salvataggio delle anagrafiche, usate da `App\Web\PaginaAnagrafica` |
| `src/Modulo/` | Una classe per modulo (`VolumeModulo`, `FilmModulo`, `AlbumModulo`): filtri, colonne, campi della scheda, caricamento e salvataggio |
| `src/Web/` | `PaginaElenco` e `PaginaScheda` (controller generici delle pagine dei moduli), `PaginaAnagrafica`, `PaginaDesideri`, `ImageUpload` (copertine e foto caricate dai form), `Url` (indirizzi dalla radice dell'app), `Versione` (versione nel footer, letta da `package.json`: si aggiorna con `npm version`) |
| `desideri/` | Lista dei desideri dell'utente collegato, per tutti i moduli (`App\Web\PaginaDesideri`) |
| `profilo/` | Profilo dell'utente collegato: dati personali, cambio password e foto, salvata in `upload/profili/` (`App\Web\PaginaProfilo`) |
| `src/Utente/` | `Profilo`: controlli e salvataggio delle modifiche al proprio account; `RobustezzaPassword`: password debole, media o sicura, con le stesse regole nel JavaScript di `templates/profilo.html.twig` |
| `src/Desideri/` | `ListaDesideri`: liste dei desideri per utente, usata da pagine e API |
| `*.php` nella radice | Login, logout, dashboard e script da riga di comando (dati di prova, utenti) |
| `templates/articolo/` | Template generici di elenco, scheda e modifica, riusati da ogni modulo |
| `templates/<modulo>/` | Solo `modifica.html.twig` con i campi specifici del modulo |
| `inc/inc.conf.php` | Configurazione locale, non versionata (copiare `inc.conf-sample.php`) |

## Modello dati

- `Articolo` è la base astratta in Class Table Inheritance (`JOINED`): dati
  comuni nella tabella `articolo`, colonna discriminante `tipo`, titolo unico
  per tipo. `Volume`, `Film` e `Album` ereditano da `Articolo`.
- `Persona` (autori, registi, artisti...) è collegata agli articoli tramite
  `ArticoloPersona` con un `RuoloPersona`: più persone per articolo, ognuna col
  suo ruolo.
- `Azienda`: case editrici, etichette, case di produzione.
- Il catalogo è condiviso tra gli utenti; la wishlist è per utente: `Desiderio`
  collega `Utente` e `Articolo`. `Articolo::inCatalogo` è falso finché
  l'articolo è solo nelle liste dei desideri. Le liste si modificano solo
  tramite `App\Desideri\ListaDesideri` (aggiungi, togli, acquistato).

## Comandi

```bash
composer install
php bin/console migrations:migrate          # crea/aggiorna lo schema
php bin/console migrations:diff             # dopo aver cambiato le entità
php bin/console orm:validate-schema
php create-utente.php && php fill-database.php   # dati di prova (msimone e ospite / password)
./vendor/bin/phpunit                        # tutti i test (config in phpunit.xml)
./vendor/bin/phpunit --testsuite unit       # solo i test senza database
./vendor/bin/phpunit --testsuite database   # test dei repository (serve il DB)
npm ci && npx playwright install chromium   # solo la prima volta, per i test e2e
npm run test:e2e                            # test delle pagine nel browser (avvia da solo il server PHP)
E2E_CHANNEL=chrome npm run test:e2e         # come sopra, col Google Chrome installato (macOS 12: niente playwright install)
./vendor/bin/phpstan analyse                # analisi statica (livello 5, config in phpstan.neon.dist)
php -S 127.0.0.1:8000                       # server di sviluppo
```

I test usano il database configurato in `inc/inc.conf.php`: ogni test apre una
transazione e la annulla alla fine, quindi non deve lasciare dati.

I test e2e usano lo stesso database, ma i loro dati si salvano davvero: ogni test
crea i propri utenti (`e2e-...`) e articoli, persone e aziende (`[e2e] ...`, con
`unico()` di `tests/e2e/support.js`), cancellati prima e dopo la suite da
`tests/e2e/dati.php`. Non usare questi prefissi per dati veri, e non far
dipendere i test dai dati di prova o dagli utenti di sviluppo.

## Workflow Git

- `master` è il ramo di produzione, `develop` quello di integrazione.
- Ogni intervento ha il suo branch da `develop` (`feat/...`, `fix/...`,
  `chore/...`, `refactor/...`, `test/...`) e torna su `develop` con una PR.
- Commit in Conventional Commits, piccoli e separati per argomento.
- GitHub Actions (`.github/workflows/tests.yml`) esegue su ogni PR e push su
  `develop`/`master` le suite `unit` e `database` con PHP 8.2 e MariaDB 11,
  dopo `migrations:migrate`, `orm:validate-schema` e i dati di prova, e
  PHPStan livello 5 e i test e2e (Playwright, Chromium) in due job separati. Se
  gli e2e falliscono, report, screenshot e trace sono nell'artifact
  `playwright-report`.
- Push e PR solo quando Matteo lo chiede. Il merge lo fa sempre Matteo.
- Nella descrizione della PR: cosa cambia, come è stato testato, e i passi da
  fare sul Mac dopo il pull (`composer dump-autoload`, `migrations:migrate`...).

## Regole

- Ogni modifica alle entità ha la sua migrazione, verificata in salita e in
  discesa (`migrations:migrate prev`).
- Non versionare `vendor/`, `node_modules/`, `inc/inc.conf.php`, proxy Doctrine,
  cache Twig o file di debug come `phpinfo()`.
- Le route API sotto `/public/` passano da `AuthenticationMiddleware`: le nuove
  route non vanno escluse. L'utente corrente è in `$request->getAttribute('user')`.
- PHPStan deve passare senza errori e senza baseline: gli errori si correggono
  nel codice. Gli script che usano Doctrine prendono l'entity manager da
  `App\Database\Database::entityManager()` invece della variabile globale.
- Le pagine dei moduli stanno in una cartella per modulo e iniziano con
  `require_once __DIR__ . '/../inc/inc.pagina.php'`. Link e asset nei template
  passano da `url('percorso/dalla/radice')`, mai percorsi relativi.
- Password solo con `password_hash()` / `password_verify()`, mai nelle risposte JSON.
- Campi di ordinamento e filtri che arrivano dall'URL vanno limitati a una lista
  di valori ammessi.
- Output nei template sempre escapato (Twig lo fa di default: niente `|raw` su
  dati dell'utente).
- Nell'ambiente cloud Packagist può essere bloccato: se `composer require`
  fallisce, chiedere a Matteo di installare il pacchetto dal Mac e fare push
  di `composer.json` e `composer.lock`.

## Agenti

- `developer` (`.claude/agents/developer.md`): implementa funzionalità e
  correzioni sul branch dell'intervento.
- `tester` (`.claude/agents/tester.md`): scrive ed esegue test, prova API e
  pagine, e riporta i problemi senza toccare il codice di produzione.
