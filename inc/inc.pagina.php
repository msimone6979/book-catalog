<?php

/**
 * Common start of the Twig pages: session, autoload, Doctrine and login check.
 * Include it with require_once __DIR__ . '/../inc/inc.pagina.php'.
 */
session_start();
require_once __DIR__ . '/inc.func.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';
// In the global scope: the repositories read the entity manager from $entity_manager
require_once dirname(__DIR__) . '/bootstrap.php';

isUserAuthenticated();
