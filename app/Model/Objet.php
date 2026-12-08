<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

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
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'objets');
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
}
