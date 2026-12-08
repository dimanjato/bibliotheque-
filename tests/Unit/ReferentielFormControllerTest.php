<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuteurController;
use App\Controller\EditeurController;
use PHPUnit\Framework\TestCase;

class ReferentielFormControllerTest extends TestCase
{
    public function testAuthorCreateFormRendersSeparateAuthorPage(): void
    {
        $controller = new class extends AuteurController {
            /** @var string */
            public $template;

            /** @var array<string,mixed> */
            public $data;

            public function __construct()
            {
            }

            protected function getQueryInt($nomParametre): ?int
            {
                return null;
            }

            protected function render($template, $donnees = []): void
            {
                $this->template = $template;
                $this->data = $donnees;
            }
        };

        $controller->createForm();

        self::assertSame('bibliothecaire/referentiel-form', $controller->template);
        self::assertSame('auteur', $controller->data['type']);
        self::assertSame('bibliothecaire/auteurs', $controller->data['actionFormulaire']);
        self::assertSame('bibliothecaire/livres/nouveau', $controller->data['urlRetour']);
    }

    public function testPublisherCreateFormRendersSeparatePublisherPage(): void
    {
        $controller = new class extends EditeurController {
            /** @var string */
            public $template;

            /** @var array<string,mixed> */
            public $data;

            public function __construct()
            {
            }

            protected function getQueryInt($nomParametre): ?int
            {
                return null;
            }

            protected function render($template, $donnees = []): void
            {
                $this->template = $template;
                $this->data = $donnees;
            }
        };

        $controller->createForm();

        self::assertSame('bibliothecaire/referentiel-form', $controller->template);
        self::assertSame('editeur', $controller->data['type']);
        self::assertSame('bibliothecaire/editeurs', $controller->data['actionFormulaire']);
        self::assertSame('bibliothecaire/livres/nouveau', $controller->data['urlRetour']);
    }
}
