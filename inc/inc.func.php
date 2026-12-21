<?php

/**
 * Function that checks if the user (administrator) has logged in, if not, it is redirected to the login page notifying the error
 */
function isUserAuthenticated()
{
    if (!isUserLoggedIn()) {
        // Absolute URL, so that it also works from the pages in the module folders
        $login = class_exists(\App\Web\Url::class) ? \App\Web\Url::to('login.php') : 'login.php';
        header('Location: ' . $login . '?e=2');
        exit(0);
    }
}

/**
 * Whether the session holds a logged in user. Use it in endpoints that answer
 * JSON, where a redirect to the login page makes no sense.
 */
function isUserLoggedIn(): bool
{
    return !empty($_SESSION['user']['username'])
        && isset($_SESSION['user']['id'])
        && preg_match("/^[0-9]{1,11}$/", (string) $_SESSION['user']['id']) === 1;
}
