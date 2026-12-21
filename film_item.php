<?php
session_start();
require_once 'inc/inc.func.php';
require_once 'vendor/autoload.php';
require_once 'repository/FilmRepository.php';
require_once 'repository/PersonaRepository.php';
require_once 'repository/AziendaRepository.php';

use App\Catalogo\FilmData;
use App\Database\Database;
use App\View\ViewFactory;
use App\Web\Csrf;
use App\Web\ImageUpload;
use App\Web\Pagine;
use entities\Film;

isUserAuthenticated();

$repository = new FilmRepository();
$action = $_GET['action'] ?? 'view';
$id = (int) ($_GET['id'] ?? 0);

$film = $id > 0 ? $repository->findById($id) : null;
if ($action !== 'new' && !$film) {
    Pagine::messaggio("Nessun film trovato per l'id specificato", 'danger');
    Pagine::redirect('film.php');
}

$errore = null;
$dati = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Richiesta non valida: ricarica la pagina e riprova.');
    }

    if ($action === 'delete') {
        $repository->delete($film);
        Pagine::messaggio('Film eliminato');
        Pagine::redirect('film.php');
    }

    if ($action === 'buy') {
        $repository->buy($film);
        Pagine::messaggio('Film spostato nel catalogo');
        Pagine::redirect('film_item.php?id=' . $film->getId());
    }

    if ($action === 'new' || $action === 'edit') {
        $dati = $_POST;
        try {
            $immagine = (new ImageUpload(IMG_PATH_ROOT . '/copertine', MAX_FILE_MB * 1000000))->save($_FILES['file_immagine'] ?? null);
            if ($immagine !== null) {
                $dati['immagine'] = $immagine;
            } elseif (!empty($dati['rimuovi_immagine'])) {
                $dati['immagine'] = null;
            } else {
                $dati['immagine'] = $film?->getImmagine();
            }

            $film = (new FilmData(Database::entityManager()))->fill($film ?? new Film(), $dati);
            $action === 'new' ? $repository->save($film) : $repository->update($film);

            Pagine::messaggio('Film salvato');
            Pagine::redirect('film_item.php?id=' . $film->getId());
        } catch (InvalidArgumentException | DomainException $exception) {
            // The form is shown again with the values just sent
            $errore = $exception->getMessage();
            if ($action === 'new') {
                $film = null;
            }
        }
    }
}

$comuni = [
    'pagina' => 'film.php',
    'scheda' => 'film_item.php',
    'current_page' => 'film.php',
    'nome_articolo' => 'film',
    'csrf_token' => Csrf::token(),
    'messaggio' => Pagine::prendiMessaggio(),
];

if ($action === 'new' || $action === 'edit') {
    $valori = $dati ?? ($film ? [
        'titolo' => $film->getTitolo(),
        'sottotitolo' => $film->getSottotitolo(),
        'descrizione' => $film->getDescrizione(),
        'genere' => $film->getGenere(),
        'anno' => $film->getAnno(),
        'lingua' => $film->getLingua(),
        'prezzo' => $film->getPrezzo(),
        'immagine' => $film->getImmagine(),
        'isWish' => $film->getIsWish(),
        'visto' => $film->getVisto(),
        'durata' => $film->getDurata(),
        'supporto' => $film->getSupporto(),
        'paese' => $film->getPaese(),
        'idCasaProduzione' => $film->getCasaProduzione()?->getId(),
        'idRegisti' => array_map(fn ($p) => $p->getId(), $film->getRegisti()),
        'idAttori' => array_map(fn ($p) => $p->getId(), $film->getAttori()),
        'idSceneggiatori' => array_map(fn ($p) => $p->getId(), $film->getSceneggiatori()),
    ] : ['isWish' => !empty($_GET['isWish'])]);

    $persone = [];
    foreach ((new PersonaRepository())->getList('ASC', 'cognome') as $persona) {
        $persone[$persona->getId()] = trim($persona->getCognome() . ' ' . $persona->getNome());
    }
    $aziende = [];
    foreach ((new AziendaRepository())->getList() as $azienda) {
        $aziende[$azienda->getId()] = $azienda->getDenominazione();
    }

    echo ViewFactory::render('film/modifica.html.twig', $comuni + [
        'titolo' => $film ? 'Modifica film' : 'Nuovo film',
        'action' => $action,
        'id' => $film?->getId(),
        'valori' => $valori,
        'url_immagine' => Pagine::urlImmagine($valori['immagine'] ?? null),
        'errore' => $errore,
        'persone' => $persone,
        'aziende' => $aziende,
        'supporti' => array_combine(Film::SUPPORTI, Film::SUPPORTI),
    ]);
    exit;
}

echo ViewFactory::render('articolo/scheda.html.twig', $comuni + [
    'titolo' => $film->getTitolo(),
    'id' => $film->getId(),
    'sottotitolo' => $film->getSottotitolo(),
    'descrizione' => $film->getDescrizione(),
    'immagine' => Pagine::urlImmagine($film->getImmagine()),
    'is_wish' => $film->getIsWish(),
    'campi' => [
        'Regia' => Pagine::nomi($film->getRegisti()),
        'Cast' => Pagine::nomi($film->getAttori()),
        'Sceneggiatura' => Pagine::nomi($film->getSceneggiatori()),
        'Casa di produzione' => $film->getCasaProduzione()?->getDenominazione(),
        'Genere' => $film->getGenere(),
        'Anno' => $film->getAnno(),
        'Paese' => $film->getPaese(),
        'Durata' => $film->getDurata() ? $film->getDurata() . ' minuti' : null,
        'Lingua' => $film->getLingua(),
        'Supporto' => $film->getSupporto(),
        'Prezzo' => $film->getPrezzo() !== null ? number_format($film->getPrezzo(), 2, ',', '.') . ' €' : null,
        'Visto' => $film->getVisto() ? 'Sì' : 'No',
    ],
]);
