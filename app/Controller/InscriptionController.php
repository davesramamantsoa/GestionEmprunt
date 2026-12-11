<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateurs;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class InscriptionController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    public function inscription(): void
    {
        $request = $this->app->request();
        $success = $this->session->get('inscription_success') === true;
        $this->session->delete('inscription_success');

        $csrfToken = $this->session->get('inscription_csrf_token');
        if (!is_string($csrfToken) || strlen($csrfToken) !== 64) {
            $csrfToken = bin2hex(random_bytes(32));
            $this->session->set('inscription_csrf_token', $csrfToken);
        }

        $errors = [];
        $values = ['nom_complet' => '', 'email' => ''];
        $baseUrl = $this->config->baseUrl();
        $cspNonce = (string) $this->app->get('csp_nonce');

        if (strtoupper((string) $request->method) === 'POST') {
            $data = is_object($request->data ?? null) ? $request->data : new \stdClass();
            $nameInput = $data->nom_complet ?? null;
            $emailInput = $data->email ?? null;
            $passwordInput = $data->mot_de_passe ?? null;
            $confirmationInput = $data->confirmation_mot_de_passe ?? null;
            $submittedToken = $data->csrf_token ?? null;

            $nomComplet = is_string($nameInput) ? trim($nameInput) : '';
            $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
            $password = is_string($passwordInput) ? $passwordInput : '';
            $confirmation = is_string($confirmationInput) ? $confirmationInput : '';
            $values = ['nom_complet' => $nomComplet, 'email' => $email];

            if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
                $errors[] = 'Votre session a expiré. Rechargez la page et réessayez.';
            }

            $nameLength = preg_match_all('/./us', $nomComplet);
            if ($nameLength === false || $nameLength < 2 || $nameLength > 120) {
                $errors[] = 'Le nom complet doit contenir entre 2 et 120 caractères.';
            }

            if (strlen($email) > 180 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'Saisissez une adresse e-mail valide (180 caractères maximum).';
            }

            if (strlen($password) < 12) {
                $errors[] = 'Le mot de passe doit contenir au moins 12 caractères.';
            } elseif (strlen($password) > 1024) {
                $errors[] = 'Le mot de passe est trop long.';
            }

            if ($password !== $confirmation) {
                $errors[] = 'Les deux mots de passe ne correspondent pas.';
            }

            if ($errors === []) {
                $existingUser = (new Utilisateurs($this->db))->eq('email', $email)->find();
                if ($existingUser->isHydrated()) {
                    $errors[] = 'Cette adresse e-mail ne peut pas être utilisée. Vérifiez-la ou choisissez-en une autre.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    (new Utilisateurs($this->db))->inserer($nomComplet, $email, $passwordHash);
                    $this->session->delete('inscription_csrf_token');
                    $this->session->set('inscription_success', true);
                    $this->app->redirect('/inscription', 303);
                    return;
                }
            }
        }

        ob_start();
        require dirname(__DIR__) . '/views/inscription.php';
        $html = ob_get_clean();
        if ($html !== false) {
            $this->app->response()->write($html);
        }
    }
}
