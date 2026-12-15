<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$actionLabels = [
    'voyage.programme' => 'Voyage programmé',
    'voyage.modifie' => 'Voyage modifié',
    'voyage.depart_effectue' => 'Départ effectué',
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Historique du voyage — Administration Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:76rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e1e9e5}
        pre{white-space:pre-wrap;overflow-wrap:anywhere;margin:0}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/voyages">← Gestion des voyages</a> · <a href="/admin/voyages/<?= (int) $voyage['id'] ?>/modifier">Modifier le voyage</a></p>
    <h1>Historique du voyage #<?= (int) $voyage['id'] ?></h1>
    <?php if ($history === []): ?>
        <p>Aucune modification historisée.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Date</th><th>Utilisateur</th><th>Opération</th><th>Détails</th></tr></thead>
            <tbody>
            <?php foreach ($history as $entry): ?>
                <tr>
                    <td><?= $h($entry['cree_le']) ?></td>
                    <td><?= $h($entry['utilisateur_nom'] ?? 'Utilisateur supprimé') ?></td>
                    <td><?= $h($actionLabels[$entry['action']] ?? $entry['action']) ?></td>
                    <td><pre><?= $h($entry['details'] ?? '') ?></pre></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main></body>
</html>
