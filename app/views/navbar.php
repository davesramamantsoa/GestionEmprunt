<?php

declare(strict_types=1);

$baseUrl = $baseUrl ?? '/';
$user = $user ?? null;
$loginCsrfToken = $loginCsrfToken ?? '';
$notificationCount = max(0, (int) ($notificationCount ?? 0));
$english = is_array($user) && ($user['langue'] ?? 'fr') === 'en';
?>
<header class="site-header">
    <a class="brand" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="GestionEmprunt, accueil">
        <span class="brand-mark" aria-hidden="true">GE</span>
        <span>GestionEmprunt</span>
    </a>

    <?php if (is_array($user)): ?>
        <nav class="member-nav" aria-label="Navigation membre">
            <span class="member-greeting"><?= $english ? 'Hello' : 'Bonjour' ?>, <?= htmlspecialchars($user['nom_complet'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $english ? 'My activity' : 'Mes activités' ?></a>
            <a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>ajouterobjet"><?= $english ? 'Add an item' : 'Ajouter un objet' ?></a>
            <a class="nav-link nav-link-emprunt" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>emprunt"><?= $english ? 'Borrow' : 'Emprunter' ?></a>
            <a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>corbeille"><?= $english ? 'Trash' : 'Corbeille' ?></a>
            <a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>preferences"><?= $english ? 'Preferences' : 'Préférences' ?></a>
            <a class="nav-link notification-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>notifications">
                Notifications
                <?php if ($notificationCount > 0): ?><span class="notification-count" aria-label="<?= $notificationCount ?> notification(s) non lue(s)"><?= $notificationCount ?></span><?php endif; ?>
            </a>
            <?php if (($user['role'] ?? '') === 'ADMIN'): ?>
                <a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>admin.php">Administration</a>
            <?php endif; ?>
            <form class="logout-form" method="post" action="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>deconnexion">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($loginCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button class="logout-button" type="submit"><?= $english ? 'Log out' : 'Déconnexion' ?></button>
            </form>
        </nav>
    <?php else: ?>
        <a class="signup-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>inscription">Inscription</a>
    <?php endif; ?>
</header>
