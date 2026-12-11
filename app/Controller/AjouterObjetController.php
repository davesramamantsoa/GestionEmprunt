<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Categorie;
use App\Model\Emprunt;
use App\Model\Objet;
use App\Model\Utilisateurs;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AjouterObjetController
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

    public function form(): void
    {
        $userId = filter_var($this->session->get('utilisateur_id'), FILTER_VALIDATE_INT);
        if (!is_int($userId) || $userId < 1) {
            $this->app->redirect($this->config->baseUrl(), 303);
            return;
        }

        $user = (new Utilisateurs($this->db))->find($userId);
        if (!$user->isHydrated()) {
            $this->session->delete('utilisateur_id');
            $this->app->redirect($this->config->baseUrl(), 303);
            return;
        }
        $userData = $user->getData();
        $member = [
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

        $csrfToken = $this->session->get('ajouter_objet_csrf_token');
        if (!is_string($csrfToken) || strlen($csrfToken) !== 64) {
            $csrfToken = bin2hex(random_bytes(32));
            $this->session->set('ajouter_objet_csrf_token', $csrfToken);
        }

        $request = $this->app->request();
        $errors = [];
        $success = $this->session->get('objet_success') === true;
        $this->session->delete('objet_success');
        $values = ['titre' => '', 'description' => '', 'categorie_id' => ''];

        if (strtoupper((string) $request->method) === 'POST') {
            $data = is_object($request->data ?? null) ? $request->data : new \stdClass();
            $titleInput = $data->titre ?? null;
            $descriptionInput = $data->description ?? null;
            $categoryInput = $data->categorie_id ?? null;
            $submittedToken = $data->csrf_token ?? null;

            $title = is_string($titleInput) ? trim($titleInput) : '';
            $description = is_string($descriptionInput) ? trim($descriptionInput) : '';
            $categoryId = filter_var($categoryInput, FILTER_VALIDATE_INT);
            $values = [
                'titre' => $title,
                'description' => $description,
                'categorie_id' => is_scalar($categoryInput) ? (string) $categoryInput : '',
            ];

            if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
                $errors[] = 'Le formulaire a expiré. Recharge la page et réessaie.';
            }

            $titleLength = preg_match_all('/./us', $title);
            if ($titleLength === false || $titleLength < 1 || $titleLength > 150) {
                $errors[] = 'Le titre est obligatoire et doit contenir au plus 150 caractères.';
            }

            $category = false;
            if (is_int($categoryId) && $categoryId > 0) {
                $category = (new Categorie($this->db))
                    ->eq('id', $categoryId)
                    ->eq('est_active', 1)
                    ->find();
            }
            if (!$category instanceof Categorie || !$category->isHydrated()) {
                $errors[] = 'Choisis une catégorie active.';
            }

            if ($errors === []) {
                (new Objet($this->db))->ajouter(
                    $userId,
                    (int) $categoryId,
                    $title,
                    $description === '' ? null : $description
                );
                $this->session->delete('ajouter_objet_csrf_token');
                $this->session->set('objet_success', true);
                $this->app->redirect($this->config->baseUrl() . 'ajouterobjet', 303);
                return;
            }
        }

        $categoryRows = (new Categorie($this->db))
            ->eq('est_active', 1)
            ->orderByColumn('nom', 'ASC')
            ->findAll();
        $categories = [];
        foreach ($categoryRows as $categoryRow) {
            if (!$categoryRow instanceof Categorie) {
                continue;
            }
            $categoryData = $categoryRow->getData();
            $categories[] = [
                'id' => (int) ($categoryData['id'] ?? 0),
                'nom' => (string) ($categoryData['nom'] ?? ''),
            ];
        }

        $baseUrl = $this->config->baseUrl();
        $user = $member;
        ob_start();
        require dirname(__DIR__) . '/views/ajouterobjet.php';
        $html = ob_get_clean();
        if ($html !== false) {
            $this->app->response()->write($html);
        }
    }
}
