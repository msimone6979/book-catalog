<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Web\Versione;
use PHPUnit\Framework\TestCase;

final class VersioneTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'versione');
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testReadsTheVersionFromTheGivenFile(): void
    {
        file_put_contents($this->file, '{"name": "book-catalog", "version": "2.3.4"}');

        $this->assertSame('2.3.4', Versione::corrente($this->file));
    }

    public function testReadsThePackageJsonOfTheApplicationByDefault(): void
    {
        $this->assertSame(Versione::corrente(dirname(__DIR__) . '/package.json'), Versione::corrente());
        $this->assertNotNull(Versione::corrente());
    }

    /**
     * @dataProvider contenutiSenzaVersione
     */
    public function testIsNullWithoutAValidVersion(string $contenuto): void
    {
        file_put_contents($this->file, $contenuto);

        $this->assertNull(Versione::corrente($this->file));
    }

    public static function contenutiSenzaVersione(): array
    {
        return [
            'empty file' => [''],
            'broken JSON' => ['{"version": '],
            'no version' => ['{"name": "book-catalog"}'],
            'empty version' => ['{"version": ""}'],
            'not a string' => ['{"version": 2}'],
        ];
    }

    public function testIsNullWhenTheFileIsMissing(): void
    {
        unlink($this->file);

        $this->assertNull(Versione::corrente($this->file));
    }
}
