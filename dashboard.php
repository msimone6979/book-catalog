<?php
session_start();
require_once 'inc/inc.func.php';
require_once 'vendor/autoload.php';

use App\View\ViewFactory;

isUserAuthenticated();

echo ViewFactory::render('dashboard.html.twig');
