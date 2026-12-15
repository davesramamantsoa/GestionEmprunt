<?php

namespace App\Api\V1;

use App\Api\Reponse;
use App\Model\Pret;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = Pret::lister();
        Reponse::ok($liste);
    }

    public static function lire(string $id): void
    {
        if (ctype_digit($id) === false) {
            Reponse::erreur('Identifiant invalide', 400);
            return;
        }

        $pret = Pret::trouver((int) $id);

        if ($pret === null) {
            Reponse::erreur('Ressource introuvable', 404);
            return;
        }

        Reponse::ok($pret, 200);
    }
}