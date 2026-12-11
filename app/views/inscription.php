<?php

declare(strict_types=1);

$success = $success ?? false;
$baseUrl = $baseUrl ?? '/';
$cspNonce = $cspNonce ?? '';
$errors = $errors ?? [];
$values = $values ?? ['nom_complet' => '', 'email' => ''];
$csrfToken = $csrfToken ?? '';
$escape = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte — GestionEmprunt</title>
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>assets/css/inscription.css">
    <script nonce="<?= $escape($cspNonce) ?>" src="<?= $escape($baseUrl) ?>assets/js/password-visibility.js" defer></script>
</head>
<body>
<main class="signup-card">
    <div class="brand" aria-label="GE GestionEmprunt">
        <span class="brand-mark" aria-hidden="true">GE</span>
        <span class="brand-name">GestionEmprunt</span>
    </div>
    <?php if ($success): ?>
        <section class="form-feedback form-feedback--success" role="status" aria-live="polite">
            <h1>Inscription réussie</h1>
            <p>Ton compte a été créé.</p>
        </section>
        <a class="back-link" href="<?= $escape($baseUrl) ?>">Retour à l’accueil</a>
    <?php else: ?>
        <p class="eyebrow">ESPACE MEMBRE</p>
        <h1>Créer un compte</h1>
        <p class="intro">Rejoins la communauté GestionEmprunt.</p>
        <?php if ($errors !== []): ?>
            <div class="form-feedback form-feedback--error" role="alert" aria-live="assertive">
                <p>Vérifie les informations suivantes :</p>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $escape((string) $error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="post" action="<?= $escape($baseUrl) ?>inscription" class="signup-form">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

            <label for="nom_complet">Nom complet</label>
            <input id="nom_complet" name="nom_complet" type="text" value="<?= $escape((string) ($values['nom_complet'] ?? '')) ?>" minlength="2" maxlength="120" autocomplete="name" required>

            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="<?= $escape((string) ($values['email'] ?? '')) ?>" maxlength="180" autocomplete="email" required>

            <label for="mot_de_passe">Mot de passe</label>
            <div class="password-control">
                <input id="mot_de_passe" name="mot_de_passe" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required>
                <button class="password-toggle" type="button" aria-controls="mot_de_passe" aria-label="Afficher le mot de passe" aria-pressed="false">Afficher</button>
            </div>

            <label for="confirmation_mot_de_passe">Confirmer le mot de passe</label>
            <div class="password-control">
                <input id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" type="password" minlength="12" maxlength="1024" autocomplete="new-password" required>
                <button class="password-toggle" type="button" aria-controls="confirmation_mot_de_passe" aria-label="Afficher le mot de passe" aria-pressed="false">Afficher</button>
            </div>

            <button type="submit">S’inscrire</button>
        </form>
        <a class="back-link" href="<?= $escape($baseUrl) ?>">Retour à l’accueil</a>
    <?php endif; ?>
</main>
<script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>assets/js/offline-forms.js" defer></script></body>
</html>
