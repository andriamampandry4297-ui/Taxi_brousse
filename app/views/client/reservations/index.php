<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$validationLabels = ['en_attente' => 'En attente de validation', 'validee' => 'Validée', 'annulee' => 'Annulée'];
$paymentLabels = ['impayee' => 'Impayée', 'payee' => 'Payée'];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes réservations — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:72rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e1e9e5}
        .flash{padding:.8rem;background:#e6f5ec;border-radius:.5rem}.error{background:#fde8e7;color:#8b1c13}.notice{padding:.8rem;background:#fff3cd;color:#6a4b00;border-radius:.5rem}
        button{padding:.45rem .7rem;border:0;border-radius:.4rem;background:#176b4b;color:white;cursor:pointer}
        .empty{padding:1rem;background:#f4f7f5;border-radius:.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/client">← Espace client</a> · <a href="/client/voyages">Réserver un voyage</a></p>
    <h1>Mes réservations</h1>
    <?php if ($flash !== null): ?><p class="flash <?= $flashType === 'error' ? 'error' : '' ?>" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <?php if ($reservations === []): ?>
        <p class="empty">Vous n’avez pas encore de réservation.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Départ</th><th>Trajet</th><th>Places</th><th>Total</th><th>Validation</th><th>Paiement</th><th>État</th></tr></thead>
            <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= $h($reservation['date_depart'] . ' ' . $reservation['heure_depart']) ?></td>
                    <td><?= $h($reservation['depart_ville'] . ' — ' . $reservation['depart_nom'] . ' → ' . $reservation['arrivee_ville'] . ' — ' . $reservation['arrivee_nom']) ?></td>
                    <td><?= (int) $reservation['nombre_places'] ?></td>
                    <td><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td>
                    <td><?= $h($validationLabels[$reservation['statut_validation']] ?? $reservation['statut_validation']) ?></td>
                    <td><?= $h($paymentLabels[$reservation['statut_paiement']] ?? $reservation['statut_paiement']) ?></td>
                    <td>
                        <?php if ((int) $reservation['confirmee'] === 1): ?>
                            Confirmée
                        <?php elseif ($reservation['statut_validation'] === 'validee' && $reservation['statut_paiement'] === 'impayee'): ?>
                            En attente de paiement
                            <form method="post" action="/client/reservations/<?= (int) $reservation['id'] ?>/payer">
                                <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                                <button type="submit"><?= (int) $reservation['montant_total'] === 0 ? 'Confirmer la réservation gratuite' : 'Enregistrer le paiement (simulation)' ?></button>
                            </form>
                            <?php if ((int) $reservation['montant_total'] > 0): ?><small>Aucun débit bancaire réel n’est effectué.</small><?php endif; ?>
                        <?php else: ?>
                            Non confirmée
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($reservation['voyage_statut'] === 'annule' || $reservation['statut_validation'] === 'annulee'): ?>
                    <tr><td colspan="7"><p class="notice" role="status">Votre voyage du <?= $h($reservation['date_depart']) ?> a été annulé. Votre réservation est marquée comme annulée.</p></td></tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main></body>
</html>
