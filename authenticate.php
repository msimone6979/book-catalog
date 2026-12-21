<?php
session_start();

require_once "repository/UtenteRepository.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['username'], $_POST['password'])) {
	header("Location: ./login.php?e=3");
	exit;
}

$utenteRepository = new UtenteRepository();
$user = $utenteRepository->authenticate((string) $_POST['username'], (string) $_POST['password']);

if ($user === null) {
	header("Location: ./login.php?e=1");
	exit;
}

// Prevent session fixation
session_regenerate_id(true);

$_SESSION['user']['nome'] = $user->getNome();
$_SESSION['user']['cognome'] = $user->getCognome();
$_SESSION['user']['username'] = $user->getUsername();
$_SESSION['user']['id'] = $user->getId();

header("Location: ./dashboard.php");
exit;
