<?php

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = Pret::lister();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        $commande = Pret::trouver($id);

        if ($commande === null) {
            Flight::json(['erreur' => 'Commande introuvable'], 404);
            return;
        }

        Flight::json($commande, 200);
    }
}