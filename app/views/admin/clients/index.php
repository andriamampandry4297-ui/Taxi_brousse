<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageUrl = static function (int $targetPage) use ($search, $sortKey, $direction): string {
    return '/admin/clients?' . http_build_query([
        'q' => $search,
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
    <title>Clients — Administration Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:68rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}button,.button{display:inline-block;padding:.6rem .9rem;border:0;border-radius:.45rem;background:#176b4b;color:white;text-decoration:none;cursor:pointer}
        .toolbar{display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;margin:1.5rem 0}
        input,select{padding:.6rem;border:1px solid #b9c9c1;border-radius:.4rem}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:.75rem;border-bottom:1px solid #e1e9e5}
        .pagination{display:flex;gap:1rem;align-items:center;margin-top:1.5rem}.empty{padding:1.5rem;background:#f4f7f5;border-radius:.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin">← Espace administrateur</a></p>
    <h1>Gestion des clients</h1>

    <div class="toolbar">
        <form method="get" action="/admin/clients">
            <label for="q">Rechercher par nom, prénom ou téléphone</label>
            <input id="q" name="q" type="search" value="<?= $h($search) ?>" placeholder="Nom ou téléphone">
            <label for="tri">Trier par</label>
            <select id="tri" name="tri">
                <option value="nom" <?= $sortKey === 'nom' ? 'selected' : '' ?>>Nom</option>
                <option value="prenom" <?= $sortKey === 'prenom' ? 'selected' : '' ?>>Prénom</option>
                <option value="telephone" <?= $sortKey === 'telephone' ? 'selected' : '' ?>>Téléphone</option>
            </select>
            <select name="sens" aria-label="Sens du tri">
                <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>Croissant</option>
                <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>Décroissant</option>
            </select>
            <button type="submit">Appliquer</button>
        </form>
        <a class="button" href="/admin/clients/nouveau">Ajouter un client</a>
    </div>

    <?php if ($flash !== null): ?>
        <p class="<?= $flashType === 'error' ? 'empty' : '' ?>" role="status"><?= $h($flash) ?></p>
    <?php endif; ?>

    <?php if ($total === 0): ?>
        <p class="empty" role="status">
            <?= $search === '' ? 'Aucun client enregistré.' : 'Aucun client ne correspond à votre recherche.' ?>
        </p>
    <?php else: ?>
        <p><?= $total ?> client<?= $total === 1 ? '' : 's' ?> trouvé<?= $total === 1 ? '' : 's' ?>.</p>
        <table>
            <thead><tr><th>Nom</th><th>Prénom</th><th>Téléphone</th><th>Compte</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= $h($client['nom']) ?></td>
                    <td><?= $h($client['prenom'] ?? '') ?></td>
                    <td><?= $h($client['telephone']) ?></td>
                    <td><?= $client['id_utilisateur'] === null ? 'Sans compte' : 'Avec compte' ?></td>
                    <td><a href="/admin/clients/<?= (int) $client['id'] ?>">Détail</a></td>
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
