<?php

declare(strict_types=1);

$baseUrl = $baseUrl ?? '/';
$user = $user ?? null;
?>
<header class="site-header">
    <a class="brand" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="GestionEmprunt, accueil">
        <span class="brand-mark" aria-hidden="true">GE</span>
        <span>GestionEmprunt</span>
    </a>

    <?php if (is_array($user)): ?>
        <nav class="member-nav" aria-label="Navigation membre">
            <span class="member-greeting">Bonjour, <?= htmlspecialchars($user['nom_complet'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <span class="nav-placeholder" aria-disabled="true">Ajouter un objet</span>
            <span class="nav-placeholder" aria-disabled="true">Emprunter</span>
            <span class="nav-placeholder" aria-disabled="true">Notifications</span>
            <span class="nav-placeholder" aria-disabled="true">Déconnexion</span>
        </nav>
    <?php else: ?>
        <a class="signup-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>inscription">Inscription</a>
    <?php endif; ?>
</header>
