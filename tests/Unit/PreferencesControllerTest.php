<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PreferencesController;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class PreferencesControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var \flight\database\SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_preferences_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config(['database' => [
            'driver' => 'sqlite', 'file_path' => $this->dbPath,
        ]]));
        $this->db->exec("CREATE TABLE utilisateurs (
            id INTEGER PRIMARY KEY, nom_complet TEXT, email TEXT, mot_de_passe_hash TEXT,
            role TEXT, langue TEXT, notifications_active INTEGER, date_modification TEXT
        )");
        $this->db->exec("INSERT INTO utilisateurs VALUES (1, 'Membre', 'member@example.test', 'hash', 'MEMBRE', 'fr', 1, CURRENT_TIMESTAMP)");
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testPreferencesArePersistedForTheAccount(): void
    {
        $token = str_repeat('p', 64);
        $session = new Session(['start_session' => false, 'test_mode' => true]);
        $session->set('utilisateur_id', 1);
        $session->set('preferences_csrf', $token);
        $request = (object) [
            'method' => 'POST',
            'data' => (object) ['csrf_token' => $token, 'langue' => 'en', 'notifications_active' => '0'],
        ];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects(self::once())->method('render')->with('preferences', self::callback(
            static function (array $data): bool {
                return $data['language'] === 'en' && $data['notifications'] === 0;
            }
        ));
        $app->expects(self::never())->method('redirect');

        (new PreferencesController($app, $this->db, $session, new Config(['app' => ['base_url' => '/']])))
            ->index();

        self::assertSame('en', $this->db->fetchField('SELECT langue FROM utilisateurs WHERE id = 1'));
        self::assertSame(0, (int) $this->db->fetchField('SELECT notifications_active FROM utilisateurs WHERE id = 1'));
    }
}
