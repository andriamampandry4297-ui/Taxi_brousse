# Taxi-brousse

Application PHP basée sur FlightPHP, avec une base SQLite.

## Prérequis

- PHP 8 ou supérieur avec les extensions `pdo_sqlite` et `sqlite3` activées.
- Les dépendances Composer du dépôt (`composer install` si nécessaire).

Vérifier le pilote SQLite PHP avec `php -m` (la liste doit contenir `pdo_sqlite`).

## Initialiser une base neuve

Depuis la racine du projet, crée la base avec le schéma actuel, puis ajoute les données de démonstration :

```powershell
sqlite3 database/taxi_brousse.sqlite ".read database/schemas.sql"
sqlite3 database/taxi_brousse.sqlite ".read database/seeds.sql"
```

La configuration de l'application pointe vers `database/taxi_brousse.sqlite`. `schemas.sql` contient le schéma complet; `seeds.sql` ajoute les comptes et données d'essai. Ne lance pas les migrations sur cette base neuve.

## Mettre à jour une ancienne base

Ne réexécute pas `schemas.sql` sur une base qui contient déjà des données. Fais d'abord une sauvegarde, puis applique une seule fois les migrations manquantes dans cet ordre :

```powershell
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/001_password_reset.sql"
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/002_reservation_workflow.sql"
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/002_payment_workflow.sql"
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/003_actual_departure.sql"
sqlite3 database/taxi_brousse.sqlite ".read database/migrations/004_refresh_v_voyages.sql"
```

Les deux fichiers `002` sont des migrations distinctes et doivent toutes deux précéder `003`. Si une migration a déjà été appliquée, saute-la : les migrations ne sont pas à relancer. La base locale actuelle possède déjà ces champs.

## Données de test

Le seed ajoute des comptes administrateur, client et chauffeur, un client sans compte, des gares, trajets, véhicules, départs, réservations et un paiement de démonstration. Il peut être relancé sans recréer les comptes et garde un départ de démonstration futur par horaire. Le relancer réinitialise aussi les mots de passe des comptes de démonstration.

Une réservation est `en_attente`, `validee` (confirmée après validation de l’acompte requis) ou `annulee`. Sans déclaration de paiement, elle expire après 30 minutes et libère ses places. Une déclaration `a_verifier` suspend cette expiration jusqu’à la décision de l’administrateur. Les paiements sont enregistrés séparément avec leur propre état (`a_verifier`, `paye`, `rejete` ou `rembourse`). Le montant payé et le solde sont calculés à partir des paiements `paye`; un paiement partiel n’est donc pas confondu avec un paiement complet. Le champ `reservations.statut_paiement` reste compatible avec l’ancien schéma et indique seulement si le total est entièrement réglé.

Aucun paiement réel n’est traité par l’application. Le client déclare un transfert Mobile Money après l’avoir effectué; l’administrateur vérifie la référence et le montant depuis `/admin/paiements`, puis confirme ou rejette le paiement. Le client ne peut pas marquer lui-même un paiement comme reçu. Le montant de l’acompte est égal au prix d’une place; le client peut aussi déclarer le paiement de tout le solde restant.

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
