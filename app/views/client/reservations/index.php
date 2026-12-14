<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$statusLabels = ['en_attente' => 'Acompte à payer', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée'];
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mes réservations — Taxi-brousse</title><link rel="stylesheet" href="/css/app.css"><style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}main{max-width:76rem;margin:auto;background:white;padding:2rem;border-radius:1rem}a{color:#176b4b}.notice{padding:.8rem;border-radius:.5rem;background:#e6f5ec}.error{background:#fde8e7;color:#8b1c13}.policy{padding:1rem;background:#f4f7f5;border-radius:.6rem}.reservation{margin:1rem 0;padding:1rem;border:1px solid #dce7e1;border-radius:.7rem}.actions{display:flex;gap:.7rem;flex-wrap:wrap;align-items:end}.actions label{display:grid;gap:.2rem}input,select,button{padding:.55rem;border:1px solid #b9c9c1;border-radius:.4rem}button{background:#176b4b;color:#fff;cursor:pointer}.secondary{background:#66766e}</style></head><body><main>
<p><a href="/client">← Espace client</a> · <a href="/client/voyages">Réserver un voyage</a></p><h1>Mes réservations</h1>
<?php if ($flash !== null): ?><p class="notice <?= $flashType === 'error' ? 'error' : '' ?>" role="status"><?= $h($flash) ?></p><?php endif; ?>
<aside class="policy"><strong>Règles de paiement</strong><ul><li>L’acompte demandé correspond au prix d’une place, quelle que soit la taille du groupe.</li><li>Déclarez le paiement dans les 30 minutes suivant la réservation pour garder les places.</li><li>La réservation est confirmée après vérification du paiement par la coopérative.</li><li>Le solde se paie à la caisse avant le départ. L’annulation en ligne est possible jusqu’à 24 heures avant le départ; si elle est acceptée, la coopérative rembourse intégralement les montants encaissés, manuellement.</li></ul></aside>
<?php if ($reservations === []): ?><p>Vous n’avez pas encore de réservation.</p><?php else: foreach ($reservations as $reservation):
    $status = $reservation['statut'];
    $pending = (int) ($reservation['paiement_a_verifier'] ?? 0) === 1;
    $rejected = (int) ($reservation['paiement_rejete'] ?? 0) === 1;
    $departure = strtotime($reservation['date_depart'] . ' ' . $reservation['heure_depart']);
    $canCancel = in_array($status, ['en_attente','confirmee'], true) && $departure > time() + 86400 && !$pending;
?>
<article class="reservation"><h2><?= $h($reservation['depart_ville']) ?> → <?= $h($reservation['arrivee_ville']) ?></h2>
<p><strong>Départ :</strong> <?= $h($reservation['date_depart']) ?> à <?= $h(substr($reservation['heure_depart'],0,5)) ?> · <strong>Places :</strong> <?= (int)$reservation['nombre_places'] ?></p>
<p><strong>Total :</strong> <?= number_format((int)$reservation['montant_total'],0,',',' ') ?> Ar · <strong>Payé :</strong> <?= number_format((int)$reservation['montant_paye'],0,',',' ') ?> Ar · <strong>Solde :</strong> <?= number_format((int)$reservation['solde'],0,',',' ') ?> Ar</p>
<p><strong>Statut :</strong> <?= $h($statusLabels[$status] ?? $status) ?>
<?php if ($pending): ?> — Paiement déclaré, vérification en cours.<?php elseif ($rejected && $status === 'en_attente'): ?> — Dernier paiement rejeté, vous pouvez déclarer un nouvel essai.<?php endif; ?></p>
<?php if ($status === 'annulee'): ?><p class="notice">Motif : <?= $h($reservation['motif_annulation'] ?? 'annulation') ?><?= $reservation['annulee_le'] ? ' · le ' . $h($reservation['annulee_le']) : '' ?>. Les places ont été libérées. La coopérative rembourse intégralement les paiements encaissés, puis les enregistre dans l’application.</p><?php endif; ?>
<?php if ($status === 'en_attente' && !$pending): ?><h3>Déclarer l’acompte</h3><p>Appelez la coopérative au numéro officiel qui vous a été communiqué avant de payer. Montant à transférer : <strong><?= number_format((int)$reservation['prix_place'],0,',',' ') ?> Ar</strong>. Saisissez ensuite les informations figurant sur le SMS de confirmation. Après un rejet, le délai de 30 minutes repart pour un nouvel essai.</p>
<form class="actions" method="post" action="/client/reservations/<?= (int)$reservation['id'] ?>/paiement"><input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
<label>Opérateur<select name="operateur" required><option value="">Choisir</option><option>MVola</option><option>Orange Money</option><option>Airtel Money</option></select></label>
<label>Numéro utilisé<input name="numero_payeur" required minlength="6" maxlength="20"></label><label>Référence du SMS<input name="reference" required maxlength="100"></label><button type="submit">Envoyer pour vérification</button></form>
<?php elseif ($status === 'confirmee' && (int)$reservation['solde'] > 0): ?><p>À régler à la caisse avant le départ : <strong><?= number_format((int)$reservation['solde'],0,',',' ') ?> Ar</strong>.</p>
<?php elseif ($status === 'confirmee' && (int)$reservation['solde'] === 0): ?><p><a href="/client/reservations/<?= (int)$reservation['id'] ?>/recu">Consulter le reçu final</a></p><?php endif; ?>
<?php if ($canCancel): ?><p><a class="secondary" href="/client/reservations/<?= (int)$reservation['id'] ?>/annuler">Demander l’annulation</a></p><?php elseif ($pending): ?><p>Pour annuler pendant la vérification, contactez la coopérative.</p><?php elseif (in_array($status,['en_attente','confirmee'],true) && $departure > time()): ?><p>L’annulation en ligne est fermée moins de 24 heures avant le départ.</p><?php endif; ?>
</article><?php endforeach; endif; ?>
</main></body></html>
