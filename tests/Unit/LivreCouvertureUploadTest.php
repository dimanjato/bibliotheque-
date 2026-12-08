<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\LivreGestionController;
use flight\Engine;
use flight\net\UploadedFile;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;

class LivreCouvertureUploadTest extends TestCase
{
    /** @var string|null */
    private $temporaryFile;

    protected function tearDown(): void
    {
        if ($this->temporaryFile !== null && is_file($this->temporaryFile)) {
            unlink($this->temporaryFile);
        }

        parent::tearDown();
    }

    public function testAcceptsSupportedImageAndGeneratesSafeStoredPath(): void
    {
        $uploadedFile = $this->createUploadedFile(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/H3sAAAAASUVORK5CYII=', true),
            'cover.png'
        );
        $controller = $this->createController($uploadedFile);

        $result = $this->prepareUpload($controller, '');

        self::assertNull($result['error']);
        self::assertSame($uploadedFile, $result['file']);
        self::assertMatchesRegularExpression('/^uploads\/[a-f0-9]{32}\.png$/', $result['path']);
        self::assertNotNull($result['destination']);
        self::assertStringEndsWith(DIRECTORY_SEPARATOR . basename($result['path']), $result['destination']);
    }

    public function testRejectsNonImageAndKeepsExistingCoverPath(): void
    {
        $uploadedFile = $this->createUploadedFile('plain text file', 'cover.jpg');
        $controller = $this->createController($uploadedFile);

        $result = $this->prepareUpload($controller, 'uploads/existing.jpg');

        self::assertNull($result['file']);
        self::assertSame('uploads/existing.jpg', $result['path']);
        self::assertNotNull($result['error']);
    }

    public function testMissingUploadKeepsExistingCoverPath(): void
    {
        $controller = $this->createController(null);

        $result = $this->prepareUpload($controller, 'uploads/existing.jpg');

        self::assertNull($result['file']);
        self::assertSame('uploads/existing.jpg', $result['path']);
        self::assertNull($result['error']);
    }

    private function createUploadedFile($contents, string $filename): UploadedFile
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'cover-test-');
        if ($temporaryFile === false) {
            throw new RuntimeException('Unable to create a temporary upload.');
        }

        $this->temporaryFile = $temporaryFile;
        file_put_contents($temporaryFile, $contents);

        return new UploadedFile(
            $filename,
            'application/octet-stream',
            (int) filesize($temporaryFile),
            $temporaryFile,
            UPLOAD_ERR_OK,
            false
        );
    }

    private function createController(?UploadedFile $uploadedFile): LivreGestionController
    {
        $request = new class ($uploadedFile) {
            private $uploadedFile;

            public function __construct(?UploadedFile $uploadedFile)
            {
                $this->uploadedFile = $uploadedFile;
            }

            public function getUploadedFiles(): array
            {
                return $this->uploadedFile === null ? [] : ['couverture' => $this->uploadedFile];
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return new class ($app) extends LivreGestionController {
            public function __construct(Engine $app)
            {
                parent::__construct($app);
            }
        };
    }

    /**
     * @param LivreGestionController $controller
     * @return array{file:UploadedFile|null,path:string,destination:string|null,error:string|null}
     */
    private function prepareUpload(LivreGestionController $controller, string $existingPath): array
    {
        $method = new ReflectionMethod(LivreGestionController::class, 'prepareCouvertureUpload');
        $method->setAccessible(true);
        $result = $method->invoke($controller, $existingPath);

        /** @var array{file:UploadedFile|null,path:string,destination:string|null,error:string|null} $result */
        return $result;
    }
}
