<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use Flight;
use PDO;

/**
 * ActiveRecord model for the prets table.
 *
 * @property int $id
 * @property int $objet_id
 * @property int $emprunteur_id
 * @property string $statut
 * @property string $date_emprunt
 * @property string|null $date_retour_prevue
 * @property string|null $date_retour_effective
 * @property string|null $notes
 */
class Pret extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'prets');
    }

    public static function lister(): array{
             $pdo = Flight::db();
        return $pdo->query('SELECT * FROM prets ORDER BY id')
                   ->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function trouver(int $id): ?array
    {
              // TODO : requête préparée, retourne null si absent
        $pdo = Flight::db();
        $stmt = $pdo->prepare('SELECT * FROM prets WHERE id = ?');
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result !== false ? $result : null;
      
    }

    public static function creer(array $data): int
    {
        // TODO : INSERT, retourne l'id créé
        $pdo = Flight::db();
        $stmt = $pdo->prepare('INSERT INTO prets (objet_id, emprunteur_id, statut, date_emprunt, date_retour_prevue, date_retour_effective, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $data['objet_id'],
            $data['emprunteur_id'],
            $data['statut'],
            $data['date_emprunt'],
            $data['date_retour_prevue'],
            $data['date_retour_effective'],
            $data['notes']
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function modifier(int $id, array $data): bool
    {
        // TODO : UPDATE, retourne false si aucune ligne modifiée
        $pdo = Flight::db();
        $stmt = $pdo->prepare('UPDATE prets SET objet_id = ?, emprunteur_id = ?, statut = ?, date_emprunt = ?, date_retour_prevue = ?,  date_retour_effective = ?, notes = ? WHERE id = ?');
        $stmt->execute([
            $data['objet_id'],
            $data['emprunteur_id'],
            $data['statut'],
            $data['date_emprunt'],
            $data['date_retour_prevue'],
            $data['date_retour_effective'],
            $data['notes'],
            $id
        ]); 
        if ($stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }

    public static function supprimer(int $id): bool
    {
        // TODO : DELETE
        $pdo = Flight::db();
        $stmt = $pdo->prepare('DELETE FROM prets WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }
}
