<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réserver un voyage — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:70rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}button{padding:.55rem .8rem;border:0;border-radius:.4rem;background:#176b4b;color:white;cursor:pointer}
        select{padding:.5rem;border:1px solid #b9c9c1;border-radius:.4rem}table{width:100%;border-collapse:collapse;margin-top:1rem}
        th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e1e9e5}.flash{padding:.8rem;background:#e6f5ec;border-radius:.5rem}
        .error{background:#fde8e7;color:#8b1c13}.empty{padding:1rem;background:#f4f7f5;border-radius:.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/client">← Espace client</a> · <a href="/client/reservations">Mes réservations</a></p>
    <h1>Voyages disponibles</h1>
    <?php if ($flash !== null): ?><p class="flash <?= $flashType === 'error' ? 'error' : '' ?>" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <?php if ($voyages === []): ?>
        <p class="empty">Aucun voyage avec des places disponibles pour le moment.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Départ</th><th>Trajet</th><th>Véhicule</th><th>Places restantes</th><th>Prix par place</th><th>Réserver</th></tr></thead>
            <tbody>
            <?php foreach ($voyages as $voyage): ?>
                <tr>
                    <td><?= $h($voyage['date_depart'] . ' ' . $voyage['heure_depart']) ?></td>
                    <td><?= $h($voyage['ville_depart'] . ' — ' . $voyage['gare_depart_nom'] . ' → ' . $voyage['ville_arrivee'] . ' — ' . $voyage['gare_arrivee_nom']) ?></td>
                    <td><?= $h($voyage['immatriculation']) ?></td>
                    <td><?= (int) $voyage['places_libres'] ?></td>
                    <td><?= number_format((int) $voyage['prix'], 0, ',', ' ') ?> Ar</td>
                    <td>
                        <form method="post" action="/client/voyages/<?= (int) $voyage['id'] ?>/reserver">
                            <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                            <label for="places-<?= (int) $voyage['id'] ?>">Places</label>
                            <select class="seat-count" id="places-<?= (int) $voyage['id'] ?>" name="nombre_places">
                                <?php for ($seats = 1; $seats <= min(10, (int) $voyage['places_libres']); $seats++): ?>
                                    <option value="<?= $seats ?>"><?= $seats ?></option>
                                <?php endfor; ?>
                            </select>
                            <p>Total estimé : <strong class="booking-total"></strong></p>
                            <button type="submit">Réserver</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <script>
    document.querySelectorAll('form[action*="/reserver"]').forEach((form) => {
        const select = form.querySelector('.seat-count');
        const output = form.querySelector('.booking-total');
        const unitPrice = Number(form.closest('tr').querySelector('td:nth-child(5)').textContent.replace(/[^0-9]/g, ''));
        const updateTotal = () => { output.textContent = new Intl.NumberFormat('fr-FR').format(unitPrice * Number(select.value)) + ' Ar'; };
        select.addEventListener('change', updateTotal);
        updateTotal();
    });
    </script>
</main></body>
</html>
