<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:30rem;margin:4rem auto;background:white;padding:2rem;border-radius:1rem;box-shadow:0 8px 30px #17352b14}
        label{display:block;margin-top:1rem;font-weight:600}input{box-sizing:border-box;width:100%;padding:.7rem;margin-top:.3rem;border:1px solid #b9c9c1;border-radius:.45rem}
        button{margin-top:1.5rem;padding:.75rem 1rem;border:0;border-radius:.45rem;background:#176b4b;color:white;font-weight:700;cursor:pointer}
        .error{color:#a32222}a{color:#176b4b}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/">← Accueil Taxi-brousse</a></p>
    <h1>Connexion</h1>
    <form method="post" action="/connexion">
        <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
        <?php if (isset($errors['_global'])): ?><p class="error" role="alert"><?= $h($errors['_global']) ?></p><?php endif; ?>
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required value="<?= $h($values['email']) ?>">
        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Se connecter</button>
    </form>
    <p><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
    <p>Pas encore de compte ? <a href="/inscription">Créer un compte client</a></p>
</main></body>
</html>
