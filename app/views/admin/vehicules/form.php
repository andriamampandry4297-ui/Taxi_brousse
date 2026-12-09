<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$isEdit = $mode === 'edit';
$action = $isEdit ? '/admin/vehicules/' . (int) $vehiculeId . '/modifier' : '/admin/vehicules/nouveau';
$statusLabels = [
    'disponible' => 'Disponible',
    'maintenance' => 'Maintenance',
    'hors_service' => 'Hors service',
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? 'Modifier' : 'Créer' ?> un véhicule — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:40rem;margin:2rem auto;background:white;padding:2rem;border-radius:1rem}
        label{display:block;margin-top:1rem;font-weight:600}input,select{box-sizing:border-box;width:100%;padding:.7rem;margin-top:.3rem;border:1px solid #b9c9c1;border-radius:.45rem}
        button{margin-top:1.5rem;padding:.7rem 1rem;border:0;border-radius:.45rem;background:#176b4b;color:white;cursor:pointer}
        a{color:#176b4b}.error{color:#a32222}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/vehicules">← Liste des véhicules</a></p>
    <h1><?= $isEdit ? 'Modifier un véhicule' : 'Créer un véhicule' ?></h1>
    <form method="post" action="<?= $h($action) ?>">
        <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">
        <label for="immatriculation">Immatriculation</label>
        <input id="immatriculation" name="immatriculation" required minlength="2" maxlength="20" value="<?= $h($values['immatriculation']) ?>">
        <?php if (isset($errors['immatriculation'])): ?><p class="error" role="alert"><?= $h($errors['immatriculation']) ?></p><?php endif; ?>

        <label for="marque">Marque (facultatif)</label>
        <input id="marque" name="marque" maxlength="80" value="<?= $h((string) ($values['marque'] ?? '')) ?>">
        <?php if (isset($errors['marque'])): ?><p class="error" role="alert"><?= $h($errors['marque']) ?></p><?php endif; ?>

        <label for="modele">Modèle (facultatif)</label>
        <input id="modele" name="modele" maxlength="80" value="<?= $h((string) ($values['modele'] ?? '')) ?>">
        <?php if (isset($errors['modele'])): ?><p class="error" role="alert"><?= $h($errors['modele']) ?></p><?php endif; ?>

        <label for="capacite">Capacité en places</label>
        <input id="capacite" name="capacite" type="number" min="1" max="80" step="1" required value="<?= $h((string) $values['capacite']) ?>">
        <?php if (isset($errors['capacite'])): ?><p class="error" role="alert"><?= $h($errors['capacite']) ?></p><?php endif; ?>

        <label for="statut">Statut</label>
        <select id="statut" name="statut" required>
            <?php foreach ($statuses as $status): ?>
                <option value="<?= $h($status) ?>" <?= $values['statut'] === $status ? 'selected' : '' ?>>
                    <?= $h($statusLabels[$status]) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['statut'])): ?><p class="error" role="alert"><?= $h($errors['statut']) ?></p><?php endif; ?>

        <button type="submit"><?= $isEdit ? 'Enregistrer' : 'Créer le véhicule' ?></button>
    </form>
</main></body>
</html>
