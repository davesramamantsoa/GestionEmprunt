<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Objet;
use App\Model\Pret;
use App\Model\Utilisateurs;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class DashboardController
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

    public function index(): void
    {
        $loginCsrfToken = $this->session->get('login_csrf_token');
        if (!is_string($loginCsrfToken) || strlen($loginCsrfToken) !== 64) {
            $loginCsrfToken = bin2hex(random_bytes(32));
            $this->session->set('login_csrf_token', $loginCsrfToken);
        }

        $loginError = $this->session->get('login_error');
        $this->session->delete('login_error');
        $loginEmail = $this->session->get('login_email', '');
        $this->session->delete('login_email');
        if (!is_string($loginError)) {
            $loginError = '';
        }
        if (!is_string($loginEmail)) {
            $loginEmail = '';
        }

        $userId = filter_var($this->session->get('utilisateur_id'), FILTER_VALIDATE_INT);
        $user = null;
        $objects = [];
        $loanCount = 0;

        if (is_int($userId) && $userId > 0) {
            $userRecord = (new Utilisateurs($this->db))->find($userId);
            if ($userRecord->isHydrated()) {
                $userData = $userRecord->getData();
                $user = [
                    'nom_complet' => (string) ($userData['nom_complet'] ?? ''),
                    'role' => (string) ($userData['role'] ?? 'MEMBRE'),
                ];

                $objectRecords = (new Objet($this->db))
                    ->eq('proprietaire_id', $userId)
                    ->findAll();
                foreach ($objectRecords as $objectRecord) {
                    if (!$objectRecord instanceof Objet || $objectRecord->supprime_le !== null) {
                        continue;
                    }
                    $objectData = $objectRecord->getData();
                    $objects[] = [
                        'titre' => (string) ($objectData['titre'] ?? ''),
                        'statut' => (string) ($objectData['statut'] ?? ''),
                        'date_creation' => (string) ($objectData['date_creation'] ?? ''),
                    ];
                }

                $loanRecords = (new Pret($this->db))
                    ->eq('emprunteur_id', $userId)
                    ->findAll();
                $loanCount = count($loanRecords);
            }
        }

        $baseUrl = $this->config->baseUrl();
        ob_start();
        require dirname(__DIR__) . '/views/accueil.php';
        $html = ob_get_clean();
        if ($html !== false) {
            $this->app->response()->write($html);
        }
    }
}
