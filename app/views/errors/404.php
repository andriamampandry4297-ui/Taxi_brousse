<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page introuvable — Taxi-brousse</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <main>
        <h1>404 — Page introuvable</h1>
        <p><?= htmlspecialchars($message ?? 'La page demandée est introuvable.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <p><a href="/admin">Retour à l’espace administrateur</a></p>
    </main>
</body>
</html>
