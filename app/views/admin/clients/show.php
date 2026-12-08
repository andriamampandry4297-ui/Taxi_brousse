<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client #<?= (int) $client['id'] ?> — Administration Taxi-brousse</title>
</head>
<body>
    <main>
        <p><a href="/admin/clients">← Liste des clients</a></p>
        <h1>Fiche client</h1>
        <dl>
            <dt>Nom</dt><dd><?= $h($client['nom']) ?></dd>
            <dt>Prénom</dt><dd><?= $h($client['prenom'] ?? '') ?></dd>
            <dt>Téléphone</dt><dd><?= $h($client['telephone']) ?></dd>
            <dt>Compte utilisateur</dt><dd><?= $client['id_utilisateur'] === null ? 'Sans compte' : 'Avec compte' ?></dd>
        </dl>
        <h2>Réservations</h2>
        <p>Les réservations seront affichées à l’étape 6.</p>
    </main>
</body>
</html>
