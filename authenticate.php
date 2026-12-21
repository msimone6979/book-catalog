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

\App\Web\UtenteCorrente::imposta($user);

header("Location: ./dashboard.php");
exit;
