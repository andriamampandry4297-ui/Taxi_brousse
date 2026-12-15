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
    <title>Réservations — Administration Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:90rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e1e9e5}
        .empty{padding:1rem;background:#f4f7f5;border-radius:.5rem}.flash{padding:.8rem;background:#e6f5ec;border-radius:.5rem}
        .error{background:#fde8e7;color:#8b1c13}.actions{display:flex;gap:.6rem;align-items:center;flex-wrap:wrap}
        .filters{display:flex;gap:.7rem;align-items:end;flex-wrap:wrap;margin:1rem 0}.filters label{display:grid;gap:.25rem}
        input,select,button{padding:.45rem;border:1px solid #b9c9c1;border-radius:.4rem}button{background:#176b4b;color:white;cursor:pointer}
        button.danger{background:#a32222}.inline{display:inline}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin">← Espace administrateur</a> · <a href="/admin/voyages">Voyages</a></p>
    <h1>Toutes les réservations</h1>
    <?php if ($flash !== null): ?><p class="flash <?= $flashType === 'error' ? 'error' : '' ?>" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <form class="filters" method="get" action="/admin/reservations">
        <label>Date du voyage<input type="date" name="date" value="<?= $h($filters['date']) ?>"></label>
        <label>Date d’encaissement<input type="date" name="date_paiement" value="<?= $h($filters['date_paiement']) ?>"></label>
        <label>Validation
            <select name="statut_validation">
                <option value="">Tous</option>
                <?php foreach ($validationLabels as $key => $label): ?>
                    <option value="<?= $h($key) ?>" <?= $filters['statut_validation'] === $key ? 'selected' : '' ?>><?= $h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Paiement
            <select name="statut_paiement">
                <option value="">Tous</option>
                <?php foreach ($paymentLabels as $key => $label): ?>
                    <option value="<?= $h($key) ?>" <?= $filters['statut_paiement'] === $key ? 'selected' : '' ?>><?= $h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if ($filters['voyage_id'] !== null): ?><input type="hidden" name="voyage_id" value="<?= (int) $filters['voyage_id'] ?>"><?php endif; ?>
        <button type="submit">Filtrer</button>
    </form>
    <?php if ($reservations === []): ?>
        <p class="empty">Aucune réservation ne correspond à ces filtres.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Client</th><th>Départ</th><th>Trajet</th><th>Places</th><th>À payer</th><th>Validation</th><th>Paiement</th><th>Confirmation</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= $h(trim(($reservation['client_prenom'] ?? '') . ' ' . $reservation['client_nom'])) ?><br>
                        <small><?= $h($reservation['client_telephone']) ?><?= $reservation['client_email'] ? ' · ' . $h($reservation['client_email']) : '' ?></small></td>
                    <td><?= $h($reservation['date_depart'] . ' ' . $reservation['heure_depart']) ?></td>
                    <td><?= $h($reservation['depart_ville'] . ' → ' . $reservation['arrivee_ville']) ?></td>
                    <td><?= (int) $reservation['nombre_places'] ?></td>
                    <td><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td>
                    <td><?= $h($validationLabels[$reservation['statut_validation']] ?? $reservation['statut_validation']) ?></td>
                    <td><?= $h($paymentLabels[$reservation['statut_paiement']] ?? $reservation['statut_paiement']) ?><br>
                        <small>Encaissé : <?= number_format((int) $reservation['montant_paye'], 0, ',', ' ') ?> Ar</small></td>
                    <td><?= (int) $reservation['confirmee'] === 1 ? 'Confirmée' : 'Non confirmée' ?></td>
                    <td><div class="actions">
                        <?php if ($reservation['statut_validation'] === 'en_attente'): ?>
                            <form class="inline" method="post" action="/admin/reservations/<?= (int) $reservation['id'] ?>/valider">
                                <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                                <button type="submit">Valider</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($reservation['statut_validation'] !== 'annulee'): ?>
                            <form class="inline" method="post" action="/admin/reservations/<?= (int) $reservation['id'] ?>/annuler" onsubmit="return confirm('Annuler cette réservation ? Aucun remboursement automatique ne sera effectué.')">
                                <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                                <button class="danger" type="submit">Annuler</button>
                            </form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main></body>
</html>
