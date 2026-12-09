<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chauffeurs — Administration Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:76rem;margin:1rem auto;background:white;padding:2rem;border-radius:1rem}
        a{color:#176b4b}button,.button{display:inline-block;padding:.5rem .75rem;border:0;border-radius:.4rem;background:#176b4b;color:white;text-decoration:none;cursor:pointer}
        button.danger{background:#a32222}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{text-align:left;padding:.7rem;border-bottom:1px solid #e1e9e5}
        .flash{padding:.8rem;background:#e6f5ec;border-radius:.5rem}.error{background:#fde8e7;color:#8b1c13}.empty{padding:1rem;background:#f4f7f5;border-radius:.5rem}
        form.inline{display:inline}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin">← Espace administrateur</a></p>
    <h1>Gestion des chauffeurs</h1>
    <?php if ($flash !== null): ?><p class="flash <?= $flashType === 'error' ? 'error' : '' ?>" role="status"><?= $h($flash) ?></p><?php endif; ?>
    <p><a class="button" href="/admin/chauffeurs/nouveau">Créer un compte chauffeur</a></p>
    <?php if ($chauffeurs === []): ?>
        <p class="empty">Aucun chauffeur enregistré.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Permis</th><th>État du compte</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($chauffeurs as $chauffeur): ?>
                <tr>
                    <td><?= $h($chauffeur['nom']) ?></td>
                    <td><?= $h($chauffeur['email']) ?></td>
                    <td><?= $h($chauffeur['telephone']) ?></td>
                    <td><?= $h($chauffeur['numero_permis']) ?></td>
                    <td><?= (int) $chauffeur['actif'] === 1 ? 'Actif' : 'Désactivé' ?></td>
                    <td>
                        <?php if ((int) $chauffeur['actif'] === 1): ?>
                            <form class="inline" method="post" action="/admin/chauffeurs/<?= (int) $chauffeur['id'] ?>/desactiver">
                                <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                                <button class="danger" type="submit">Désactiver</button>
                            </form>
                        <?php else: ?>
                            <form class="inline" method="post" action="/admin/chauffeurs/<?= (int) $chauffeur['id'] ?>/activer">
                                <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
                                <button type="submit">Activer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main></body>
</html>
