<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/** ActiveRecord model for the utilisateurs table. */
class Utilisateurs extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo / mysqli connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'utilisateurs');
    }

    public function inserer(string $nomComplet, string $email, string $passwordHash): void
    {
        $this->copyFrom([
            'nom_complet' => $nomComplet,
            'email' => $email,
            'mot_de_passe_hash' => $passwordHash,
        ])->insert();
    }
}
