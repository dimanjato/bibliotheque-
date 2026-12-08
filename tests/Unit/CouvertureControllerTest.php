<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CouvertureController;
use App\Model\Livre;
use flight\Engine;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class CouvertureControllerTest extends TestCase
{
    /** @var string|null */
    private $fichierCouverture;

    public function tearDown(): void
    {
        if ($this->fichierCouverture !== null && is_file($this->fichierCouverture)) {
            unlink($this->fichierCouverture);
        }

        parent::tearDown();
    }

    public function testShowReadsCoverFromPublicUploads(): void
    {
        $dossierUploads = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'uploads';

        if (!is_dir($dossierUploads) && !mkdir($dossierUploads, 0775, true) && !is_dir($dossierUploads)) {
            $this->fail('Impossible de creer le dossier public/uploads.');
        }

        $this->fichierCouverture = $dossierUploads
            . DIRECTORY_SEPARATOR . 'cover-test-' . bin2hex(random_bytes(6)) . '.jpg';
        $contenuCouverture = 'contenu-test-couverture';

        if (file_put_contents($this->fichierCouverture, $contenuCouverture) === false) {
            $this->fail('Impossible de creer le fichier de couverture de test.');
        }

        $livreModel = $this->getMockBuilder(Livre::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getLivreById'])
            ->getMock();
        $livreModel->method('getLivreById')->with(1)->willReturn([
            'couverture' => 'uploads/' . basename($this->fichierCouverture),
        ]);

        $response = $this->getMockBuilder(Response::class)
            ->onlyMethods(['header', 'write'])
            ->getMock();
        $response->expects($this->exactly(2))
            ->method('header')
            ->withConsecutive(
                ['Content-Type', 'image/jpeg'],
                ['Cache-Control', 'public, max-age=86400']
            );
        $response->expects($this->once())->method('write')->with($contenuCouverture);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response'])
            ->getMock();
        $app->method('response')->willReturn($response);

        $controller = new class ($app, $livreModel) extends CouvertureController {
            /** @var Livre */
            private $livreModel;

            public function __construct(Engine $app, Livre $livreModel)
            {
                parent::__construct($app);
                $this->livreModel = $livreModel;
            }

            protected function getLivreModel(): Livre
            {
                return $this->livreModel;
            }
        };

        $controller->show('1');
    }
}
