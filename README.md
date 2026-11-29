# FoodShare

FoodShare est une plateforme universitaire de partage alimentaire. Elle permet aux donneurs de publier leurs surplus et aux bénéficiaires de rechercher des offres, de réserver une quantité disponible et de confirmer un retrait. L’administration valide les professionnels et gère les catégories, les comptes et les messages de contact.

Le projet utilise PHP, MySQL/PDO, HTML, CSS et JavaScript. Les interfaces sont disponibles en français, anglais et arabe, avec prise en charge du RTL et des thèmes clair/sombre.

## Fonctionnalités et rôles

| Rôle | Principales possibilités |
| --- | --- |
| Visiteur | Catalogue SQL paginé, recherche, filtres, détail des offres, favoris locaux, informations et contact |
| Bénéficiaire | Favoris du compte, recherche par ville ou carte, réservations, historique, code de retrait, avis après retrait et profil |
| Donneur particulier | Profil donneur, publication et gestion des annonces, suivi des demandes, confirmation du retrait, statistiques et export PDF |
| Donneur professionnel | Fonctions donneur ; justificatif et validation administrative nécessaires pour publier |
| Administrateur | Validation/refus motivé des professionnels, historique des décisions, catégories, statut des utilisateurs et messages |

L’inscription publique propose uniquement bénéficiaire, donneur particulier et donneur professionnel. Le rôle administrateur est attribué côté serveur par le propriétaire du projet.

## Technologies et prérequis

- **PHP 8.3 conseillé**, version utilisée pour les vérifications documentées. Le minimum déclaré dans `composer.json` est PHP 8.1.
- **MySQL 8.0** pour le schéma natif documenté ; serveur local configuré sur **127.0.0.1:3306**. Vérifier le moteur et le port utilisés par XAMPP : une instance MariaDB distincte ne partage pas automatiquement cette base.
- **Composer** pour restaurer les versions verrouillées dans `composer.lock`.
- Extensions PHP : **PDO, pdo_mysql, fileinfo, DOM, mbstring et iconv**. L’extension **cURL** est nécessaire aux suites de tests HTTP.
- **Apache/XAMPP**, ou le serveur de développement PHP avec `router.php`.
- Un navigateur récent. **Node.js 22** et Chrome sont utilisés par certaines suites navigateur ; ils ne sont pas nécessaires au fonctionnement PHP du site.

Dompdf est installé dans `vendor/` par Composer. **Leaflet 1.9.4** et **Chart.js 4.5.1** sont fournis dans `assets/vendor/` avec leurs licences ; ce dossier fait partie des sources nécessaires. Les tuiles OpenStreetMap nécessitent un accès Internet.

## Structure du projet

```text
Projet_FoodShare/
├── *.php               Pages publiques, authentification et espaces privés
├── actions/            Points d’entrée des actions et recherches AJAX
├── includes/           Bootstrap, fonctions métier et composants de présentation
├── config/             Chargement de configuration et paramètres sans secrets
├── assets/             CSS, JavaScript, images, bibliothèques et licences
├── data/               Fixtures de démonstration utilisées par les scripts/tests
├── database/           Schéma natif, migrations et scripts CLI
├── docs/               Documentation technique, MLD et rapport PDF
├── tests/              Tests PHP et scripts navigateur
├── storage/            Sauvegardes, justificatifs et fichiers locaux privés
├── uploads/            Fichiers téléversés localement
├── vendor/             Dépendances restaurées par Composer
├── .env.example        Modèle de configuration sans identifiants réels
├── .htaccess           Protection des chemins internes sous Apache
└── router.php          Routeur et protection du serveur PHP de développement
```

Les contenus locaux de `storage/`, `uploads/` et `vendor/` ne sont pas distribués avec le code source ; conserver leurs fichiers de protection versionnés. Aucun compte utilisateur ni fichier privé de la base locale n’est nécessaire pour publier les sources.

## Installation avec XAMPP

### 1. Préparer PHP et la configuration locale

Placer le projet dans `C:\xampp\htdocs\Projet_FoodShare`, puis ouvrir PowerShell dans ce dossier :

```powershell
Set-Location C:\xampp\htdocs\Projet_FoodShare
php -v
php --ini
composer --version
if (-not (Test-Path -LiteralPath '.env')) { Copy-Item -LiteralPath '.env.example' -Destination '.env' }
```

**Éditer ensuite `.env` avant de lancer l’installation.** Remplacer tous les placeholders par les paramètres de son propre serveur MySQL :

```env
FOODSHARE_DB_HOST=127.0.0.1
FOODSHARE_DB_PORT=3306
FOODSHARE_DB_NAME=foodshare
FOODSHARE_DB_USER=VOTRE_UTILISATEUR_MYSQL
FOODSHARE_DB_PASSWORD=VOTRE_MOT_DE_PASSE
```

Le site utilise `FOODSHARE_DB_USER` et `FOODSHARE_DB_PASSWORD`. Les variables optionnelles `FOODSHARE_DB_ADMIN_USER` et `FOODSHARE_DB_ADMIN_PASSWORD` servent à la maintenance et aux migrations. Remplacer également leurs placeholders si ces lignes sont conservées ; les retirer ou les commenter pour utiliser le compte principal lors de l’installation.

Le compte applicatif doit disposer des droits SELECT, INSERT, UPDATE et DELETE sur la base cible. Le compte de maintenance doit disposer en plus des droits nécessaires au schéma : CREATE, ALTER, INDEX, REFERENCES et CREATE VIEW. Le provisionnement relève du propriétaire du serveur. Le script facultatif `database/provision-user.php` est spécifique à la base `foodshare` et au nom applicatif prévu dans son code ; il crée un compte MySQL et modifie la configuration locale. Il n’est pas une étape automatique de ce guide.

Les variables d’environnement déjà définies dans le système ont priorité sur `.env`. Ce fichier reste local et ne doit jamais être envoyé sur GitHub. Le PHP utilisé par Apache et celui utilisé en ligne de commande peuvent avoir des versions et des extensions différentes : vérifier les deux installations.

### 2. Restaurer les dépendances

```powershell
composer install --no-interaction --prefer-dist
composer check-platform-reqs
```

Composer restaure `vendor/` depuis le fichier verrouillé. Aucune installation npm n’est requise pour lancer l’application.

### 3. Préparer ou mettre à niveau la base

**Base existante FoodShare :** sélectionner le serveur et le port qui contiennent réellement cette base. Ne pas réimporter `schema.sql` ni les anciens jeux de démonstration. Sauvegarder la base avant toute opération de maintenance.

**Nouvelle installation :** créer avec l’outil MySQL de son choix une base **vide et dédiée**, avec le jeu de caractères `utf8mb4`. Dans cette base vide uniquement, importer `database/schema.sql`. Ce fichier contient la structure native, sans comptes ni données personnelles. Configurer les droits et les variables `.env` pour cette même base.

Dans les deux cas, lancer ensuite l’installateur CLI sur la base cible :

```powershell
php database/install.php
```

L’installateur exige une base existante et les tables natives `users`, `listings` et `reservations`. Il détecte le schéma, prend un verrou MySQL, sauvegarde les tables dans `storage/database/` avant une nouvelle migration et applique la version `20261127_native_schema_v2`, notamment ses vues de lecture. Une seconde exécution ne réimporte pas les données. Les DDL MySQL ne sont pas transactionnels ; les contrôles permettent une reprise après une interruption. Aucun DDL n’est exécuté lors d’une visite du site.

**Limite de l’installation neuve :** `schema.sql` et l’installateur ne peuplent pas les catégories ni les allergènes. Le catalogue reste vide au départ ; ajouter les catégories depuis l’administration avant de publier des annonces. Les scripts de démonstration nécessitent leurs référentiels attendus : ils ne constituent pas une initialisation universelle d’une base vide.

`database/foodshare.sql` et les migrations anciennes sont conservés comme archives de l’évolution du projet. Leur schéma diffère du schéma natif actuel : ne pas les appliquer à la suite de cette procédure.

### 4. Démarrer et ouvrir le site

Dans XAMPP, démarrer Apache et le serveur MySQL configuré, puis ouvrir :

- Accueil : **http://localhost/Projet_FoodShare/index.php**
- Connexion : **http://localhost/Projet_FoodShare/connexion.php**
- Administration : **http://localhost/Projet_FoodShare/admin.php**, après authentification avec un compte autorisé.

Le serveur PHP local constitue une autre possibilité :

```powershell
Set-Location C:\xampp\htdocs\Projet_FoodShare
php -S 127.0.0.1:8088 -t . router.php
```

Ouvrir **http://127.0.0.1:8088/index.php** ; arrêter le serveur avec Ctrl+C. Le routeur protège les configurations et chemins internes. Apache utilise les `.htaccess` : activer leur prise en compte et les modules de réécriture nécessaires dans sa configuration locale.

## Architecture et administration

| Espace ou couche | Fichiers principaux |
| --- | --- |
| Public | `index.php`, `offres.php`, `a-propos.php`, `comment-ca-marche.php`, `contact.php` |
| Authentification | `inscription.php`, `connexion.php`, `deconnexion.php` |
| Donneur | `profil-donneur.php`, `donneur.php`, `annonces.php`, `annonce.php`, `reservations-donneur.php`, `retrait.php`, `statistiques.php`, `rapport.php` |
| Bénéficiaire | `beneficiaire.php`, `favoris.php`, `carte.php`, `commandes.php`, `profil.php` |
| Administration | `admin.php`, `justificatif.php` ; présentation dédiée dans `assets/css/admin.css` |
| Métier | `includes/auth.php`, `includes/listings.php`, `includes/reservations.php`, `includes/statistics.php` |
| Initialisation | `includes/bootstrap.php`, `includes/domain.php`, `config/database.php` |
| Composants | `includes/header.php`, `footer.php`, `offre-card.php`, `space-ui.php`, `stats-panel.php`, `map-panel.php` |
| Actions | `actions/reserver.php`, `toggle_favori.php`, `sync-favoris.php`, `rechercher_offres.php`, `donneurs-proches.php`, `vue.php` et `langue.php` |

Les écritures visent les tables natives `users`, `listings`, `reservations`, `favorites` et `business_profiles`. **14 vues de lecture `fs_*`** adaptent leurs noms aux fonctions PHP : `donneur_particulier` et `donneur_pro` deviennent `offreur`, tandis que le rôle SQL **`admin` devient `administrateur`** dans `fs_users`. Le statut utilisateur est relu à chaque requête.

Le propriétaire du serveur attribue les accès administratifs. Aucun compte administrateur ni mot de passe réel n’est fourni dans ce dépôt. Le script CLI existant `database/admin.php --promote-existing` **promeut un compte existant** sans activité donneur ni réservation ; il ne crée pas directement un nouvel utilisateur administrateur. Il ne doit pas être présenté comme une procédure de création directe. Aucun rôle administratif n’est ajouté au formulaire public.

L’[interface Admin](admin.php) dispose d’une navigation par sections, de cartes de validation, de catégories et de tableaux adaptés aux petits écrans ; ses [styles dédiés](assets/css/admin.css) sont chargés sur cette page. Les espaces Donneur et Bénéficiaire utilisent leurs propres feuilles de présentation.

## Règles métier et sécurité

- Une publication exige un profil donneur configuré ; un professionnel doit être validé. Une modification du profil professionnel le replace en attente de validation.
- Le catalogue sélectionne les annonces publiées, conformes, disponibles, non expirées et disposant de stock. Recherche et pagination sont effectuées en SQL.
- Les demandes en attente réservent aussi le stock. Les transactions et verrouillages protègent les quantités ; un bénéficiaire possède au maximum trois réservations actives et une seule demande active par offre.
- Les annulations, refus motivés et expirations restituent le stock une seule fois. Une absence est déclarée par le donneur après la fin du créneau.
- La confirmation est automatique ou manuelle selon l’annonce. Un code de retrait de six caractères est validé une seule fois, pendant le créneau, par le propriétaire de l’annonce avec attestation de remise réelle.
- Un avis est autorisé après le retrait confirmé, une fois par auteur et réservation. Les statistiques proviennent des données enregistrées ; kg, portions et pièces restent séparés.
- Les favoris visiteurs sont locaux. Leur import dans le compte bénéficiaire est explicite et dédupliqué.
- L’adresse exacte et le GPS des particuliers sont exclus du catalogue et de la carte publics. La position de recherche du bénéficiaire n’est pas conservée.
- Les contrôles serveur utilisent requêtes préparées, rôles et propriété des ressources, CSRF, échappement HTML, cookies HttpOnly/SameSite et régénération de session à la connexion. Les échecs d’authentification sont limités par e-mail et fenêtre temporelle.
- Les photos JPEG/PNG/WebP sont contrôlées par MIME et dimensions, avec limites de taille et noms aléatoires. Les justificatifs sont stockés dans un emplacement privé et servis à l’administrateur authentifié.
- Les PDF donneurs sont générés par Dompdf, avec scripts PHP et ressources distantes désactivés.

`FOODSHARE_ALLOW_PAID=0` est la configuration par défaut. Les données historiques de prix restent conservées ; l’éventuelle activation des offres payantes relève d’une décision explicite du projet. Le fonctionnement prévu utilise les espèces au retrait ; aucun paiement en ligne n’est implémenté.

L’expiration planifiée utilise `php database/expire.php`, à programmer toutes les cinq minutes sur l’installation cible. **Cette commande écrit en base** : elle expire les demandes, restitue leur stock et ferme les offres expirées ; elle ne déclare pas automatiquement d’absence.

Les messages de contact sont enregistrés dans `contact_messages`. Un envoi complémentaire par `mail()` nécessite `FOODSHARE_CONTACT_ENABLED=1`, les adresses locales de configuration et un transport de messagerie opérationnel. L’enregistrement d’un message ne prouve pas sa livraison par e-mail.

## Démonstration facultative

Les scripts `database/seed-demo.php` et `database/seed-realistic-demo.php` sont des **imports explicites qui écrivent en base**. Les utiliser uniquement sur une installation de test dédiée, avec les catégories et allergènes attendus déjà présents, après lecture de leurs contrôles et de leurs options. Ils ne s’exécutent jamais lors d’une visite.

`seed-demo.php` crée des comptes fictifs et des annonces marquées DÉMONSTRATION. Son mot de passe de démonstration peut être fourni localement via `FOODSHARE_DEMO_PASSWORD` ; aucun compte de démonstration ne doit être réutilisé pour des accès réels. `seed-realistic-demo.php` possède des préconditions plus précises : consulter le script avant exécution. Ne pas exécuter ces imports sur une base contenant des utilisateurs réels pour simplement essayer le projet.

## Tests et résultats documentés

Les [vérifications MySQL](docs/MYSQL-REPAIR.md) et le [rapport des tests](docs/TESTS.md) décrivent les résultats réellement obtenus **le 27 novembre 2026**, dont 34 contrôles HTTP/MySQL sur le schéma natif. Les [vérifications de présentation](docs/UI-REFRESH.md) datent du 28 novembre 2026. Ces documents historiques ne constituent pas une nouvelle validation de la version publiée.

Exemples de vérifications de syntaxe, sans exécution du code applicatif :

```powershell
php -l index.php
php -l admin.php
php -l router.php
node --check assets/js/main.js
```

Ces commandes vérifient uniquement les fichiers cités. Les suites métier nécessitent une installation et des fixtures adaptées :

| Suite | Préconditions et effets |
| --- | --- |
| `tests/mysql-native-http.php --allow-foodshare-fixtures` | Apache et schéma natif ; exige explicitement la base `foodshare` sur 3306 et le compte attendu dans le script. Ajoute des comptes, annonces, favoris et réservations de test à chaque relance. À réserver à une installation de test dédiée. |
| `tests/verify-realistic-demo.php` | Démonstration marocaine déjà importée ; vérifie les données et parcours HTTP locaux, avec traces normales d’authentification. |
| `tests/backend-smoke.php`, `tests/public-backend.php` | Contrôles de compatibilité, traductions et fonctions publiques ; certaines options de tests publics activent des parcours SQL/HTTP. |
| `tests/ui-presentation-contracts.php` | Compare les vues à un commit Git et à un périmètre historiques précis ; ce n’est pas un contrôle global de la version publiée. |
| Anciennes suites MySQL/concurrence et navigateur | Plusieurs ciblent le schéma français historique et une instance isolée sur 33077. Vérifier leur compatibilité et leur configuration avant toute exécution. |

Les rapports, cookies de tests et captures locales placés dans `storage/` ou dans des répertoires temporaires ne sont pas nécessaires à la publication et restent exclus. Aucun test métier ni aucune migration ne doit être lancé pour réaliser une simple opération Git.

## Documentation technique et MLD

- [Rapport technique complet en PDF](docs/rapport/FoodShare_Rapport_Technique_Complet.pdf) : architecture, pages, fonctions PHP/JavaScript, flux, sécurité, dictionnaire SQL et limites observées.
- [MLD et correspondances natives](docs/MLD.md) : **23 tables, 27 clés étrangères et 14 vues** dans le schéma documenté.
- MLD général : [SVG](docs/rapport/FoodShare_MLD.svg), [PNG](docs/rapport/FoodShare_MLD.png) ; vues détaillées [comptes](docs/rapport/FoodShare_MLD_comptes.svg), [annonces](docs/rapport/FoodShare_MLD_annonces.svg), [réservations](docs/rapport/FoodShare_MLD_reservations.svg) et [extensions](docs/rapport/FoodShare_MLD_extensions.svg).
- [Bilan d’implémentation](docs/IMPLEMENTATION.md), [diagnostic MySQL](docs/MYSQL-REPAIR.md), [tests historiques](docs/TESTS.md) et [refonte Donneur/Bénéficiaire](docs/UI-REFRESH.md).
- [Fonctions PHP personnalisées](#fonctions-php-personnalisées-développées-par-notre-équipe), documentées ci-dessous.

Le rapport technique est une analyse datée du code et du schéma : consulter les sources actuelles pour les évolutions postérieures, notamment la présentation de l’espace Admin.

## Limites connues

Les quantités saisies sont entières, y compris pour les kg. Les tuiles de carte nécessitent Internet ; la recherche par ville et la saisie manuelle restent disponibles. Les particuliers ne disposent pas d’une localisation GPS publique précise. Le retrait utilise un code texte, sans scanner QR.

Certains messages métier restent en français. Modifier la quantité ou le créneau d’une réservation nécessite son annulation avant le retrait, puis une nouvelle demande. Il n’existe pas d’avis donneur-sur-bénéficiaire. Le rapport technique relève également des défauts préexistants, dont la requête d’enregistrement des vues d’annonces ; la publication Git ne corrige pas ces traitements.

Les fichiers téléversés remplacés peuvent rester sur disque ; définir une conservation adaptée avant un déploiement avec de vraies données. Compléter les informations légales et les contacts propres à l’installation. L’envoi d’e-mails et la géolocalisation sur appareil physique nécessitent une validation dans l’environnement cible.

## Références des bibliothèques

[Leaflet 1.9](https://leafletjs.com/examples-v1/quick-start/), [Chart.js](https://www.chartjs.org/docs/latest/getting-started/integration), [Dompdf](https://github.com/dompdf/dompdf). Les licences distribuées sont conservées avec les bibliothèques.

## Fonctions PHP personnalisées développées par notre équipe

Cette section est produite par `php database/document-functions.php` à partir des signatures et appels réels, avec les explications métier ci-dessous. Les exemples emploient les variables du module appelant ; aucun secret n’est fourni. Les fonctions utilisent des primitives PHP sûres et ajoutent validation, autorisation, transactions et traitement métier ; aucun algorithme cryptographique artisanal.

Cette documentation conserve ses signatures et exemples historiques. Dans certaines listes intitulées « fonctions PHP natives », les noms COUNT, DATE, DATE_FORMAT ou autres expressions en capitales désignent des fonctions SQL ; les appels PDO sont des méthodes. La vue fs_user_profiles ne stocke pas de profil séparé. Le rapport technique distingue ces catégories et précise les limites relevées dans le code.

<!-- generated-functions -->

### fsDb()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 4.

**Objectif :** Obtenir la connexion PDO centrale.

**Paramètres :** Aucun.

**Retour :** `PDO` — PDO disponible.

**Traitement :**

1. Appeler fs_database.
2. Refuser une connexion indisponible.
3. Renvoyer la même instance PDO.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `contact.php`, `includes/auth.php`, `includes/listings.php`, `includes/reservations.php`.

**Exemple :** `fsDb();`

**Sécurité :** Ne crée aucune connexion parallèle et ne divulgue aucun secret.

**Exceptions et erreurs :** RuntimeException si MySQL est indisponible.

### fsRows()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 7.

**Objectif :** Lire plusieurs lignes par requête préparée.

**Paramètres :** string $sql ; array $args (facultatif)

**Retour :** `array` — Liste de lignes, éventuellement vide.

**Traitement :**

1. Préparer le SQL.
2. Lier les paramètres puis exécuter.
3. Récupérer les lignes associatives.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `admin.php`, `annonce.php`, `annonces.php`, `beneficiaire.php`, `commandes.php`, `donneur.php`, `includes/auth.php`, `includes/listings.php`, `includes/reservations.php`, `includes/statistics.php`, `reservations-donneur.php`, `tests/concurrency.php`, `tests/members-integration.php`.

**Exemple :** `fsRows($sql, $args);`

**Sécurité :** Les valeurs sont liées par PDO et les noms SQL viennent du code.

**Exceptions et erreurs :** PDOException ou indisponibilité.

### fsOne()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 10.

**Objectif :** Lire une ligne métier optionnelle.

**Paramètres :** string $sql ; array $args (facultatif)

**Retour :** `?array` — Ligne associative ou null.

**Traitement :**

1. Déléguer à fsRows.
2. Prendre le premier résultat.
3. Renvoyer null en son absence.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `actions/sync-favoris.php`, `actions/toggle_favori.php`, `admin.php`, `annonce.php`, `annonces.php`, `beneficiaire.php`, `carte.php`, `commandes.php`, `database/admin.php`, `database/seed-demo.php`, `favoris.php`, `includes/auth.php`, `includes/listings.php`, `includes/reservations.php`, `includes/space-ui.php`, `includes/statistics.php`, `justificatif.php`, `profil-donneur.php`, `profil.php`, `reservations-donneur.php`, `tests/concurrency.php`, `tests/members-integration.php`.

**Exemple :** `fsOne($sql, $args);`

**Sécurité :** Même préparation PDO que fsRows.

**Exceptions et erreurs :** Erreur PDO.

### fsExec()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 11.

**Objectif :** Exécuter une écriture préparée.

**Paramètres :** string $sql ; array $args (facultatif)

**Retour :** `int` — Nombre de lignes affectées.

**Traitement :**

1. Préparer le SQL.
2. Exécuter avec les valeurs liées.
3. Renvoyer le nombre de lignes affectées.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `admin.php`, `contact.php`, `database/admin.php`, `database/seed-demo.php`, `includes/auth.php`, `includes/listings.php`, `includes/reservations.php`, `includes/statistics.php`, `tests/concurrency.php`, `tests/members-integration.php`.

**Exemple :** `fsExec($sql, $args);`

**Sécurité :** Aucune concaténation de valeurs utilisateur dans le SQL.

**Exceptions et erreurs :** Erreur PDO.

### fsTransaction()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 14.

**Objectif :** Rendre atomique un traitement composé.

**Paramètres :** callable $work

**Retour :** `mixed` — Résultat du traitement fourni.

**Traitement :**

1. Ouvrir une transaction.
2. Exécuter le traitement et valider.
3. Annuler et relancer toute exception.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `actions/sync-favoris.php`, `actions/toggle_favori.php`, `includes/auth.php`, `includes/listings.php`, `includes/reservations.php`, `includes/statistics.php`.

**Exemple :** `fsTransaction($work);`

**Sécurité :** Rollback sur toute erreur, jamais de validation partielle.

**Exceptions et erreurs :** Exception du traitement ou PDO.

### fsHashPassword()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 19.

**Objectif :** Valider puis hacher un mot de passe.

**Paramètres :** string $password

**Retour :** `string` — Hachage sécurisé utilisable par password_verify.

**Traitement :**

1. Contrôler 10 à 72 octets.
2. Exiger majuscule, minuscule, chiffre et symbole.
3. Hacher avec PASSWORD_DEFAULT.

**Fonctions PHP natives :** `password_hash()`, `preg_match()`, `strlen()`.

**Modules appelants :** `includes/auth.php`, `includes/reservations.php`, `tests/concurrency.php`, `tests/migration-existing.php`.

**Exemple :** `fsHashPassword($password);`

**Sécurité :** Primitives cryptographiques natives, aucun hachage artisanal.

**Exceptions et erreurs :** InvalidArgumentException pour une valeur faible.

### fsVerifyPassword()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 24.

**Objectif :** Comparer un secret fourni à un hachage.

**Paramètres :** string $password ; string $hash

**Retour :** `bool` — Vrai seulement si le secret correspond.

**Traitement :**

1. Refuser vide ou taille excessive.
2. Appeler password_verify.
3. Renvoyer le résultat booléen.

**Fonctions PHP natives :** `password_verify()`, `strlen()`.

**Modules appelants :** `includes/auth.php`, `includes/reservations.php`, `tests/members-integration.php`.

**Exemple :** `fsVerifyPassword($password, $hash);`

**Sécurité :** Comparaison cryptographique native et aucune sortie du secret.

**Exceptions et erreurs :** Faux pour un secret non valide.

### fsTextInput()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 27.

**Objectif :** Valider un champ texte métier.

**Paramètres :** array $data ; string $key ; int $max ; bool $required (facultatif)

**Retour :** `string` — Texte validé.

**Traitement :**

1. Lire le champ et imposer un texte.
2. Retirer les espaces de bord.
3. Vérifier présence et longueur Unicode.

**Fonctions PHP natives :** `is_string()`, `mb_strlen()`, `trim()`.

**Modules appelants :** `admin.php`, `includes/auth.php`, `includes/listings.php`, `includes/reservations.php`, `includes/statistics.php`, `reservations-donneur.php`, `retrait.php`.

**Exemple :** `fsTextInput($data, $key, $max, $required);`

**Sécurité :** Rejette les tableaux et entrées trop longues, échappement séparé en sortie.

**Exceptions et erreurs :** InvalidArgumentException.

### fsRegisterUser()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 33.

**Objectif :** Créer un compte utilisateur dans la table users.

**Paramètres :** array $data

**Retour :** `array` — Utilisateur sans le hachage destiné à ouvrir la session.

**Traitement :**

1. Valider identité, ville, téléphone, rôle et consentement.
2. Valider puis hacher le mot de passe.
3. Insérer le compte dans users dans une transaction, puis relire son identité via fs_users.

**Fonctions PHP natives :** `filter_var()`, `in_array()`, `is_string()`, `preg_match()`, `strtolower()`.

**Modules appelants :** `database/seed-demo.php`, `inscription.php`, `tests/concurrency.php`.

**Exemple :** `fsRegisterUser($data);`

**Sécurité :** Liste blanche des rôles, email unique en base, insertion atomique.

**Exceptions et erreurs :** E-mail dupliqué, données invalides ou PDO.

### fsLoginUser()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 55.

**Objectif :** Authentifier un utilisateur et ouvrir sa session.

**Paramètres :** string $email ; string $password

**Retour :** `array` — Utilisateur authentifié.

**Traitement :**

1. Contrôler les tentatives sous verrou.
2. Vérifier hachage et statut du compte.
3. Réinitialiser le compteur, rehacher si nécessaire et ouvrir la session.

**Fonctions PHP natives :** `filter_var()`, `hash()`, `password_needs_rehash()`, `strlen()`, `strtolower()`, `strtotime()`, `time()`, `trim()`.

**Modules appelants :** `connexion.php`.

**Exemple :** `fsLoginUser($email, $password);`

**Sécurité :** Limite persistante par e-mail, comparaison native, identifiant de session régénéré.

**Exceptions et erreurs :** DomainException sur identifiants ou limite, erreurs PDO.

### fsRoleHome()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 79.

**Objectif :** Choisir la destination d’un rôle.

**Paramètres :** array $user

**Retour :** `string` — Route locale autorisée.

**Traitement :**

1. Reconnaître administrateur ou donneur.
2. Vérifier l’existence du profil donneur.
3. Choisir le tableau de bord ou la configuration initiale.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `includes/auth.php`, `includes/header.php`.

**Exemple :** `fsRoleHome($user);`

**Sécurité :** Aucune destination externe fournie par le navigateur.

**Exceptions et erreurs :** Erreur PDO lors de la recherche du profil.

### fsRedirectByRole()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 84.

**Objectif :** Rediriger après authentification.

**Paramètres :** array $user

**Retour :** `never` — Aucun retour, fin de requête.

**Traitement :**

1. Déterminer la route avec fsRoleHome.
2. Construire l’URL locale.
3. Envoyer une redirection 303 et arrêter.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `connexion.php`, `inscription.php`.

**Exemple :** `fsRedirectByRole($user);`

**Sécurité :** Pas de redirection ouverte vers une URL externe.

**Exceptions et erreurs :** Erreur de résolution du profil.

### fsRequireRole()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 85.

**Objectif :** Protéger une route HTTP privée.

**Paramètres :** array|string $roles

**Retour :** `array` — Utilisateur autorisé.

**Traitement :**

1. Interdire le cache privé.
2. Vérifier la session et le rôle relus.
3. Rediriger les visiteurs ou refuser par 403.

**Fonctions PHP natives :** `header()`, `http_response_code()`, `in_array()`, `str_contains()`.

**Modules appelants :** `actions/donneurs-proches.php`, `admin.php`, `annonce.php`, `annonces.php`, `beneficiaire.php`, `carte.php`, `commandes.php`, `donneur.php`, `favoris.php`, `justificatif.php`, `profil-donneur.php`, `profil.php`, `rapport.php`, `reservations-donneur.php`, `retrait.php`, `statistiques.php`.

**Exemple :** `fsRequireRole($roles);`

**Sécurité :** Contrôle serveur même pour une URL saisie manuellement.

**Exceptions et erreurs :** Réponse 401, 403 ou redirection.

### fsAssertActor()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 98.

**Objectif :** Vérifier le compte acteur d’une opération métier.

**Paramètres :** int $id ; array|string $roles

**Retour :** `array` — Compte métier actif.

**Traitement :**

1. Relire le compte en base.
2. Vérifier le statut actif.
3. Comparer le rôle aux rôles autorisés.

**Fonctions PHP natives :** `in_array()`.

**Modules appelants :** `includes/listings.php`, `includes/reservations.php`, `includes/statistics.php`.

**Exemple :** `fsAssertActor($id, $roles);`

**Sécurité :** Ne fait pas confiance à un rôle issu du formulaire.

**Exceptions et erreurs :** DomainException ou PDO.

### fsPublicError()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 103.

**Objectif :** Produire une erreur affichable sans secret.

**Paramètres :** Throwable $e

**Retour :** `string` — Message public.

**Traitement :**

1. Reconnaître les erreurs SQL.
2. Choisir une explication générique pour les erreurs internes.
3. Conserver les messages métier validés.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `actions/donneurs-proches.php`, `actions/rechercher_offres.php`, `actions/reserver.php`, `actions/sync-favoris.php`, `actions/toggle_favori.php`, `actions/vue.php`, `admin.php`, `annonce.php`, `annonces.php`, `commandes.php`, `connexion.php`, `contact.php`, `database/admin.php`, `database/expire.php`, `database/seed-demo.php`, `includes/bootstrap.php`, `inscription.php`, `offres.php`, `profil-donneur.php`, `profil.php`, `rapport.php`, `reservations-donneur.php`, `retrait.php`, `statistiques.php`, `tests/reservation-worker.php`.

**Exemple :** `fsPublicError($e);`

**Sécurité :** Ne renvoie pas le texte d’une erreur PDO contenant requêtes ou identifiants techniques.

**Exceptions et erreurs :** Aucune exception attendue.

### fsNotify()

**Fichier :** [includes/auth.php](includes/auth.php) · ligne 106.

**Objectif :** Créer une notification persistante.

**Paramètres :** int $userId ; string $message

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Recevoir le destinataire et le message métier.
2. Préparer l’insertion.
3. Enregistrer la notification.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `includes/reservations.php`, `includes/statistics.php`.

**Exemple :** `fsNotify($userId, $message);`

**Sécurité :** Destinataire issu du traitement autorisé et message échappé lors de l’affichage.

**Exceptions et erreurs :** Erreur PDO.

### fsValidateImageUpload()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 4.

**Objectif :** Contrôler une vraie photo téléversée.

**Paramètres :** array $file

**Retour :** `array` — Fichier temporaire et extension autorisée.

**Traitement :**

1. Vérifier erreur, origine HTTP et taille.
2. Identifier MIME et dimensions.
3. Autoriser JPEG, PNG ou WebP dans les limites.

**Fonctions PHP natives :** `file()`, `filesize()`, `getimagesize()`, `is_string()`, `is_uploaded_file()`.

**Modules appelants :** `includes/listings.php`.

**Exemple :** `fsValidateImageUpload($file);`

**Sécurité :** Rejette SVG, scripts, faux fichiers et images excessives.

**Exceptions et erreurs :** InvalidArgumentException.

### fsStoreUpload()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 13.

**Objectif :** Enregistrer un fichier avec un nom sûr.

**Paramètres :** array $file ; bool $private (facultatif)

**Retour :** `string` — Chemin relatif enregistré en base.

**Traitement :**

1. Valider photo ou justificatif PDF/image.
2. Créer le répertoire adapté et un nom aléatoire.
3. Déplacer le téléversement HTTP.

**Fonctions PHP natives :** `bin2hex()`, `file()`, `filesize()`, `is_dir()`, `is_uploaded_file()`, `mkdir()`, `move_uploaded_file()`, `random_bytes()`.

**Modules appelants :** `includes/listings.php`, `includes/reservations.php`.

**Exemple :** `fsStoreUpload($file, $private);`

**Sécurité :** Justificatifs privés, aucune utilisation du nom fourni par le client.

**Exceptions et erreurs :** Fichier invalide ou échec de stockage.

### fsUploadedPhotos()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 26.

**Objectif :** Normaliser les fichiers multiples d’une annonce.

**Paramètres :** array $files

**Retour :** `array` — Liste des téléversements normalisés.

**Traitement :**

1. Contrôler le maximum de cinq fichiers.
2. Ignorer les champs sans fichier.
3. Valider chaque photo avant stockage.

**Fonctions PHP natives :** `count()`, `is_array()`.

**Modules appelants :** `annonce.php`.

**Exemple :** `fsUploadedPhotos($files);`

**Sécurité :** Contrôle de tous les fichiers, pas seulement du premier.

**Exceptions et erreurs :** InvalidArgumentException.

### fsCoordinates()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 37.

**Objectif :** Valider une paire GPS.

**Paramètres :** mixed $lat ; mixed $lng ; bool $required (facultatif)

**Retour :** `array` — Paire de nombres ou paire null.

**Traitement :**

1. Accepter une paire vide si facultative.
2. Convertir les deux valeurs numériques.
3. Contrôler latitude et longitude.

**Fonctions PHP natives :** `abs()`, `filter_var()`.

**Modules appelants :** `actions/donneurs-proches.php`, `includes/listings.php`, `tests/concurrency.php`.

**Exemple :** `fsCoordinates($lat, $lng, $required);`

**Sécurité :** Aucune coordonnée inventée, pas de paire partielle.

**Exceptions et erreurs :** InvalidArgumentException.

### fsSaveDonorLocation()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 43.

**Objectif :** Enregistrer le GPS d’un donneur.

**Paramètres :** int $userId ; mixed $lat ; mixed $lng

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Vérifier le rôle et le statut.
2. Contrôler la paire GPS.
3. Mettre à jour le profil du seul donneur.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `includes/listings.php`.

**Exemple :** `fsSaveDonorLocation($userId, $lat, $lng);`

**Sécurité :** Identifiant acteur fourni par le contrôleur authentifié.

**Exceptions et erreurs :** DomainException, validation GPS ou PDO.

### fsCreateDonorProfile()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 47.

**Objectif :** Créer ou modifier le profil du donneur.

**Paramètres :** int $userId ; array $data ; array $files (facultatif)

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Valider activité, contact et localisation.
2. Stocker photo et justificatif si présents.
3. Enregistrer le profil et réinitialiser la vérification professionnelle.

**Fonctions PHP natives :** `in_array()`, `preg_match()`.

**Modules appelants :** `database/seed-demo.php`, `profil-donneur.php`.

**Exemple :** `fsCreateDonorProfile($userId, $data, $files);`

**Sécurité :** Type lié au compte, statut calculé côté serveur et justificatif privé.

**Exceptions et erreurs :** Champs, documents ou coordonnées invalides.

### fsCanPublish()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 68.

**Objectif :** Vérifier le droit de publier.

**Paramètres :** int $userId

**Retour :** `array` — Profil donneur autorisé.

**Traitement :**

1. Relire le compte actif.
2. Exiger un profil configuré.
3. Exiger une validation réelle pour les professionnels.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `includes/listings.php`, `includes/reservations.php`.

**Exemple :** `fsCanPublish($userId);`

**Sécurité :** Un simple champ POST ne peut pas donner le statut vérifié.

**Exceptions et erreurs :** DomainException.

### fsDate()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 74.

**Objectif :** Normaliser une date et heure de formulaire.

**Paramètres :** string $value

**Retour :** `string` — Date au format Y-m-d H:i:s.

**Traitement :**

1. Convertir le séparateur datetime-local.
2. Analyser strictement le calendrier.
3. Renvoyer un horodatage SQL.

**Fonctions PHP natives :** `str_replace()`, `substr()`, `trim()`.

**Modules appelants :** `includes/listings.php`.

**Exemple :** `fsDate($value);`

**Sécurité :** Rejette dates impossibles et formats non cohérents.

**Exceptions et erreurs :** InvalidArgumentException.

### fsValidateListingData()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 80.

**Objectif :** Valider tous les champs d’une annonce.

**Paramètres :** array $data

**Retour :** `array` — Tableau de valeurs métier normalisées.

**Traitement :**

1. Valider textes, catégorie, quantité et unité.
2. Contrôler dates, retrait et conformité.
3. Contrôler gratuité, plafond et allergènes.

**Fonctions PHP natives :** `array_map()`, `array_unique()`, `array_values()`, `count()`, `date()`, `filter_var()`, `getenv()`, `in_array()`, `is_array()`, `is_scalar()`, `number_format()`, `preg_match()`, `strtotime()`, `substr()`, `time()`.

**Modules appelants :** `includes/listings.php`.

**Exemple :** `fsValidateListingData($data);`

**Sécurité :** Pas de quantité nulle, date périmée ni offre payante sans activation explicite.

**Exceptions et erreurs :** InvalidArgumentException ou PDO.

### fsWriteListing()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 112.

**Objectif :** Écrire une annonce en respectant stock et propriété.

**Paramètres :** ?int $listingId ; int $userId ; array $data ; array $photos (facultatif)

**Retour :** `int` — Identifiant de l’annonce commune.

**Traitement :**

1. Valider le profil, les champs et photos.
2. Verrouiller l’annonce et vérifier les réservations existantes.
3. Insérer ou modifier puis associer photos et allergènes.

**Fonctions PHP natives :** `COUNT()`, `array_column()`, `array_fill()`, `array_keys()`, `array_map()`, `array_values()`, `count()`, `date()`, `implode()`, `sort()`, `substr()`.

**Modules appelants :** `includes/listings.php`.

**Exemple :** `fsWriteListing($listingId, $userId, $data, $photos);`

**Sécurité :** Propriété vérifiée, champs critiques verrouillés et écriture transactionnelle.

**Exceptions et erreurs :** Données invalides, droits, stock ou PDO.

### fsCreateListing()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 156.

**Objectif :** Publier ou enregistrer le brouillon d’un donneur.

**Paramètres :** int $userId ; array $data ; array $photos (facultatif)

**Retour :** `int` — Identifiant de nouvelle annonce.

**Traitement :**

1. Recevoir le donneur authentifié.
2. Appeler fsWriteListing sans identifiant.
3. Renvoyer l’identifiant créé.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `annonce.php`, `database/seed-demo.php`, `tests/concurrency.php`.

**Exemple :** `fsCreateListing($userId, $data, $photos);`

**Sécurité :** La validation et les autorisations restent centralisées.

**Exceptions et erreurs :** Exceptions de fsWriteListing.

### fsUpdateListing()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 157.

**Objectif :** Modifier une annonce appartenant au donneur.

**Paramètres :** int $id ; int $userId ; array $data ; array $photos (facultatif)

**Retour :** `int` — Identifiant de l’annonce modifiée.

**Traitement :**

1. Recevoir l’identifiant et le propriétaire.
2. Appeler fsWriteListing en modification.
3. Renvoyer le même identifiant.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `annonce.php`.

**Exemple :** `fsUpdateListing($id, $userId, $data, $photos);`

**Sécurité :** Aucune modification d’une annonce d’autrui.

**Exceptions et erreurs :** Exceptions de fsWriteListing.

### fsListingStatus()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 158.

**Objectif :** Annuler ou republier une annonce.

**Paramètres :** int $id ; int $userId ; string $action

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Verrouiller l’annonce du propriétaire.
2. Refuser des réservations encore actives.
3. Annuler ou revérifier publication, dates et stock.

**Fonctions PHP natives :** `strtotime()`, `time()`.

**Modules appelants :** `annonces.php`.

**Exemple :** `fsListingStatus($id, $userId, $action);`

**Sécurité :** Pas de suppression de l’historique et pas de republication périmée.

**Exceptions et erreurs :** DomainException, action invalide ou PDO.

### fsCalculateDistance()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 172.

**Objectif :** Calculer la distance Haversine en kilomètres.

**Paramètres :** float $lat1 ; float $lng1 ; float $lat2 ; float $lng2

**Retour :** `float` — Distance en kilomètres.

**Traitement :**

1. Valider les deux positions.
2. Convertir les angles en radians.
3. Calculer puis retourner la distance sphérique.

**Fonctions PHP natives :** `atan2()`, `cos()`, `deg2rad()`, `max()`, `min()`, `sin()`, `sqrt()`.

**Modules appelants :** `includes/listings.php`, `tests/concurrency.php`.

**Exemple :** `fsCalculateDistance($lat1, $lng1, $lat2, $lng2);`

**Sécurité :** Bornes GPS vérifiées et arrondis numériques protégés.

**Exceptions et erreurs :** InvalidArgumentException.

### fsPublicListingWhere()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 177.

**Objectif :** Centraliser les conditions de visibilité publique.

**Paramètres :** Aucun.

**Retour :** `string` — Fragment SQL provenant du code.

**Traitement :**

1. Exiger publication, stock et conformité.
2. Vérifier toutes les échéances et le donneur.
3. Appliquer la gratuité par défaut.

**Fonctions PHP natives :** `getenv()`.

**Modules appelants :** `includes/listings.php`.

**Exemple :** `fsPublicListingWhere();`

**Sécurité :** Aucune valeur client dans le fragment et aucun contournement de vérification.

**Exceptions et erreurs :** Aucune exception attendue.

### fsListingPayload()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 181.

**Objectif :** Construire les données publiques d’une annonce.

**Paramètres :** array $o

**Retour :** `array` — Tableau public pour cartes et JSON.

**Traitement :**

1. Convertir les types et horaires.
2. Ajouter donneur public et réputation réelle.
3. Supprimer le GPS des particuliers et toutes les adresses exactes.

**Fonctions PHP natives :** `substr()`.

**Modules appelants :** `includes/listings.php`.

**Exemple :** `fsListingPayload($o);`

**Sécurité :** Aucun justificatif, hachage ou adresse privée dans le résultat.

**Exceptions et erreurs :** Données SQL attendues correctement formées.

### fsGetAvailableListings()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 192.

**Objectif :** Rechercher un catalogue SQL paginé.

**Paramètres :** array $filters (facultatif) ; int $page (facultatif) ; int $limit (facultatif)

**Retour :** `array` — Offres, total, page et nombre de pages.

**Traitement :**

1. Construire les filtres autorisés et le comptage.
2. Choisir un tri en liste blanche.
3. Limiter la requête et sérialiser les offres publiques.

**Fonctions PHP natives :** `ASIN()`, `COS()`, `COUNT()`, `DATE()`, `DATE_ADD()`, `POW()`, `SIN()`, `SQRT()`, `array_fill()`, `array_filter()`, `array_intersect()`, `array_key_exists()`, `array_map()`, `array_values()`, `ceil()`, `count()`, `implode()`, `in_array()`, `is_string()`, `max()`, `min()`, `preg_split()`, `trim()`.

**Modules appelants :** `actions/rechercher_offres.php`, `beneficiaire.php`, `includes/repository.php`, `offres.php`.

**Exemple :** `fsGetAvailableListings($filters, $page, $limit);`

**Sécurité :** Paramètres préparés, pagination bornée et visibilité commune.

**Exceptions et erreurs :** Coordonnées invalides pour tri distance ou PDO.

### fsGetNearbyDonors()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 228.

**Objectif :** Rechercher les donneurs FoodShare pertinents.

**Paramètres :** ?float $lat ; ?float $lng ; float $radius (facultatif) ; string $city (facultatif)

**Retour :** `array` — Donneurs publics avec liens et distances éventuelles.

**Traitement :**

1. Vérifier position ou ville et rayon.
2. Sélectionner les donneurs avec offres disponibles.
3. Calculer les distances autorisées et trier.

**Fonctions PHP natives :** `COUNT()`, `in_array()`, `round()`, `trim()`, `usort()`.

**Modules appelants :** `actions/donneurs-proches.php`.

**Exemple :** `fsGetNearbyDonors($lat, $lng, $radius, $city);`

**Sécurité :** Aucun GPS de particulier et aucun restaurant provenant d’un annuaire externe.

**Exceptions et erreurs :** Entrées GPS/rayon invalides ou PDO.

### fsRecordView()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 249.

**Objectif :** Enregistrer une consultation dédupliquée.

**Paramètres :** int $id

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Vérifier la visibilité de l’offre.
2. Ignorer le propriétaire et hacher une clé de session aléatoire.
3. Insérer une seule vue par annonce et jour.

**Fonctions PHP natives :** `bin2hex()`, `hash()`, `random_bytes()`.

**Modules appelants :** `actions/vue.php`.

**Exemple :** `fsRecordView($id);`

**Sécurité :** Aucune IP conservée, contrainte unique empêchant les répétitions.

**Exceptions et erreurs :** Erreur PDO.

### fsGetFavoriteListings()

**Fichier :** [includes/listings.php](includes/listings.php) · ligne 257.

**Objectif :** Lire les favoris d’un bénéficiaire avec disponibilité.

**Paramètres :** int $userId ; int $limit (facultatif) ; int $offset (facultatif)

**Retour :** `array` — Liste des offres sauvegardées.

**Traitement :**

1. Vérifier le rôle.
2. Joindre favoris et annonces du compte.
3. Renvoyer une page en marquant les offres indisponibles.

**Fonctions PHP natives :** `COUNT()`, `array_map()`, `max()`, `min()`.

**Modules appelants :** `beneficiaire.php`, `favoris.php`.

**Exemple :** `fsGetFavoriteListings($userId, $limit, $offset);`

**Sécurité :** Favoris filtrés par le compte acteur et adresses non exposées.

**Exceptions et erreurs :** Droits ou PDO.

### fsAddFavorite()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 4.

**Objectif :** Ajouter un favori sans doublon.

**Paramètres :** int $userId ; int $offerId

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Vérifier le compte bénéficiaire.
2. Vérifier l’offre.
3. Insérer en respectant la clé unique.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `actions/sync-favoris.php`, `actions/toggle_favori.php`.

**Exemple :** `fsAddFavorite($userId, $offerId);`

**Sécurité :** Association utilisateur/offre unique en base.

**Exceptions et erreurs :** Offre inconnue, rôle ou PDO.

### fsRemoveFavorite()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 9.

**Objectif :** Retirer un favori du compte.

**Paramètres :** int $userId ; int $offerId

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Vérifier le rôle bénéficiaire.
2. Limiter la suppression au couple utilisateur/offre.
3. Exécuter la suppression préparée.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `actions/toggle_favori.php`.

**Exemple :** `fsRemoveFavorite($userId, $offerId);`

**Sécurité :** Ne peut pas supprimer les favoris d’un autre compte.

**Exceptions et erreurs :** Rôle ou PDO.

### fsCheckReservationLimit()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 12.

**Objectif :** Imposer trois réservations actives maximum.

**Paramètres :** int $userId

**Retour :** `void` — Aucun retour si autorisé.

**Traitement :**

1. Compter demandes et confirmations encore dans leur délai.
2. Comparer à trois.
3. Refuser si le plafond est atteint.

**Fonctions PHP natives :** `COUNT()`.

**Modules appelants :** `includes/reservations.php`.

**Exemple :** `fsCheckReservationLimit($userId);`

**Sécurité :** Appelée après verrouillage du bénéficiaire pour résister aux courses.

**Exceptions et erreurs :** DomainException ou PDO.

### fsCheckAvailability()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 16.

**Objectif :** Vérifier une offre avant réservation.

**Paramètres :** array $offer ; int $quantity

**Retour :** `void` — Aucun retour si disponible.

**Traitement :**

1. Contrôler quantité, état et dates.
2. Vérifier stock, gratuité et donneur.
3. Contrôler le plafond propre à l’annonce.

**Fonctions PHP natives :** `COUNT()`, `getenv()`, `strtotime()`, `time()`.

**Modules appelants :** `includes/reservations.php`.

**Exemple :** `fsCheckAvailability($offer, $quantity);`

**Sécurité :** Appelée sous verrou d’annonce, contrôle serveur complet.

**Exceptions et erreurs :** DomainException ou donnée invalide.

### fsReservationHistory()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 28.

**Objectif :** Historiser une transition de réservation.

**Paramètres :** int $id ; ?int $actor ; ?string $from ; string $to ; string $reason (facultatif)

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Recevoir réservation, acteur et états.
2. Préparer l’événement.
3. Insérer le motif et la date.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `includes/reservations.php`.

**Exemple :** `fsReservationHistory($id, $actor, $from, $to, $reason);`

**Sécurité :** Acteur nullable seulement pour la tâche système et clé étrangère vers la réservation.

**Exceptions et erreurs :** Erreur PDO.

### fsCreateReservation()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 31.

**Objectif :** Réserver atomiquement des aliments.

**Paramètres :** int $userId ; int $offerId ; int $quantity

**Retour :** `array` — Identifiant, quantité restante et statut.

**Traitement :**

1. Verrouiller bénéficiaire puis annonce.
2. Vérifier limites et disponibilité puis créer un instantané.
3. Décrémenter le stock et écrire historique/notification.

**Fonctions PHP natives :** `bin2hex()`, `number_format()`, `random_bytes()`, `strtoupper()`.

**Modules appelants :** `actions/reserver.php`, `tests/concurrency.php`, `tests/reservation-worker.php`.

**Exemple :** `fsCreateReservation($userId, $offerId, $quantity);`

**Sécurité :** Transaction, interdiction des doublons actifs, code aléatoire à confirmation.

**Exceptions et erreurs :** Stock, limite, compte non autorisé ou PDO.

### fsLockedReservation()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 50.

**Objectif :** Verrouiller une réservation dans un ordre commun.

**Paramètres :** int $id

**Retour :** `array` — Réservation verrouillée avec propriétaire de l’annonce.

**Traitement :**

1. Trouver les identifiants de rattachement.
2. Verrouiller bénéficiaire puis annonce.
3. Verrouiller la réservation et relire son état.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `includes/reservations.php`.

**Exemple :** `fsLockedReservation($id);`

**Sécurité :** À utiliser dans une transaction pour éviter les cycles de verrouillage.

**Exceptions et erreurs :** Réservation introuvable ou PDO.

### fsChangeReservation()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 58.

**Objectif :** Gérer confirmation, refus, annulation ou absence.

**Paramètres :** int $id ; int $actor ; string $action ; string $reason (facultatif)

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Verrouiller et contrôler l’acteur/propriété.
2. Vérifier la transition, le délai et le motif.
3. Modifier l’état, rendre le stock si nécessaire et historiser.

**Fonctions PHP natives :** `bin2hex()`, `in_array()`, `mb_strlen()`, `random_bytes()`, `strtotime()`, `strtoupper()`, `time()`, `trim()`.

**Modules appelants :** `includes/reservations.php`, `reservations-donneur.php`, `tests/concurrency.php`.

**Exemple :** `fsChangeReservation($id, $actor, $action, $reason);`

**Sécurité :** Machine d’états contrôlée et restitution une seule fois.

**Exceptions et erreurs :** Transition ou acteur refusé, motif invalide, PDO.

### fsCancelReservation()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 86.

**Objectif :** Annuler la réservation du bénéficiaire.

**Paramètres :** int $id ; int $userId

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Recevoir la demande et le bénéficiaire.
2. Déléguer la transition annuler.
3. Appliquer les règles de délai et restitution.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `commandes.php`.

**Exemple :** `fsCancelReservation($id, $userId);`

**Sécurité :** Le contrôle de propriété est dans la transition centrale.

**Exceptions et erreurs :** DomainException ou PDO.

### fsValidatePickup()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 87.

**Objectif :** Confirmer une remise réelle avec un code unique.

**Paramètres :** int $donorId ; string $code ; bool $handedOver ; bool $cash (facultatif)

**Retour :** `int` — Identifiant de la réservation terminée.

**Traitement :**

1. Contrôler format et tentatives.
2. Verrouiller la réservation du donneur et vérifier créneau/statut.
3. Enregistrer retrait, éventuelles espèces réelles et historique.

**Fonctions PHP natives :** `date()`, `preg_match()`, `strtotime()`, `strtoupper()`, `time()`, `trim()`.

**Modules appelants :** `retrait.php`.

**Exemple :** `fsValidatePickup($donorId, $code, $handedOver, $cash);`

**Sécurité :** Code non réutilisable, propriétaire contrôlé et remise attestée.

**Exceptions et erreurs :** Code, créneau ou statut invalide, espèces non confirmées, PDO.

### fsRateDonor()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 107.

**Objectif :** Enregistrer une évaluation après retrait.

**Paramètres :** int $userId ; int $reservationId ; array $data

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Valider les cinq notes et le commentaire.
2. Verrouiller la réservation de l’auteur.
3. Exiger un retrait réel et insérer un avis unique.

**Fonctions PHP natives :** `filter_var()`.

**Modules appelants :** `commandes.php`.

**Exemple :** `fsRateDonor($userId, $reservationId, $data);`

**Sécurité :** Pas d’avis sans remise et contrainte anti-doublon.

**Exceptions et erreurs :** Note invalide, retrait manquant, doublon ou PDO.

### fsExpireReservations()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 120.

**Objectif :** Traiter les délais dépassés en ligne de commande.

**Paramètres :** Aucun.

**Retour :** `int` — Nombre de réservations expirées.

**Traitement :**

1. Sélectionner les demandes dépassées.
2. Verrouiller et expirer avec restitution/historique.
3. Fermer les offres expirées et purger les anciens compteurs.

**Fonctions PHP natives :** `in_array()`, `strtotime()`, `time()`.

**Modules appelants :** `database/expire.php`, `tests/concurrency.php`.

**Exemple :** `fsExpireReservations();`

**Sécurité :** Réservée au CLI, rejouable et ne déclare jamais une absence automatiquement.

**Exceptions et erreurs :** Usage HTTP refusé ou PDO.

### fsUpdateUserProfile()

**Fichier :** [includes/reservations.php](includes/reservations.php) · ligne 136.

**Objectif :** Modifier identité, photo et préférences du compte.

**Paramètres :** int $userId ; array $data ; array $files (facultatif)

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Valider les informations et téléversements.
2. Exiger le mot de passe actuel pour les changements sensibles.
3. Mettre à jour dans une transaction et renouveler la session.

**Fonctions PHP natives :** `filter_var()`, `is_string()`, `preg_match()`, `strtolower()`.

**Modules appelants :** `profil.php`.

**Exemple :** `fsUpdateUserProfile($userId, $data, $files);`

**Sécurité :** Rôle et statut non modifiables par le formulaire.

**Exceptions et erreurs :** Données, ancien mot de passe, email unique ou PDO.

### fsReportPeriod()

**Fichier :** [includes/statistics.php](includes/statistics.php) · ligne 4.

**Objectif :** Déterminer les bornes d’un rapport.

**Paramètres :** array $input

**Retour :** `array` — Deux dates SQL.

**Traitement :**

1. Valider mois et année.
2. Accepter une plage de dates stricte si fournie.
3. Renvoyer début inclus et fin exclue.

**Fonctions PHP natives :** `date()`, `filter_var()`, `sprintf()`.

**Modules appelants :** `rapport.php`, `statistiques.php`.

**Exemple :** `fsReportPeriod($input);`

**Sécurité :** Bornes de calendrier et ordre de la période contrôlés.

**Exceptions et erreurs :** InvalidArgumentException.

### fsGetDonorStatistics()

**Fichier :** [includes/statistics.php](includes/statistics.php) · ligne 18.

**Objectif :** Calculer des indicateurs à partir des données réelles.

**Paramètres :** int $donorId ; ?string $from (facultatif) ; ?string $to (facultatif)

**Retour :** `array` — Tableau des métriques et séries des cinq graphiques.

**Traitement :**

1. Vérifier le donneur et la période.
2. Agréger annonces, réservations, vues et avis.
3. Grouper publications, catégories et retraits par unité.

**Fonctions PHP natives :** `COUNT()`, `DATE()`, `DATE_FORMAT()`, `compact()`.

**Modules appelants :** `donneur.php`, `includes/statistics.php`, `statistiques.php`, `tests/members-integration.php`.

**Exemple :** `fsGetDonorStatistics($donorId, $from, $to);`

**Sécurité :** Toutes les requêtes filtrent le donneur, aucune quantité fictive.

**Exceptions et erreurs :** Compte non autorisé ou PDO.

### fsGenerateDonorPdfReport()

**Fichier :** [includes/statistics.php](includes/statistics.php) · ligne 46.

**Objectif :** Produire un véritable rapport PDF.

**Paramètres :** int $donorId ; string $from ; string $to

**Retour :** `string` — Octets PDF, préfixe %PDF.

**Traitement :**

1. Charger Dompdf et les statistiques du donneur.
2. Composer logo, période, indicateurs et tableaux d’évolution.
3. Rendre le document A4 et renvoyer les octets.

**Fonctions PHP natives :** `base64_encode()`, `file_get_contents()`, `is_dir()`, `is_file()`, `mkdir()`, `number_format()`, `substr()`.

**Modules appelants :** `rapport.php`.

**Exemple :** `fsGenerateDonorPdfReport($donorId, $from, $to);`

**Sécurité :** Ressources distantes/PHP désactivées, sorties échappées et accès du propriétaire.

**Exceptions et erreurs :** Dompdf absent, stockage temporaire ou rendu impossible.

### fsValidateProfessional()

**Fichier :** [includes/statistics.php](includes/statistics.php) · ligne 70.

**Objectif :** Consigner une décision administrative professionnelle.

**Paramètres :** int $adminId ; int $donorId ; string $decision ; string $reason

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Vérifier administrateur et décision motivée.
2. Verrouiller le profil avec justificatif.
3. Enregistrer statut, date, historique et notification.

**Fonctions PHP natives :** `in_array()`, `mb_strlen()`, `trim()`.

**Modules appelants :** `admin.php`.

**Exemple :** `fsValidateProfessional($adminId, $donorId, $decision, $reason);`

**Sécurité :** Seul un compte administrateur actif est accepté.

**Exceptions et erreurs :** Décision, justificatif, rôle ou PDO.

### fs_database()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 105.

**Objectif :** Partager une seule connexion PDO par requête.

**Paramètres :** Aucun.

**Retour :** `?PDO` — PDO ou null si connexion impossible.

**Traitement :**

1. Lire les paramètres centralisés.
2. Ouvrir une connexion avec erreurs exceptionnelles et préparations natives.
3. Mémoriser le résultat et ne pas relancer une connexion échouée.

**Fonctions PHP natives :** `sprintf()`.

**Modules appelants :** `includes/auth.php`, `includes/bootstrap.php`, `includes/repository.php`.

**Exemple :** `fs_database();`

**Sécurité :** Aucun mot de passe dans les sorties, aucun DDL lors d’une page.

**Exceptions et erreurs :** Retour null en cas de refus MySQL.

### fs_is_database_available()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 131.

**Objectif :** Vérifier la connexion et la migration attendue.

**Paramètres :** Aucun.

**Retour :** `bool` — Booléen indiquant un schéma utilisable.

**Traitement :**

1. Obtenir le PDO central.
2. Lire schema_migrations sans modifier la base.
3. Mémoriser la présence de la version attendue.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `connexion.php`, `contact.php`, `inscription.php`, `status.php`.

**Exemple :** `fs_is_database_available();`

**Sécurité :** Contrôle en lecture seule, aucune fausse disponibilité basée sur le seul port réseau.

**Exceptions et erreurs :** Retour false si connexion ou schéma absent.

### fs_e()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 29.

**Objectif :** Échapper les données avant inclusion HTML.

**Paramètres :** mixed $value

**Retour :** `string` — Texte HTML sûr.

**Traitement :**

1. Refuser les valeurs non scalaires.
2. Convertir en texte.
3. Encoder les caractères HTML spéciaux en UTF-8.

**Fonctions PHP natives :** `htmlspecialchars()`, `is_scalar()`.

**Modules appelants :** `a-propos.php`, `admin.php`, `annonce.php`, `annonces.php`, `beneficiaire.php`, `commandes.php`, `comment-ca-marche.php`, `confidentialite.php`, `connexion.php`, `contact.php`, `deconnexion.php`, `donneur.php`, `includes/about-strip.php`, `includes/bootstrap.php`, `includes/chatbot.php`, `includes/filters.php`, `includes/footer.php`, `includes/header.php`, `includes/hero.php`, `includes/i18n.php`, `includes/info-sidebar.php`, `includes/offre-card.php`, `includes/space-ui.php`, `includes/statistics.php`, `includes/stats-panel.php`, `includes/team.php`, `index.php`, `inscription.php`, `offres.php`, `profil-donneur.php`, `profil.php`, `reservations-donneur.php`, `statistiques.php`, `tests/backend-smoke.php`.

**Exemple :** `fs_e($value);`

**Sécurité :** ENT_QUOTES et ENT_SUBSTITUTE contre les injections HTML.

**Exceptions et erreurs :** Aucune exception métier attendue.

### fs_url()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 36.

**Objectif :** Construire une URL locale dans le dossier courant.

**Paramètres :** string $path (facultatif)

**Retour :** `string` — URL relative à FoodShare.

**Traitement :**

1. Lire le chemin du script.
2. Remonter depuis actions si nécessaire.
3. Ajouter le chemin relatif demandé.

**Fonctions PHP natives :** `basename()`, `dirname()`, `ltrim()`, `rtrim()`, `str_replace()`.

**Modules appelants :** `a-propos.php`, `actions/langue.php`, `actions/reserver.php`, `admin.php`, `annonce.php`, `annonces.php`, `beneficiaire.php`, `commandes.php`, `comment-ca-marche.php`, `confidentialite.php`, `connexion.php`, `contact.php`, `donneur.php`, `includes/about-strip.php`, `includes/bootstrap.php`, `includes/chatbot.php`, `includes/filters.php`, `includes/footer.php`, `includes/header.php`, `includes/hero.php`, `includes/info-sidebar.php`, `includes/listings.php`, `includes/offre-card.php`, `includes/space-ui.php`, `includes/stats-panel.php`, `includes/team.php`, `index.php`, `inscription.php`, `offres.php`, `profil-donneur.php`, `profil.php`, `reservations-donneur.php`, `statistiques.php`, `tests/backend-smoke.php`, `tests/public-backend.php`.

**Exemple :** `fs_url($path);`

**Sécurité :** Routes internes uniquement, aucune origine fournie par l’utilisateur.

**Exceptions et erreurs :** Aucune exception métier attendue.

### fs_csrf_token()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 47.

**Objectif :** Créer ou conserver un jeton de formulaire.

**Paramètres :** Aucun.

**Retour :** `string` — Jeton CSRF de la session.

**Traitement :**

1. Vérifier la présence du jeton de session.
2. Générer 32 octets aléatoires si nécessaire.
3. Renvoyer leur encodage hexadécimal.

**Fonctions PHP natives :** `bin2hex()`, `random_bytes()`.

**Modules appelants :** `connexion.php`, `contact.php`, `deconnexion.php`, `includes/bootstrap.php`, `includes/footer.php`, `includes/header.php`, `includes/space-ui.php`, `inscription.php`, `tests/backend-smoke.php`, `tests/public-backend.php`.

**Exemple :** `fs_csrf_token();`

**Sécurité :** Aléa cryptographique et renouvellement à l’authentification.

**Exceptions et erreurs :** Erreur du générateur aléatoire.

### fs_verify_csrf()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 55.

**Objectif :** Vérifier un jeton POST ou un en-tête AJAX.

**Paramètres :** Aucun.

**Retour :** `bool` — Booléen de validité.

**Traitement :**

1. Lire le jeton soumis.
2. Exiger une chaîne.
3. Comparer au jeton de session avec hash_equals.

**Fonctions PHP natives :** `hash_equals()`, `is_string()`.

**Modules appelants :** `actions/langue.php`, `actions/reserver.php`, `actions/sync-favoris.php`, `actions/toggle_favori.php`, `actions/vue.php`, `admin.php`, `annonce.php`, `annonces.php`, `commandes.php`, `connexion.php`, `contact.php`, `deconnexion.php`, `inscription.php`, `profil-donneur.php`, `profil.php`, `reservations-donneur.php`, `retrait.php`, `tests/backend-smoke.php`, `tests/public-backend.php`.

**Exemple :** `fs_verify_csrf();`

**Sécurité :** Rejet des tableaux, comparaison résistante aux différences temporelles.

**Exceptions et erreurs :** False pour un jeton absent ou invalide.

### fs_current_user()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 61.

**Objectif :** Relire l’identité et la suspension d’une session.

**Paramètres :** Aucun.

**Retour :** `?array` — Identité limitée ou null.

**Traitement :**

1. Vérifier la présence de la session.
2. Relire compte, rôle et statut en base.
3. Supprimer l’identité si le compte est absent, suspendu ou la base indisponible.

**Fonctions PHP natives :** `is_array()`.

**Modules appelants :** `actions/rechercher_offres.php`, `actions/reserver.php`, `actions/sync-favoris.php`, `actions/toggle_favori.php`, `connexion.php`, `contact.php`, `includes/auth.php`, `includes/footer.php`, `includes/header.php`, `includes/listings.php`, `includes/offre-card.php`, `includes/repository.php`, `inscription.php`, `tests/backend-smoke.php`.

**Exemple :** `fs_current_user();`

**Sécurité :** Pas de hachage de mot de passe dans la session publique.

**Exceptions et erreurs :** Null si vérification impossible.

### fs_login_user()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 140.

**Objectif :** Établir une session après vérification d’identité.

**Paramètres :** array $user

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Régénérer l’identifiant de session.
2. Garder uniquement les champs autorisés.
3. Renouveler le jeton CSRF et effacer les anciens compteurs locaux.

**Fonctions PHP natives :** `array_flip()`, `array_intersect_key()`, `bin2hex()`, `random_bytes()`, `session_regenerate_id()`.

**Modules appelants :** `includes/auth.php`, `includes/reservations.php`, `inscription.php`.

**Exemple :** `fs_login_user($user);`

**Sécurité :** Ne doit recevoir qu’un utilisateur authentifié par le traitement serveur.

**Exceptions et erreurs :** Échec de session PHP possible.

### fs_flash()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 78.

**Objectif :** Conserver un message après redirection.

**Paramètres :** string $type ; string $message

**Retour :** `void` — Aucun retour.

**Traitement :**

1. Recevoir le type et le texte.
2. Ajouter le message à la session.
3. Laisser la page suivante le consommer.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `actions/reserver.php`, `admin.php`, `annonce.php`, `annonces.php`, `commandes.php`, `contact.php`, `inscription.php`, `profil-donneur.php`, `profil.php`, `reservations-donneur.php`, `retrait.php`.

**Exemple :** `fs_flash($type, $message);`

**Sécurité :** Les messages sont échappés dans le composant d’affichage.

**Exceptions et erreurs :** Stockage de session indisponible.

### fs_flashes()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 83.

**Objectif :** Consommer les messages de session une seule fois.

**Paramètres :** Aucun.

**Retour :** `array` — Liste de messages.

**Traitement :**

1. Lire la liste des messages.
2. La retirer de la session.
3. Renvoyer la liste au header.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `includes/header.php`.

**Exemple :** `fs_flashes();`

**Sécurité :** Pas de conservation répétée de notifications sensibles dans la page.

**Exceptions et erreurs :** Aucune exception métier attendue.

### fs_redirect()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 90.

**Objectif :** Arrêter le traitement après une redirection locale.

**Paramètres :** string $path

**Retour :** `never` — Aucun retour.

**Traitement :**

1. Construire l’URL FoodShare.
2. Envoyer Location avec le code 303.
3. Terminer la requête.

**Fonctions PHP natives :** `header()`.

**Modules appelants :** `actions/langue.php`, `actions/reserver.php`, `admin.php`, `annonce.php`, `annonces.php`, `commandes.php`, `contact.php`, `deconnexion.php`, `includes/auth.php`, `includes/space-ui.php`, `profil-donneur.php`, `profil.php`, `reservations-donneur.php`, `retrait.php`.

**Exemple :** `fs_redirect($path);`

**Sécurité :** Évite les doubles soumissions et destinations externes.

**Exceptions et erreurs :** En-têtes déjà envoyés si mal appelée.

### fs_json()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 96.

**Objectif :** Envoyer une réponse JSON non mise en cache.

**Paramètres :** array $payload ; int $status (facultatif)

**Retour :** `never` — Aucun retour.

**Traitement :**

1. Fixer statut et type de contenu.
2. Encoder le tableau en UTF-8.
3. Arrêter la requête.

**Fonctions PHP natives :** `header()`, `http_response_code()`, `json_encode()`.

**Modules appelants :** `actions/donneurs-proches.php`, `actions/rechercher_offres.php`, `actions/reserver.php`, `actions/sync-favoris.php`, `actions/toggle_favori.php`, `actions/vue.php`, `includes/auth.php`.

**Exemple :** `fs_json($payload, $status);`

**Sécurité :** Cache-Control no-store et erreurs d’encodage exceptionnelles.

**Exceptions et erreurs :** JsonException si données non encodables.

### fs_database_help()

**Fichier :** [includes/bootstrap.php](includes/bootstrap.php) · ligne 148.

**Objectif :** Expliquer les prérequis d’une base indisponible.

**Paramètres :** Aucun.

**Retour :** `string` — Texte d’aide public.

**Traitement :**

1. Construire un message sans identifiants.
2. Appliquer la traduction disponible.
3. Indiquer .env et la commande d’installation.

**Fonctions PHP natives :** Les accès PDO ou les fonctions métier appelées effectuent le traitement.

**Modules appelants :** `connexion.php`, `contact.php`, `includes/auth.php`, `inscription.php`.

**Exemple :** `fs_database_help();`

**Sécurité :** Aucun secret ou détail de connexion affiché.

**Exceptions et erreurs :** Aucune exception métier attendue.

### fs_filter_offers()

**Fichier :** [includes/repository.php](includes/repository.php) · ligne 32.

**Objectif :** Conserver le filtre pur pour les tests de compatibilité historiques.

**Paramètres :** array $offers ; array $filters (facultatif)

**Retour :** `array` — Liste filtrée et triée.

**Traitement :**

1. Normaliser mots-clés, catégories et villes.
2. Combiner les filtres sur la liste reçue.
3. Calculer les distances et appliquer le tri demandé.

**Fonctions PHP natives :** `abs()`, `array_filter()`, `array_values()`, `atan2()`, `cos()`, `date()`, `deg2rad()`, `filter_var()`, `implode()`, `in_array()`, `max()`, `preg_split()`, `round()`, `sin()`, `sqrt()`, `str_contains()`, `strcmp()`, `trim()`, `usort()`.

**Modules appelants :** `tests/backend-smoke.php`.

**Exemple :** `fs_filter_offers($offers, $filters);`

**Sécurité :** N’effectue aucune écriture, le catalogue de production utilise le filtre SQL paginé.

**Exceptions et erreurs :** Données de test mal formées.

### fs_favorite_ids()

**Fichier :** [includes/repository.php](includes/repository.php) · ligne 83.

**Objectif :** Lire les identifiants des favoris de la session.

**Paramètres :** Aucun.

**Retour :** `array` — Liste d’identifiants.

**Traitement :**

1. Vérifier un compte bénéficiaire et le PDO.
2. Sélectionner ses favoris.
3. Convertir les identifiants en entiers.

**Fonctions PHP natives :** `array_map()`.

**Modules appelants :** `actions/sync-favoris.php`, `includes/footer.php`.

**Exemple :** `fs_favorite_ids();`

**Sécurité :** Filtrage par compte, aucun favori d’un autre utilisateur.

**Exceptions et erreurs :** Erreur PDO si schéma incohérent.
