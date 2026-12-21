<?php
session_start();
require_once 'inc/inc.func.php';
require_once 'vendor/autoload.php';
require_once 'repository/AlbumRepository.php';

use App\View\ViewFactory;
use App\Web\Csrf;
use App\Web\Pagine;
use entities\Album;

isUserAuthenticated();

$filtri = [
    'titolo' => trim($_GET['titolo'] ?? ''),
    'genere' => trim($_GET['genere'] ?? ''),
    'anno' => trim($_GET['anno'] ?? ''),
    'supporto' => trim($_GET['supporto'] ?? ''),
    'artista' => trim($_GET['artista'] ?? ''),
    'compositore' => trim($_GET['compositore'] ?? ''),
    'isWish' => !empty($_GET['isWish']),
];
$ordinamento = [
    'campo' => in_array($_GET['ordina'] ?? '', AlbumRepository::ORDER_FIELDS, true) ? $_GET['ordina'] : 'titolo',
    'verso' => strtoupper($_GET['verso'] ?? '') === 'DESC' ? 'DESC' : 'ASC',
];

$elenco = (new AlbumRepository())->getList($ordinamento['verso'], $ordinamento['campo'], $filtri);

$righe = [];
foreach ($elenco as $album) {
    $righe[] = [
        'id' => $album->getId(),
        'immagine' => Pagine::urlImmagine($album->getImmagine()),
        'celle' => [
            $album->getTitolo(),
            Pagine::nomi($album->getArtisti()),
            $album->getGenere(),
            $album->getAnno(),
            $album->getTracce(),
            $album->getSupporto(),
            $album->getAscoltato() ? 'Sì' : 'No',
        ],
    ];
}

echo ViewFactory::render('articolo/elenco.html.twig', [
    'titolo' => $filtri['isWish'] ? 'Album desiderati' : 'Album',
    'pagina' => 'album.php',
    'scheda' => 'album_item.php',
    'nome_articolo' => 'album',
    'filtri' => [
        ['nome' => 'titolo', 'etichetta' => 'Titolo', 'valore' => $filtri['titolo']],
        ['nome' => 'artista', 'etichetta' => 'Artista', 'valore' => $filtri['artista']],
        ['nome' => 'compositore', 'etichetta' => 'Compositore', 'valore' => $filtri['compositore']],
        ['nome' => 'genere', 'etichetta' => 'Genere', 'valore' => $filtri['genere']],
        ['nome' => 'anno', 'etichetta' => 'Anno', 'valore' => $filtri['anno']],
        ['nome' => 'supporto', 'etichetta' => 'Supporto', 'valore' => $filtri['supporto'], 'opzioni' => Album::SUPPORTI],
        ['nome' => 'isWish', 'etichetta' => 'Solo lista dei desideri', 'valore' => $filtri['isWish'], 'tipo' => 'checkbox'],
    ],
    'colonne' => [
        ['etichetta' => 'Titolo', 'campo' => 'titolo'],
        ['etichetta' => 'Artisti'],
        ['etichetta' => 'Genere', 'campo' => 'genere'],
        ['etichetta' => 'Anno', 'campo' => 'anno'],
        ['etichetta' => 'Tracce', 'campo' => 'tracce'],
        ['etichetta' => 'Supporto', 'campo' => 'supporto'],
        ['etichetta' => 'Ascoltato'],
    ],
    'righe' => $righe,
    'ordinamento' => $ordinamento,
    'query' => array_filter($filtri),
    'csrf_token' => Csrf::token(),
    'messaggio' => Pagine::prendiMessaggio(),
]);
