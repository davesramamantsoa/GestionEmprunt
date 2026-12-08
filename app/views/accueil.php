<?php

declare(strict_types=1);

$baseUrl = $baseUrl ?? '/';
$user = $user ?? null;
$objects = $objects ?? [];
$loanCount = $loanCount ?? 0;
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
    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>assets/js/password-visibility.js" defer></script>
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
                <strong class="stat-value"><?= count($objects) ?></strong>
                <span class="stat-note">objets partagés par vous</span>
            </article>
            <article class="stat-card">
                <span class="stat-label">Mes emprunts</span>
                <strong class="stat-value"><?= (int) $loanCount ?></strong>
                <span class="stat-note">demandes et emprunts enregistrés</span>
            </article>
        </section>

        <section class="objects-panel">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">VOTRE INVENTAIRE</p>
                    <h2>Mes objets</h2>
                </div>
                <span class="item-count"><?= count($objects) ?> objet(s)</span>
            </div>

            <?php if ($objects === []): ?>
                <p class="empty-state">Vous n’avez pas encore ajouté d’objet.</p>
            <?php else: ?>
                <ul class="object-list">
                    <?php foreach ($objects as $object): ?>
                        <li class="object-row">
                            <span class="object-icon" aria-hidden="true">O</span>
                            <span class="object-info">
                                <strong><?= htmlspecialchars($object['titre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                                <small>Ajouté le <?= htmlspecialchars($object['date_creation'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small>
                            </span>
                            <span class="status-badge"><?= htmlspecialchars($object['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
