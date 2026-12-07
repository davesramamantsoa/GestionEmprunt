<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\LogoutController;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class LogoutControllerTest extends TestCase
{
    public function testValidCsrfTokenClearsUserSession(): void
    {
        $token = str_repeat('e', 64);
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('login_csrf_token', $token);
        $session->set('utilisateur_id', 1);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => (object) ['csrf_token' => $token],
        ]);
        $app->expects(self::once())->method('redirect')->with('/', 303);

        (new LogoutController($app, $session))->logout();

        self::assertNull($session->get('utilisateur_id'));
    }

    public function testInvalidCsrfTokenKeepsCurrentSession(): void
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('login_csrf_token', str_repeat('e', 64));
        $session->set('utilisateur_id', 7);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => (object) ['csrf_token' => 'bad-token'],
        ]);
        $app->expects(self::once())->method('redirect')->with('/', 303);

        (new LogoutController($app, $session))->logout();

        self::assertSame(7, $session->get('utilisateur_id'));
    }
}