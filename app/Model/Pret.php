<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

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
}
