<?php

declare(strict_types=1);

$baseUrl = $baseUrl ?? '/';
$user = $user ?? null;
$loginCsrfToken = $loginCsrfToken ?? '';
$csrfToken = $csrfToken ?? '';
$objects = $objects ?? [];
$errors = $errors ?? [];
$values = $values ?? ['objet_id' => '', 'date_retour_prevue' => '', 'notes' => ''];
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
    <title>Emprunter un objet — GestionEmprunt</title>
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>assets/css/emprunt.css">
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<main class="dashboard loan-page">
    <section class="loan-card">
        <h1>Emprunter un objet</h1>
        <p class="loan-intro">Choisis un objet disponible et envoie ta demande d’emprunt.</p>

        <?php if ($success): ?>
            <p class="loan-success" role="status">Ta demande a été envoyée au propriétaire. Tu recevras sa réponse dans les notifications.</p>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="loan-errors" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $escape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($objects === []): ?>
            <p class="loan-empty">Aucun objet n’est actuellement disponible à l’emprunt.</p>
        <?php else: ?>
            <form class="loan-form" method="post" action="<?= $escape($baseUrl) ?>emprunt">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

                <label for="objet_id">Objet à emprunter</label>
                <select id="objet_id" name="objet_id" required>
                    <option value="">Sélectionne un objet</option>
                    <?php foreach ($objects as $object): ?>
                        <option value="<?= $escape($object['id']) ?>" <?= (string) ($values['objet_id'] ?? '') === (string) $object['id'] ? 'selected' : '' ?>>
                            <?= $escape($object['titre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="date_retour_prevue">Date de retour prévue <span>(facultative)</span></label>
                <input id="date_retour_prevue" name="date_retour_prevue" type="date" value="<?= $escape($values['date_retour_prevue'] ?? '') ?>">

                <label for="notes">Message au propriétaire <span>(facultatif)</span></label>
                <textarea id="notes" name="notes" rows="4" maxlength="2000" placeholder="Ajoute une précision utile à ta demande."><?= $escape($values['notes'] ?? '') ?></textarea>

                <button class="loan-submit" type="submit">Envoyer la demande</button>
            </form>
        <?php endif; ?>
    </section>
</main>
<script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>assets/js/offline-forms.js" defer></script></body>
</html>
