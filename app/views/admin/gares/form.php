<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$isEdit = $mode === 'edit';
$action = $isEdit ? '/admin/gares/' . (int) $gareId . '/modifier' : '/admin/gares/nouveau';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? 'Modifier' : 'Créer' ?> une gare — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:38rem;margin:2rem auto;background:white;padding:2rem;border-radius:1rem}
        label{display:block;margin-top:1rem;font-weight:600}input{box-sizing:border-box;width:100%;padding:.7rem;margin-top:.3rem;border:1px solid #b9c9c1;border-radius:.45rem}
        button{margin-top:1.5rem;padding:.7rem 1rem;border:0;border-radius:.45rem;background:#176b4b;color:white;cursor:pointer}
        a{color:#176b4b}.error{color:#a32222}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/gares">← Liste des gares</a></p>
    <h1><?= $isEdit ? 'Modifier une gare' : 'Créer une gare' ?></h1>
    <form method="post" action="<?= $h($action) ?>">
        <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
        <label for="nom">Nom de la gare</label>
        <input id="nom" name="nom" required minlength="2" maxlength="80" value="<?= $h($values['nom']) ?>">
        <?php if (isset($errors['nom'])): ?><p class="error" role="alert"><?= $h($errors['nom']) ?></p><?php endif; ?>
        <label for="ville">Ville</label>
        <input id="ville" name="ville" required minlength="2" maxlength="80" value="<?= $h($values['ville']) ?>">
        <?php if (isset($errors['ville'])): ?><p class="error" role="alert"><?= $h($errors['ville']) ?></p><?php endif; ?>
        <button type="submit"><?= $isEdit ? 'Enregistrer' : 'Créer la gare' ?></button>
    </form>
</main></body>
</html>
