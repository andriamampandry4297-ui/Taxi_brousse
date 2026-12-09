<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirmer la suppression — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:40rem;margin:3rem auto;background:white;padding:2rem;border-radius:1rem}
        .warning{padding:1rem;background:#fff3cd;color:#6a4b00;border-radius:.5rem}.error{padding:1rem;background:#fde8e7;color:#8b1c13;border-radius:.5rem}
        a{color:#176b4b}button{padding:.7rem 1rem;border:0;border-radius:.45rem;background:#a32222;color:white;font-weight:700;cursor:pointer}
        .actions{display:flex;gap:1rem;align-items:center;margin-top:1.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/clients/<?= (int) $client['id'] ?>">← Retour à la fiche</a></p>
    <h1>Confirmer la suppression</h1>
    <?php if ($flash !== null): ?><p class="error" role="alert"><?= $h($flash) ?></p><?php endif; ?>
    <p>Confirmer la suppression logique de <strong><?= $h(trim(($client['prenom'] ?? '') . ' ' . $client['nom'])) ?></strong> ?</p>
    <p>Le client sera masqué de la liste, mais sa fiche et son historique de réservations seront conservés.</p>

    <?php if ($client['id_utilisateur'] !== null): ?>
        <p>Ce client a un compte : sa connexion sera désactivée en même temps que sa suppression.</p>
    <?php endif; ?>

    <?php if ($hasUpcomingReservation): ?>
        <p class="warning" role="status">Suppression impossible : ce client a une réservation à venir. Annulez ou terminez d’abord cette réservation.</p>
    <?php else: ?>
        <form method="post" action="/admin/clients/<?= (int) $client['id'] ?>/supprimer">
            <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
            <input type="hidden" name="_submission_token" value="<?= $h($submissionToken) ?>">
            <div class="actions">
                <button type="submit">Oui, supprimer ce client</button>
                <a href="/admin/clients/<?= (int) $client['id'] ?>">Annuler</a>
            </div>
        </form>
    <?php endif; ?>
</main></body>
</html>
