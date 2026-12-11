<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use Throwable;

/** ActiveRecord model for loan requests and owner decisions in the prets table. */
class Emprunt extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'prets');
        $this->db = $databaseConnection;
    }

    /**
     * Create a pending request only while the object is available.
     * Returns false when the object is unavailable or the member already has
     * a pending or active request for it.
     */
    public function emprunter(
        int $objetId,
        int $emprunteurId,
        ?string $dateRetourPrevue,
        ?string $notes
    ): bool {
        $this->db->beginTransaction();

        try {
            $insert = $this->db->prepare(
                "INSERT INTO prets (objet_id, emprunteur_id, statut, date_retour_prevue, notes)
                 SELECT ?, ?, 'EN_ATTENTE', ?, ?
                 FROM objets o
                 WHERE o.id = ?
                   AND o.statut = 'DISPONIBLE'
                   AND o.supprime_le IS NULL
                   AND NOT EXISTS (
                       SELECT 1 FROM prets p
                       WHERE p.objet_id = o.id AND p.statut = 'EN_COURS'
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM prets p
                       WHERE p.objet_id = o.id
                         AND p.emprunteur_id = ?
                         AND p.statut IN ('EN_ATTENTE', 'EN_COURS')
                   )"
            );
            $insert->execute([
                $objetId,
                $emprunteurId,
                $dateRetourPrevue,
                $notes,
                $objetId,
                $emprunteurId,
            ]);

            if ($insert->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function demandesPourProprietaire(int $proprietaireId): array
    {
        $statement = $this->db->prepare(
            "SELECT p.id, p.objet_id, p.emprunteur_id, p.date_emprunt,
                    p.date_retour_prevue, p.notes,
                    o.titre AS objet_titre, u.nom_complet AS emprunteur_nom
             FROM prets p
             INNER JOIN objets o ON o.id = p.objet_id
             INNER JOIN utilisateurs u ON u.id = p.emprunteur_id
             WHERE o.proprietaire_id = ?
               AND p.statut = 'EN_ATTENTE'
               AND o.supprime_le IS NULL
             ORDER BY p.date_emprunt DESC, p.id DESC"
        );
        $statement->execute([$proprietaireId]);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function notificationsPourEmprunteur(int $emprunteurId): array
    {
        $statement = $this->db->prepare(
            "SELECT p.id, p.objet_id, p.resultat_notification, p.date_emprunt,
                    o.titre AS objet_titre
             FROM prets p
             INNER JOIN objets o ON o.id = p.objet_id
             WHERE p.emprunteur_id = ?
               AND p.resultat_notification IS NOT NULL
               AND p.emprunteur_notification_lue = 0
             ORDER BY p.date_emprunt DESC, p.id DESC"
        );
        $statement->execute([$emprunteurId]);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    public function marquerNotificationsLues(int $emprunteurId): void
    {
        $statement = $this->db->prepare(
            'UPDATE prets SET emprunteur_notification_lue = 1
             WHERE emprunteur_id = ? AND resultat_notification IS NOT NULL
               AND emprunteur_notification_lue = 0'
        );
        $statement->execute([$emprunteurId]);
    }

    public function nombreNotificationsPourUtilisateur(int $utilisateurId): int
    {
        $statement = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*)
                 FROM prets p INNER JOIN objets o ON o.id = p.objet_id
                 WHERE o.proprietaire_id = ? AND p.statut = 'EN_ATTENTE'
                   AND o.supprime_le IS NULL)
                +
                (SELECT COUNT(*) FROM prets p
                 WHERE p.emprunteur_id = ?
                   AND p.resultat_notification IS NOT NULL
                   AND p.emprunteur_notification_lue = 0)"
        );
        $statement->execute([$utilisateurId, $utilisateurId]);
        return (int) $statement->fetchColumn();
    }

    public function nombreRetardsPourEmprunteur(int $emprunteurId): int
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*) FROM prets
             WHERE emprunteur_id = ? AND statut = 'EN_COURS'
               AND date_retour_prevue IS NOT NULL AND date(date_retour_prevue) < CURRENT_DATE"
        );
        $statement->execute([$emprunteurId]);
        return (int) $statement->fetchColumn();
    }

    public function nombreDemandesEnAttentePourProprietaire(int $proprietaireId): int
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*) FROM prets p INNER JOIN objets o ON o.id = p.objet_id
             WHERE o.proprietaire_id = ? AND o.supprime_le IS NULL AND p.statut = 'EN_ATTENTE'"
        );
        $statement->execute([$proprietaireId]);
        return (int) $statement->fetchColumn();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function empruntsPourEmprunteur(
        int $emprunteurId,
        ?string $statut,
        int $limit,
        int $offset,
        bool $retardsSeulement = false
    ): array {
        $sql = "SELECT p.id, p.statut, p.date_emprunt, p.date_retour_prevue,
                       o.titre AS objet_titre, u.nom_complet AS proprietaire_nom
                FROM prets p
                INNER JOIN objets o ON o.id = p.objet_id
                INNER JOIN utilisateurs u ON u.id = o.proprietaire_id
                WHERE p.emprunteur_id = ?";
        $params = [$emprunteurId];
        if ($statut !== null) {
            $sql .= ' AND p.statut = ?';
            $params[] = $statut;
        }
        if ($retardsSeulement) {
            $sql .= " AND p.statut = 'EN_COURS' AND p.date_retour_prevue IS NOT NULL
                      AND date(p.date_retour_prevue) < CURRENT_DATE";
        }
        $sql .= ' ORDER BY p.date_emprunt DESC, p.id DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    public function compterEmpruntsPourEmprunteur(int $emprunteurId, ?string $statut, bool $retardsSeulement = false): int
    {
        $sql = 'SELECT COUNT(*) FROM prets WHERE emprunteur_id = ?';
        $params = [$emprunteurId];
        if ($statut !== null) {
            $sql .= ' AND statut = ?';
            $params[] = $statut;
        }
        if ($retardsSeulement) {
            $sql .= " AND statut = 'EN_COURS' AND date_retour_prevue IS NOT NULL
                      AND date(date_retour_prevue) < CURRENT_DATE";
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    public function accepter(int $demandeId, int $proprietaireId): bool
    {
        $this->db->beginTransaction();

        try {
            $lookup = $this->db->prepare(
                "SELECT p.objet_id
                 FROM prets p
                 INNER JOIN objets o ON o.id = p.objet_id
                 WHERE p.id = ? AND p.statut = 'EN_ATTENTE'
                   AND o.proprietaire_id = ? AND o.supprime_le IS NULL"
            );
            $lookup->execute([$demandeId, $proprietaireId]);
            $objetId = $lookup->fetchColumn();
            if ($objetId === false) {
                $this->db->rollBack();
                return false;
            }
            $objetId = (int) $objetId;

            $existingActiveLoan = $this->db->prepare(
                "SELECT id FROM prets WHERE objet_id = ? AND statut = 'EN_COURS' LIMIT 1"
            );
            $existingActiveLoan->execute([$objetId]);
            if ($existingActiveLoan->fetchColumn() !== false) {
                $this->db->rollBack();
                return false;
            }

            $claim = $this->db->prepare(
                "UPDATE objets SET statut = 'EMPRUNTE', date_modification = CURRENT_TIMESTAMP
                 WHERE id = ? AND statut = 'DISPONIBLE' AND supprime_le IS NULL"
            );
            $claim->execute([$objetId]);
            if ($claim->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $accept = $this->db->prepare(
                "UPDATE prets
                 SET statut = 'EN_COURS', resultat_notification = 'ACCEPTEE', emprunteur_notification_lue = 0
                 WHERE id = ? AND objet_id = ? AND statut = 'EN_ATTENTE'"
            );
            $accept->execute([$demandeId, $objetId]);
            if ($accept->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $closeOthers = $this->db->prepare(
                "UPDATE prets
                 SET statut = 'ANNULE', resultat_notification = 'AUTRE_DEMANDE_ACCEPTEE', emprunteur_notification_lue = 0
                 WHERE objet_id = ? AND id <> ? AND statut = 'EN_ATTENTE'"
            );
            $closeOthers->execute([$objetId, $demandeId]);

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function refuser(int $demandeId, int $proprietaireId): bool
    {
        $statement = $this->db->prepare(
            "UPDATE prets
             SET statut = 'ANNULE', resultat_notification = 'REFUSEE', emprunteur_notification_lue = 0
             WHERE id = ? AND statut = 'EN_ATTENTE'
               AND EXISTS (
                   SELECT 1 FROM objets o
                   WHERE o.id = prets.objet_id
                     AND o.proprietaire_id = ?
                     AND o.supprime_le IS NULL
               )"
        );
        $statement->execute([$demandeId, $proprietaireId]);
        return $statement->rowCount() === 1;
    }
}
