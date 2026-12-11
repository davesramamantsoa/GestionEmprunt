<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class MotDePasseOublieController
{
    /** @var Engine */ private $app;
    /** @var SimplePdo */ private $db;
    /** @var Session */ private $session;
    /** @var Config */ private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    public function demander(): void
    {
        $token = $this->csrf('reset_request_csrf');
        $link = '';
        $data = $this->requestData();
        if (strtoupper((string) $this->app->request()->method) === 'POST') {
            $submitted = $data->csrf_token ?? null;
            $emailInput = $data->email ?? null;
            $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
            $sessionToken = $this->session->get('reset_request_csrf');
            if (is_string($sessionToken) && is_string($submitted) && hash_equals($sessionToken, $submitted)
                && strlen($email) <= 180 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                try {
                $stmt = $this->db->runQuery('SELECT id FROM utilisateurs WHERE email = ?', [$email]);
                $user = $stmt->fetch(\PDO::FETCH_ASSOC);
                if (is_array($user) && isset($user['id'])) {
                    $id = (int) $user['id'];
                    $count = $this->db->runQuery('SELECT COUNT(*) FROM password_resets WHERE utilisateur_id = ? AND created_at >= ?', [$id, gmdate('Y-m-d H:i:s', time() - 3600)])->fetchColumn();
                    if ((int) $count < 3) {
                        $raw = bin2hex(random_bytes(32));
                        $this->db->runQuery('DELETE FROM password_resets WHERE utilisateur_id = ?', [$id]);
                        $this->db->runQuery('INSERT INTO password_resets (utilisateur_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?)', [$id, hash('sha256', $raw), gmdate('Y-m-d H:i:s', time() + 3600), gmdate('Y-m-d H:i:s')]);
                        $link = $this->config->baseUrl() . 'reinitialiser-mot-de-passe?token=' . rawurlencode($raw);
                        if (!$this->config->isDebug()) {
                            $subject = 'Réinitialisation de votre mot de passe';
                            $body = "Bonjour,\n\nUtilisez ce lien pour choisir un nouveau mot de passe (valable une heure) :\n" . $link . "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message.";
                            @mail($email, $subject, $body, "Content-Type: text/plain; charset=UTF-8\r\n");
                            $link = '';
                        }
                    }
                }
                } catch (PDOException $exception) {
                    // Keep account existence and database setup details out of the response.
                    $this->session->set('reset_request_setup_error', true);
                }
            }
            $this->session->set('reset_request_sent', true);
            if ($link !== '' && $this->config->isDebug()) {
                $this->session->set('reset_request_link', $link);
            }
            $this->app->redirect('/mot-de-passe-oublie', 303);
            return;
        }
        $sent = $this->session->get('reset_request_sent') === true;
        $this->session->delete('reset_request_sent');
        $savedLink = $this->session->get('reset_request_link');
        $this->session->delete('reset_request_link');
        if (is_string($savedLink)) {
            $link = $savedLink;
        }
        $setupError = $this->session->get('reset_request_setup_error') === true;
        $this->session->delete('reset_request_setup_error');
        $this->render('mot-de-passe-oublie', ['csrfToken' => $token, 'sent' => $sent, 'link' => $link, 'setupError' => $setupError]);
    }

    public function reinitialiser(): void
    {
        $request = $this->app->request();
        $query = is_object($request->query ?? null) ? $request->query : new \stdClass();
        $token = is_string($query->token ?? null) ? $query->token : '';
        $csrf = $this->csrf('reset_password_csrf');
        $message = '';
        $data = $this->requestData();
        if (strtoupper((string) $request->method) === 'POST') {
            $submittedCsrf = $data->csrf_token ?? null;
            $token = is_string($data->token ?? null) ? $data->token : '';
            $password = is_string($data->mot_de_passe ?? null) ? $data->mot_de_passe : '';
            $confirmation = is_string($data->confirmation ?? null) ? $data->confirmation : '';
            $sessionCsrf = $this->session->get('reset_password_csrf');
            if (is_string($sessionCsrf) && is_string($submittedCsrf) && hash_equals($sessionCsrf, $submittedCsrf)
                && strlen($password) >= 12 && strlen($password) <= 1024 && $password === $confirmation) {
                $row = $this->db->runQuery('SELECT id, utilisateur_id FROM password_resets WHERE token_hash = ? AND expires_at > ?', [hash('sha256', $token), gmdate('Y-m-d H:i:s')])->fetch(\PDO::FETCH_ASSOC);
                if (is_array($row)) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $this->db->runQuery('UPDATE utilisateurs SET mot_de_passe_hash = ? WHERE id = ?', [$hash, (int) $row['utilisateur_id']]);
                    $this->db->runQuery('DELETE FROM password_resets WHERE utilisateur_id = ?', [(int) $row['utilisateur_id']]);
                    $message = 'Votre mot de passe a été modifié. Vous pouvez vous connecter.';
                } else {
                    $message = 'Ce lien est invalide ou a expiré.';
                }
            } else {
                $message = 'Vérifiez le lien et saisissez deux fois un mot de passe d’au moins 12 caractères.';
            }
        }
        $this->render('reinitialiser-mot-de-passe', ['token' => $token, 'csrfToken' => $csrf, 'message' => $message]);
    }

    private function csrf(string $key): string
    {
        $token = $this->session->get($key);
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->set($key, $token);
        }
        return $token;
    }

    private function requestData(): object
    {
        $request = $this->app->request();
        return is_object($request->data ?? null) ? $request->data : new \stdClass();
    }

    /** @param array<string,mixed> $data */
    private function render(string $view, array $data): void
    {
        $data['baseUrl'] = $this->config->baseUrl();
        $data['cspNonce'] = (string) $this->app->get('csp_nonce');
        ob_start();
        extract($data, EXTR_SKIP);
        require dirname(__DIR__) . '/views/' . $view . '.php';
        $html = ob_get_clean();
        if ($html !== false) $this->app->response()->write($html);
    }
}
