<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateurs;
use flight\database\SimplePdo;
use flight\Engine;

class InscriptionController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function inscription(): void
    {
        $success = false;
        $request = $this->app->request();

        if (strtoupper((string) $request->method) === 'POST') {
            $data = $request->data;
            $nomComplet = trim((string) ($data->nom_complet ?? ''));
            $email = strtolower(trim((string) ($data->email ?? '')));
            $passwordHash = password_hash((string) ($data->mot_de_passe ?? ''), PASSWORD_DEFAULT);

            (new Utilisateurs($this->db))->inserer($nomComplet, $email, $passwordHash);
            $success = true;
        }

        ob_start();
        require dirname(__DIR__) . '/views/inscription.php';
        $html = ob_get_clean();
        if ($html !== false) {
            $this->app->response()->write($html);
        }
    }
}
