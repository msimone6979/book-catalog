<?php
session_start();
require_once 'inc/inc.func.php';
require_once 'vendor/autoload.php';
require_once 'repository/AlbumRepository.php';
require_once 'repository/PersonaRepository.php';
require_once 'repository/AziendaRepository.php';

use App\Catalogo\AlbumData;
use App\Database\Database;
use App\View\ViewFactory;
use App\Web\Csrf;
use App\Web\ImageUpload;
use App\Web\Pagine;
use entities\Album;

isUserAuthenticated();

$repository = new AlbumRepository();
$action = $_GET['action'] ?? 'view';
$id = (int) ($_GET['id'] ?? 0);

$album = $id > 0 ? $repository->findById($id) : null;
if ($action !== 'new' && !$album) {
    Pagine::messaggio("Nessun album trovato per l'id specificato", 'danger');
    Pagine::redirect('album.php');
}

$errore = null;
$dati = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Richiesta non valida: ricarica la pagina e riprova.');
    }

    if ($action === 'delete') {
        $repository->delete($album);
        Pagine::messaggio('Album eliminato');
        Pagine::redirect('album.php');
    }

    if ($action === 'buy') {
        $repository->buy($album);
        Pagine::messaggio('Album spostato nel catalogo');
        Pagine::redirect('album_item.php?id=' . $album->getId());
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
                $dati['immagine'] = $album?->getImmagine();
            }

            $album = (new AlbumData(Database::entityManager()))->fill($album ?? new Album(), $dati);
            $action === 'new' ? $repository->save($album) : $repository->update($album);

            Pagine::messaggio('Album salvato');
            Pagine::redirect('album_item.php?id=' . $album->getId());
        } catch (InvalidArgumentException | DomainException $exception) {
            // The form is shown again with the values just sent
            $errore = $exception->getMessage();
            if ($action === 'new') {
                $album = null;
            }
        }
    }
}

$comuni = [
    'pagina' => 'album.php',
    'scheda' => 'album_item.php',
    'current_page' => 'album.php',
    'nome_articolo' => 'album',
    'csrf_token' => Csrf::token(),
    'messaggio' => Pagine::prendiMessaggio(),
];

if ($action === 'new' || $action === 'edit') {
    $valori = $dati ?? ($album ? [
        'titolo' => $album->getTitolo(),
        'sottotitolo' => $album->getSottotitolo(),
        'descrizione' => $album->getDescrizione(),
        'genere' => $album->getGenere(),
        'anno' => $album->getAnno(),
        'lingua' => $album->getLingua(),
        'prezzo' => $album->getPrezzo(),
        'immagine' => $album->getImmagine(),
        'isWish' => $album->getIsWish(),
        'ascoltato' => $album->getAscoltato(),
        'tracce' => $album->getTracce(),
        'durata' => $album->getDurata(),
        'supporto' => $album->getSupporto(),
        'idEtichetta' => $album->getEtichetta()?->getId(),
        'idArtisti' => array_map(fn ($p) => $p->getId(), $album->getArtisti()),
        'idCompositori' => array_map(fn ($p) => $p->getId(), $album->getCompositori()),
        'idProduttori' => array_map(fn ($p) => $p->getId(), $album->getProduttori()),
    ] : ['isWish' => !empty($_GET['isWish'])]);

    $persone = [];
    foreach ((new PersonaRepository())->getList('ASC', 'cognome') as $persona) {
        $persone[$persona->getId()] = trim($persona->getCognome() . ' ' . $persona->getNome());
    }
    $aziende = [];
    foreach ((new AziendaRepository())->getList() as $azienda) {
        $aziende[$azienda->getId()] = $azienda->getDenominazione();
    }

    echo ViewFactory::render('album/modifica.html.twig', $comuni + [
        'titolo' => $album ? 'Modifica album' : 'Nuovo album',
        'action' => $action,
        'id' => $album?->getId(),
        'valori' => $valori,
        'url_immagine' => Pagine::urlImmagine($valori['immagine'] ?? null),
        'errore' => $errore,
        'persone' => $persone,
        'aziende' => $aziende,
        'supporti' => array_combine(Album::SUPPORTI, Album::SUPPORTI),
    ]);
    exit;
}

echo ViewFactory::render('articolo/scheda.html.twig', $comuni + [
    'titolo' => $album->getTitolo(),
    'id' => $album->getId(),
    'sottotitolo' => $album->getSottotitolo(),
    'descrizione' => $album->getDescrizione(),
    'immagine' => Pagine::urlImmagine($album->getImmagine()),
    'is_wish' => $album->getIsWish(),
    'campi' => [
        'Artisti' => Pagine::nomi($album->getArtisti()),
        'Compositori' => Pagine::nomi($album->getCompositori()),
        'Produzione' => Pagine::nomi($album->getProduttori()),
        'Etichetta' => $album->getEtichetta()?->getDenominazione(),
        'Genere' => $album->getGenere(),
        'Anno' => $album->getAnno(),
        'Tracce' => $album->getTracce(),
        'Durata' => $album->getDurata() ? $album->getDurata() . ' minuti' : null,
        'Lingua' => $album->getLingua(),
        'Supporto' => $album->getSupporto(),
        'Prezzo' => $album->getPrezzo() !== null ? number_format($album->getPrezzo(), 2, ',', '.') . ' €' : null,
        'Ascoltato' => $album->getAscoltato() ? 'Sì' : 'No',
    ],
]);
