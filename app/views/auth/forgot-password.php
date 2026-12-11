<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié — Taxi-brousse</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<main>
    <p><a href="/connexion">← Retour à la connexion</a></p>
    <h1>Mot de passe oublié</h1>
    <p>Indiquez l’adresse e-mail associée à votre compte.</p>
    <?php if ($message !== ''): ?><p role="status"><?= $h($message) ?></p><?php endif; ?>
    <form method="post" action="/mot-de-passe-oublie">
        <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" required maxlength="254"
               value="<?= $h($email) ?>">
        <?php if (isset($errors['email'])): ?><p role="alert"><?= $h($errors['email']) ?></p><?php endif; ?>
        <button type="submit">Envoyer le lien</button>
    </form>
</main>
</body>
</html>
