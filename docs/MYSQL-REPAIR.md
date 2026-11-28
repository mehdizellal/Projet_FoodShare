# Correction MySQL FoodShare — 27 novembre 2026

La correction est terminée dans le projet existant. Connexion vérifiée : **foodshare_app@localhost**, base **foodshare**, serveur **127.0.0.1:3306**, **MySQL 8.0.19**. Le port 3306 a été retenu explicitement par le propriétaire après constat de deux serveurs distincts.

## Causes établies

| Problème | Cause vérifiée | Correction |
| --- | --- | --- |
| 1045 avec .env sur 3307 | MariaDB 10.4.32 sur 3307 refuse le mot de passe root présent dans .env ; ce même secret authentifie root sur MySQL 3306. foodshare existe uniquement sur 3306 parmi ces deux serveurs. | Port .env = 3306, conservation de la base existante, puis compte dédié testé. Aucun changement du mot de passe root. |
| 3780 | L’ancien schema.sql tente de créer offres.categorie_id et offres.offreur_id en INT UNSIGNED vers categories.id/users.id en INT signés. La première contrainte déclarée est offres_categorie_fk ; offres_offreur_fk présente aussi l’incompatibilité. | Le chemin d’installation natif ne crée plus ces tables françaises. Les nouvelles FK reprennent le COLUMN_TYPE des parents. schema.sql correspond désormais aux tables natives. |
| Erreurs de pages après connexion | Le PHP utilisait password_hash, offres, commandes, favoris, donor_profiles ; la base utilise mot_de_passe, listings, reservations, favorites, business_profiles et d’autres rôles/statuts. | 14 vues de lecture fs_*, requêtes d’écriture explicites sur les tables natives, correspondance contrôlée des colonnes d’annonces. |
| pma@localhost | Le serveur 1 de phpMyAdmin pointe sur 3306. Son controluser pma et son stockage phpmyadmin n’existent pas sur ce serveur ; le compte pma présent sur 3307 concerne un autre serveur. | Port 3306 explicite ; controluser/controlpass/pmadb désactivés seulement pour ce serveur. Authentification cookie et autres réglages de sécurité conservés. |

Le message historique complet 3780 n’était plus disponible dans les historiques performance_schema consultés. Le diagnostic ci-dessus provient des définitions exactes de l’ancien fichier SQL et des SHOW CREATE TABLE des parents ; aucun nouvel échec DDL artificiel n’a été provoqué pour le reproduire. L’installateur conserve désormais le détail des erreurs 3780 futures, qui identifie les colonnes et contraintes.

Les types et le caractère signé doivent être compatibles entre colonnes parentes et enfants : [documentation MySQL des clés étrangères](https://dev.mysql.com/doc/refman/8.0/en/create-table-foreign-keys.html). Le controluser de phpMyAdmin est un compte auxiliaire, distinct de l’authentification PDO : [configuration officielle phpMyAdmin](https://docs.phpmyadmin.net/en/latest/config.html#cfg_Servers_controluser).

## Installation et conservation

Exécution réussie :

```powershell
C:\php83\php.exe database/install.php
```

Version appliquée : **20261127_native_schema_v2**. Les trois migrations initiales sont conservées avec leurs dates originales : 001_integrated, 002_business_unique, 003_coordinate_pair. Une seconde exécution a confirmé que la version est déjà appliquée, sans réimport.

Sauvegarde avant migration : `storage/database/foodshare-before-native-20261127-223235-a1173a.sql` (17 570 octets), inaccessible par HTTP et ignorée par Git. Elle contient uniquement les tables/données de foodshare, sans compte ni mot de passe de connexion MySQL.

Résultat : **23 tables natives, 14 vues, 27 clés étrangères compatibles**. Seules listing_views et verification_history ont été ajoutées comme tables. Les PK historiques restent signées. Les 8 catégories, les 6 allergènes et toutes les lignes initiales sont conservés. Aucune table ni aucun enregistrement supprimé. Aucun transfert, aucune écriture dans foodshare_demo ou les bases de tests ; MariaDB 3307 inchangée.

## Comptes et secrets

SHOW GRANTS vérifié pour foodshare_app@localhost : USAGE global et **SELECT, INSERT, UPDATE, DELETE sur foodshare.***. Aucun privilège CREATE, ALTER ou GRANT OPTION. Le secret aléatoire distinct a été testé avant la bascule de .env.

Le chargeur lit bien .env ; les variables système conservent leur priorité. Le site utilise FOODSHARE_DB_USER / FOODSHARE_DB_PASSWORD. L’installateur utilise les variables de maintenance optionnelles FOODSHARE_DB_ADMIN_USER / FOODSHARE_DB_ADMIN_PASSWORD, conservées uniquement dans le même .env local. Aucun secret réel dans .env.example, les sources ou les rapports. `git check-ignore .env` confirme son exclusion.

Le script `database/provision-user.php` est réservé au CLI. Une relance vérifie le compte déjà configuré ; elle ne réinitialise pas son mot de passe ni celui de root.

phpMyAdmin : fichier `C:/xampp/phpMyAdmin/config.inc.php`, serveur 1, port=3306, controluser/controlpass/pmadb vides. Le stockage optionnel de phpMyAdmin est désactivé sur ce serveur ; l’administration interactive reste en mode cookie. GET http://localhost/phpmyadmin/ retourne HTTP 200, sans erreur pma visible.

## Résultats réels

**34 contrôles HTTP/MySQL réussis**, sur Apache http://localhost/Projet_FoodShare/, sans instance de tests séparée. Le rapport machine est `storage/tests/mysql-native-http-latest.json`.

- Inscription bénéficiaire puis donneur particulier par les formulaires HTTP, avec CSRF.
- Enregistrement dans users, rôles natifs et ville ; vérification password_verify, sans mot de passe en clair en base.
- Déconnexion puis connexion des deux comptes, relecture de l’utilisateur, redirections vers beneficiaire.php et profil-donneur.php.
- Profil dans business_profiles, annonce dans listings avec statut publiee ; titre présent dans Offres et l’API publique.
- Favori dans favorites, réservation dans reservations avec créneau et code unique de six caractères ; stock passé de 5 à 4.
- Dix pages privées donneur/bénéficiaire retournent HTTP 200.
- Accès HTTP à .env, storage/database et database/install.php refusés.
- Syntaxe de 81 fichiers PHP valide ; git diff --check sans erreur de contenu.

Fixtures conservées et clairement fictives : préfixe **TEST-CONNEXION-20261127223505-af3ba8**, users.id **1 et 2** marqués is_demo=1, listings.id **1**, reservations.id **1**. Les e-mails utilisent @foodshare.test. Aucun retrait réel n’a été déclaré ni simulé ; la validation de remise et les avis ne font pas partie de ces tests. Les anciennes suites sur 33077 n’ont pas été relancées et ne sont pas présentées comme validation actuelle.

Reproduction explicite (ajoute de nouvelles fixtures uniquement dans foodshare) :

```powershell
C:\php83\php.exe tests/mysql-native-http.php --allow-foodshare-fixtures
```

## Fichiers corrigés

- Configuration : .env local (ignoré), .env.example, config/database.php, includes/bootstrap.php.
- Installation : database/install.php, database/schema.sql ; nouveaux snapshot.php, provision-user.php, migrations/20261127_native.php et 20261127_native_views.php.
- Requêtes métier : includes/auth.php, listings.php, reservations.php, statistics.php, repository.php, space-ui.php.
- Lectures/écritures des pages existantes : admin.php, annonce.php, annonces.php, beneficiaire.php, carte.php, commandes.php, contact.php, donneur.php, favoris.php, justificatif.php, profil-donneur.php, profil.php, reservations-donneur.php, retrait.php.
- Actions/CLI : actions/sync-favoris.php, actions/toggle_favori.php, database/admin.php, database/seed-demo.php. Le seed n’a pas été exécuté.
- Vérification/documentation : tests/mysql-native-http.php, README.md, docs/MLD.md, docs/TESTS.md, docs/IMPLEMENTATION.md, ce rapport.
- Hors dépôt : correction ciblée du serveur 1 de C:/xampp/phpMyAdmin/config.inc.php.

Les anciens fichiers 20261127_members.* sont conservés comme archives ; l’installateur natif ne les exécute plus. Aucun nouveau projet et aucune reconstruction des espaces.

## Démarrage

Apache et MySQL 3306 sont déjà accessibles. URL vérifiée : **http://localhost/Projet_FoodShare/index.php**. Aucune intervention ni mot de passe supplémentaire nécessaire.

Autre lancement, depuis le dossier du projet, en conservant MySQL 3306 démarré :

```powershell
Set-Location C:\xampp\htdocs\Projet_FoodShare
C:\php83\php.exe -S 127.0.0.1:8088 -t . router.php
```

URL correspondante : **http://127.0.0.1:8088/index.php**. Arrêt avec Ctrl+C.
