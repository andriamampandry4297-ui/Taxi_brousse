<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$statusLabels = ['programme' => 'Programmé', 'annule' => 'Annulé', 'termine' => 'Terminé'];
$pageUrl = static function (int $targetPage) use ($filters, $sortKey, $direction): string {
    return '/admin/voyages?' . http_build_query([
        'date' => $filters['date'],
        'statut' => $filters['statut'],
        'id_trajet' => $filters['id_trajet'],
        'depart' => $filters['depart'],
        'tri' => $sortKey,
        'sens' => $direction,
        'page' => $targetPage,
    ]);
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Voyages — Administration Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:78rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}button,.button{display:inline-block;padding:.5rem .75rem;border:0;border-radius:.4rem;background:#176b4b;color:white;text-decoration:none;cursor:pointer}
        button.danger{background:#a32222}input,select{padding:.5rem;border:1px solid #b9c9c1;border-radius:.4rem}
        table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{text-align:left;padding:.65rem;border-bottom:1px solid #e1e9e5}
        .flash{padding:.8rem;background:#e6f5ec;border-radius:.5rem}.error{background:#fde8e7;color:#8b1c13}.empty{padding:1rem;background:#f4f7f5;border-radius:.5rem}
        .filters{display:flex;gap:.7rem;align-items:end;flex-wrap:wrap;margin:1rem 0}.filters label{display:grid;gap:.25rem}
        .actions{display:flex;gap:.6rem;align-items:center}.inline{display:inline}
        .pagination{display:flex;gap:1rem;align-items:center;margin-top:1.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin">← Espace administrateur</a></p>
    <h1>Gestion des voyages</h1>
    <?php if ($flash !== null): ?><p class="flash <?= $flashType === 'error' ? 'error' : '' ?>" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <p><a class="button" href="/admin/voyages/nouveau">Programmer un voyage</a> · <a href="/admin/reservations">Voir les réservations</a></p>

    <form class="filters" method="get" action="/admin/voyages">
        <label>Date
            <input type="date" name="date" value="<?= $h($filters['date']) ?>">
        </label>
        <label>Statut
            <select name="statut">
                <option value="">Tous</option>
                <?php foreach ($statusLabels as $key => $label): ?>
                    <option value="<?= $h($key) ?>" <?= $filters['statut'] === $key ? 'selected' : '' ?>><?= $h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Départ
            <select name="depart">
                <option value="">Tous</option>
                <option value="1" <?= $filters['depart'] === '1' ? 'selected' : '' ?>>Déjà parti</option>
                <option value="0" <?= $filters['depart'] === '0' ? 'selected' : '' ?>>En attente</option>
            </select>
        </label>
        <label>Trajet
            <select name="id_trajet">
                <option value="">Tous</option>
                <?php foreach ($trajets as $trajet): ?>
                    <option value="<?= (int) $trajet['id'] ?>" <?= (string) $filters['id_trajet'] === (string) $trajet['id'] ? 'selected' : '' ?>>
                        <?= $h($trajet['depart_ville'] . ' — ' . $trajet['arrivee_ville']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Trier par
            <select name="tri">
                <option value="date_depart" <?= $sortKey === 'date_depart' ? 'selected' : '' ?>>Date</option>
                <option value="heure_depart" <?= $sortKey === 'heure_depart' ? 'selected' : '' ?>>Heure</option>
                <option value="statut" <?= $sortKey === 'statut' ? 'selected' : '' ?>>Statut</option>
                <option value="prix" <?= $sortKey === 'prix' ? 'selected' : '' ?>>Prix</option>
            </select>
        </label>
        <label>Sens
            <select name="sens">
                <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>Croissant</option>
                <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>Décroissant</option>
            </select>
        </label>
        <button type="submit">Appliquer</button>
    </form>

    <?php if ($total === 0): ?>
        <p class="empty" role="status">Aucun voyage ne correspond aux filtres.</p>
    <?php else: ?>
        <p><?= $total ?> voyage<?= $total === 1 ? '' : 's' ?>.</p>
        <table>
            <thead><tr><th>Départ prévu</th><th>Départ réel</th><th>Trajet</th><th>Véhicule</th><th>Chauffeur</th><th>Durée</th><th>Prix</th><th>Statut</th><th>Réservations</th><th>Encaissé</th><th>Reste à encaisser</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($voyages as $voyage): ?>
                <tr>
                    <td><?= $h($voyage['date_depart'] . ' ' . $voyage['heure_depart']) ?></td>
                    <td><?= $voyage['date_depart_effectif'] === null ? '—' : $h($voyage['date_depart_effectif']) ?></td>
                    <td><?= $h($voyage['depart_ville'] . ' → ' . $voyage['arrivee_ville']) ?></td>
                    <td><?= $h($voyage['immatriculation']) ?></td>
                    <td><?= $h($voyage['chauffeur_nom']) ?></td>
                    <td><?= $voyage['duree_estimee_min'] === null ? '—' : (int) $voyage['duree_estimee_min'] . ' min' ?></td>
                    <td><?= number_format((int) $voyage['prix'], 0, ',', ' ') ?> Ar</td>
                    <td><?= $h($statusLabels[$voyage['statut']] ?? $voyage['statut']) ?></td>
                    <td>
                        <?= (int) $voyage['total_reservations'] ?> au total<br>
                        <?= (int) $voyage['validees_payees'] ?> validées/payées ·
                        <?= (int) $voyage['validees_impayees'] ?> validées/impayées
                    </td>
                    <td><?= number_format((int) $voyage['montant_encaisse'], 0, ',', ' ') ?> Ar</td>
                    <td><?= number_format((int) $voyage['reste_a_encaisser'], 0, ',', ' ') ?> Ar</td>
                    <td>
                        <?php if ($voyage['statut'] === 'programme' && $voyage['date_depart_effectif'] === null): ?>
                            <div class="actions">
                                <a href="/admin/voyages/<?= (int) $voyage['id'] ?>/modifier">Modifier</a>
                                <?php if (strtotime($voyage['date_depart'] . ' ' . $voyage['heure_depart']) <= time()): ?>
                                    <form class="inline" method="post" action="/admin/voyages/<?= (int) $voyage['id'] ?>/depart" onsubmit="return confirm('Confirmer que le véhicule est parti ?')">
                                        <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                                        <button type="submit">Marquer le départ</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <a href="/admin/reservations?voyage_id=<?= (int) $voyage['id'] ?>">Réservations</a>
                        · <a href="/admin/voyages/<?= (int) $voyage['id'] ?>/historique">Historique</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?><a href="<?= $h($pageUrl($page - 1)) ?>">← Précédent</a><?php endif; ?>
            <span>Page <?= $page ?> sur <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?><a href="<?= $h($pageUrl($page + 1)) ?>">Suivant →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</main></body>
</html>
