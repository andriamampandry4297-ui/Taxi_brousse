<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$statusLabels = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée'];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réservations — Administration Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:74rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e1e9e5}
        .empty{padding:1rem;background:#f4f7f5;border-radius:.5rem}.cancelled{padding:.8rem;background:#fff3cd;color:#6a4b00;border-radius:.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin">← Espace administrateur</a> · <a href="/admin/voyages">Voyages</a></p>
    <h1>Toutes les réservations</h1>
    <?php if ($flash !== null): ?><p class="cancelled" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <?php if ($reservations === []): ?>
        <p class="empty">Aucune réservation enregistrée.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Client</th><th>Départ</th><th>Trajet</th><th>Places</th><th>Total</th><th>Statut réservation</th><th>Statut voyage</th></tr></thead>
            <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= $h(trim(($reservation['client_prenom'] ?? '') . ' ' . $reservation['client_nom'])) ?></td>
                    <td><?= $h($reservation['date_depart'] . ' ' . $reservation['heure_depart']) ?></td>
                    <td><?= $h($reservation['depart_ville'] . ' → ' . $reservation['arrivee_ville']) ?></td>
                    <td><?= (int) $reservation['nombre_places'] ?></td>
                    <td><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td>
                    <td><?= $h($statusLabels[$reservation['statut']] ?? $reservation['statut']) ?></td>
                    <td><?= $reservation['voyage_statut'] === 'annule' ? 'Annulé' : $h($reservation['voyage_statut']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main></body>
</html>
