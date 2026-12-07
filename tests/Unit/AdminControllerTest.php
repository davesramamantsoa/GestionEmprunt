<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminController;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class AdminControllerTest extends TestCase
{
    public function testIndexRendersHelloPage(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects(self::once())
            ->method('render')
            ->with('admin');

        (new AdminController($app))->index();
    }
}