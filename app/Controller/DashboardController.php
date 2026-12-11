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

class DashboardController
{
    private const PAGE_SIZE = 8;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    /** @param Engine $app */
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
        $cspNonce = (string) $this->app->get('csp_nonce');
        $loginCsrfToken = $this->token('login_csrf_token');
        $loginError = $this->session->get('login_error', '');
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
        $loans = [];
        $objectCount = 0;
        $loanCount = 0;
        $notificationCount = 0;
        $lateLoanCount = 0;
        $pendingRequestCount = 0;
        $lateOnly = false;
        $corbeilleCsrfToken = $this->session->get('corbeille_csrf');
        if (!is_string($corbeilleCsrfToken) || strlen($corbeilleCsrfToken) !== 64) {
            $corbeilleCsrfToken = bin2hex(random_bytes(32));
            $this->session->set('corbeille_csrf', $corbeilleCsrfToken);
        }
        $objectFilter = null;
        $loanFilter = null;
        $objectPage = 1;
        $loanPage = 1;
        $objectPages = 1;
        $loanPages = 1;
        $filteredObjectCount = 0;
        $filteredLoanCount = 0;

        if (is_int($userId) && $userId > 0) {
            $userRecord = (new Utilisateurs($this->db))->find($userId);
            if ($userRecord->isHydrated()) {
                $userData = $userRecord->getData();
                $user = [
                    'nom_complet' => (string) ($userData['nom_complet'] ?? ''),
                    'role' => (string) ($userData['role'] ?? 'MEMBRE'),
                    'langue' => (string) ($userData['langue'] ?? 'fr'),
                ];
                $empruntModel = new Emprunt($this->db);
                $objetModel = new Objet($this->db);
                if ((int) ($userData['notifications_active'] ?? 1) === 1) {
                    $notificationCount = $empruntModel->nombreNotificationsPourUtilisateur($userId);
                    $lateLoanCount = $empruntModel->nombreRetardsPourEmprunteur($userId);
                    $pendingRequestCount = $empruntModel->nombreDemandesEnAttentePourProprietaire($userId);
                }

                $query = $this->app->request()->query;
                $objectStatusInput = is_object($query) ? ($query->objets_statut ?? null) : null;
                $loanStatusInput = is_object($query) ? ($query->emprunts_statut ?? null) : null;
                $objectFilter = is_string($objectStatusInput) && in_array(
                    $objectStatusInput,
                    ['DISPONIBLE', 'EMPRUNTE', 'ARCHIVE'],
                    true
                ) ? $objectStatusInput : null;
                $loanFilter = is_string($loanStatusInput) && in_array(
                    $loanStatusInput,
                    ['EN_ATTENTE', 'EN_COURS', 'RENDU', 'ANNULE'],
                    true
                ) ? $loanStatusInput : null;
                $lateOnly = is_object($query) && (string) ($query->retards ?? '') === '1';
                if ($lateOnly) {
                    $loanFilter = 'EN_COURS';
                }
                $objectPage = $this->pageNumber(is_object($query) ? ($query->objets_page ?? null) : null);
                $loanPage = $this->pageNumber(is_object($query) ? ($query->emprunts_page ?? null) : null);

                $objectCount = $objetModel->compterPourProprietaire($userId, null);
                $loanCount = $empruntModel->compterEmpruntsPourEmprunteur($userId, null);
                $filteredObjectCount = $objetModel->compterPourProprietaire($userId, $objectFilter);
                $filteredLoanCount = $empruntModel->compterEmpruntsPourEmprunteur($userId, $loanFilter, $lateOnly);
                $objectPages = max(1, (int) ceil($filteredObjectCount / self::PAGE_SIZE));
                $loanPages = max(1, (int) ceil($filteredLoanCount / self::PAGE_SIZE));
                $objectPage = min($objectPage, $objectPages);
                $loanPage = min($loanPage, $loanPages);
                $objects = $objetModel->pourProprietaire(
                    $userId,
                    $objectFilter,
                    self::PAGE_SIZE,
                    ($objectPage - 1) * self::PAGE_SIZE
                );
                $loans = $empruntModel->empruntsPourEmprunteur(
                    $userId,
                    $loanFilter,
                    self::PAGE_SIZE,
                    ($loanPage - 1) * self::PAGE_SIZE,
                    $lateOnly
                );
            }
        }

        ob_start();
        require dirname(__DIR__) . '/views/accueil.php';
        $html = ob_get_clean();
        if ($html !== false) {
            $this->app->response()->write($html);
        }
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

    /** @param mixed $value */
    private function pageNumber($value): int
    {
        $page = filter_var($value, FILTER_VALIDATE_INT);
        return is_int($page) && $page > 0 ? $page : 1;
    }
}
