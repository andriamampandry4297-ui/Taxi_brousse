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

## Démarrer l'application

Depuis la racine du projet :

```sh
php -S localhost:8000 -t public
```

Ouvrir ensuite <http://localhost:8000>. La page d'accueil Flight confirme que l'application démarre. La connexion SQLite est configurée dans `app/config.php` et les clés étrangères sont activées à chaque requête.

## Migrations

Pour ce début de projet, le script SQL est suffisant : il initialise la base, il ne s'agit pas encore d'un système de migrations. Si le schéma doit évoluer après que la base contient des données, ajouter des migrations versionnées au lieu de réexécuter le schéma initial sur cette base.
