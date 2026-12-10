<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$query = $filters + ['tri' => $sort, 'sens' => $direction];
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Programme des voyages</title><link rel="stylesheet" href="/css/app.css"><style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}main{max-width:70rem;margin:auto;background:white;padding:2rem;border-radius:1rem}a{color:#176b4b}.filters{display:flex;gap:.8rem;flex-wrap:wrap;align-items:end;padding:1rem;background:#f4f7f5;border-radius:.7rem}.filters label{display:grid;gap:.3rem}.filters input,.filters select,.filters button{padding:.55rem;border:1px solid #b9c9c1;border-radius:.4rem}.trip{display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:1rem 0;border-bottom:1px solid #dce7e1}.badge{display:inline-block;padding:.2rem .55rem;border-radius:2rem;background:#e5f3eb}.badge.low{background:#fff0cb}.badge.full{background:#fde2df}.empty{padding:1rem;background:#f4f7f5}.pages{display:flex;gap:.8rem;margin-top:1rem}</style></head><body><main>
<p><a href="/">← Accueil</a></p><h1>Programme des voyages</h1>
<form class="filters" method="get" action="/voyages">
<label>Départ<select name="depart"><option value="">Toutes les villes</option><?php foreach ($cities as $city): ?><option value="<?= $h($city) ?>" <?= $filters['depart'] === $city ? 'selected' : '' ?>><?= $h($city) ?></option><?php endforeach; ?></select></label>
<label>Arrivée<select name="arrivee"><option value="">Toutes les villes</option><?php foreach ($cities as $city): ?><option value="<?= $h($city) ?>" <?= $filters['arrivee'] === $city ? 'selected' : '' ?>><?= $h($city) ?></option><?php endforeach; ?></select></label>
<label>Date<input type="date" name="date" value="<?= $h($filters['date']) ?>"></label>
<label>Trier par<select name="tri"><?php foreach (['date'=>'Date','prix'=>'Prix','places'=>'Places libres'] as $key=>$label): ?><option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
<label>Sens<select name="sens"><option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>Croissant</option><option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>Décroissant</option></select></label><button type="submit">Filtrer</button>
</form>
<p><?= (int) $total ?> voyage(s) trouvé(s)</p>
<?php if ($voyages === []): ?><p class="empty">Aucun voyage ne correspond à votre recherche.</p><?php else: foreach ($voyages as $trip): $free=(int)$trip['places_libres']; $badge=$free===0?'Complet':($free<=3?'Peu de places':$free.' places libres'); $class=$free===0?'full':($free<=3?'low':''); ?>
<article class="trip"><div><strong><?= $h($trip['ville_depart']) ?> → <?= $h($trip['ville_arrivee']) ?></strong><div><?= $h($trip['gare_depart_nom']) ?> → <?= $h($trip['gare_arrivee_nom']) ?></div><div><?= $h($trip['date_depart']) ?> à <?= $h(substr($trip['heure_depart'],0,5)) ?> · <?= number_format((int)$trip['prix'],0,',',' ') ?> Ar</div></div><div><span class="badge <?= $class ?>"><?= $badge ?></span><p><a href="/voyages/<?= (int)$trip['id'] ?>">Détails du voyage</a></p></div></article>
<?php endforeach; endif; ?>
<nav class="pages" aria-label="Pagination"><?php if ($page>1): ?><a href="/voyages?<?= $h(http_build_query($query+['page'=>$page-1])) ?>">← Précédent</a><?php endif; ?><span>Page <?= (int)$page ?> / <?= (int)$totalPages ?></span><?php if ($page<$totalPages): ?><a href="/voyages?<?= $h(http_build_query($query+['page'=>$page+1])) ?>">Suivant →</a><?php endif; ?></nav>
</main></body></html>
