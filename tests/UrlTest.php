<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Web\Url;
use PHPUnit\Framework\TestCase;

final class UrlTest extends TestCase
{
    private const ROOT = __DIR__ . '/..';

    private array $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
    }

    private function richiesta(string $scriptName, string $file): void
    {
        $_SERVER['SCRIPT_NAME'] = $scriptName;
        $_SERVER['SCRIPT_FILENAME'] = self::ROOT . '/' . $file;
    }

    public function testAtTheDomainRoot(): void
    {
        $this->richiesta('/film/index.php', 'film/index.php');

        $this->assertSame('', Url::base());
        $this->assertSame('/css/custom.css', Url::to('css/custom.css'));
        $this->assertSame('/musica/scheda.php', Url::to('/musica/scheda.php'));
    }

    public function testInASubfolder(): void
    {
        $this->richiesta('/catalogo/musica/scheda.php', 'musica/scheda.php');

        $this->assertSame('/catalogo', Url::base());
        $this->assertSame('/catalogo/film/', Url::to('film/'));
    }

    public function testFromARootPage(): void
    {
        $this->richiesta('/catalogo/dashboard.php', 'dashboard.php');

        $this->assertSame('/catalogo/login.php', Url::to('login.php'));
        $this->assertSame('dashboard.php', Url::sezioneCorrente());
    }

    public function testSectionOfAModulePage(): void
    {
        $this->richiesta('/film/scheda.php', 'film/scheda.php');

        $this->assertSame('film/', Url::sezioneCorrente());
    }

    public function testOutsideTheApplication(): void
    {
        $_SERVER['SCRIPT_NAME'] = 'vendor/bin/phpunit';
        $_SERVER['SCRIPT_FILENAME'] = '/usr/bin/phpunit';

        $this->assertSame('', Url::base());
        $this->assertSame('/film/', Url::to('film/'));
    }
}
