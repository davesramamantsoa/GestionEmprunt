<?php

declare(strict_types=1);

$baseUrl = $baseUrl ?? '/';
$user = $user ?? null;
$loginCsrfToken = $loginCsrfToken ?? '';
$notificationCsrfToken = $notificationCsrfToken ?? '';
$requests = $requests ?? [];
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
        <p class="eyebrow">ESPACE PROPRIÉTAIRE</p>
        <h1>Demandes d’emprunt</h1>
        <p>Les demandes reçues pour tes objets apparaissent ici. Tu peux accepter ou refuser chacune d’elles.</p>
    </section>

    <?php if ($message !== ''): ?>
        <p class="notification-message <?= $messageType === 'error' ? 'is-error' : 'is-success' ?>" role="status">
            <?= $escape($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($requests === []): ?>
        <section class="notification-empty">Tu n’as aucune nouvelle demande d’emprunt.</section>
    <?php else: ?>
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
</main>
</body>
</html>
