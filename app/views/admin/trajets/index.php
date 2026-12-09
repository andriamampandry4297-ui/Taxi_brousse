<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trajets — Administration Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:72rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}button,.button{display:inline-block;padding:.55rem .8rem;border:0;border-radius:.4rem;background:#176b4b;color:white;text-decoration:none;cursor:pointer}
        table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e1e9e5}
        .flash{padding:.8rem;background:#e6f5ec;border-radius:.5rem}.empty{padding:1rem;background:#f4f7f5;border-radius:.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin">← Espace administrateur</a></p>
    <h1>Gestion des trajets</h1>
    <?php if ($flash !== null): ?><p class="flash" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <p><a class="button" href="/admin/trajets/nouveau">Ajouter un trajet</a></p>
    <?php if ($trajets === []): ?>
        <p class="empty">Aucun trajet enregistré.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Départ</th><th>Arrivée</th><th>Distance</th><th>Durée estimée</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($trajets as $trajet): ?>
                <tr>
                    <td><?= $h($trajet['depart_nom'] . ' — ' . $trajet['depart_ville']) ?></td>
                    <td><?= $h($trajet['arrivee_nom'] . ' — ' . $trajet['arrivee_ville']) ?></td>
                    <td><?= $trajet['distance'] === null ? '—' : $h((string) $trajet['distance']) . ' km' ?></td>
                    <td><?= $trajet['duree_estimee_min'] === null ? '—' : (int) $trajet['duree_estimee_min'] . ' min' ?></td>
                    <td><a href="/admin/trajets/<?= (int) $trajet['id'] ?>/modifier">Modifier</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main></body>
</html>
