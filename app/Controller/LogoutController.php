<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;

class LogoutController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function logout(): void
    {
        $request = $this->app->request();
        $data = is_object($request->data ?? null) ? $request->data : new \stdClass();
        $submittedToken = $data->csrf_token ?? null;
        $sessionToken = $this->session->get('login_csrf_token');

        if (is_string($sessionToken) && is_string($submittedToken) && hash_equals($sessionToken, $submittedToken)) {
            $this->session->clear();
            $this->session->regenerate(true);
        }

        $this->app->redirect('/', 303);
    }
}