<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Emprunt;
use App\Model\Utilisateurs;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class NotificationController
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
        $baseUrl = $this->config->baseUrl();
        $ownerId = $this->authenticatedUserId();
        if ($ownerId === null) {
            $this->app->redirect($baseUrl, 303);
            return;
        }

        $userRecord = (new Utilisateurs($this->db))->find($ownerId);
        if (!$userRecord->isHydrated()) {
            $this->session->delete('utilisateur_id');
            $this->app->redirect($baseUrl, 303);
            return;
        }
        $userData = $userRecord->getData();
        $user = [
            'nom_complet' => (string) ($userData['nom_complet'] ?? ''),
            'role' => (string) ($userData['role'] ?? 'MEMBRE'),
            'langue' => (string) ($userData['langue'] ?? 'fr'),
        ];

        $loginCsrfToken = $this->token('login_csrf_token');
        $notificationCsrfToken = $this->token('notification_csrf_token');
        $empruntModel = new Emprunt($this->db);
        $requests = $empruntModel->demandesPourProprietaire($ownerId);
        $outcomes = $empruntModel->notificationsPourEmprunteur($ownerId);
        $empruntModel->marquerNotificationsLues($ownerId);
        $notificationCount = (int) ($userData['notifications_active'] ?? 1) === 1
            ? $empruntModel->nombreNotificationsPourUtilisateur($ownerId)
            : 0;
        $message = $this->session->get('notification_message', '');
        $messageType = $this->session->get('notification_message_type', 'success');
        $this->session->delete('notification_message');
        $this->session->delete('notification_message_type');
        if (!is_string($message)) {
            $message = '';
        }
        if (!is_string($messageType)) {
            $messageType = 'success';
        }

        ob_start();
        require dirname(__DIR__) . '/views/notifications.php';
        $html = ob_get_clean();
        if ($html !== false) {
            $this->app->response()->write($html);
        }
    }

    /**
     * @param string|int $id
     */
    public function traiter($id): void
    {
        $baseUrl = $this->config->baseUrl();
        $ownerId = $this->authenticatedUserId();
        if ($ownerId === null) {
            $this->app->redirect($baseUrl, 303);
            return;
        }

        $requestId = filter_var($id, FILTER_VALIDATE_INT);
        $data = $this->app->request()->data;
        $submittedToken = $data->csrf_token ?? null;
        $decision = $data->decision ?? null;
        $sessionToken = $this->session->get('notification_csrf_token');

        if (!is_string($sessionToken) || !is_string($submittedToken) || !hash_equals($sessionToken, $submittedToken)) {
            $this->setMessage('La page a expiré. Recharge les notifications et réessaie.', 'error');
            $this->app->redirect($baseUrl . 'notifications', 303);
            return;
        }

        if (!is_int($requestId) || $requestId < 1 || !is_string($decision)) {
            $this->setMessage('Cette demande ne peut pas être traitée.', 'error');
            $this->app->redirect($baseUrl . 'notifications', 303);
            return;
        }

        try {
            if ($decision === 'accepter') {
                $updated = (new Emprunt($this->db))->accepter($requestId, $ownerId);
                $message = $updated
                    ? 'La demande est acceptée; les autres demandes pour cet objet sont annulées.'
                    : 'Cette demande n’est plus en attente ou tu n’es pas propriétaire de l’objet.';
            } elseif ($decision === 'refuser') {
                $updated = (new Emprunt($this->db))->refuser($requestId, $ownerId);
                $message = $updated
                    ? 'La demande a été refusée.'
                    : 'Cette demande n’est plus en attente ou tu n’es pas propriétaire de l’objet.';
            } else {
                $updated = false;
                $message = 'Choisis une action valide.';
            }
            $this->setMessage($message, $updated ? 'success' : 'error');
        } catch (PDOException $exception) {
            $this->setMessage('La demande n’a pas pu être traitée. Réessaie.', 'error');
        }

        $this->app->redirect($baseUrl . 'notifications', 303);
    }

    private function authenticatedUserId(): ?int
    {
        $userId = filter_var($this->session->get('utilisateur_id'), FILTER_VALIDATE_INT);
        return is_int($userId) && $userId > 0 ? $userId : null;
    }

    private function token(string $key): string
    {
        $token = $this->session->get($key);
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->set($key, $token);
        }
        return $token;
    }

    private function setMessage(string $message, string $type): void
    {
        $this->session->set('notification_message', $message);
        $this->session->set('notification_message_type', $type);
    }
}
