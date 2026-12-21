<?php

require_once __DIR__ . '/../inc/inc.pagina.php';

\App\Web\PaginaAnagrafica::elenco(new \App\Anagrafica\AziendaAnagrafica());
