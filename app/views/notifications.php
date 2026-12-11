<?php

declare(strict_types=1);

$baseUrl = $baseUrl ?? '/';
$user = $user ?? null;
$loginCsrfToken = $loginCsrfToken ?? '';
$notificationCsrfToken = $notificationCsrfToken ?? '';
$requests = $requests ?? [];
$outcomes = $outcomes ?? [];
$message = $message ?? '';
$messageType = $messageType ?? 'success';
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications — GestionEmprunt</title>
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>assets/css/notifications.css">
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<main class="dashboard notifications-page">
    <section class="notification-heading">
        <p class="eyebrow">CENTRE DE NOTIFICATIONS</p>
        <h1>Notifications</h1>
        <p>Gère les demandes reçues pour tes objets et consulte les réponses à tes demandes d’emprunt.</p>
    </section>

    <?php if ($message !== ''): ?>
        <p class="notification-message <?= $messageType === 'error' ? 'is-error' : 'is-success' ?>" role="status">
            <?= $escape($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($requests === [] && $outcomes === []): ?>
        <section class="notification-empty">Tu n’as aucune nouvelle notification.</section>
    <?php endif; ?>

    <?php if ($requests !== []): ?>
        <h2 class="notification-section-title">Demandes reçues</h2>
        <section class="notification-list" aria-label="Demandes en attente">
            <?php foreach ($requests as $request): ?>
                <article class="notification-card">
                    <div class="notification-card-top">
                        <span class="notification-icon" aria-hidden="true">↗</span>
                        <span class="pending-label">En attente</span>
                    </div>
                    <h2><?= $escape($request['objet_titre'] ?? '') ?></h2>
                    <p class="requester">Demande envoyée par <strong><?= $escape($request['emprunteur_nom'] ?? '') ?></strong></p>
                    <dl class="request-details">
                        <div>
                            <dt>Date de la demande</dt>
                            <dd><?= $escape($request['date_emprunt'] ?? '') ?></dd>
                        </div>
                        <?php if (!empty($request['date_retour_prevue'])): ?>
                            <div>
                                <dt>Retour prévu</dt>
                                <dd><?= $escape($request['date_retour_prevue']) ?></dd>
                            </div>
                        <?php endif; ?>
                    </dl>
                    <?php if (!empty($request['notes'])): ?>
                        <p class="request-notes"><?= nl2br($escape($request['notes'])) ?></p>
                    <?php endif; ?>
                    <form class="notification-actions" method="post" action="<?= $escape($baseUrl) ?>notifications/<?= $escape($request['id'] ?? '') ?>">
                        <input type="hidden" name="csrf_token" value="<?= $escape($notificationCsrfToken) ?>">
                        <button class="accept-request" name="decision" value="accepter" type="submit">Accepter</button>
                        <button class="reject-request" name="decision" value="refuser" type="submit">Refuser</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($outcomes !== []): ?>
        <h2 class="notification-section-title">Réponses à mes demandes</h2>
        <section class="notification-list" aria-label="Réponses aux demandes d’emprunt">
            <?php foreach ($outcomes as $outcome): ?>
                <?php
                $result = (string) ($outcome['resultat_notification'] ?? '');
                $outcomeTitle = 'Mise à jour de ta demande';
                $outcomeText = 'La demande concernant cet objet a changé de statut.';
                $outcomeClass = 'is-neutral';
                if ($result === 'ACCEPTEE') {
                    $outcomeTitle = 'Demande acceptée';
                    $outcomeText = 'Le propriétaire a accepté ta demande pour cet objet.';
                    $outcomeClass = 'is-accepted';
                } elseif ($result === 'REFUSEE') {
                    $outcomeTitle = 'Demande refusée';
                    $outcomeText = 'Le propriétaire a refusé ta demande pour cet objet.';
                    $outcomeClass = 'is-refused';
                } elseif ($result === 'AUTRE_DEMANDE_ACCEPTEE') {
                    $outcomeTitle = 'Objet attribué';
                    $outcomeText = 'Le propriétaire a accepté une autre demande pour cet objet.';
                    $outcomeClass = 'is-neutral';
                }
                ?>
                <article class="notification-card outcome-card <?= $escape($outcomeClass) ?>">
                    <span class="pending-label"><?= $escape($outcomeTitle) ?></span>
                    <h2><?= $escape($outcome['objet_titre'] ?? '') ?></h2>
                    <p><?= $escape($outcomeText) ?></p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
<script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>assets/js/offline-forms.js" defer></script></body>
</html>
