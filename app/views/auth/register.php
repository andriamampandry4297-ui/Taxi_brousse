<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer un compte — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:32rem;margin:2rem auto;background:white;padding:2rem;border-radius:1rem;box-shadow:0 8px 30px #17352b14}
        label{display:block;margin-top:1rem;font-weight:600}input{box-sizing:border-box;width:100%;padding:.7rem;margin-top:.3rem;border:1px solid #b9c9c1;border-radius:.45rem}
        button{margin-top:1.5rem;padding:.75rem 1rem;border:0;border-radius:.45rem;background:#176b4b;color:white;font-weight:700;cursor:pointer}
        .error{color:#a32222;margin:.2rem 0 0}.links{margin-top:1rem}a{color:#176b4b}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/">← Accueil Taxi-brousse</a></p>
    <h1>Créer un compte client</h1>
    <p>Inscrivez-vous pour préparer et suivre vos réservations.</p>
    <form method="post" action="/inscription">
        <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
        <label for="nom">Nom</label>
        <input id="nom" name="nom" autocomplete="family-name" required minlength="2" maxlength="80" value="<?= $h($values['nom']) ?>">
        <?php if (isset($errors['nom'])): ?><p class="error"><?= $h($errors['nom']) ?></p><?php endif; ?>

        <label for="prenom">Prénom</label>
        <input id="prenom" name="prenom" autocomplete="given-name" required minlength="2" maxlength="80" value="<?= $h($values['prenom']) ?>">
        <?php if (isset($errors['prenom'])): ?><p class="error"><?= $h($errors['prenom']) ?></p><?php endif; ?>

        <label for="telephone">Téléphone</label>
        <input id="telephone" name="telephone" type="tel" autocomplete="tel" required minlength="6" maxlength="20" value="<?= $h($values['telephone']) ?>">
        <?php if (isset($errors['telephone'])): ?><p class="error"><?= $h($errors['telephone']) ?></p><?php endif; ?>

        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" required maxlength="254" value="<?= $h($values['email']) ?>">
        <?php if (isset($errors['email'])): ?><p class="error"><?= $h($errors['email']) ?></p><?php endif; ?>

        <label for="password">Mot de passe (8 caractères minimum)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
        <?php if (isset($errors['password'])): ?><p class="error"><?= $h($errors['password']) ?></p><?php endif; ?>

        <label for="password_confirmation">Confirmer le mot de passe</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
        <?php if (isset($errors['password_confirmation'])): ?><p class="error"><?= $h($errors['password_confirmation']) ?></p><?php endif; ?>

        <button type="submit">Créer mon compte</button>
    </form>
    <p class="links">Vous avez déjà un compte ? <a href="/connexion">Se connecter</a></p>
</main></body>
</html>
