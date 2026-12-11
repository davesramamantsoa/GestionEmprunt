<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Emprunt;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use PHPUnit\Framework\TestCase;

class EmpruntTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var \flight\database\SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/gestion_emprunt_loan_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
        $this->db->exec("CREATE TABLE utilisateurs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom_complet TEXT NOT NULL
        )");
        $this->db->exec("INSERT INTO utilisateurs (id, nom_complet) VALUES
            (10, 'Proprietaire'), (20, 'Demandeur Un'), (21, 'Demandeur Deux')");
        $this->db->exec("CREATE TABLE objets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            proprietaire_id INTEGER NOT NULL,
            titre TEXT NOT NULL DEFAULT 'Objet test',
            statut TEXT NOT NULL DEFAULT 'DISPONIBLE',
            supprime_le TEXT,
            date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        $this->db->exec("CREATE TABLE prets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            objet_id INTEGER NOT NULL,
            emprunteur_id INTEGER NOT NULL,
            statut TEXT NOT NULL DEFAULT 'EN_ATTENTE' CHECK (statut IN ('EN_ATTENTE', 'EN_COURS', 'RENDU', 'ANNULE')),
            date_emprunt TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_retour_prevue TEXT,
            date_retour_effective TEXT,
            notes TEXT,
            resultat_notification TEXT NULL,
            emprunteur_notification_lue INTEGER NOT NULL DEFAULT 1
        )");
        $this->db->exec("INSERT INTO objets (id, proprietaire_id, statut) VALUES
            (1, 10, 'DISPONIBLE'), (2, 10, 'EMPRUNTE'), (3, 10, 'DISPONIBLE')");
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testOwnerCanAcceptOnePendingRequestAndOtherRequestsAreClosed(): void
    {
        $model = new Emprunt($this->db);

        self::assertTrue($model->emprunter(1, 20, '2026-12-20', 'Premier membre'));
        self::assertFalse($model->emprunter(1, 20, null, null));
        self::assertTrue($model->emprunter(1, 21, null, 'Deuxième membre'));
        self::assertCount(2, $model->demandesPourProprietaire(10));
        self::assertCount(0, $model->demandesPourProprietaire(999));

        $firstId = (int) $this->db->fetchField('SELECT id FROM prets WHERE emprunteur_id = 20');
        self::assertFalse($model->accepter($firstId, 999));
        self::assertTrue($model->accepter($firstId, 10));

        self::assertSame('EMPRUNTE', $this->db->fetchField('SELECT statut FROM objets WHERE id = 1'));
        self::assertSame('EN_COURS', $this->db->fetchField('SELECT statut FROM prets WHERE emprunteur_id = 20'));
        self::assertSame('ANNULE', $this->db->fetchField('SELECT statut FROM prets WHERE emprunteur_id = 21'));
        self::assertSame('ACCEPTEE', $this->db->fetchField('SELECT resultat_notification FROM prets WHERE emprunteur_id = 20'));
        self::assertSame('AUTRE_DEMANDE_ACCEPTEE', $this->db->fetchField('SELECT resultat_notification FROM prets WHERE emprunteur_id = 21'));
        self::assertSame(1, $model->nombreNotificationsPourUtilisateur(20));
        self::assertSame(1, $model->nombreNotificationsPourUtilisateur(21));
        self::assertCount(1, $model->notificationsPourEmprunteur(20));
        $model->marquerNotificationsLues(20);
        self::assertSame(0, $model->nombreNotificationsPourUtilisateur(20));
        self::assertFalse($model->accepter($firstId, 10));
    }

    public function testOwnerCanRefuseRequestAndObjectRemainsAvailable(): void
    {
        $model = new Emprunt($this->db);
        self::assertTrue($model->emprunter(3, 20, null, null));
        $requestId = (int) $this->db->fetchField('SELECT id FROM prets WHERE objet_id = 3');

        self::assertFalse($model->refuser($requestId, 999));
        self::assertTrue($model->refuser($requestId, 10));
        self::assertSame('ANNULE', $this->db->fetchField('SELECT statut FROM prets WHERE id = ?', [$requestId]));
        self::assertSame('REFUSEE', $this->db->fetchField('SELECT resultat_notification FROM prets WHERE id = ?', [$requestId]));
        self::assertSame(1, $model->nombreNotificationsPourUtilisateur(20));
        self::assertSame('DISPONIBLE', $this->db->fetchField('SELECT statut FROM objets WHERE id = 3'));
    }

    public function testUnavailableOrAlreadyBorrowedObjectCannotReceiveRequest(): void
    {
        $this->db->exec("INSERT INTO prets (objet_id, emprunteur_id, statut) VALUES (3, 12, 'EN_COURS')");
        $model = new Emprunt($this->db);

        self::assertFalse($model->emprunter(2, 20, null, null));
        self::assertFalse($model->emprunter(3, 21, null, null));
        self::assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM prets WHERE objet_id = 3'));
        self::assertSame('DISPONIBLE', $this->db->fetchField('SELECT statut FROM objets WHERE id = 3'));
    }

    public function testDashboardAlertCountsOnlyActiveOverdueLoansAndPendingRequests(): void
    {
        $this->db->exec("INSERT INTO prets (objet_id, emprunteur_id, statut, date_retour_prevue) VALUES
            (2, 20, 'EN_COURS', '2000-01-01'),
            (2, 21, 'EN_COURS', '2099-01-01'),
            (1, 20, 'EN_ATTENTE', NULL)");
        $model = new Emprunt($this->db);

        self::assertSame(1, $model->nombreRetardsPourEmprunteur(20));
        self::assertSame(0, $model->nombreRetardsPourEmprunteur(21));
        self::assertSame(1, $model->nombreDemandesEnAttentePourProprietaire(10));
        self::assertSame(0, $model->nombreDemandesEnAttentePourProprietaire(999));
        self::assertSame(1, $model->compterEmpruntsPourEmprunteur(20, 'EN_COURS', true));
    }
}
