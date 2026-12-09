<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Supprimer une gare — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:40rem;margin:3rem auto;background:white;padding:2rem;border-radius:1rem}
        .warning{padding:1rem;background:#fff3cd;color:#6a4b00;border-radius:.5rem}.error{color:#a32222}
        a{color:#176b4b}button{padding:.7rem 1rem;border:0;border-radius:.45rem;background:#a32222;color:white;cursor:pointer}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/gares">← Liste des gares</a></p>
    <h1>Confirmer la suppression</h1>
    <?php if ($flash !== null): ?><p class="error" role="alert"><?= $h($flash) ?></p><?php endif; ?>
    <p>Gare : <strong><?= $h($gare['nom']) ?>, <?= $h($gare['ville']) ?></strong></p>
    <?php if ($isUsed): ?>
        <p class="warning" role="status">Suppression refusée : cette gare est utilisée par un trajet.</p>
    <?php else: ?>
        <p>La gare sera supprimée définitivement.</p>
        <form method="post" action="/admin/gares/<?= (int) $gare['id'] ?>/supprimer">
            <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
            <button type="submit">Confirmer la suppression</button>
            <a href="/admin/gares">Annuler</a>
        </form>
    <?php endif; ?>
</main></body>
</html>
