<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\InscriptionController;
use App\Model\Utilisateurs;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class InscriptionControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var \flight\database\SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_inscription_' . uniqid('', true) . '.sqlite';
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

    public function testGetShowsFormWithSessionCsrfToken(): void
    {
        $request = (object) ['method' => 'GET', 'data' => new \stdClass()];
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered);

        $controller->inscription();

        self::assertMatchesRegularExpression('/name="csrf_token" value="[a-f0-9]{64}"/', $rendered);
        self::assertNotNull($session->get('inscription_csrf_token'));
    }

    public function testGetUsesConfiguredBaseUrlForPasswordVisibilityScript(): void
    {
        $request = (object) ['method' => 'GET', 'data' => new \stdClass()];
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered, false, '/myapp');

        $controller->inscription();

        self::assertStringContainsString('src="/myapp/assets/js/password-visibility.js"', $rendered);
        self::assertStringContainsString('nonce="test-csp-nonce"', $rendered);
        self::assertStringContainsString('href="/myapp/assets/css/inscription.css"', $rendered);
    }

    public function testInvalidCsrfTokenDoesNotCreateAccount(): void
    {
        $request = (object) [
            'method' => 'POST',
            'data' => (object) [
                'nom_complet' => 'Membre Test',
                'email' => 'membre@example.test',
                'mot_de_passe' => 'MotDePasseTest123!',
                'confirmation_mot_de_passe' => 'MotDePasseTest123!',
                'csrf_token' => 'incorrect',
            ],
        ];
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('inscription_csrf_token', str_repeat('a', 64));
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered);

        $controller->inscription();

        self::assertStringContainsString('Votre session a expiré', $rendered);
        self::assertSame(false, (new Utilisateurs($this->db))->eq('email', 'membre@example.test')->find()->isHydrated());
    }

    public function testInvalidEmailAndPasswordConfirmationAreRejected(): void
    {
        $request = (object) [
            'method' => 'POST',
            'data' => (object) [
                'nom_complet' => 'Membre Test',
                'email' => 'adresse-invalide',
                'mot_de_passe' => 'MotDePasseTest123!',
                'confirmation_mot_de_passe' => 'MotDePasseDifferent123!',
                'csrf_token' => str_repeat('c', 64),
            ],
        ];
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('inscription_csrf_token', str_repeat('c', 64));
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered);

        $controller->inscription();

        self::assertStringContainsString('Saisissez une adresse e-mail valide', $rendered);
        self::assertStringContainsString('Les deux mots de passe ne correspondent pas', $rendered);
        self::assertSame(0, $this->userCount());
    }

    public function testDuplicateEmailIsRejected(): void
    {
        $existingHash = password_hash('MotDePasseTest123!', PASSWORD_DEFAULT);
        self::assertIsString($existingHash);
        (new Utilisateurs($this->db))->inserer('Membre existant', 'membre@example.test', $existingHash);

        $request = (object) [
            'method' => 'POST',
            'data' => (object) [
                'nom_complet' => 'Autre Membre',
                'email' => 'membre@example.test',
                'mot_de_passe' => 'MotDePasseTest123!',
                'confirmation_mot_de_passe' => 'MotDePasseTest123!',
                'csrf_token' => str_repeat('d', 64),
            ],
        ];
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('inscription_csrf_token', str_repeat('d', 64));
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered);

        $controller->inscription();

        self::assertStringContainsString('Cette adresse e-mail ne peut pas être utilisée', $rendered);
        self::assertSame(1, $this->userCount());
    }

    public function testValidRegistrationStoresPasswordHashAndRedirects(): void
    {
        $password = 'MotDePasseTest123!';
        $request = (object) [
            'method' => 'POST',
            'data' => (object) [
                'nom_complet' => 'Membre Test',
                'email' => ' Membre@Example.Test ',
                'mot_de_passe' => $password,
                'confirmation_mot_de_passe' => $password,
                'csrf_token' => str_repeat('b', 64),
            ],
        ];
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('inscription_csrf_token', str_repeat('b', 64));
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered, true);

        $controller->inscription();

        $savedUser = (new Utilisateurs($this->db))->eq('email', 'membre@example.test')->find();
        self::assertTrue($savedUser->isHydrated());
        $savedData = $savedUser->getData();
        $passwordHash = (string) ($savedData['mot_de_passe_hash'] ?? '');
        self::assertNotSame($password, $passwordHash);
        self::assertTrue(password_verify($password, $passwordHash));
        self::assertSame(true, $session->get('inscription_success'));
        self::assertSame('', $rendered);
    }

    /**
     * @param object $request
     * @param string $rendered
     */
    private function createController(object $request, Session $session, string &$rendered, bool $expectRedirect = false, string $baseUrl = '/'): InscriptionController
    {
        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['write'])
            ->getMock();
        $response->method('write')->willReturnCallback(static function (string $html) use (&$rendered, $response): Response {
            $rendered = $html;
            return $response;
        });

        $appBuilder = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'response', 'redirect']);
        $app = $appBuilder->getMock();
        $app->method('get')->with('csp_nonce')->willReturn('test-csp-nonce');
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);
        if ($expectRedirect) {
            $app->expects(self::once())->method('redirect')->with('/inscription', 303);
        } else {
            $app->expects(self::never())->method('redirect');
        }

        return new InscriptionController($app, $this->db, $session, new Config(['app' => ['base_url' => $baseUrl]]));
    }

    private function userCount(): int
    {
        $statement = $this->db->query('SELECT COUNT(*) FROM utilisateurs');
        if ($statement === false) {
            self::fail('Unable to count test users.');
        }

        return (int) $statement->fetchColumn();
    }
}