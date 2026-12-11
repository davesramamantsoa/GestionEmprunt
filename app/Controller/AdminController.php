<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateurs;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AdminController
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
        $this->render('admin', 'Tableau de bord admin', 'Vue d’ensemble', [], []);
    }

    public function historique(): void
    {
        if (!$this->authorize()) {
            return;
        }
        $statement = $this->db->prepare(
            "SELECT u.nom_complet AS nom, o.titre AS objet, p.date_retour_effective AS date_rendu,
                    1 AS nombre_objets, p.date_emprunt, p.statut
             FROM prets p
             INNER JOIN utilisateurs u ON u.id = p.emprunteur_id
             INNER JOIN objets o ON o.id = p.objet_id
             ORDER BY p.date_emprunt DESC, p.id DESC"
        );
        $statement->execute();
        $this->render('historique', 'Historique des emprunts', 'Historique', $statement->fetchAll(\PDO::FETCH_ASSOC), []);
    }

    public function journal(): void
    {
        if (!$this->authorize()) {
            return;
        }
        $statement = $this->db->prepare(
            'SELECT j.action, j.objet_id, j.details, j.date_action, u.nom_complet AS nom
             FROM journal_actions j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id
             ORDER BY j.date_action DESC, j.id DESC LIMIT 200'
        );
        $statement->execute();
        $this->render('journal', 'Journal des actions', 'Journal des actions sensibles', $statement->fetchAll(\PDO::FETCH_ASSOC), []);
    }

    public function liste(): void
    {
        if (!$this->authorize()) {
            return;
        }
        $statement = $this->db->prepare(
            "SELECT u.nom_complet AS nom, o.titre AS objet, u.email, o.statut
             FROM objets o INNER JOIN utilisateurs u ON u.id = o.proprietaire_id
             WHERE o.supprime_le IS NULL ORDER BY u.nom_complet, o.titre"
        );
        $statement->execute();
        $this->render('liste', 'Liste des membres et objets', 'Liste', $statement->fetchAll(\PDO::FETCH_ASSOC), []);
    }

    public function filtre(): void
    {
        if (!$this->authorize()) {
            return;
        }
        $query = $this->app->request()->query;
        $personne = is_string($query->personne ?? null) ? trim($query->personne) : '';
        $statutObjet = is_string($query->disponibilite ?? null) ? $query->disponibilite : '';
        $dateDebut = is_string($query->date_debut ?? null) ? trim($query->date_debut) : '';
        $dateFin = is_string($query->date_fin ?? null) ? trim($query->date_fin) : '';
        if (!in_array($statutObjet, ['', 'DISPONIBLE', 'EMPRUNTE'], true)) {
            $statutObjet = '';
        }
        $conditions = [];
        $params = [];
        if ($personne !== '') {
            $conditions[] = 'u.nom_complet LIKE ?';
            $params[] = '%' . $personne . '%';
        }
        if ($statutObjet !== '') {
            $conditions[] = 'o.statut = ?';
            $params[] = $statutObjet;
        }
        if ($this->isDate($dateDebut)) {
            $conditions[] = 'date(p.date_emprunt) >= date(?)';
            $params[] = $dateDebut;
        } else {
            $dateDebut = '';
        }
        if ($this->isDate($dateFin)) {
            $conditions[] = 'date(p.date_emprunt) <= date(?)';
            $params[] = $dateFin;
        } else {
            $dateFin = '';
        }
        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $statement = $this->db->prepare(
            "SELECT u.nom_complet AS nom, o.titre AS objet, u.email, o.statut,
                    p.date_emprunt, p.date_retour_effective AS date_rendu, p.statut AS statut_pret
             FROM prets p INNER JOIN utilisateurs u ON u.id = p.emprunteur_id
             INNER JOIN objets o ON o.id = p.objet_id {$where}
             ORDER BY p.date_emprunt DESC, p.id DESC"
        );
        $statement->execute($params);
        $filters = ['personne' => $personne, 'disponibilite' => $statutObjet, 'date_debut' => $dateDebut, 'date_fin' => $dateFin];
        $this->render('filtre', 'Filtrer les emprunts', 'Filtres', $statement->fetchAll(\PDO::FETCH_ASSOC), $filters);
    }

    public function emprunte(): void
    {
        if (!$this->authorize()) {
            return;
        }
        $this->app->redirect($this->config->baseUrl() . 'emprunt', 303);
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @param array<string,string> $filters
     */
    private function render(string $page, string $title, string $heading, array $rows, array $filters): void
    {
        if (!$this->authorize()) {
            return;
        }
        $this->app->render('admin', [
            'page' => $page,
            'title' => $title,
            'heading' => $heading,
            'rows' => $rows,
            'filters' => $filters,
            'base_url' => $this->config->baseUrl(),
        ]);
    }

    private function authorize(): bool
    {
        $userId = filter_var($this->session->get('utilisateur_id'), FILTER_VALIDATE_INT);
        if (!is_int($userId) || $userId < 1) {
            $this->app->redirect($this->config->baseUrl(), 303);
            return false;
        }
        $user = (new Utilisateurs($this->db))->find($userId);
        if (!$user->isHydrated() || ($user->getData()['role'] ?? '') !== 'ADMIN') {
            $this->app->halt(403, 'Accès réservé aux administrateurs.');
            return false;
        }
        return true;
    }

    private function isDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        $parts = explode('-', $date);
        return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
    }
}
