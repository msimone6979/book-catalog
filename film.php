<?php
session_start();
require_once 'inc/inc.func.php';
require_once 'vendor/autoload.php';
require_once 'repository/FilmRepository.php';

use App\View\ViewFactory;
use App\Web\Csrf;
use App\Web\Pagine;
use entities\Film;

isUserAuthenticated();

$filtri = [
    'titolo' => trim($_GET['titolo'] ?? ''),
    'genere' => trim($_GET['genere'] ?? ''),
    'anno' => trim($_GET['anno'] ?? ''),
    'supporto' => trim($_GET['supporto'] ?? ''),
    'regista' => trim($_GET['regista'] ?? ''),
    'attore' => trim($_GET['attore'] ?? ''),
    'isWish' => !empty($_GET['isWish']),
];
$ordinamento = [
    'campo' => in_array($_GET['ordina'] ?? '', FilmRepository::ORDER_FIELDS, true) ? $_GET['ordina'] : 'titolo',
    'verso' => strtoupper($_GET['verso'] ?? '') === 'DESC' ? 'DESC' : 'ASC',
];

$elenco = (new FilmRepository())->getList($ordinamento['verso'], $ordinamento['campo'], $filtri);

$righe = [];
foreach ($elenco as $film) {
    $righe[] = [
        'id' => $film->getId(),
        'immagine' => Pagine::urlImmagine($film->getImmagine()),
        'celle' => [
            $film->getTitolo(),
            Pagine::nomi($film->getRegisti()),
            $film->getGenere(),
            $film->getAnno(),
            $film->getDurata() ? $film->getDurata() . ' min' : null,
            $film->getSupporto(),
            $film->getVisto() ? 'Sì' : 'No',
        ],
    ];
}

echo ViewFactory::render('articolo/elenco.html.twig', [
    'titolo' => $filtri['isWish'] ? 'Film desiderati' : 'Film',
    'pagina' => 'film.php',
    'scheda' => 'film_item.php',
    'nome_articolo' => 'film',
    'filtri' => [
        ['nome' => 'titolo', 'etichetta' => 'Titolo', 'valore' => $filtri['titolo']],
        ['nome' => 'regista', 'etichetta' => 'Regista', 'valore' => $filtri['regista']],
        ['nome' => 'attore', 'etichetta' => 'Attore', 'valore' => $filtri['attore']],
        ['nome' => 'genere', 'etichetta' => 'Genere', 'valore' => $filtri['genere']],
        ['nome' => 'anno', 'etichetta' => 'Anno', 'valore' => $filtri['anno']],
        ['nome' => 'supporto', 'etichetta' => 'Supporto', 'valore' => $filtri['supporto'], 'opzioni' => Film::SUPPORTI],
        ['nome' => 'isWish', 'etichetta' => 'Solo lista dei desideri', 'valore' => $filtri['isWish'], 'tipo' => 'checkbox'],
    ],
    'colonne' => [
        ['etichetta' => 'Titolo', 'campo' => 'titolo'],
        ['etichetta' => 'Regia'],
        ['etichetta' => 'Genere', 'campo' => 'genere'],
        ['etichetta' => 'Anno', 'campo' => 'anno'],
        ['etichetta' => 'Durata', 'campo' => 'durata'],
        ['etichetta' => 'Supporto', 'campo' => 'supporto'],
        ['etichetta' => 'Visto'],
    ],
    'righe' => $righe,
    'ordinamento' => $ordinamento,
    'query' => array_filter($filtri),
    'csrf_token' => Csrf::token(),
    'messaggio' => Pagine::prendiMessaggio(),
]);
