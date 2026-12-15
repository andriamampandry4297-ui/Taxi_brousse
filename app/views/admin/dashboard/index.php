<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$voyageLink = static fn (string $departure = ''): string =>
    '/admin/voyages?' . http_build_query(array_filter([
        'date' => $date,
        'depart' => $departure,
    ], static fn ($value): bool => $value !== ''));
$reservationLink = static fn (array $filters): string =>
    '/admin/reservations?' . http_build_query($filters);
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord — Administration Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:76rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:1rem;margin:1.5rem 0}
        .card{display:block;padding:1.2rem;background:#f4f7f5;border-radius:.7rem;text-decoration:none}
        .card strong{display:block;font-size:1.8rem}.card span{display:block}.date-form{display:flex;gap:.7rem;align-items:end}
        input,button{padding:.5rem;border:1px solid #b9c9c1;border-radius:.4rem}button{background:#176b4b;color:white;cursor:pointer}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin">← Espace administrateur</a></p>
    <h1>Tableau de bord administratif</h1>
    <form class="date-form" method="get" action="/admin">
        <label>Journée sélectionnée
            <input type="date" name="date" value="<?= $h($date) ?>">
        </label>
        <button type="submit">Afficher</button>
    </form>
    <section class="cards" aria-label="Activité des voyages">
        <a class="card" href="<?= $h($voyageLink()) ?>"><span>Voyages programmés</span><strong><?= $stats['voyages_programmes'] ?></strong></a>
        <a class="card" href="<?= $h($voyageLink('1')) ?>"><span>Véhicules déjà partis</span><strong><?= $stats['vehicules_partis'] ?></strong></a>
        <a class="card" href="<?= $h($voyageLink('0')) ?>"><span>Voyages en attente de départ</span><strong><?= $stats['voyages_en_attente'] ?></strong></a>
        <a class="card" href="<?= $h($reservationLink(['date_paiement' => $date, 'statut_paiement' => 'payee'])) ?>">
            <span>Chiffre d’affaires encaissé ce jour</span><strong><?= number_format($stats['chiffre_affaires'], 0, ',', ' ') ?> Ar</strong>
        </a>
    </section>
    <section class="cards" aria-label="Réservations des voyages de la journée">
        <a class="card" href="<?= $h($reservationLink(['date' => $date, 'statut_validation' => 'validee', 'statut_paiement' => 'payee'])) ?>">
            <span>Réservations validées et payées</span><strong><?= $stats['reservations_payees'] ?></strong>
        </a>
        <a class="card" href="<?= $h($reservationLink(['date' => $date, 'statut_validation' => 'validee', 'statut_paiement' => 'impayee'])) ?>">
            <span>Validées, en attente de paiement</span><strong><?= $stats['reservations_impayees'] ?></strong>
        </a>
        <a class="card" href="<?= $h($reservationLink(['date' => $date, 'statut_validation' => 'annulee'])) ?>">
            <span>Réservations annulées</span><strong><?= $stats['reservations_annulees'] ?></strong>
        </a>
    </section>
    <h2>Gestion administrative</h2>
    <p>
        <a href="/admin/clients">Clients</a> ·
        <a href="/admin/reservations">Réservations</a> ·
        <a href="/admin/paiements">Paiements à vérifier</a> ·
        <a href="/admin/voyages">Voyages et chiffre d’affaires par voyage</a> ·
        <a href="/admin/gares">Gares</a> ·
        <a href="/admin/trajets">Trajets</a> ·
        <a href="/admin/vehicules">Véhicules</a> ·
        <a href="/admin/chauffeurs">Chauffeurs</a>
    </p>
</main></body>
</html>
