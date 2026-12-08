<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * ActiveRecord model for the objets table.
 *
 * @property int $id
 * @property int $proprietaire_id
 * @property int $categorie_id
 * @property string $titre
 * @property string|null $description
 * @property string $statut
 * @property string|null $supprime_le
 * @property string $date_creation
 * @property string $date_modification
 */
class Objet extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    /**
     * @param SimplePdo $databaseConnection Database connection
     */
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'objets');
        $this->db = $databaseConnection;
    }

    public function ajouter(int $proprietaireId, int $categorieId, string $titre, ?string $description): void
    {
        $this->copyFrom([
            'proprietaire_id' => $proprietaireId,
            'categorie_id' => $categorieId,
            'titre' => $titre,
            'description' => $description,
        ])->insert();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function pourProprietaire(int $proprietaireId, ?string $statut, int $limit, int $offset): array
    {
        $sql = 'SELECT id, titre, statut, date_creation
                FROM objets WHERE proprietaire_id = ? AND supprime_le IS NULL';
        $params = [$proprietaireId];
        if ($statut !== null) {
            $sql .= ' AND statut = ?';
            $params[] = $statut;
        }
        $sql .= ' ORDER BY date_creation DESC, id DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    public function compterPourProprietaire(int $proprietaireId, ?string $statut): int
    {
        $sql = 'SELECT COUNT(*) FROM objets WHERE proprietaire_id = ? AND supprime_le IS NULL';
        $params = [$proprietaireId];
        if ($statut !== null) {
            $sql .= ' AND statut = ?';
            $params[] = $statut;
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }
}
