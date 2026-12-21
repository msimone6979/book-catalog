<?php

namespace App\View;

use Slim\Views\Twig;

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
            'current_page' => basename($_SERVER['SCRIPT_NAME'] ?? ''),
        ];

        return self::create()->fetch($template, $data);
    }
}
