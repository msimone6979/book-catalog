<?php

namespace App\View;

use App\Web\Pagine;
use App\Web\Url;
use App\Web\Versione;
use Slim\Views\Twig;
use Twig\TwigFunction;

/**
 * Creates the Twig view shared by the legacy PHP pages and the Slim routes.
 */
final class ViewFactory
{
    private static ?Twig $view = null;

    public static function create(): Twig
    {
        if (self::$view === null) {
            $root = dirname(__DIR__, 2);
            $debug = defined('DEBUG') && DEBUG;

            self::$view = Twig::create($root . '/templates', [
                'cache' => $root . '/data/cache/twig',
                'auto_reload' => true,
                'debug' => $debug,
                'strict_variables' => $debug,
            ]);
            // url('film/') gives the address of a page from the application root
            self::$view->getEnvironment()->addFunction(new TwigFunction('url', [Url::class, 'to']));
            // shown in the footer of every page
            self::$view->getEnvironment()->addGlobal('app_version', Versione::corrente());
        }

        return self::$view;
    }

    /**
     * Render a template for a legacy PHP page, exposing the logged user.
     */
    public static function render(string $template, array $data = []): string
    {
        $data += [
            'current_user' => $_SESSION['user'] ?? null,
            'current_user_foto' => Pagine::urlFoto($_SESSION['user']['foto'] ?? null),
            'current_page' => Url::sezioneCorrente(),
        ];

        return self::create()->fetch($template, $data);
    }
}
