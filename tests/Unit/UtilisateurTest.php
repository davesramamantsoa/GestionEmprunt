<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Utilisateurs;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use PHPUnit\Framework\TestCase;

class UtilisateurTest extends TestCase
{
    /** @var string */
    private $dbPath;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_user_' . uniqid('', true) . '.sqlite';
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testRegisterStoresHashAndCanFindEmail(): void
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

        $hash = password_hash('un-mot-de-passe-test', PASSWORD_DEFAULT);
        self::assertIsString($hash);

        $user = new Utilisateurs($db);
        $user->inserer('Membre Test', 'membre@example.test', $hash);

        $savedUser = (new Utilisateurs($db))->eq('email', 'membre@example.test')->find();
        self::assertTrue($savedUser->isHydrated());
        self::assertSame(false, (new Utilisateurs($db))->eq('email', 'absent@example.test')->find()->isHydrated());
        $savedData = $savedUser->getData();
        self::assertTrue(password_verify('un-mot-de-passe-test', (string) ($savedData['mot_de_passe_hash'] ?? '')));
    }
}
