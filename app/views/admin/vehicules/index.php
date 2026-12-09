<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$statusLabels = [
    'disponible' => 'Disponible',
    'maintenance' => 'Maintenance',
    'hors_service' => 'Hors service',
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Véhicules — Administration Taxi-brousse</title>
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
    <h1>Gestion des véhicules</h1>
    <?php if ($flash !== null): ?><p class="flash" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <p><a class="button" href="/admin/vehicules/nouveau">Ajouter un véhicule</a></p>
    <?php if ($vehicules === []): ?>
        <p class="empty">Aucun véhicule enregistré.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Immatriculation</th><th>Marque</th><th>Modèle</th><th>Places</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($vehicules as $vehicule): ?>
                <tr>
                    <td><?= $h($vehicule['immatriculation']) ?></td>
                    <td><?= $h($vehicule['marque'] ?? '') ?></td>
                    <td><?= $h($vehicule['modele'] ?? '') ?></td>
                    <td><?= (int) $vehicule['capacite'] ?></td>
                    <td><?= $h($statusLabels[$vehicule['statut']] ?? $vehicule['statut']) ?></td>
                    <td><a href="/admin/vehicules/<?= (int) $vehicule['id'] ?>/modifier">Modifier</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main></body>
</html>
