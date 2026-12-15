<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paiements à vérifier — Taxi-brousse</title>
    <link rel="stylesheet" href="/css/app.css">
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:80rem;margin:1rem auto;background:#fff;padding:2rem;border-radius:1rem}
        a{color:#176b4b}table{width:100%;border-collapse:collapse;margin-top:1rem}
        th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e1e9e5;vertical-align:top}
        button{padding:.55rem .8rem;border:0;border-radius:.4rem;color:#fff;cursor:pointer}
        .approve{background:#176b4b}.reject{background:#9b2c2c}.actions{display:flex;gap:.5rem}
        .flash,.empty{padding:1rem;background:#e6f5ec;border-radius:.5rem}
        .error{background:#fde8e7;color:#8b1c13}
    </style>
</head>
<body><main>
    <p><a href="/admin">← Espace administrateur</a> · <a href="/admin/reservations">Toutes les réservations</a></p>
    <h1>Paiements Mobile Money à vérifier</h1>
    <?php if ($flash !== null): ?>
        <p class="flash <?= $flashType === 'error' ? 'error' : '' ?>" role="status"><?= $h($flash) ?></p>
    <?php endif; ?>
    <?php if ($payments === []): ?>
        <p class="empty">Aucun paiement n’attend de vérification.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Client et réservation</th><th>Départ</th><th>Déclaré par le client</th><th>Montant</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $payment): ?>
                <tr>
                    <td><?= $h(trim($payment['client_prenom'] . ' ' . $payment['client_nom'])) ?> · réservation #<?= (int) $payment['reservation_id'] ?></td>
                    <td><?= $h($payment['depart_ville'] . ' → ' . $payment['arrivee_ville']) ?><br><?= $h($payment['date_depart'] . ' ' . $payment['heure_depart']) ?></td>
                    <td><?= $h($payment['operateur'] ?? '') ?><br><?= $h($payment['numero_payeur'] ?? '') ?><br>Référence : <strong><?= $h($payment['reference'] ?? '') ?></strong><br>Déclaré le <?= $h($payment['cree_le']) ?></td>
                    <td><?= number_format((int) $payment['montant'], 0, ',', ' ') ?> Ar<br>Acompte indicatif : <?= number_format((int) $payment['acompte_attendu'], 0, ',', ' ') ?> Ar</td>
                    <td><div class="actions">
                        <form method="post" action="/admin/paiements/<?= (int) $payment['paiement_id'] ?>/confirmer">
                            <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                            <button class="approve" type="submit">Confirmer reçu</button>
                        </form>
                        <form method="post" action="/admin/paiements/<?= (int) $payment['paiement_id'] ?>/rejeter">
                            <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                            <button class="reject" type="submit">Rejeter</button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p>Vérifiez le montant et la référence sur le compte de la coopérative avant de confirmer.</p>
    <?php endif; ?>
</main></body>
</html>
