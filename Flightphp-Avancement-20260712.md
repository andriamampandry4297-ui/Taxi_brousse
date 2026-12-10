# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) |RABETOKOTANY ANDRIAMAMPANDRY JEMISON ERIC|
| ETU 1 (numéro étudiant du membre 1) |ETU004297 |
| Membre 2 (nom, prénom) | RATSIRISON Misaniaina Fenosoa Mickael|
| ETU 2 (numéro étudiant du membre 2) | ETU004091 |
| Contexte choisi (gargote, papeterie, autre) | taxi_brousse |
| Nom du projet | Taxi_brousse |
| Adresse du dépôt Git | https://github.com/andriamampandry4297-ui/Taxi_brousse |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | En cours | 08-12 |
| 2 | Environnement installé | Termine | 08-12 |
| 3 | Premier « Hello » avec Flight | Terminé | 08-12 |
| 4 | Cahier des charges lu et note de recherche commencée | À faire | 08-12 |
| 5 | Modèle de données et base SQLite | Terminé | 08-12 |
| 6 | Première entité de bout en bout (clients) | En cours | 08-12 |
| 7 | Authentification et rôles | En cours | 08-12 |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [X] Contexte et nom du projet choisis
- [X] Dépôt Git partagé créé, les deux membres y ont accès
- [X] `.gitignore` en place (au minimum `vendor/`)
- [ ] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Les commits disponibles montrent des contributions des deux membres (schéma/accueil et authentification, puis routes et gestion des clients). Répartition complète à préciser.

**Difficultés rencontrées :** Une erreur de routage vers l’espace client a été corrigée (commit ? authentification02_erreur dans acces espace client probleme route ?).

---

## Étape 2 : Environnement

- [ ] PHP installé (version : …)
- [ ] Composer installé (version : …)
- [X] Extension `pdo_sqlite` pr?sente (v?rifi?e avec `php -m`)
- [ ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [X] FlightPHP installé
- [X] Une première route répond dans le navigateur
- [X] Choix de départ : minimal / squelette (barrer la mention inutile)
- [] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requ?te (navigateur, route, r?ponse) :**

Le navigateur envoie une requ?te HTTP ? `public/index.php`, qui charge Flight et initialise l?application.
Flight compare l?URL et la m?thode ? une route d?finie dans `app/routes.php`, puis appelle le contr?leur associ?.
Le contr?leur interroge SQLite via PDO si besoin, rend une vue ou redirige, puis Flight renvoie la r?ponse au navigateur.

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres
- [ ] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
|  | … | … | … | … |
| … | … | … | … | … |
| … | … | … | … | … |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [X] Attributs, types, clés et contraintes définis pour chaque entité
- [X] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [X] Fichier `schema.sql` écrit
- [X] Fichier `seed.sql` avec des données de démonstration (`database/seeds.sql`)
- [X] Base SQLite créée à partir des scripts
- [X] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Le schéma SQLite définit utilisateurs, profils clients/chauffeurs, véhicules, gares, trajets, voyages, réservations, paiements et journal d’actions. Clés primaires et clés étrangères structurent les liens ; des contraintes `UNIQUE` et `CHECK` protègent notamment e-mails, rôles et statuts. Les clients ont le champ `supprime_le` pour la suppression logique.

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [X] | 08-12 | ETU 2 |
| Pagination | [X] | 08-12 | ETU 2 |
| Détail | [X] | 08-12 | ETU 2 |
| Page 404 pour un identifiant inexistant | [X] | 08-12 | ETU 2 |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [X] | 08-12 | ETU 2 |
| Suppression avec confirmation | [ ] | À faire | — |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

La logique est dans `AdminClientController` et les routes dans `app/routes.php`. Validation serveur, requêtes SQL préparées, tri limité aux colonnes autorisées, 404 si client absent et jeton CSRF sur les POST. La suppression du client n’est pas encore implémentée.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [X] | 08-12 | ETU 2 |
| Connexion avec mot de passe haché | [X] | 08-12 | ETU 2 |
| Déconnexion | [X] | 08-12 | ETU 2 |
| Protection des pages selon le rôle | [X] | 08-12 | ETU 2 |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l’identifiant dans l’adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [X] Liste des clients affichée depuis la base (espace administrateur)

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
