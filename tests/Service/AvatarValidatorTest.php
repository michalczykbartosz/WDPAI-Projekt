<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\AvatarUploadError;
use App\Service\AvatarUploadException;
use App\Service\AvatarValidator;
use PHPUnit\Framework\TestCase;

final class AvatarValidatorTest extends TestCase
{
    private AvatarValidator $validator;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        $this->validator = new AvatarValidator();
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    // --- poprawne obrazy ---

    public function testAcceptsJpeg(): void
    {
        self::assertSame('jpg', $this->validateFile($this->image('jpeg')));
    }

    public function testAcceptsPng(): void
    {
        self::assertSame('png', $this->validateFile($this->image('png')));
    }

    public function testAcceptsWebp(): void
    {
        if (!function_exists('imagewebp')) {
            self::markTestSkipped('GD bez obsługi WebP – nie da się wygenerować pliku testowego.');
        }

        self::assertSame('webp', $this->validateFile($this->image('webp')));
    }

    public function testExtensionComesFromContentNotFromFileName(): void
    {
        // PNG zapisany pod nazwą sugerującą skrypt i JPEG
        $png = $this->image('png');
        $renamed = $this->tempPath('avatar.php.jpg');
        rename($png, $renamed);

        self::assertSame('png', $this->validateFile($renamed));
    }

    public function testAcceptsImageAtMaximumDimension(): void
    {
        self::assertSame('png', $this->validateFile($this->image('png', AvatarValidator::MAX_DIMENSION, 1)));
    }

    // --- błędy przesyłania ---

    public function testRejectsMissingFile(): void
    {
        $this->assertRejected(AvatarUploadError::NoFile, UPLOAD_ERR_NO_FILE, 0, '');
    }

    public function testRejectsFilesOverPhpUploadLimits(): void
    {
        $this->assertRejected(AvatarUploadError::TooLarge, UPLOAD_ERR_INI_SIZE, 0, '');
        $this->assertRejected(AvatarUploadError::TooLarge, UPLOAD_ERR_FORM_SIZE, 0, '');
    }

    public function testRejectsInterruptedUpload(): void
    {
        $this->assertRejected(AvatarUploadError::UploadFailed, UPLOAD_ERR_PARTIAL, 10, '');
        $this->assertRejected(AvatarUploadError::UploadFailed, UPLOAD_ERR_NO_TMP_DIR, 10, '');
        $this->assertRejected(AvatarUploadError::UploadFailed, UPLOAD_ERR_CANT_WRITE, 10, '');
    }

    public function testRejectsEmptyFile(): void
    {
        $empty = $this->write('empty.png', '');

        $this->assertRejected(AvatarUploadError::NoFile, UPLOAD_ERR_OK, 0, $empty);
    }

    public function testRejectsPathThatDoesNotExist(): void
    {
        $this->assertRejected(AvatarUploadError::NoFile, UPLOAD_ERR_OK, 100, $this->tempPath('missing.png'));
    }

    // --- rozmiar ---

    public function testRejectsFileOverTwoMegabytes(): void
    {
        $big = $this->oversizedPng();

        $this->assertRejected(AvatarUploadError::TooLarge, UPLOAD_ERR_OK, filesize($big), $big);
    }

    public function testChecksRealFileSizeNotOnlyTheReportedOne(): void
    {
        // Rozmiar z $_FILES podany jako mały – liczy się prawdziwy rozmiar pliku
        $this->assertRejected(AvatarUploadError::TooLarge, UPLOAD_ERR_OK, 100, $this->oversizedPng());
    }

    // --- prawdziwy typ pliku ---

    public function testRejectsPhpScriptWithImageExtension(): void
    {
        $script = $this->write('avatar.png', "<?php\necho 'Hello from DartArena';\n");

        $this->assertRejected(AvatarUploadError::InvalidType, UPLOAD_ERR_OK, filesize($script), $script);
    }

    public function testRejectsPdfRenamedToImage(): void
    {
        $pdf = $this->write('document.png', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");

        $this->assertRejected(AvatarUploadError::InvalidType, UPLOAD_ERR_OK, filesize($pdf), $pdf);
    }

    public function testRejectsGif(): void
    {
        $gif = $this->image('gif');

        $this->assertRejected(AvatarUploadError::InvalidType, UPLOAD_ERR_OK, filesize($gif), $gif);
    }

    public function testRejectsFileWithOnlyJpegSignature(): void
    {
        // Pierwsze bajty JPEG wystarczą, żeby finfo uznało plik za JPEG, ale to nie jest obraz
        $fake = $this->write('fake.jpg', "\xFF\xD8\xFF\xE0" . str_repeat('not a real jpeg ', 10));

        $this->assertRejected(AvatarUploadError::InvalidImage, UPLOAD_ERR_OK, filesize($fake), $fake);
    }

    public function testRejectsImageWiderThanLimit(): void
    {
        $wide = $this->image('png', AvatarValidator::MAX_DIMENSION + 1, 1);

        $this->assertRejected(AvatarUploadError::InvalidImage, UPLOAD_ERR_OK, filesize($wide), $wide);
    }

    public function testRejectsImageTallerThanLimit(): void
    {
        $tall = $this->image('png', 1, AvatarValidator::MAX_DIMENSION + 1);

        $this->assertRejected(AvatarUploadError::InvalidImage, UPLOAD_ERR_OK, filesize($tall), $tall);
    }

    // --- pomocnicze ---

    private function validateFile(string $path): string
    {
        return $this->validator->validate(UPLOAD_ERR_OK, filesize($path), $path);
    }

    private function assertRejected(AvatarUploadError $expected, int $uploadError, int $size, string $path): void
    {
        try {
            $this->validator->validate($uploadError, $size, $path);
            self::fail('Oczekiwano odrzucenia pliku: ' . $expected->value);
        } catch (AvatarUploadException $exception) {
            self::assertSame($expected, $exception->error);
        }
    }

    /** Prawdziwy PNG dopełniony zerami do rozmiaru ponad limit. */
    private function oversizedPng(): string
    {
        return $this->write('big.png', file_get_contents($this->image('png')) . str_repeat("\0", AvatarValidator::MAX_BYTES));
    }

    /** Generuje prawdziwy obraz przez GD w katalogu tymczasowym. */
    private function image(string $type, int $width = 16, int $height = 16): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
        $path = $this->tempPath('image.' . $type);

        match ($type) {
            'jpeg' => imagejpeg($image, $path),
            'png' => imagepng($image, $path),
            'webp' => imagewebp($image, $path),
            'gif' => imagegif($image, $path),
        };

        imagedestroy($image);

        return $path;
    }

    private function write(string $name, string $content): string
    {
        $path = $this->tempPath($name);
        file_put_contents($path, $content);

        return $path;
    }

    private function tempPath(string $name): string
    {
        $path = sys_get_temp_dir() . '/avatar-test-' . bin2hex(random_bytes(4)) . '-' . $name;
        $this->files[] = $path;

        return $path;
    }
}
