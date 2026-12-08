<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($roleLabel) ?> — Taxi-brousse</title>
    <style>body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}main{max-width:42rem;margin:4rem auto;background:white;padding:2rem;border-radius:1rem}a{color:#176b4b}button{padding:.5rem .8rem;background:#176b4b;color:white;border:0;border-radius:.4rem}</style>
</head>
<body><main>
    <p><a href="/">Taxi-brousse</a></p>
    <h1><?= $h($roleLabel) ?></h1>
    <p>Bonjour <?= $h(trim(($user['prenom'] ?? '') . ' ' . $user['nom'])) ?>.</p>
    <p>Votre espace est prêt. Les fonctions de gestion arrivent dans les prochaines étapes.</p>
    <?php if (($user['role'] ?? '') === 'administrateur'): ?>
        <p><a href="/admin/clients">Ouvrir la gestion des clients</a></p>
    <?php endif; ?>
    <form method="post" action="/deconnexion">
        <input type="hidden" name="_csrf_token" value="<?= $h(Csrf::token()) ?>">
        <button type="submit">Se déconnecter</button>
    </form>
</main></body>
</html>
