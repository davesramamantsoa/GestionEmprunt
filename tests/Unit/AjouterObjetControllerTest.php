<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AjouterObjetController;
use App\Model\Objet;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class AjouterObjetControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var \flight\database\SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_objet_' . uniqid('', true) . '.sqlite';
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
        $this->db->exec("CREATE TABLE categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom TEXT NOT NULL UNIQUE,
            est_active INTEGER NOT NULL DEFAULT 1,
            date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        $this->db->exec("CREATE TABLE objets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            proprietaire_id INTEGER NOT NULL,
            categorie_id INTEGER NOT NULL,
            titre TEXT NOT NULL,
            description TEXT,
            statut TEXT NOT NULL DEFAULT 'DISPONIBLE',
            supprime_le TEXT,
            supprime_par INTEGER,
            date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        $this->db->exec("CREATE TABLE prets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            objet_id INTEGER NOT NULL,
            emprunteur_id INTEGER NOT NULL,
            statut TEXT NOT NULL,
            date_emprunt TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_retour_prevue TEXT,
            date_retour_effective TEXT,
            notes TEXT,
            resultat_notification TEXT NULL,
            emprunteur_notification_lue INTEGER NOT NULL DEFAULT 1
        )");
        $this->db->exec("INSERT INTO utilisateurs (id, nom_complet, email, mot_de_passe_hash)
            VALUES (1, 'Membre Test', 'membre@example.test', 'hash')");
        $this->db->exec("INSERT INTO categories (id, nom, est_active) VALUES
            (1, 'Bricolage', 1), (2, 'Inactive', 0)");
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testGetShowsFormWithOnlyActiveCategories(): void
    {
        $session = $this->authenticatedSession();
        $request = (object) ['method' => 'GET', 'data' => new \stdClass()];
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered, false);

        $controller->form();

        self::assertStringContainsString('name="csrf_token"', $rendered);
        self::assertStringContainsString('Bricolage', $rendered);
        self::assertStringNotContainsString('Inactive', $rendered);
        self::assertStringNotContainsString('Administration', $rendered);
        self::assertSame(64, strlen((string) $session->get('ajouter_objet_csrf_token')));
    }

    public function testAdminSeesAdministrationLinkInNavbar(): void
    {
        $this->db->exec("UPDATE utilisateurs SET role = 'ADMIN' WHERE id = 1");
        $session = $this->authenticatedSession();
        $request = (object) ['method' => 'GET', 'data' => new \stdClass()];
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered, false);

        $controller->form();

        self::assertStringContainsString('Administration', $rendered);
    }

    public function testPostCreatesObjectForSessionMemberAndRedirects(): void
    {
        $token = str_repeat('a', 64);
        $session = $this->authenticatedSession($token);
        $request = (object) [
            'method' => 'POST',
            'data' => (object) [
                'csrf_token' => $token,
                'titre' => 'Perceuse',
                'description' => 'En bon état',
                'categorie_id' => '1',
                'proprietaire_id' => '999',
            ],
        ];
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered, true);

        $controller->form();

        $object = (new Objet($this->db))->eq('titre', 'Perceuse')->find();
        self::assertTrue($object->isHydrated());
        $objectData = $object->getData();
        self::assertSame(1, (int) ($objectData['proprietaire_id'] ?? 0));
        self::assertSame(1, (int) ($objectData['categorie_id'] ?? 0));
        self::assertSame('En bon état', $objectData['description'] ?? null);
        self::assertSame(true, $session->get('objet_success'));
    }

    private function authenticatedSession(?string $csrfToken = null): Session
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('utilisateur_id', 1);
        if ($csrfToken !== null) {
            $session->set('ajouter_objet_csrf_token', $csrfToken);
        }
        return $session;
    }

    /**
     * @param object $request
     */
    private function createController(object $request, Session $session, string &$rendered, bool $expectRedirect): AjouterObjetController
    {
        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['write'])
            ->getMock();
        $response->method('write')->willReturnCallback(static function (string $html) use (&$rendered, $response): Response {
            $rendered = $html;
            return $response;
        });

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);
        if ($expectRedirect) {
            $app->expects(self::once())->method('redirect')->with('/ajouterobjet', 303);
        } else {
            $app->expects(self::never())->method('redirect');
        }

        return new AjouterObjetController($app, $this->db, $session, new Config([
            'app' => ['base_url' => '/'],
        ]));
    }
}
