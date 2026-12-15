<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client #<?= (int) $client['id'] ?> — Administration Taxi-brousse</title>
    <style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}main{max-width:52rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}a{color:#176b4b}dt{font-weight:700;margin-top:.75rem}.success{padding:1rem;background:#e6f5ec;color:#145a37;border-radius:.5rem}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.65rem;border-bottom:1px solid #e1e9e5}</style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/clients">← Liste des clients</a></p>
    <?php if ($flash !== null): ?><p class="success" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <h1>Fiche client</h1>
    <dl>
        <dt>Nom</dt><dd><?= $h($client['nom']) ?></dd>
        <dt>Prénom</dt><dd><?= $h($client['prenom'] ?? '') ?></dd>
        <dt>Téléphone</dt><dd><?= $h($client['telephone']) ?></dd>
        <dt>Compte utilisateur</dt><dd><?= $client['id_utilisateur'] === null ? 'Sans compte' : 'Avec compte' ?></dd>
        <dt>Créé le</dt><dd><?= $h($client['cree_le']) ?></dd>
    </dl>
    <p><a href="/admin/clients/<?= (int) $client['id'] ?>/modifier">Modifier ce client</a></p>
    <p><a href="/admin/clients/<?= (int) $client['id'] ?>/supprimer">Supprimer ce client</a></p>

    <h2>Réservations</h2>
    <?php if ($reservations === []): ?>
        <p>Aucune réservation enregistrée pour ce client.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Départ</th><th>Trajet</th><th>Places</th><th>Montant</th><th>Validation</th><th>Paiement</th></tr></thead>
            <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= $h(($reservation['date_depart'] ?? 'Date inconnue') . ' ' . ($reservation['heure_depart'] ?? '')) ?></td>
                    <td><?= $h(($reservation['ville_depart'] ?? '—') . ' → ' . ($reservation['ville_arrivee'] ?? '—')) ?></td>
                    <td><?= (int) $reservation['nombre_places'] ?></td>
                    <td><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td>
                    <td><?= $h($reservation['statut_validation']) ?></td>
                    <td><?= $h($reservation['statut_paiement']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main></body>
</html>
