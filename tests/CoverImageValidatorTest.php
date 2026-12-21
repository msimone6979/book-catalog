<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Upload\CoverImageValidator;
use App\Upload\InvalidUploadException;
use PHPUnit\Framework\TestCase;

final class CoverImageValidatorTest extends TestCase
{
    /** 1x1 transparent PNG */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
    }

    public function testValidImageKeepsItsName(): void
    {
        $file = $this->upload('Il nome della rosa (1980).png', base64_decode(self::PNG));

        $this->assertSame('Il nome della rosa (1980).png', $this->validator()->validate($file));
    }

    public function testClientPathIsDropped(): void
    {
        $file = $this->upload('../../copertina.png', base64_decode(self::PNG));

        $this->assertSame('copertina.png', $this->validator()->validate($file));
    }

    public function testWindowsClientPathIsDropped(): void
    {
        $file = $this->upload('C:\\Users\\matteo\\copertina.png', base64_decode(self::PNG));

        $this->assertSame('copertina.png', $this->validator()->validate($file));
    }

    /**
     * @dataProvider rejectedNames
     */
    public function testRejectedNames(string $name): void
    {
        $this->expectException(InvalidUploadException::class);

        $this->validator()->validate($this->upload($name, base64_decode(self::PNG)));
    }

    public static function rejectedNames(): array
    {
        return [
            'php script' => ['shell.php'],
            'php variant' => ['shell.phtml'],
            'double extension' => ['shell.php.png'],
            'htaccess' => ['.htaccess'],
            'hidden file' => ['.copertina.png'],
            'svg' => ['copertina.svg'],
            'no extension' => ['png'],
            'html' => ['pagina.html'],
            'special characters' => ['copertina<script>.png'],
            'null byte' => ["copertina.php\0.png"],
        ];
    }

    public function testPhpContentWithImageExtensionIsRejected(): void
    {
        $file = $this->upload('copertina.png', '<?php echo "pwned"; ?>');

        $this->expectException(InvalidUploadException::class);
        $this->validator()->validate($file);
    }

    public function testContentMustMatchTheExtension(): void
    {
        $file = $this->upload('copertina.jpg', base64_decode(self::PNG));

        $this->expectException(InvalidUploadException::class);
        $this->validator()->validate($file);
    }

    public function testFileOverTheSizeLimitIsRejected(): void
    {
        $file = $this->upload('copertina.png', base64_decode(self::PNG));

        $this->expectException(InvalidUploadException::class);
        (new CoverImageValidator(10))->validate($file);
    }

    public function testUploadErrorIsRejected(): void
    {
        $file = $this->upload('copertina.png', base64_decode(self::PNG));
        $file['error'] = UPLOAD_ERR_PARTIAL;

        $this->expectException(InvalidUploadException::class);
        $this->validator()->validate($file);
    }

    public function testMissingFileIsRejected(): void
    {
        $this->expectException(InvalidUploadException::class);
        $this->validator()->validate(['name' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0]);
    }

    private function validator(): CoverImageValidator
    {
        return new CoverImageValidator(3000000);
    }

    private function upload(string $name, string $content): array
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return ['name' => $name, 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen($content)];
    }
}
