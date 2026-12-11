<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CorbeilleController;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class CorbeilleControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var \flight\database\SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_trash_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config(['database' => [
            'driver' => 'sqlite', 'file_path' => $this->dbPath,
        ]]));
        $this->db->exec("CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY, nom_complet TEXT, role TEXT)");
        $this->db->exec("INSERT INTO utilisateurs VALUES (1, 'Membre', 'MEMBRE')");
        $this->db->exec("CREATE TABLE objets (
            id INTEGER PRIMARY KEY, proprietaire_id INTEGER, titre TEXT, statut TEXT,
            supprime_le TEXT, supprime_par INTEGER, date_modification TEXT
        )");
        $this->db->exec("INSERT INTO objets VALUES (2, 1, 'Vélo', 'DISPONIBLE', NULL, NULL, CURRENT_TIMESTAMP)");
        $this->db->exec('CREATE TABLE prets (id INTEGER PRIMARY KEY, objet_id INTEGER, statut TEXT)');
        $this->db->exec('CREATE TABLE journal_actions (
            id INTEGER PRIMARY KEY AUTOINCREMENT, utilisateur_id INTEGER, action TEXT,
            objet_id INTEGER, details TEXT, date_action TEXT DEFAULT CURRENT_TIMESTAMP
        )');
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testOwnerCanSoftDeleteAndRestoreObjectWithAuditEntries(): void
    {
        $token = str_repeat('c', 64);
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('utilisateur_id', 1);
        $session->set('corbeille_csrf', $token);
        $app = $this->app((object) ['data' => (object) ['csrf_token' => $token]]);
        $controller = new CorbeilleController($app, $this->db, $session, new Config(['app' => ['base_url' => '/']]));

        $controller->supprimer('2');
        self::assertNotFalse($this->db->fetchField('SELECT supprime_le FROM objets WHERE id = 2'));
        self::assertSame('OBJET_SUPPRIME', $this->db->fetchField('SELECT action FROM journal_actions'));

        $controller->restaurer('2');
        self::assertNull($this->db->fetchField('SELECT supprime_le FROM objets WHERE id = 2'));
        self::assertSame(2, (int) $this->db->fetchField('SELECT COUNT(*) FROM journal_actions'));
    }

    private function app(object $request): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::exactly(2))->method('redirect')->with(
            self::callback(static function (string $url): bool { return in_array($url, ['/', '/corbeille'], true); }),
            303
        );
        $app->expects(self::never())->method('halt');
        return $app;
    }
}
