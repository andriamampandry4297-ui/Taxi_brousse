<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Annuler la réservation</title><link rel="stylesheet" href="/css/app.css"><style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}main{max-width:42rem;margin:3rem auto;background:white;padding:2rem;border-radius:1rem}a{color:#176b4b}.notice{padding:1rem;background:#fff3cd;border-radius:.5rem}button{padding:.65rem 1rem;background:#9b2820;color:white;border:0;border-radius:.4rem}</style></head><body><main>
<p><a href="/client/reservations">← Mes réservations</a></p><h1>Confirmer l’annulation</h1>
<p>Réservation n°<?= (int)$reservation['id'] ?> : <?= $h($reservation['depart_ville']) ?> → <?= $h($reservation['arrivee_ville']) ?>, le <?= $h($reservation['date_depart']) ?> à <?= $h(substr($reservation['heure_depart'],0,5)) ?>.</p>
<p class="notice">Une annulation libère les places. Les montants encaissés seront remboursés intégralement par la coopérative, sans remboursement automatique dans l’application.</p>
<?php if (!$reservation['annulation_autorisee']): ?><p><?php if ($reservation['paiement_a_verifier']): ?>Un paiement est en vérification. Contactez la coopérative pour annuler.<?php else: ?>L’annulation en ligne n’est plus possible (voyage parti, déjà annulé ou départ dans moins de 24 heures). Contactez la coopérative si nécessaire.<?php endif; ?></p>
<?php else: ?><form method="post" action="/client/reservations/<?= (int)$reservation['id'] ?>/annuler"><input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>"><button type="submit">Confirmer l’annulation</button></form><?php endif; ?>
</main></body></html>
