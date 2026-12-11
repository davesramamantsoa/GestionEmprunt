<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateurs;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class PreferencesController
{
    /** @var Engine */
    private $app;
    /** @var SimplePdo */
    private $db;
    /** @var Session */
    private $session;
    /** @var Config */
    private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    public function index(): void
    {
        $id = filter_var($this->session->get('utilisateur_id'), FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            $this->app->redirect($this->config->baseUrl(), 303);
            return;
        }
        $record = (new Utilisateurs($this->db))->find($id);
        if (!$record->isHydrated()) {
            $this->app->redirect($this->config->baseUrl(), 303);
            return;
        }
        $csrf = $this->token();
        $message = '';
        $request = $this->app->request();
        if (strtoupper((string) $request->method) === 'POST') {
            $data = is_object($request->data ?? null) ? $request->data : new \stdClass();
            $submitted = $data->csrf_token ?? null;
            $language = $data->langue ?? null;
            $notifications = $data->notifications_active ?? null;
            if (!is_string($submitted) || !hash_equals($csrf, $submitted)) {
                $message = 'Le formulaire a expiré. Rechargez la page.';
            } elseif (!is_string($language) || !in_array($language, ['fr', 'en'], true)
                || !in_array($notifications, ['0', '1', 0, 1], true)) {
                $message = 'Choisissez une langue et un état de notification valides.';
            } else {
                $update = $this->db->prepare(
                    'UPDATE utilisateurs SET langue = ?, notifications_active = ?, date_modification = CURRENT_TIMESTAMP WHERE id = ?'
                );
                $update->execute([$language, (int) $notifications, $id]);
                $record = (new Utilisateurs($this->db))->find($id);
                $message = 'Préférences enregistrées.';
            }
        }
        $data = $record->getData();
        $language = (string) ($data['langue'] ?? 'fr');
        $notifications = (int) ($data['notifications_active'] ?? 1);
        $this->app->render('preferences', [
            'language' => $language,
            'page_language' => $language,
            'message' => $message,
            'csrf' => $csrf,
            'notifications' => $notifications,
            'base_url' => $this->config->baseUrl(),
        ]);
    }

    private function token(): string
    {
        $token = $this->session->get('preferences_csrf');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('preferences_csrf', $token);
        }
        return $token;
    }
}
