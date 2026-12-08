<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CatalogueController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class CatalogueControllerTest extends TestCase
{
    public function testShowAcceptsRouteIdAsString(): void
    {
        $method = new ReflectionMethod(CatalogueController::class, 'show');
        $parameter = $method->getParameters()[0];

        $this->assertSame('string', (string) $parameter->getType());
    }
}
