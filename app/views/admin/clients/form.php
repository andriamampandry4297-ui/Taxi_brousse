<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$isEdit = $mode === 'edit';
$action = $isEdit ? '/admin/clients/' . (int) $clientId . '/modifier' : '/admin/clients/nouveau';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? 'Modifier' : 'Créer' ?> un client — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:38rem;margin:2rem auto;background:white;padding:2rem;border-radius:1rem}
        label{display:block;margin-top:1rem;font-weight:600}input{box-sizing:border-box;width:100%;padding:.7rem;margin-top:.3rem;border:1px solid #b9c9c1;border-radius:.45rem}
        button{margin-top:1.5rem;padding:.75rem 1rem;border:0;border-radius:.45rem;background:#176b4b;color:white;font-weight:700;cursor:pointer}
        a{color:#176b4b}.error{color:#a32222}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/clients">← Liste des clients</a></p>
    <h1><?= $isEdit ? 'Modifier un client' : 'Créer un client' ?></h1>
    <?php if ($isEdit && $accountLinked): ?>
        <p>Ce client possède un compte. La modification synchronise son nom de compte; son accès reste actif, et son e-mail et son mot de passe ne changent pas.</p>
    <?php endif; ?>
    <form method="post" action="<?= $h($action) ?>">
        <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
        <input type="hidden" name="_submission_token" value="<?= $h($submissionToken) ?>">
        <label for="nom">Nom</label>
        <input id="nom" name="nom" autocomplete="family-name" required minlength="2" maxlength="80" value="<?= $h($values['nom']) ?>">
        <?php if (isset($errors['nom'])): ?><p class="error" role="alert"><?= $h($errors['nom']) ?></p><?php endif; ?>

        <label for="prenom">Prénom (facultatif)</label>
        <input id="prenom" name="prenom" autocomplete="given-name" maxlength="80" value="<?= $h($values['prenom']) ?>">
        <?php if (isset($errors['prenom'])): ?><p class="error" role="alert"><?= $h($errors['prenom']) ?></p><?php endif; ?>

        <label for="telephone">Téléphone</label>
        <input id="telephone" name="telephone" type="tel" autocomplete="tel" required minlength="6" maxlength="20" value="<?= $h($values['telephone']) ?>">
        <?php if (isset($errors['telephone'])): ?><p class="error" role="alert"><?= $h($errors['telephone']) ?></p><?php endif; ?>

        <button type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le client' ?></button>
    </form>
</main></body>
</html>
