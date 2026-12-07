<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateurs;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class LoginController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function login(): void
    {
        $request = $this->app->request();
        $data = is_object($request->data ?? null) ? $request->data : new \stdClass();
        $emailInput = $data->email ?? null;
        $passwordInput = $data->mot_de_passe ?? null;
        $submittedToken = $data->csrf_token ?? null;
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $sessionToken = $this->session->get('login_csrf_token');

        if (!is_string($sessionToken) || !is_string($submittedToken) || !hash_equals($sessionToken, $submittedToken)) {
            $this->session->set('login_error', 'Votre session a expiré. Rechargez la page et réessayez.');
            $this->session->set('login_email', $email);
            $this->app->redirect('/', 303);
            return;
        }

        $userRecord = (new Utilisateurs($this->db))->eq('email', $email)->find();
        $userData = $userRecord->isHydrated() ? $userRecord->getData() : [];
        $passwordHash = (string) ($userData['mot_de_passe_hash'] ?? '');

        if ($passwordHash === '' || !password_verify($password, $passwordHash)) {
            $this->session->set('login_error', 'Adresse e-mail ou mot de passe incorrect.');
            $this->session->set('login_email', $email);
            $this->app->redirect('/', 303);
            return;
        }

        $userId = filter_var($userData['id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($userId) || $userId < 1) {
            $this->session->set('login_error', 'Adresse e-mail ou mot de passe incorrect.');
            $this->session->set('login_email', $email);
            $this->app->redirect('/', 303);
            return;
        }

        $this->session->regenerate(true);
        $this->session->delete('login_csrf_token');
        $this->session->delete('login_error');
        $this->session->delete('login_email');
        $this->session->set('utilisateur_id', $userId);
        $this->app->redirect('/', 303);
    }
}