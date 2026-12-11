<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateurs;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/** Soft deletion and restoration of an authenticated member's objects. */
class CorbeilleController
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
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }
        $statement = $this->db->prepare(
            'SELECT id, titre, statut, supprime_le FROM objets
             WHERE proprietaire_id = ? AND supprime_le IS NOT NULL ORDER BY supprime_le DESC'
        );
        $statement->execute([$user['id']]);
        $token = $this->csrfToken();
        $items = $statement->fetchAll(\PDO::FETCH_ASSOC);
        $baseUrl = $this->config->baseUrl();
        $notice = $this->session->get('corbeille_notice', '');
        $this->session->delete('corbeille_notice');
        $this->app->render('corbeille', [
            'items' => is_array($items) ? $items : [],
            'token' => $token,
            'notice' => is_string($notice) ? $notice : '',
            'role' => $user['role'],
            'page_language' => $user['langue'],
            'base_url' => $baseUrl,
        ]);
    }

    /** @param mixed $rawId */
    public function supprimer($rawId): void
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            $this->app->halt(404, 'Objet introuvable.');
            return;
        }
        $user = $this->currentUser();
        if ($user === null || !$this->validCsrf()) {
            return;
        }
        $statement = $this->db->prepare(
            "UPDATE objets SET supprime_le = CURRENT_TIMESTAMP, supprime_par = ?, date_modification = CURRENT_TIMESTAMP
             WHERE id = ? AND proprietaire_id = ? AND supprime_le IS NULL AND statut <> 'EMPRUNTE'
               AND NOT EXISTS (
                   SELECT 1 FROM prets p WHERE p.objet_id = objets.id AND p.statut IN ('EN_ATTENTE', 'EN_COURS')
               )"
        );
        $statement->execute([$user['id'], $id, $user['id']]);
        if ($statement->rowCount() === 1) {
            $this->logAction((int) $user['id'], 'OBJET_SUPPRIME', $id);
            $this->session->set('corbeille_notice', 'Objet déplacé dans la corbeille.');
        } else {
            $this->session->set('corbeille_notice', 'Objet introuvable ou actuellement emprunté.');
        }
        $this->app->redirect($this->config->baseUrl(), 303);
    }

    /** @param mixed $rawId */
    public function restaurer($rawId): void
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            $this->app->halt(404, 'Objet introuvable.');
            return;
        }
        $user = $this->currentUser();
        if ($user === null || !$this->validCsrf()) {
            return;
        }
        $statement = $this->db->prepare(
            "UPDATE objets SET supprime_le = NULL, supprime_par = NULL, date_modification = CURRENT_TIMESTAMP
             WHERE id = ? AND proprietaire_id = ? AND supprime_le IS NOT NULL"
        );
        $statement->execute([$id, $user['id']]);
        if ($statement->rowCount() === 1) {
            $this->logAction((int) $user['id'], 'OBJET_RESTAURE', $id);
            $this->session->set('corbeille_notice', 'Objet restauré. Ses emprunts et leur historique sont conservés.');
        } else {
            $this->session->set('corbeille_notice', 'Objet introuvable dans votre corbeille.');
        }
        $this->app->redirect($this->config->baseUrl() . 'corbeille', 303);
    }

    /** @param mixed $rawId */
    public function supprimerDefinitivement($rawId): void
    {
        $id = filter_var($rawId, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            $this->app->halt(404, 'Objet introuvable.');
            return;
        }
        $user = $this->currentUser();
        if ($user === null || !$this->validCsrf()) {
            return;
        }
        $record = (new Utilisateurs($this->db))->find((int) $user['id']);
        if (!$record->isHydrated() || ($record->getData()['role'] ?? '') !== 'ADMIN') {
            $this->app->halt(403, 'Suppression définitive réservée aux administrateurs.');
            return;
        }
        $hasLoans = $this->db->prepare('SELECT 1 FROM prets WHERE objet_id = ? LIMIT 1');
        $hasLoans->execute([$id]);
        if ($hasLoans->fetchColumn() !== false) {
            $this->session->set('corbeille_notice', 'Suppression définitive impossible : l’historique des emprunts doit être conservé.');
        } else {
            $delete = $this->db->prepare('DELETE FROM objets WHERE id = ? AND supprime_le IS NOT NULL');
            $delete->execute([$id]);
            if ($delete->rowCount() === 1) {
                $this->logAction((int) $user['id'], 'OBJET_SUPPRIME_DEFINITIVEMENT', $id);
                $this->session->set('corbeille_notice', 'Objet supprimé définitivement.');
            }
        }
        $this->app->redirect($this->config->baseUrl() . 'corbeille', 303);
    }

    /** @return array{id:int,role:string,langue:string}|null */
    private function currentUser(): ?array
    {
        $id = filter_var($this->session->get('utilisateur_id'), FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            $this->app->redirect($this->config->baseUrl(), 303);
            return null;
        }
        $user = (new Utilisateurs($this->db))->find($id);
        if (!$user->isHydrated()) {
            $this->app->redirect($this->config->baseUrl(), 303);
            return null;
        }
        $userData = $user->getData();
        return [
            'id' => $id,
            'role' => (string) ($userData['role'] ?? 'MEMBRE'),
            'langue' => (string) ($userData['langue'] ?? 'fr'),
        ];
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('corbeille_csrf');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('corbeille_csrf', $token);
        }
        return $token;
    }

    private function validCsrf(): bool
    {
        $data = $this->app->request()->data;
        $submitted = is_object($data) ? ($data->csrf_token ?? null) : null;
        $stored = $this->session->get('corbeille_csrf');
        if (!is_string($stored) || !is_string($submitted) || !hash_equals($stored, $submitted)) {
            $this->app->halt(400, 'Formulaire expiré. Rechargez la page.');
            return false;
        }
        return true;
    }

    private function logAction(int $userId, string $action, int $objectId): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO journal_actions (utilisateur_id, action, objet_id) VALUES (?, ?, ?)'
        );
        $statement->execute([$userId, $action, $objectId]);
    }
}
