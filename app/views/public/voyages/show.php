<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$free = (int) $voyage['places_libres'];
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Détail du voyage</title><link rel="stylesheet" href="/css/app.css"><style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}main{max-width:48rem;margin:2rem auto;background:white;padding:2rem;border-radius:1rem}a{color:#176b4b}.card{padding:1rem;background:#f4f7f5;border-radius:.7rem}button{padding:.65rem 1rem;background:#176b4b;color:white;border:0;border-radius:.4rem}button:disabled{background:#77877f}</style></head><body><main>
<p><a href="/voyages">← Programme</a></p><h1><?= $h($voyage['ville_depart']) ?> → <?= $h($voyage['ville_arrivee']) ?></h1>
<section class="card"><p><strong>Départ :</strong> <?= $h($voyage['gare_depart_nom']) ?>, <?= $h($voyage['ville_depart']) ?></p><p><strong>Arrivée :</strong> <?= $h($voyage['gare_arrivee_nom']) ?>, <?= $h($voyage['ville_arrivee']) ?></p><p><strong>Horaire :</strong> <?= $h($voyage['date_depart']) ?> à <?= $h(substr($voyage['heure_depart'],0,5)) ?></p>
<?php if (!empty($voyage['duree_estimee_min'])): ?><p><strong>Durée estimée :</strong> <?= (int)$voyage['duree_estimee_min'] ?> minutes</p><?php endif; ?>
<p><strong>Véhicule :</strong> <?= $h(trim(($voyage['marque'] ?? '') . ' ' . ($voyage['modele'] ?? '') . ' ' . $voyage['immatriculation'])) ?></p><p><strong>Prix par place :</strong> <?= number_format((int)$voyage['prix'],0,',',' ') ?> Ar</p><p><strong>Places restantes :</strong> <?= $free ?></p></section>
<h2>Réservation</h2>
<?php if ($free === 0): ?><p>Ce voyage est complet.</p>
<?php elseif (empty($user)): ?><p><a href="/connexion">Connectez-vous pour réserver ce voyage</a></p>
<?php elseif (($user['role'] ?? '') === 'client'): ?><form method="post" action="/client/voyages/<?= (int)$voyage['id'] ?>/reserver"><input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>"><label for="seats">Nombre de places</label> <select id="seats" name="nombre_places"><?php for($n=1;$n<=min(10,$free);$n++): ?><option value="<?= $n ?>"><?= $n ?></option><?php endfor; ?></select> <button type="submit">Réserver</button></form>
<?php else: ?><p>La réservation est réservée aux comptes client.</p><?php endif; ?>
</main></body></html>
