<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$isEdit = $mode === 'edit';
$action = $isEdit ? '/admin/voyages/' . (int) $voyageId . '/modifier' : '/admin/voyages/nouveau';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? 'Modifier' : 'Programmer' ?> un voyage — Taxi-brousse</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;background:#f4f7f5;color:#17352b;margin:0;padding:2rem}
        main{max-width:44rem;margin:2rem auto;background:white;padding:2rem;border-radius:1rem}
        label{display:block;margin-top:1rem;font-weight:600}input,select{box-sizing:border-box;width:100%;padding:.7rem;margin-top:.3rem;border:1px solid #b9c9c1;border-radius:.45rem}
        button{margin-top:1.5rem;padding:.7rem 1rem;border:0;border-radius:.45rem;background:#176b4b;color:white;cursor:pointer}
        a{color:#176b4b}.error{color:#a32222}.warning{padding:.8rem;background:#fff3cd;color:#6a4b00;border-radius:.5rem}
    </style>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body><main>
    <p><a href="/admin/voyages">← Liste des voyages</a></p>
    <h1><?= $isEdit ? 'Modifier un voyage' : 'Programmer un voyage' ?></h1>
    <?php if (isset($errors['_global'])): ?><p class="error" role="alert"><?= $h($errors['_global']) ?></p><?php endif; ?>
    <?php if ($trajets === []): ?>
        <p class="warning">Créez un trajet avant de programmer un voyage.</p>
    <?php elseif ($vehicules === []): ?>
        <p class="warning">Aucun véhicule n’est enregistré.</p>
    <?php elseif ($chauffeurs === []): ?>
        <p class="warning">Aucun chauffeur n’est enregistré.</p>
    <?php else: ?>
        <form method="post" action="<?= $h($action) ?>">
            <input type="hidden" name="_csrf_token" value="<?= $h($csrfToken) ?>">

            <label for="id_trajet">Trajet</label>
            <select id="id_trajet" name="id_trajet" required>
                <option value="">Choisir un trajet</option>
                <?php foreach ($trajets as $trajet): ?>
                    <option value="<?= (int) $trajet['id'] ?>" <?= (string) $values['id_trajet'] === (string) $trajet['id'] ? 'selected' : '' ?>>
                        <?= $h($trajet['depart_ville'] . ' — ' . $trajet['arrivee_ville']) ?>
                        <?= $trajet['duree_estimee_min'] === null ? ' (durée à renseigner)' : ' (' . (int) $trajet['duree_estimee_min'] . ' min)' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['id_trajet'])): ?><p class="error" role="alert"><?= $h($errors['id_trajet']) ?></p><?php endif; ?>

            <label for="id_vehicule">Véhicule</label>
            <select id="id_vehicule" name="id_vehicule" required>
                <option value="">Choisir un véhicule</option>
                <?php foreach ($vehicules as $vehicule): ?>
                    <option value="<?= (int) $vehicule['id'] ?>" <?= (string) $values['id_vehicule'] === (string) $vehicule['id'] ? 'selected' : '' ?>>
                        <?= $h($vehicule['immatriculation'] . ' — ' . $vehicule['statut']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['id_vehicule'])): ?><p class="error" role="alert"><?= $h($errors['id_vehicule']) ?></p><?php endif; ?>

            <label for="id_chauffeur">Chauffeur</label>
            <select id="id_chauffeur" name="id_chauffeur" required>
                <option value="">Choisir un chauffeur</option>
                <?php foreach ($chauffeurs as $chauffeur): ?>
                    <option value="<?= (int) $chauffeur['id'] ?>" <?= (string) $values['id_chauffeur'] === (string) $chauffeur['id'] ? 'selected' : '' ?>>
                        <?= $h($chauffeur['nom']) ?><?= (int) $chauffeur['actif'] === 1 ? '' : ' (désactivé)' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['id_chauffeur'])): ?><p class="error" role="alert"><?= $h($errors['id_chauffeur']) ?></p><?php endif; ?>

            <label for="date_depart">Date de départ</label>
            <input id="date_depart" name="date_depart" type="date" required min="<?= date('Y-m-d') ?>" value="<?= $h((string) $values['date_depart']) ?>">
            <?php if (isset($errors['date_depart'])): ?><p class="error" role="alert"><?= $h($errors['date_depart']) ?></p><?php endif; ?>

            <label for="heure_depart">Heure de départ</label>
            <input id="heure_depart" name="heure_depart" type="time" required value="<?= $h((string) $values['heure_depart']) ?>">
            <?php if (isset($errors['heure_depart'])): ?><p class="error" role="alert"><?= $h($errors['heure_depart']) ?></p><?php endif; ?>

            <label for="prix">Prix par place (Ariary)</label>
            <input id="prix" name="prix" type="number" min="0" step="1" required value="<?= $h((string) $values['prix']) ?>">
            <?php if (isset($errors['prix'])): ?><p class="error" role="alert"><?= $h($errors['prix']) ?></p><?php endif; ?>

            <button type="submit"><?= $isEdit ? 'Enregistrer' : 'Programmer le voyage' ?></button>
        </form>
    <?php endif; ?>
</main></body>
</html>
