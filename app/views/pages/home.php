<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Taxi-brousse</title>
    <style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}main{max-width:48rem;margin:4rem auto;background:white;padding:2.5rem;border-radius:1rem}a{color:#176b4b}nav{display:flex;gap:1rem;align-items:center;flex-wrap:wrap}button{padding:.5rem .8rem;background:#176b4b;color:white;border:0;border-radius:.4rem}h1{font-size:2.4rem}</style>
 <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p>Coopérative de transport</p>
    <h1>Bienvenue sur Taxi-brousse</h1>
    <p>Consultez les départs et réservez votre prochain voyage depuis votre espace client.</p>
    <nav>
        <?php if ($user): ?>
            <a href="<?= $h(Auth::homeForRole($user['role'])) ?>">Accéder à mon espace</a>
            <form method="post" action="/deconnexion">
                <input type="hidden" name="_csrf_token" value="<?= $h(Csrf::token()) ?>">
                <button type="submit">Se déconnecter</button>
            </form>
        <?php else: ?>
            <a href="/connexion">Se connecter</a>
            <a href="/inscription">Créer un compte client</a>
        <?php endif; ?>
    </nav>
</main></body>
</html>
