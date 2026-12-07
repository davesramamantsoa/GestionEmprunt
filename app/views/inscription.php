<?php

declare(strict_types=1);

$success = $success ?? false;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
    <link rel="stylesheet" href="/assets/css/inscription.css">
</head>
<body>
<main class="signup-card">
    <div class="brand" aria-label="GE GestionEmprunt">
        <span class="brand-mark" aria-hidden="true">GE</span>
        <span class="brand-name">GestionEmprunt</span>
    </div>
    <?php if ($success): ?>
        <h1>Inscription réussie</h1>
        <p>Ton compte a été créé.</p>
    <?php else: ?>
        <h1>Créer un compte</h1>
        <form method="post" action="/inscription" class="signup-form">
            <label for="nom_complet">Nom complet</label>
            <input id="nom_complet" name="nom_complet" type="text" maxlength="120" required>

            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" maxlength="180" required>

            <label for="mot_de_passe">Mot de passe</label>
            <input id="mot_de_passe" name="mot_de_passe" type="password" required>

            <button type="submit">S’inscrire</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
