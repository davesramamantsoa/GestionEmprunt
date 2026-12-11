<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Emprunt;
use App\Model\Objet;
use App\Model\Utilisateurs;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class EmpruntController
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
        $userId = filter_var($this->session->get('utilisateur_id'), FILTER_VALIDATE_INT);
        if (!is_int($userId) || $userId < 1) {
            $this->app->redirect($baseUrl, 303);
            return;
        }

        $userRecord = (new Utilisateurs($this->db))->find($userId);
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
        $notificationCount = (int) ($userData['notifications_active'] ?? 1) === 1
            ? (new Emprunt($this->db))->nombreNotificationsPourUtilisateur($userId)
            : 0;

        $loginCsrfToken = $this->session->get('login_csrf_token');
        if (!is_string($loginCsrfToken) || strlen($loginCsrfToken) !== 64) {
            $loginCsrfToken = bin2hex(random_bytes(32));
            $this->session->set('login_csrf_token', $loginCsrfToken);
        }

        $csrfToken = $this->session->get('emprunt_csrf_token');
        if (!is_string($csrfToken) || strlen($csrfToken) !== 64) {
            $csrfToken = bin2hex(random_bytes(32));
            $this->session->set('emprunt_csrf_token', $csrfToken);
        }

        $success = $this->session->get('emprunt_success') === true;
        $this->session->delete('emprunt_success');
        $errors = [];
        $values = ['objet_id' => '', 'date_retour_prevue' => '', 'notes' => ''];
        $request = $this->app->request();

        if (strtoupper((string) $request->method) === 'POST') {
            $data = is_object($request->data ?? null) ? $request->data : new \stdClass();
            $objetId = filter_var($data->objet_id ?? null, FILTER_VALIDATE_INT);
            $dateInput = $data->date_retour_prevue ?? null;
            $notesInput = $data->notes ?? null;
            $submittedToken = $data->csrf_token ?? null;
            $dateRetour = is_string($dateInput) ? trim($dateInput) : '';
            $notes = is_string($notesInput) ? trim($notesInput) : '';
            $values = [
                'objet_id' => is_scalar($data->objet_id ?? null) ? (string) $data->objet_id : '',
                'date_retour_prevue' => $dateRetour,
                'notes' => $notes,
            ];

            if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
                $errors[] = 'Le formulaire a expiré. Recharge la page et réessaie.';
            }
            if (!is_int($objetId) || $objetId < 1) {
                $errors[] = 'Choisis un objet disponible.';
            }
            if ($dateRetour !== '' && !$this->isValidDate($dateRetour)) {
                $errors[] = 'La date de retour prévue n’est pas valide.';
            }
            if (strlen($notes) > 2000) {
                $errors[] = 'Les notes ne peuvent pas dépasser 2 000 caractères.';
            }

            if ($errors === []) {
                try {
                    $created = (new Emprunt($this->db))->emprunter(
                        (int) $objetId,
                        $userId,
                        $dateRetour === '' ? null : $dateRetour,
                        $notes === '' ? null : $notes
                    );
                    if ($created) {
                        $this->session->delete('emprunt_csrf_token');
                        $this->session->set('emprunt_success', true);
                        $this->app->redirect($baseUrl . 'emprunt', 303);
                        return;
                    }
                    $errors[] = 'Cet objet n’est plus disponible ou une demande active existe déjà.';
                } catch (PDOException $exception) {
                    $errors[] = 'La demande n’a pas pu être enregistrée. Réessaie.';
                }
            }
        }

        $availableRecords = (new Objet($this->db))
            ->eq('statut', 'DISPONIBLE')
            ->orderByColumn('titre', 'ASC')
            ->findAll();
        $objects = [];
        foreach ($availableRecords as $objectRecord) {
            if (!$objectRecord instanceof Objet || $objectRecord->supprime_le !== null) {
                continue;
            }
            $objectData = $objectRecord->getData();
            $objects[] = [
                'id' => (int) ($objectData['id'] ?? 0),
                'titre' => (string) ($objectData['titre'] ?? ''),
            ];
        }

        ob_start();
        require dirname(__DIR__) . '/views/emprunt.php';
        $html = ob_get_clean();
        if ($html !== false) {
            $this->app->response()->write($html);
        }
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $parts = explode('-', $date);
        return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
    }
}
