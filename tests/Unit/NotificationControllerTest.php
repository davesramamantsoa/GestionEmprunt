<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\NotificationController;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class NotificationControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var \flight\database\SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_notifications_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
        $this->db->exec("CREATE TABLE utilisateurs (
            id INTEGER PRIMARY KEY,
            nom_complet TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'MEMBRE'
        )");
        $this->db->exec('CREATE TABLE objets (
            id INTEGER PRIMARY KEY,
            proprietaire_id INTEGER NOT NULL,
            titre TEXT NOT NULL,
            statut TEXT NOT NULL,
            supprime_le TEXT,
            date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');
        $this->db->exec("CREATE TABLE prets (
            id INTEGER PRIMARY KEY,
            objet_id INTEGER NOT NULL,
            emprunteur_id INTEGER NOT NULL,
            statut TEXT NOT NULL CHECK (statut IN ('EN_ATTENTE', 'EN_COURS', 'RENDU', 'ANNULE')),
            date_emprunt TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_retour_prevue TEXT,
            date_retour_effective TEXT,
            notes TEXT,
            resultat_notification TEXT NULL,
            emprunteur_notification_lue INTEGER NOT NULL DEFAULT 1
        )");
        $this->db->exec("INSERT INTO utilisateurs (id, nom_complet, role) VALUES
            (10, 'Propriétaire', 'ADMIN'), (20, 'Demandeur', 'MEMBRE')");
        $this->db->exec("INSERT INTO objets (id, proprietaire_id, titre, statut) VALUES
            (1, 10, 'Vélo bleu', 'DISPONIBLE'),
            (2, 11, 'Caméra', 'DISPONIBLE')");
        $this->db->exec("INSERT INTO prets (id, objet_id, emprunteur_id, statut, date_emprunt, notes) VALUES
            (1, 1, 20, 'EN_ATTENTE', '2026-12-08 10:00:00', 'Pour le week-end'),
            (2, 2, 20, 'EN_ATTENTE', '2026-12-08 10:00:00', NULL)");
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testOwnerSeesOnlyRequestsForTheirObjects(): void
    {
        $session = $this->ownerSession();
        $rendered = '';
        $controller = $this->createController((object) ['data' => new \stdClass()], $session, $rendered, false);

        $controller->index();

        self::assertStringContainsString('Vélo bleu', $rendered);
        self::assertStringContainsString('Demandeur', $rendered);
        self::assertStringNotContainsString('Caméra', $rendered);
        self::assertStringContainsString('Administration', $rendered);
        self::assertStringContainsString('name="decision" value="accepter"', $rendered);
        self::assertStringContainsString('name="decision" value="refuser"', $rendered);
    }

    public function testOwnerCanAcceptRequestFromNotification(): void
    {
        $token = str_repeat('n', 64);
        $session = $this->ownerSession($token);
        $request = (object) ['data' => (object) [
            'csrf_token' => $token,
            'decision' => 'accepter',
        ]];
        $rendered = '';
        $controller = $this->createController($request, $session, $rendered, true);

        $controller->traiter('1');

        self::assertSame('EN_COURS', $this->db->fetchField('SELECT statut FROM prets WHERE id = 1'));
        self::assertSame('EMPRUNTE', $this->db->fetchField('SELECT statut FROM objets WHERE id = 1'));
        self::assertSame('La demande est acceptée; les autres demandes pour cet objet sont annulées.', $session->get('notification_message'));
    }

    private function ownerSession(?string $token = null): Session
    {
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('utilisateur_id', 10);
        $session->set('login_csrf_token', str_repeat('l', 64));
        if ($token !== null) {
            $session->set('notification_csrf_token', $token);
        }
        return $session;
    }

    /**
     * @param object $request
     */
    private function createController(object $request, Session $session, string &$rendered, bool $expectRedirect): NotificationController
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
            $app->expects(self::once())->method('redirect')->with('/notifications', 303);
        } else {
            $app->expects(self::never())->method('redirect');
        }

        return new NotificationController($app, $this->db, $session, new Config([
            'app' => ['base_url' => '/'],
        ]));
    }
}
