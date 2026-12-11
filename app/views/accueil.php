<?php

declare(strict_types=1);

$baseUrl = $baseUrl ?? '/';
$cspNonce = $cspNonce ?? '';
$user = $user ?? null;
$objects = $objects ?? [];
$loans = $loans ?? [];
$objectCount = $objectCount ?? 0;
$loanCount = $loanCount ?? 0;
$notificationCount = $notificationCount ?? 0;
$objectFilter = $objectFilter ?? null;
$loanFilter = $loanFilter ?? null;
$objectPage = $objectPage ?? 1;
$loanPage = $loanPage ?? 1;
$objectPages = $objectPages ?? 1;
$loanPages = $loanPages ?? 1;
$filteredObjectCount = $filteredObjectCount ?? 0;
$filteredLoanCount = $filteredLoanCount ?? 0;
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$pageUrl = static function (int $objectsPage, int $loansPage) use ($baseUrl, $objectFilter, $loanFilter): string {
    $query = [
        'objets_page' => $objectsPage,
        'emprunts_page' => $loansPage,
    ];
    if (is_string($objectFilter)) {
        $query['objets_statut'] = $objectFilter;
    }
    if (is_string($loanFilter)) {
        $query['emprunts_statut'] = $loanFilter;
    }
    return $baseUrl . '?' . http_build_query($query);
};
$loginCsrfToken = $loginCsrfToken ?? '';
$loginError = $loginError ?? '';
$loginEmail = $loginEmail ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil — GestionEmprunt</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>assets/css/dashboard.css">
    <script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>assets/js/password-visibility.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<main class="dashboard">
    <?php if (!is_array($user)): ?>
        <section class="welcome-panel">
            <p class="eyebrow">GESTIONEMPRUNT</p>
            <h1>Bienvenue sur votre espace de partage</h1>
            <p>Connectez-vous pour consulter vos emprunts et les objets que vous partagez.</p>
            <aside class="admin-access" aria-label="Informations du compte administrateur">
                <strong>Accès administrateur</strong>
                <span>E-mail : admin@gmail.com</span>
                <span>Mot de passe : admin123456789</span>
                <small>Identifiants de démonstration à remplacer avant toute mise en ligne.</small>
            </aside>
            <?php if ($loginError !== ''): ?>
                <div class="login-feedback" role="alert" aria-live="assertive">
                    <?= htmlspecialchars($loginError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <form class="login-form" method="post" action="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($loginCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <label for="login_email">Adresse e-mail</label>
                <input id="login_email" name="email" type="email" value="<?= htmlspecialchars($loginEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" autocomplete="email" maxlength="180" required>

                <label for="login_password">Mot de passe</label>
                <div class="password-control">
                    <input id="login_password" name="mot_de_passe" type="password" autocomplete="current-password" required>
                    <button class="password-toggle" type="button" aria-controls="login_password" aria-label="Afficher le mot de passe" aria-pressed="false">Afficher</button>
                </div>

                <button class="login-submit" type="submit">Se connecter</button>
            </form>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>mot-de-passe-oublie">Mot de passe oublié ?</a>
            <p class="signup-prompt">Pas encore de compte ? <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>inscription">Créer un compte</a></p>
        </section>
    <?php else: ?>
        <section class="welcome-panel">
            <p class="eyebrow">VOTRE ESPACE MEMBRE</p>
            <h1>Bonjour <?= htmlspecialchars($user['nom_complet'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> 👋</h1>
            <p>Voici un aperçu de vos objets et de vos emprunts.</p>
        </section>

        <section class="stats-grid" aria-label="Résumé de votre activité">
            <article class="stat-card">
                <span class="stat-label">Mes objets</span>
                <strong class="stat-value"><?= (int) $objectCount ?></strong>
                <span class="stat-note">objets partagés par vous</span>
            </article>
            <article class="stat-card">
                <span class="stat-label">Mes emprunts</span>
                <strong class="stat-value"><?= (int) $loanCount ?></strong>
                <span class="stat-note">demandes et emprunts enregistrés</span>
            </article>
        </section>

        <section class="objects-panel dashboard-list-panel">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">VOTRE INVENTAIRE</p>
                    <h2>Mes objets</h2>
                </div>
                <span class="item-count"><?= (int) $filteredObjectCount ?> résultat(s)</span>
            </div>

            <form class="list-filter" method="get" action="<?= $escape($baseUrl) ?>">
                <?php if (is_string($loanFilter)): ?><input type="hidden" name="emprunts_statut" value="<?= $escape($loanFilter) ?>"><?php endif; ?>
                <label for="objets_statut">Filtrer par statut</label>
                <select id="objets_statut" name="objets_statut">
                    <option value="">Tous mes objets</option>
                    <option value="DISPONIBLE" <?= $objectFilter === 'DISPONIBLE' ? 'selected' : '' ?>>Disponibles</option>
                    <option value="EMPRUNTE" <?= $objectFilter === 'EMPRUNTE' ? 'selected' : '' ?>>Empruntés</option>
                    <option value="ARCHIVE" <?= $objectFilter === 'ARCHIVE' ? 'selected' : '' ?>>Archivés</option>
                </select>
                <button type="submit">Filtrer</button>
            </form>

            <?php if ($objects === []): ?>
                <p class="empty-state">Aucun objet ne correspond à ce filtre.</p>
            <?php else: ?>
                <ul class="object-list">
                    <?php foreach ($objects as $object): ?>
                        <li class="object-row">
                            <span class="object-icon" aria-hidden="true">O</span>
                            <span class="object-info">
                                <strong><?= $escape($object['titre'] ?? '') ?></strong>
                                <small>Ajouté le <?= $escape($object['date_creation'] ?? '') ?></small>
                            </span>
                            <span class="status-badge"><?= $escape($object['statut'] ?? '') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($objectPages > 1): ?>
                <nav class="pagination" aria-label="Pagination des objets">
                    <?php if ($objectPage > 1): ?><a href="<?= $escape($pageUrl($objectPage - 1, $loanPage)) ?>">← Précédent</a><?php else: ?><span class="disabled">← Précédent</span><?php endif; ?>
                    <span>Page <?= (int) $objectPage ?> / <?= (int) $objectPages ?></span>
                    <?php if ($objectPage < $objectPages): ?><a href="<?= $escape($pageUrl($objectPage + 1, $loanPage)) ?>">Suivant →</a><?php else: ?><span class="disabled">Suivant →</span><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>

        <section class="objects-panel dashboard-list-panel">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">SUIVI DE VOS DEMANDES</p>
                    <h2>Mes emprunts</h2>
                </div>
                <span class="item-count"><?= (int) $filteredLoanCount ?> résultat(s)</span>
            </div>

            <form class="list-filter" method="get" action="<?= $escape($baseUrl) ?>">
                <?php if (is_string($objectFilter)): ?><input type="hidden" name="objets_statut" value="<?= $escape($objectFilter) ?>"><?php endif; ?>
                <label for="emprunts_statut">Filtrer par statut</label>
                <select id="emprunts_statut" name="emprunts_statut">
                    <option value="">Tous mes emprunts</option>
                    <option value="EN_ATTENTE" <?= $loanFilter === 'EN_ATTENTE' ? 'selected' : '' ?>>En attente</option>
                    <option value="EN_COURS" <?= $loanFilter === 'EN_COURS' ? 'selected' : '' ?>>En cours</option>
                    <option value="RENDU" <?= $loanFilter === 'RENDU' ? 'selected' : '' ?>>Rendus</option>
                    <option value="ANNULE" <?= $loanFilter === 'ANNULE' ? 'selected' : '' ?>>Annulés</option>
                </select>
                <button type="submit">Filtrer</button>
            </form>

            <?php if ($loans === []): ?>
                <p class="empty-state">Aucun emprunt ne correspond à ce filtre.</p>
            <?php else: ?>
                <ul class="object-list loan-history-list">
                    <?php foreach ($loans as $loan): ?>
                        <?php
                        $statusLabels = [
                            'EN_ATTENTE' => 'En attente',
                            'EN_COURS' => 'En cours',
                            'RENDU' => 'Rendu',
                            'ANNULE' => 'Annulé',
                        ];
                        $loanStatus = (string) ($loan['statut'] ?? '');
                        ?>
                        <li class="object-row">
                            <span class="object-icon loan-icon" aria-hidden="true">↗</span>
                            <span class="object-info">
                                <strong><?= $escape($loan['objet_titre'] ?? '') ?></strong>
                                <small>Propriétaire : <?= $escape($loan['proprietaire_nom'] ?? '') ?> · <?= $escape($loan['date_emprunt'] ?? '') ?></small>
                            </span>
                            <span class="status-badge"><?= $escape($statusLabels[$loanStatus] ?? $loanStatus) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($loanPages > 1): ?>
                <nav class="pagination" aria-label="Pagination des emprunts">
                    <?php if ($loanPage > 1): ?><a href="<?= $escape($pageUrl($objectPage, $loanPage - 1)) ?>">← Précédent</a><?php else: ?><span class="disabled">← Précédent</span><?php endif; ?>
                    <span>Page <?= (int) $loanPage ?> / <?= (int) $loanPages ?></span>
                    <?php if ($loanPage < $loanPages): ?><a href="<?= $escape($pageUrl($objectPage, $loanPage + 1)) ?>">Suivant →</a><?php else: ?><span class="disabled">Suivant →</span><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
