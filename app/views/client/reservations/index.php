<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$statusLabels = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée'];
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
        .flash{padding:.8rem;background:#e6f5ec;border-radius:.5rem}.notice{padding:.8rem;background:#fff3cd;color:#6a4b00;border-radius:.5rem}
        .empty{padding:1rem;background:#f4f7f5;border-radius:.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/client">← Espace client</a> · <a href="/client/voyages">Réserver un voyage</a></p>
    <h1>Mes réservations</h1>
    <?php if ($flash !== null): ?><p class="flash" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <?php if ($reservations === []): ?>
        <p class="empty">Vous n’avez pas encore de réservation.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Départ</th><th>Trajet</th><th>Places</th><th>Total</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= $h($reservation['date_depart'] . ' ' . $reservation['heure_depart']) ?></td>
                    <td><?= $h($reservation['depart_ville'] . ' — ' . $reservation['depart_nom'] . ' → ' . $reservation['arrivee_ville'] . ' — ' . $reservation['arrivee_nom']) ?></td>
                    <td><?= (int) $reservation['nombre_places'] ?></td>
                    <td><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td>
                    <td><?= $h($statusLabels[$reservation['statut']] ?? $reservation['statut']) ?></td>
                </tr>
                <tr><td colspan="5">
                    <p>Payé : <strong><?= number_format((int) $reservation['montant_paye'], 0, ',', ' ') ?> Ar</strong>
                        · Solde : <strong><?= number_format((int) $reservation['solde'], 0, ',', ' ') ?> Ar</strong></p>
                    <?php if ($reservation['motif_annulation'] === 'expiree'): ?>
                        <p class="notice">Le délai de 30 minutes est écoulé. Les places ont été libérées.</p>
                    <?php elseif ($reservation['paiement_a_verifier']): ?>
                        <p class="notice">Votre paiement a été déclaré et attend la vérification de la coopérative.</p>
                    <?php elseif ($reservation['paiement_rejete']): ?>
                        <p class="notice">Le dernier paiement a été rejeté. Vous pouvez déclarer un nouveau transfert.</p>
                    <?php endif; ?>
                    <?php if ($reservation['confirmee'] && (int) $reservation['solde'] > 0): ?>
                        <p class="notice">Votre acompte est vérifié et votre réservation est confirmée. Le solde peut être réglé en caisse à la gare ou déclaré en Mobile Money.</p>
                    <?php endif; ?>
                    <?php if ($reservation['statut_validation'] !== 'annulee' && (int) $reservation['solde'] > 0
                        && !$reservation['paiement_a_verifier'] && $reservation['voyage_statut'] === 'programme'
                        && strtotime($reservation['date_depart'] . ' ' . $reservation['heure_depart']) > time()): ?>
                        <details>
                            <summary>Déclarer un paiement Mobile Money</summary>
                            <p>Contactez la coopérative pour obtenir son numéro avant le transfert. Après le transfert, saisissez la référence du SMS. Le paiement sera confirmé par un responsable.</p>
                            <form method="post" action="/client/reservations/<?= (int) $reservation['id'] ?>/paiement">
                                <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                                <label>Montant à transférer
                                    <select name="type_paiement" required>
                                        <option value="acompte">Acompte : <?= number_format(min((int) $reservation['prix_unitaire'], (int) $reservation['solde']), 0, ',', ' ') ?> Ar</option>
                                        <option value="solde_complet">Tout le solde : <?= number_format((int) $reservation['solde'], 0, ',', ' ') ?> Ar</option>
                                    </select>
                                </label>
                                <label>Opérateur
                                    <select name="operateur" required>
                                        <option value="MVola">MVola</option>
                                        <option value="Orange Money">Orange Money</option>
                                        <option value="Airtel Money">Airtel Money</option>
                                    </select>
                                </label>
                                <label>Numéro utilisé <input name="numero_payeur" required minlength="6" maxlength="20"></label>
                                <label>Référence de transaction <input name="reference" required maxlength="100"></label>
                                <button type="submit">J’ai effectué le transfert</button>
                            </form>
                        </details>
                    <?php endif; ?>
                    <?php if ($reservation['confirmee'] && (int) $reservation['montant_paye'] > 0): ?>
                        <p><a href="/client/reservations/<?= (int) $reservation['id'] ?>/recu">Voir le reçu</a></p>
                    <?php endif; ?>
                </td></tr>
                <?php if ($reservation['voyage_statut'] === 'annule' || $reservation['statut'] === 'annulee'): ?>
                    <tr><td colspan="5"><p class="notice" role="status">Votre voyage du <?= $h($reservation['date_depart']) ?> a été annulé. Votre réservation est marquée comme annulée.</p></td></tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main></body>
</html>
