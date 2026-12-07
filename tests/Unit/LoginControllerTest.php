<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\LoginController;
use App\Model\Utilisateurs;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class LoginControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var \flight\database\SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_login_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
        $this->db->exec("CREATE TABLE utilisateurs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom_complet TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            mot_de_passe_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'MEMBRE',
            email_verifie INTEGER NOT NULL DEFAULT 0,
            langue TEXT NOT NULL DEFAULT 'fr',
            date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testValidCredentialsStartUserSession(): void
    {
        $password = 'MotDePasseTest123!';
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        self::assertIsString($passwordHash);
        (new Utilisateurs($this->db))->inserer('Membre Test', 'membre@example.test', $passwordHash);

        $session = $this->createSessionWithToken(str_repeat('a', 64));
        $controller = $this->createController((object) [
            'email' => ' MEMBRE@example.test ',
            'mot_de_passe' => $password,
            'csrf_token' => str_repeat('a', 64),
        ], $session);

        $controller->login();

        self::assertSame(1, $session->get('utilisateur_id'));
        self::assertNull($session->get('login_csrf_token'));
    }

    public function testInvalidCredentialsDoNotStartSessionAndUseGenericError(): void
    {
        $passwordHash = password_hash('MotDePasseTest123!', PASSWORD_DEFAULT);
        self::assertIsString($passwordHash);
        (new Utilisateurs($this->db))->inserer('Membre Test', 'membre@example.test', $passwordHash);

        $session = $this->createSessionWithToken(str_repeat('b', 64));
        $controller = $this->createController((object) [
            'email' => 'membre@example.test',
            'mot_de_passe' => 'mauvais-mot-de-passe',
            'csrf_token' => str_repeat('b', 64),
        ], $session);

        $controller->login();

        self::assertNull($session->get('utilisateur_id'));
        self::assertSame('Adresse e-mail ou mot de passe incorrect.', $session->get('login_error'));
    }

    public function testMissingCsrfTokenDoesNotStartSession(): void
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $controller = $this->createController((object) [
            'email' => 'membre@example.test',
            'mot_de_passe' => 'MotDePasseTest123!',
        ], $session);

        $controller->login();

        self::assertNull($session->get('utilisateur_id'));
        self::assertSame('Votre session a expiré. Rechargez la page et réessayez.', $session->get('login_error'));
    }

    private function createSessionWithToken(string $token): Session
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('login_csrf_token', $token);
        return $session;
    }

    private function createController(object $data, Session $session): LoginController
    {
        $request = (object) ['data' => $data];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('redirect')->with('/', 303);

        return new LoginController($app, $this->db, $session);
    }
}