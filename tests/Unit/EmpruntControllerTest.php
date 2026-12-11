<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\EmpruntController;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class EmpruntControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var \flight\database\SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_borrow_form_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
        $this->db->exec("CREATE TABLE utilisateurs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom_complet TEXT NOT NULL,
            email TEXT NOT NULL,
            mot_de_passe_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'MEMBRE'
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
            statut TEXT NOT NULL DEFAULT 'EN_COURS',
            date_emprunt TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_retour_prevue TEXT,
            date_retour_effective TEXT,
            notes TEXT,
            resultat_notification TEXT NULL,
            emprunteur_notification_lue INTEGER NOT NULL DEFAULT 1
        )");
        $this->db->exec("INSERT INTO utilisateurs (id, nom_complet, email, mot_de_passe_hash)
            VALUES (1, 'Membre Test', 'membre@example.test', 'hash')");
        $this->db->exec("INSERT INTO objets (id, proprietaire_id, categorie_id, titre, statut) VALUES
            (1, 2, 1, 'Vélo', 'DISPONIBLE'),
            (2, 2, 1, 'Perceuse', 'EMPRUNTE'),
            (3, 2, 1, 'Objet supprimé', 'DISPONIBLE')");
        $this->db->exec("UPDATE objets SET supprime_le = '2026-12-08' WHERE id = 3");
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testGetShowsOnlyAvailableObjects(): void
    {
        $session = $this->memberSession();
        $request = (object) ['method' => 'GET', 'data' => new \stdClass()];
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered, false);

        $controller->index();

        self::assertStringContainsString('name="csrf_token"', $rendered);
        self::assertStringContainsString('Vélo', $rendered);
        self::assertStringNotContainsString('Perceuse', $rendered);
        self::assertStringNotContainsString('Objet supprimé', $rendered);
        self::assertStringNotContainsString('Administration', $rendered);
    }

    public function testAdminSeesAdministrationLinkInNavbar(): void
    {
        $this->db->exec("UPDATE utilisateurs SET role = 'ADMIN' WHERE id = 1");
        $session = $this->memberSession();
        $request = (object) ['method' => 'GET', 'data' => new \stdClass()];
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered, false);

        $controller->index();

        self::assertStringContainsString('Administration', $rendered);
    }

    public function testPostRecordsLoanForLoggedInMember(): void
    {
        $token = str_repeat('a', 64);
        $session = $this->memberSession($token);
        $request = (object) [
            'method' => 'POST',
            'data' => (object) [
                'csrf_token' => $token,
                'objet_id' => '1',
                'date_retour_prevue' => '2026-12-20',
                'notes' => 'Merci',
                'emprunteur_id' => '999',
            ],
        ];
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered, true);

        $controller->index();

        $loan = $this->db->fetchRow('SELECT objet_id, emprunteur_id, statut FROM prets WHERE objet_id = ?', [1]);
        self::assertNotNull($loan);
        self::assertSame(1, (int) $loan['emprunteur_id']);
        self::assertSame('EN_ATTENTE', $loan['statut']);
        self::assertSame('DISPONIBLE', $this->db->fetchField('SELECT statut FROM objets WHERE id = ?', [1]));
        self::assertSame(true, $session->get('emprunt_success'));
    }

    private function memberSession(?string $token = null): Session
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('utilisateur_id', 1);
        $session->set('login_csrf_token', str_repeat('b', 64));
        if ($token !== null) {
            $session->set('emprunt_csrf_token', $token);
        }
        return $session;
    }

    /**
     * @param object $request
     */
    private function createController(object $request, Session $session, string &$rendered, bool $expectRedirect): EmpruntController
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
            $app->expects(self::once())->method('redirect')->with('/emprunt', 303);
        } else {
            $app->expects(self::never())->method('redirect');
        }

        return new EmpruntController($app, $this->db, $session, new Config([
            'app' => ['base_url' => '/'],
        ]));
    }
}
