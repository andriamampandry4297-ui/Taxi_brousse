<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$isEdit = $mode === 'edit';
$action = $isEdit ? '/admin/trajets/' . (int) $trajetId . '/modifier' : '/admin/trajets/nouveau';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? 'Modifier' : 'Créer' ?> un trajet — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:42rem;margin:2rem auto;background:white;padding:2rem;border-radius:1rem}
        label{display:block;margin-top:1rem;font-weight:600}input,select{box-sizing:border-box;width:100%;padding:.7rem;margin-top:.3rem;border:1px solid #b9c9c1;border-radius:.45rem}
        button{margin-top:1.5rem;padding:.7rem 1rem;border:0;border-radius:.45rem;background:#176b4b;color:white;cursor:pointer}
        a{color:#176b4b}.error{color:#a32222}.empty{padding:1rem;background:#fff3cd;border-radius:.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/trajets">← Liste des trajets</a></p>
    <h1><?= $isEdit ? 'Modifier un trajet' : 'Créer un trajet' ?></h1>
    <?php if ($gares === []): ?>
        <p class="empty">Créez d’abord des gares avant d’ajouter un trajet.</p>
    <?php else: ?>
        <form method="post" action="<?= $h($action) ?>">
            <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
            <label for="gare_depart">Gare de départ</label>
            <select id="gare_depart" name="gare_depart" required>
                <option value="">Choisir une gare</option>
                <?php foreach ($gares as $gare): ?>
                    <option value="<?= (int) $gare['id'] ?>" <?= (string) $values['gare_depart'] === (string) $gare['id'] ? 'selected' : '' ?>>
                        <?= $h($gare['nom'] . ' — ' . $gare['ville']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['gare_depart'])): ?><p class="error" role="alert"><?= $h($errors['gare_depart']) ?></p><?php endif; ?>

            <label for="gare_arrivee">Gare d’arrivée</label>
            <select id="gare_arrivee" name="gare_arrivee" required>
                <option value="">Choisir une gare</option>
                <?php foreach ($gares as $gare): ?>
                    <option value="<?= (int) $gare['id'] ?>" <?= (string) $values['gare_arrivee'] === (string) $gare['id'] ? 'selected' : '' ?>>
                        <?= $h($gare['nom'] . ' — ' . $gare['ville']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['gare_arrivee'])): ?><p class="error" role="alert"><?= $h($errors['gare_arrivee']) ?></p><?php endif; ?>

            <label for="distance">Distance en kilomètres (facultatif)</label>
            <input id="distance" name="distance" type="number" min="0.01" step="any" value="<?= $h((string) ($values['distance'] ?? '')) ?>">
            <?php if (isset($errors['distance'])): ?><p class="error" role="alert"><?= $h($errors['distance']) ?></p><?php endif; ?>

            <label for="duree_estimee_min">Durée estimée en minutes (facultatif)</label>
            <input id="duree_estimee_min" name="duree_estimee_min" type="number" min="1" step="1" value="<?= $h((string) ($values['duree_estimee_min'] ?? '')) ?>">
            <?php if (isset($errors['duree_estimee_min'])): ?><p class="error" role="alert"><?= $h($errors['duree_estimee_min']) ?></p><?php endif; ?>

            <button type="submit"><?= $isEdit ? 'Enregistrer' : 'Créer le trajet' ?></button>
        </form>
    <?php endif; ?>
</main></body>
</html>
