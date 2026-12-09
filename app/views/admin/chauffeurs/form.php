<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer un chauffeur — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:40rem;margin:2rem auto;background:white;padding:2rem;border-radius:1rem}
        label{display:block;margin-top:1rem;font-weight:600}input{box-sizing:border-box;width:100%;padding:.7rem;margin-top:.3rem;border:1px solid #b9c9c1;border-radius:.45rem}
        button{margin-top:1.5rem;padding:.7rem 1rem;border:0;border-radius:.45rem;background:#176b4b;color:white;cursor:pointer}
        a{color:#176b4b}.error{color:#a32222}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/chauffeurs">← Liste des chauffeurs</a></p>
    <h1>Créer un compte chauffeur</h1>
    <form method="post" action="/admin/chauffeurs/nouveau">
        <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
        <label for="nom">Nom</label>
        <input id="nom" name="nom" required minlength="2" maxlength="80" autocomplete="name" value="<?= $h($values['nom']) ?>">
        <?php if (isset($errors['nom'])): ?><p class="error" role="alert"><?= $h($errors['nom']) ?></p><?php endif; ?>

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" required maxlength="254" autocomplete="email" value="<?= $h($values['email']) ?>">
        <?php if (isset($errors['email'])): ?><p class="error" role="alert"><?= $h($errors['email']) ?></p><?php endif; ?>

        <label for="telephone">Téléphone</label>
        <input id="telephone" name="telephone" type="tel" required minlength="6" maxlength="20" autocomplete="tel" value="<?= $h($values['telephone']) ?>">
        <?php if (isset($errors['telephone'])): ?><p class="error" role="alert"><?= $h($errors['telephone']) ?></p><?php endif; ?>

        <label for="numero_permis">Numéro de permis</label>
        <input id="numero_permis" name="numero_permis" required minlength="3" maxlength="40" value="<?= $h($values['numero_permis']) ?>">
        <?php if (isset($errors['numero_permis'])): ?><p class="error" role="alert"><?= $h($errors['numero_permis']) ?></p><?php endif; ?>

        <label for="mot_de_passe">Mot de passe (8 caractères minimum)</label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" required minlength="8" autocomplete="new-password">
        <?php if (isset($errors['mot_de_passe'])): ?><p class="error" role="alert"><?= $h($errors['mot_de_passe']) ?></p><?php endif; ?>

        <label for="confirmation">Confirmer le mot de passe</label>
        <input id="confirmation" name="confirmation" type="password" required minlength="8" autocomplete="new-password">
        <?php if (isset($errors['confirmation'])): ?><p class="error" role="alert"><?= $h($errors['confirmation']) ?></p><?php endif; ?>

        <button type="submit">Créer le chauffeur</button>
    </form>
</main></body>
</html>
