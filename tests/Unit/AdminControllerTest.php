<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminController;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AdminControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_admin_' . uniqid('', true) . '.sqlite';
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testIndexRendersAdminDashboardForAdminRole(): void
    {
        $config = new Config([
            'app' => ['base_url' => '/gestion/'],
            'database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath],
        ]);
        $db = DatabaseFactory::create($config);
        $db->exec("CREATE TABLE utilisateurs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom_complet TEXT NOT NULL,
            email TEXT NOT NULL,
            mot_de_passe_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'MEMBRE'
        )");
        $db->exec("INSERT INTO utilisateurs (id, nom_complet, email, mot_de_passe_hash, role)
            VALUES (1, 'Admin', 'admin@example.test', 'hash', 'ADMIN')");

        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('utilisateur_id', 1);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'halt'])
            ->getMock();
        $app->expects(self::once())
            ->method('render')
            ->with('admin', self::callback(static function (array $data): bool {
                return ($data['page'] ?? null) === 'admin'
                    && ($data['base_url'] ?? null) === '/gestion/';
            }));
        $app->expects(self::never())->method('redirect');
        $app->expects(self::never())->method('halt');

        (new AdminController($app, $db, $session, $config))->index();
    }
}
