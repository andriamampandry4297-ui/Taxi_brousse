<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accueil — Taxi-brousse</title><link rel="stylesheet" href="/css/app.css">
    <style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}main{max-width:64rem;margin:2rem auto;background:#fff;padding:2rem;border-radius:1rem}a{color:#176b4b}.search,.departures{display:flex;gap:1rem;flex-wrap:wrap}.search{padding:1rem;background:#f4f7f5;border-radius:.8rem}.search label{display:grid;gap:.3rem}.search input,.search select,.search button{padding:.65rem;border:1px solid #b9c9c1;border-radius:.4rem}.search button{background:#176b4b;color:white;cursor:pointer}.departures article{flex:1 1 14rem;padding:1rem;border:1px solid #dce7e1;border-radius:.7rem}.top{display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap}</style>
</head>
<body><main>
    <header class="top"><div><p>Coopérative de transport</p><h1>Voyagez simplement</h1><p>Recherchez les prochains départs et consultez les places disponibles.</p></div>
        <nav><?php if ($user): ?><a href="<?= $h(Auth::homeForRole($user['role'])) ?>">Mon espace</a><?php else: ?><a href="/connexion">Connexion</a> · <a href="/inscription">Créer un compte</a><?php endif; ?></nav>
    </header>
    <form class="search" method="get" action="/voyages">
        <label>Ville de départ<select name="depart"><option value="">Toutes les villes</option><?php foreach ($cities as $city): ?><option value="<?= $h($city) ?>"><?= $h($city) ?></option><?php endforeach; ?></select></label>
        <label>Ville d’arrivée<select name="arrivee"><option value="">Toutes les villes</option><?php foreach ($cities as $city): ?><option value="<?= $h($city) ?>"><?= $h($city) ?></option><?php endforeach; ?></select></label>
        <label>Date<input type="date" name="date" min="<?= date('Y-m-d') ?>"></label>
        <button type="submit">Rechercher</button>
    </form>
    <section><h2>Prochains départs</h2>
        <?php if ($upcoming === []): ?><p>Aucun départ programmé pour le moment.</p><?php else: ?><div class="departures">
            <?php foreach ($upcoming as $trip): ?><article><strong><?= $h($trip['ville_depart']) ?> → <?= $h($trip['ville_arrivee']) ?></strong><p><?= $h($trip['date_depart']) ?> à <?= $h(substr($trip['heure_depart'], 0, 5)) ?></p><p><?= number_format((int) $trip['prix'], 0, ',', ' ') ?> Ar · <?= (int) $trip['places_libres'] ?> place(s) libre(s)</p><a href="/voyages/<?= (int) $trip['id'] ?>">Voir le voyage</a></article><?php endforeach; ?>
        </div><?php endif; ?>
        <p><a href="/voyages">Voir tous les voyages</a></p>
    </section>
</main></body></html>
