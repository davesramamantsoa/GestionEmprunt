<?php

declare(strict_types=1);

$baseUrl = $baseUrl ?? '/';
$user = $user ?? null;
$loginCsrfToken = $loginCsrfToken ?? '';
$csrfToken = $csrfToken ?? '';
$errors = $errors ?? [];
$categories = $categories ?? [];
$values = $values ?? ['titre' => '', 'description' => '', 'categorie_id' => ''];
$success = $success ?? false;
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un objet — GestionEmprunt</title>
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>assets/css/ajouterobjet.css">
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<main class="dashboard">
    <section class="object-form-card">
        <p class="eyebrow">PARTAGEZ AVEC VOTRE COMMUNAUTÉ</p>
        <h1>Ajouter un objet</h1>
        <p class="form-intro">Présentez l’objet que vous souhaitez mettre en partage.</p>

        <?php if ($success): ?>
            <p class="form-success" role="status">Votre objet a bien été ajouté.</p>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="form-errors" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $escape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($categories === []): ?>
            <p class="form-notice">Aucune catégorie active n’est disponible. Demandez à un administrateur d’en ajouter une.</p>
        <?php else: ?>
            <form class="object-form" method="post" action="<?= $escape($baseUrl) ?>ajouterobjet">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

                <label for="titre">Titre de l’objet</label>
                <input id="titre" name="titre" type="text" maxlength="150" required value="<?= $escape($values['titre'] ?? '') ?>">

                <label for="categorie_id">Catégorie</label>
                <select id="categorie_id" name="categorie_id" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $escape($category['id']) ?>" <?= (string) ($values['categorie_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                            <?= $escape($category['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="description">Description <span>(facultatif)</span></label>
                <textarea id="description" name="description" rows="5" placeholder="Décrivez l’état ou les détails utiles de l’objet."><?= $escape($values['description'] ?? '') ?></textarea>

                <button type="submit" class="object-submit">Ajouter l’objet</button>
            </form>
        <?php endif; ?>
    </section>
</main>
<script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>assets/js/offline-forms.js" defer></script></body>
</html>
