<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class DashboardControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_dashboard_' . uniqid('', true) . '.sqlite';
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testDashboardShowsOnlyCurrentMembersObjectsAndLoans(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
        $db->exec("CREATE TABLE utilisateurs (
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
        $db->exec('CREATE TABLE objets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            proprietaire_id INTEGER NOT NULL,
            categorie_id INTEGER NOT NULL,
            titre TEXT NOT NULL,
            description TEXT,
            statut TEXT NOT NULL,
            supprime_le TEXT,
            supprime_par INTEGER,
            date_creation TEXT NOT NULL,
            date_modification TEXT NOT NULL
        )');
        $db->exec('CREATE TABLE prets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            objet_id INTEGER NOT NULL,
            emprunteur_id INTEGER NOT NULL,
            statut TEXT NOT NULL,
            date_emprunt TEXT NOT NULL,
            date_retour_prevue TEXT,
            date_retour_effective TEXT,
            notes TEXT,
            resultat_notification TEXT NULL,
            emprunteur_notification_lue INTEGER NOT NULL DEFAULT 1
        )');
        $db->exec("INSERT INTO utilisateurs (id, nom_complet, email, mot_de_passe_hash) VALUES
            (1, 'Membre Un', 'un@example.test', 'hash'),
            (2, 'Membre Deux', 'deux@example.test', 'hash')");
        $db->exec("INSERT INTO objets (proprietaire_id, categorie_id, titre, statut, date_creation, date_modification) VALUES
            (1, 1, 'Mon objet', 'DISPONIBLE', '2026-01-01', '2026-01-01'),
            (2, 1, 'Objet autre membre', 'DISPONIBLE', '2026-01-01', '2026-01-01'),
            (1, 1, 'Objet supprimé', 'DISPONIBLE', '2026-01-01', '2026-01-01')");
        $db->exec("UPDATE objets SET supprime_le = '2026-01-02' WHERE titre = 'Objet supprimé'");
        $db->exec("INSERT INTO prets (objet_id, emprunteur_id, statut, date_emprunt) VALUES
            (1, 1, 'EN_COURS', '2026-01-01'),
            (2, 2, 'EN_COURS', '2026-01-01')");

        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['write'])
            ->getMock();
        $rendered = '';
        $response->expects(self::once())
            ->method('write')
            ->with(self::callback(static function (string $html) use (&$rendered): bool {
                $rendered = $html;
                return true;
            }));

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response', 'request'])
            ->getMock();
        $app->method('response')->willReturn($response);
        $app->method('request')->willReturn((object) ['query' => new \stdClass()]);

        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('utilisateur_id', 1);
        $controller = new DashboardController($app, $db, $session, new Config([
            'app' => ['base_url' => '/'],
        ]));

        $controller->index();

        self::assertStringContainsString('Membre Un', $rendered);
        self::assertStringContainsString('Mon objet', $rendered);
        self::assertStringNotContainsString('Objet autre membre', $rendered);
        self::assertStringNotContainsString('Objet supprimé', $rendered);
        self::assertStringContainsString('<strong class="stat-value">1</strong>', $rendered);
    }

    public function testGuestDashboardShowsLoginFormAndCsrfToken(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['write'])
            ->getMock();
        $rendered = '';
        $response->method('write')->willReturnCallback(static function (string $html) use (&$rendered, $response): Response {
            $rendered = $html;
            return $response;
        });
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['response'])
            ->getMock();
        $app->method('get')->with('csp_nonce')->willReturn('test-csp-nonce');
        $app->method('response')->willReturn($response);
        $session = new Session(['start_session' => false, 'test_mode' => true]);

        (new DashboardController($app, $db, $session, new Config([
            'app' => ['base_url' => '/'],
        ])))->index();

        self::assertStringContainsString('action="/"', $rendered);
        self::assertStringContainsString('name="csrf_token"', $rendered);
        self::assertStringContainsString('name="email"', $rendered);
        self::assertStringContainsString('Se connecter', $rendered);
        self::assertStringContainsString('nonce="test-csp-nonce"', $rendered);
        self::assertMatchesRegularExpression('/name="csrf_token" value="[a-f0-9]{64}"/', $rendered);
    }
}
