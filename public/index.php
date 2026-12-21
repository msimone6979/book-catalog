<?php

use App\Api\CatalogoNormalizer;
use App\Catalogo\AlbumData;
use App\Catalogo\FilmData;
use App\Auth\SessionAuthenticator;
use App\Middleware\AuthenticationMiddleware;
use entities\Album;
use entities\Azienda;
use entities\Film;
use entities\Persona;
use entities\Volume;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../repository/VolumeRepository.php';
require_once __DIR__ . '/../repository/UtenteRepository.php';
require_once __DIR__ . '/../repository/AziendaRepository.php';
require_once __DIR__ . '/../repository/PersonaRepository.php';
require_once __DIR__ . '/../repository/FilmRepository.php';
require_once __DIR__ . '/../repository/AlbumRepository.php';

$app = AppFactory::create();
$app->setBasePath("/public");
$app->addBodyParsingMiddleware();

// Every API route requires an authenticated user, except the public paths
$app->add(new AuthenticationMiddleware(
    $app->getResponseFactory(),
    [new SessionAuthenticator()],
    ['/'],
    $app->getBasePath()
));

/**
 * Write a JSON response.
 */
function json(Response $response, $data, int $status = 200): Response
{
    $response->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $response
        ->withHeader('Content-Type', 'application/json')
        ->withStatus($status);
}

/**
 * Write an error message (plain text, shown as is by the web pages).
 */
function error(Response $response, string $message, int $status): Response
{
    $response->getBody()->write($message);
    return $response
        ->withHeader('Content-Type', 'application/json')
        ->withStatus($status);
}

function param(array $data, string $key, $default = null)
{
    return array_key_exists($key, $data) ? $data[$key] : $default;
}

/**
 * Copy the request data on a book.
 */
function fillVolume(Volume $volume, array $data): Volume
{
    $personaRepository = new PersonaRepository();
    $aziendaRepository = new AziendaRepository();

    $idAutore = param($data, 'idAutore');
    $idCasaEditrice = param($data, 'idCasaEditrice');

    return $volume
        ->setIsWish(param($data, 'isWish', false))
        ->setTitolo(param($data, 'titolo'))
        ->setSottotitolo(param($data, 'sottotitolo'))
        ->setDescrizione(param($data, 'descrizione'))
        ->setGenere(param($data, 'genere'))
        ->setAnno(param($data, 'anno'))
        ->setPagine(param($data, 'pagine'))
        ->setLingua(param($data, 'lingua'))
        ->setPrezzo(param($data, 'prezzo'))
        ->setImmagine(param($data, 'immagine'))
        ->setLetto(param($data, 'letto', false))
        ->setFormatoCartaceo(param($data, 'formatoCartaceo', false))
        ->setFormatoEbook(param($data, 'formatoEbook', false))
        ->setAutore($idAutore > 0 ? $personaRepository->findById($idAutore) : null)
        ->setCasaEditrice($idCasaEditrice > 0 ? $aziendaRepository->findById($idCasaEditrice) : null);
}

$app->get('/', function (Request $request, Response $response) {
    $response->getBody()->write("Hello world!");
    return $response;
});

/***
 * VOLUME
 */
$app->get('/volume/list[/{orderFiel}[/{sort}]]', function (Request $request, Response $response, $args) {
    $params = $request->getQueryParams();

    $volumi = (new VolumeRepository())->getList(
        $args['sort'] ?? null,
        $args['orderFiel'] ?? null,
        [
            'titolo' => param($params, 'titolo'),
            'genere' => param($params, 'genere'),
            'anno' => param($params, 'anno'),
            'autore' => param($params, 'autore'),
            'nome' => param($params, 'nome'),
            'cognome' => param($params, 'cognome'),
            'nazionalita' => param($params, 'nazionalita'),
            'isWish' => param($params, 'isWish', false),
        ]
    );

    return json($response, CatalogoNormalizer::collection($volumi, [CatalogoNormalizer::class, 'volume']));
});

$app->get('/volume/{id}', function (Request $request, Response $response, $args) {
    $volume = (new VolumeRepository())->findById($args['id']);

    return $volume
        ? json($response, CatalogoNormalizer::volume($volume))
        : json($response, ['error' => "Nessun volume trovato per l'id specificato"], 404);
});

$app->put('/volume/{id}', function (Request $request, Response $response, $args) {
    try {
        $volumeRepository = new VolumeRepository();
        $volume = $volumeRepository->findById($args['id']);
        if (!$volume) {
            return json($response, ['error' => "Nessun volume trovato per l'id specificato"], 404);
        }

        fillVolume($volume, (array) $request->getParsedBody());
        $volumeRepository->update($volume);

        return json($response, ['id' => $volume->getId()]);
    } catch (Exception $exception) {
        return error($response, $exception->getMessage(), 500);
    }
});

$app->post('/volume', function (Request $request, Response $response) {
    try {
        $volume = fillVolume(new Volume(), (array) $request->getParsedBody());
        (new VolumeRepository())->save($volume);

        return json($response, ['id' => $volume->getId()]);
    } catch (Exception $exception) {
        return error($response, $exception->getMessage(), 500);
    }
});

$app->post('/volume/{id}/buy', function (Request $request, Response $response, $args) {
    try {
        $volumeRepository = new VolumeRepository();
        $volume = $volumeRepository->findById($args['id']);
        if (!$volume) {
            return json($response, ['error' => "Nessun volume trovato per l'id specificato"], 404);
        }
        $volumeRepository->buy($volume);

        return json($response, ['id' => $volume->getId()]);
    } catch (Exception $exception) {
        return error($response, $exception->getMessage(), 500);
    }
});

$app->delete('/volume/{id}', function (Request $request, Response $response, $args) {
    $volumeRepository = new VolumeRepository();
    $volume = $volumeRepository->findById($args['id']);
    if (!$volume) {
        return json($response, ['error' => "Nessun volume trovato per l'id specificato"], 404);
    }
    $volumeRepository->delete($volume);

    return json($response, ['id' => (int) $args['id']]);
});

/***
 * FILM
 */
$app->get('/film/list[/{orderField}[/{sort}]]', function (Request $request, Response $response, $args) {
    $params = $request->getQueryParams();

    $film = (new FilmRepository())->getList(
        $args['sort'] ?? null,
        $args['orderField'] ?? null,
        [
            'titolo' => param($params, 'titolo'),
            'genere' => param($params, 'genere'),
            'anno' => param($params, 'anno'),
            'supporto' => param($params, 'supporto'),
            'regista' => param($params, 'regista'),
            'attore' => param($params, 'attore'),
            'isWish' => param($params, 'isWish', false),
        ]
    );

    return json($response, CatalogoNormalizer::collection($film, [CatalogoNormalizer::class, 'film']));
});

$app->get('/film/{id}', function (Request $request, Response $response, $args) {
    $film = (new FilmRepository())->findById($args['id']);

    return $film
        ? json($response, CatalogoNormalizer::film($film))
        : json($response, ['error' => "Nessun film trovato per l'id specificato"], 404);
});

$app->post('/film', function (Request $request, Response $response) {
    global $entity_manager;
    try {
        $film = (new FilmData($entity_manager))->fill(new Film(), (array) $request->getParsedBody());
        (new FilmRepository())->save($film);

        return json($response, ['id' => $film->getId()], 201);
    } catch (InvalidArgumentException $exception) {
        return json($response, ['error' => $exception->getMessage()], 400);
    } catch (DomainException $exception) {
        return json($response, ['error' => $exception->getMessage()], 409);
    }
});

$app->put('/film/{id}', function (Request $request, Response $response, $args) {
    global $entity_manager;
    try {
        $filmRepository = new FilmRepository();
        $film = $filmRepository->findById($args['id']);
        if (!$film) {
            return json($response, ['error' => "Nessun film trovato per l'id specificato"], 404);
        }

        (new FilmData($entity_manager))->fill($film, (array) $request->getParsedBody());
        $filmRepository->update($film);

        return json($response, ['id' => $film->getId()]);
    } catch (InvalidArgumentException $exception) {
        return json($response, ['error' => $exception->getMessage()], 400);
    } catch (DomainException $exception) {
        return json($response, ['error' => $exception->getMessage()], 409);
    }
});

$app->post('/film/{id}/buy', function (Request $request, Response $response, $args) {
    $filmRepository = new FilmRepository();
    $film = $filmRepository->findById($args['id']);
    if (!$film) {
        return json($response, ['error' => "Nessun film trovato per l'id specificato"], 404);
    }
    $filmRepository->buy($film);

    return json($response, ['id' => $film->getId()]);
});

$app->delete('/film/{id}', function (Request $request, Response $response, $args) {
    $filmRepository = new FilmRepository();
    $film = $filmRepository->findById($args['id']);
    if (!$film) {
        return json($response, ['error' => "Nessun film trovato per l'id specificato"], 404);
    }
    $filmRepository->delete($film);

    return json($response, ['id' => (int) $args['id']]);
});

/***
 * ALBUM
 */
$app->get('/album/list[/{orderField}[/{sort}]]', function (Request $request, Response $response, $args) {
    $params = $request->getQueryParams();

    $album = (new AlbumRepository())->getList(
        $args['sort'] ?? null,
        $args['orderField'] ?? null,
        [
            'titolo' => param($params, 'titolo'),
            'genere' => param($params, 'genere'),
            'anno' => param($params, 'anno'),
            'supporto' => param($params, 'supporto'),
            'artista' => param($params, 'artista'),
            'compositore' => param($params, 'compositore'),
            'isWish' => param($params, 'isWish', false),
        ]
    );

    return json($response, CatalogoNormalizer::collection($album, [CatalogoNormalizer::class, 'album']));
});

$app->get('/album/{id}', function (Request $request, Response $response, $args) {
    $album = (new AlbumRepository())->findById($args['id']);

    return $album
        ? json($response, CatalogoNormalizer::album($album))
        : json($response, ['error' => "Nessun album trovato per l'id specificato"], 404);
});

$app->post('/album', function (Request $request, Response $response) {
    global $entity_manager;
    try {
        $album = (new AlbumData($entity_manager))->fill(new Album(), (array) $request->getParsedBody());
        (new AlbumRepository())->save($album);

        return json($response, ['id' => $album->getId()], 201);
    } catch (InvalidArgumentException $exception) {
        return json($response, ['error' => $exception->getMessage()], 400);
    } catch (DomainException $exception) {
        return json($response, ['error' => $exception->getMessage()], 409);
    }
});

$app->put('/album/{id}', function (Request $request, Response $response, $args) {
    global $entity_manager;
    try {
        $albumRepository = new AlbumRepository();
        $album = $albumRepository->findById($args['id']);
        if (!$album) {
            return json($response, ['error' => "Nessun album trovato per l'id specificato"], 404);
        }

        (new AlbumData($entity_manager))->fill($album, (array) $request->getParsedBody());
        $albumRepository->update($album);

        return json($response, ['id' => $album->getId()]);
    } catch (InvalidArgumentException $exception) {
        return json($response, ['error' => $exception->getMessage()], 400);
    } catch (DomainException $exception) {
        return json($response, ['error' => $exception->getMessage()], 409);
    }
});

$app->post('/album/{id}/buy', function (Request $request, Response $response, $args) {
    $albumRepository = new AlbumRepository();
    $album = $albumRepository->findById($args['id']);
    if (!$album) {
        return json($response, ['error' => "Nessun album trovato per l'id specificato"], 404);
    }
    $albumRepository->buy($album);

    return json($response, ['id' => $album->getId()]);
});

$app->delete('/album/{id}', function (Request $request, Response $response, $args) {
    $albumRepository = new AlbumRepository();
    $album = $albumRepository->findById($args['id']);
    if (!$album) {
        return json($response, ['error' => "Nessun album trovato per l'id specificato"], 404);
    }
    $albumRepository->delete($album);

    return json($response, ['id' => (int) $args['id']]);
});

/***
 * UTENTE
 */
$app->get('/utente/list', function (Request $request, Response $response) {
    return json($response, (new UtenteRepository())->getList());
});

/***
 * CASA-EDITRICE (Azienda)
 */
$app->get('/casa-editrice/list[/{orderFiel}[/{sort}]]', function (Request $request, Response $response, $args) {
    $params = $request->getQueryParams();

    $aziende = (new AziendaRepository())->getList(
        $args['sort'] ?? null,
        $args['orderFiel'] ?? null,
        param($params, 'denominazione'),
        param($params, 'nazione')
    );

    return json($response, CatalogoNormalizer::collection($aziende, [CatalogoNormalizer::class, 'azienda']));
});

$app->get('/casa-editrice/{id}', function (Request $request, Response $response, $args) {
    $azienda = (new AziendaRepository())->findById($args['id']);

    return $azienda
        ? json($response, CatalogoNormalizer::azienda($azienda))
        : json($response, ['error' => "Nessuna casa editrice trovata per l'id specificato"], 404);
});

$app->put('/casa-editrice/{id}', function (Request $request, Response $response, $args) {
    try {
        $aziendaRepository = new AziendaRepository();
        $azienda = $aziendaRepository->findById($args['id']);
        if (!$azienda) {
            return json($response, ['error' => "Nessuna casa editrice trovata per l'id specificato"], 404);
        }

        $data = (array) $request->getParsedBody();
        $azienda->setDenominazione(param($data, 'denominazione'))
            ->setNazione(param($data, 'nazione'))
            ->setUrl(param($data, 'url'));
        $aziendaRepository->update($azienda);

        return json($response, ['id' => $azienda->getId()]);
    } catch (Exception $exception) {
        return error($response, $exception->getMessage(), 500);
    }
});

$app->post('/casa-editrice', function (Request $request, Response $response) {
    try {
        $data = (array) $request->getParsedBody();
        $azienda = (new Azienda())
            ->setDenominazione(param($data, 'denominazione'))
            ->setNazione(param($data, 'nazione', ''))
            ->setUrl(param($data, 'url', ''));

        return json($response, ['id' => (new AziendaRepository())->save($azienda)], 201);
    } catch (Exception $exception) {
        return error($response, $exception->getMessage(), 500);
    }
});

$app->delete('/casa-editrice/{id}', function (Request $request, Response $response, $args) {
    try {
        $aziendaRepository = new AziendaRepository();
        $azienda = $aziendaRepository->findById($args['id']);
        if (!$azienda) {
            return json($response, ['error' => "Nessuna casa editrice trovata per l'id specificato"], 404);
        }
        $aziendaRepository->delete($azienda);

        return json($response, ['id' => (int) $args['id']]);
    } catch (Exception $exception) {
        return error($response, $exception->getMessage(), 500);
    }
});

/***
 * AUTORE (Persona)
 */
$app->get('/autore/list[/{orderFiel}[/{sort}]]', function (Request $request, Response $response, $args) {
    $params = $request->getQueryParams();

    $persone = (new PersonaRepository())->getList(
        $args['sort'] ?? null,
        $args['orderFiel'] ?? null,
        param($params, 'nome'),
        param($params, 'cognome'),
        param($params, 'nazionalita')
    );

    return json($response, CatalogoNormalizer::collection($persone, [CatalogoNormalizer::class, 'persona']));
});

$app->get('/autore/{id}', function (Request $request, Response $response, $args) {
    $persona = (new PersonaRepository())->findById($args['id']);

    return $persona
        ? json($response, CatalogoNormalizer::persona($persona))
        : json($response, ['error' => "Nessun autore trovato per l'id specificato"], 404);
});

$app->put('/autore/{id}', function (Request $request, Response $response, $args) {
    try {
        $personaRepository = new PersonaRepository();
        $persona = $personaRepository->findById($args['id']);
        if (!$persona) {
            return json($response, ['error' => "Nessun autore trovato per l'id specificato"], 404);
        }

        $data = (array) $request->getParsedBody();
        $persona->setNome(param($data, 'nome'))
            ->setCognome(param($data, 'cognome'))
            ->setNote(param($data, 'note'))
            ->setNazionalita(param($data, 'nazionalita'));
        $personaRepository->update($persona);

        return json($response, ['id' => $persona->getId()]);
    } catch (Exception $exception) {
        return error($response, $exception->getMessage(), 500);
    }
});

$app->post('/autore', function (Request $request, Response $response) {
    try {
        $data = (array) $request->getParsedBody();
        $persona = (new Persona())
            ->setNome(param($data, 'nome'))
            ->setCognome(param($data, 'cognome'))
            ->setNote(param($data, 'note', ''))
            ->setNazionalita(param($data, 'nazionalita', ''));

        return json($response, ['id' => (new PersonaRepository())->save($persona)], 201);
    } catch (Exception $exception) {
        return error($response, $exception->getMessage(), 500);
    }
});

$app->delete('/autore/{id}', function (Request $request, Response $response, $args) {
    try {
        $personaRepository = new PersonaRepository();
        $persona = $personaRepository->findById($args['id']);
        if (!$persona) {
            return json($response, ['error' => "Nessun autore trovato per l'id specificato"], 404);
        }
        $personaRepository->delete($persona);

        return json($response, ['id' => (int) $args['id']]);
    } catch (Exception $exception) {
        return error($response, $exception->getMessage(), 500);
    }
});

$app->run();
