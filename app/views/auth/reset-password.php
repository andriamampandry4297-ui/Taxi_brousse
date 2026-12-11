<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nouveau mot de passe — Taxi-brousse</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<main>
    <h1>Nouveau mot de passe</h1>
    <?php if ($message !== ''): ?><p role="status"><?= $h($message) ?></p><?php endif; ?>
    <?php if ($complete): ?>
        <p><a href="/connexion">Se connecter</a></p>
    <?php elseif ($message === ''): ?>
        <form method="post" action="/reinitialiser-mot-de-passe">
            <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
            <input type="hidden" name="token" value="<?= $h($token) ?>">
            <label for="password">Nouveau mot de passe (8 caractères minimum)</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
            <?php if (isset($errors['password'])): ?><p role="alert"><?= $h($errors['password']) ?></p><?php endif; ?>
            <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   autocomplete="new-password" required minlength="8">
            <?php if (isset($errors['password_confirmation'])): ?>
                <p role="alert"><?= $h($errors['password_confirmation']) ?></p>
            <?php endif; ?>
            <button type="submit">Enregistrer le mot de passe</button>
        </form>
    <?php else: ?>
        <p><a href="/mot-de-passe-oublie">Demander un nouveau lien</a></p>
    <?php endif; ?>
</main>
</body>
</html>
