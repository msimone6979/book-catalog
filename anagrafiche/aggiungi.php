<?php

require_once __DIR__ . '/../inc/inc.pagina.php';

\App\Web\PaginaAnagrafica::aggiungi([
    'persona' => new \App\Anagrafica\PersonaAnagrafica(),
    'azienda' => new \App\Anagrafica\AziendaAnagrafica(),
]);
