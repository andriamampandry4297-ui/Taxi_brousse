# Taxi-brousse

Application PHP basée sur FlightPHP, avec une base SQLite.

## Prérequis

- PHP 8 ou supérieur avec les extensions `pdo_sqlite` et `sqlite3` activées.
- Les dépendances Composer du dépôt (`composer install` si nécessaire).

Vérifier le pilote SQLite PHP avec `php -m` (la liste doit contenir `pdo_sqlite`).

## Initialiser la base

Le schéma initial est dans [`database/schemas.sql`](database/schemas.sql). Depuis la racine du projet, créer et remplir la base avec le client SQLite :

```sh
sqlite3 database/taxi_brousse.sqlite ".read database/schemas.sql"
```

La commande `sqlite3` doit être installée. Elle crée le fichier `database/taxi_brousse.sqlite` et exécute le schéma. Pour réinitialiser la base, supprimer ce fichier puis relancer la commande.

Pour une base existante, appliquer les migrations une seule fois, dans l’ordre :

```sh
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/001_password_reset.sql"
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/002_reservation_workflow.sql"
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/003_actual_departure.sql"
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/004_refresh_v_voyages.sql"
```

## Données de test

Après l'initialisation du schéma, charge les données de démonstration :

```sh
sqlite3 database/taxi_brousse.sqlite ".read database/seeds.sql"
```

Le seed ajoute des comptes administrateur, client et chauffeur, un client sans compte, des gares, trajets, véhicules, départs et réservations. Il peut être relancé sans recréer les comptes et garde un départ de démonstration futur par horaire. Le relancer réinitialise aussi les mots de passe des comptes de démonstration.

Les demandes de réservation commencent « en attente de validation », sans paiement. L’administrateur peut les valider ou les annuler; un paiement n’est disponible au client qu’après validation. La confirmation est calculée uniquement pour une réservation validée et payée. Les voyages programmés ne peuvent pas être annulés ni supprimés; leurs modifications sont enregistrées dans `journal_actions` et visibles depuis leur historique.

Le bouton de paiement client utilise une **simulation locale** (`SIM-*`) : il enregistre le montant et l’état payé dans SQLite mais ne débite aucun compte. Aucun prestataire de paiement réel n’est configuré.

Comptes de démonstration (mot de passe commun : `test1234`) :

- Administrateur : `admin@taxi-brousse.test`
- Client : `client@taxi-brousse.test`
- Chauffeur : `chauffeur@taxi-brousse.test`

Ces comptes et mots de passe sont réservés à une base locale de développement; ne les utilise pas en production.

## Démarrer l'application

Depuis la racine du projet :

```sh
php -S localhost:8000 -t public
```

Ouvrir ensuite <http://localhost:8000>. La page d'accueil Flight confirme que l'application démarre. La connexion SQLite est configurée dans `app/config.php` et les clés étrangères sont activées à chaque requête.

## Mot de passe oublié

Depuis la page de connexion, le lien « Mot de passe oublié ? » permet de demander une réinitialisation. Un lien valable 30 minutes est créé, et un maximum de trois demandes par adresse est accepté par période glissante d’une heure. La réponse affichée est identique que l’adresse existe ou non.

Le jeton aléatoire n’est jamais enregistré en clair dans SQLite : seule son empreinte SHA-256 est stockée. Il est invalidé après utilisation ou lorsqu’un nouveau lien est demandé pour le même compte. Le mot de passe est enregistré avec `password_hash()`.

L’envoi est simulé en développement : le message et son lien sont écrits dans `storage/mail-outbox/`, hors du répertoire public et exclu de Git. Ouvrir le fichier `.eml` correspondant pour récupérer le lien. Ces fichiers contiennent des liens secrets : ne pas les publier et les supprimer après la démonstration. Le serveur doit pouvoir créer ce répertoire et y écrire. Pour le déplacer, définir `TAXI_BROUSSE_MAIL_OUTBOX`. Pour utiliser un domaine autre que le défaut local, définir `TAXI_BROUSSE_APP_URL` (par exemple `https://taxi.example`).

Pour lancer les tests du modèle de réinitialisation :

```sh
php tests/password_reset_test.php
php tests/reservation_workflow_test.php
```

## Migrations

Le schéma initial (`database/schemas.sql`) contient la structure actuelle. Pour une base créée avant le parcours de paiement, exécuter une seule fois depuis la racine du projet :

```powershell
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/002_payment_workflow.sql"
```

La migration conserve les paiements existants, ajoute les motifs d'annulation et crée les champs de vérification. Les anciens paiements en attente ou échoués sont conservés avec le statut `rejete`, car ils n'ont pas les informations de transaction nécessaires à une vérification.

Les règles retenues sont : acompte égal au prix d'une place, délai de 30 minutes pour déclarer l'acompte (le délai repart après un rejet), vérification manuelle par un administrateur, solde encaissé à la caisse et annulation client au moins 24 heures avant le départ. Lorsqu'une réservation est annulée avant le départ, les paiements encaissés sont remboursés intégralement hors application, puis marqués comme remboursés par l'administrateur.
