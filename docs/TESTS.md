# Vérifications MySQL sur la base existante — 27 novembre 2026

**Résultat actuel : 34 contrôles HTTP/MySQL réussis sur foodshare:3306**, avec le compte foodshare_app et Apache à http://localhost/Projet_FoodShare/. Syntaxe PHP : 81 fichiers valides. L’installateur a réussi deux exécutions, dont une reprise sans réimport. Les 27 clés étrangères ont des types compatibles.

Les contrôles couvrent les dix points demandés : inscriptions bénéficiaire/donneur, enregistrement dans users, hachage, connexions, relecture SQL, redirections, création dans listings et affichage public. Favori, réservation, stock et dix pages privées ont également été vérifiés. .env, storage/database et database/install.php sont interdits par HTTP.

Fixtures conservées : comptes users.id=1 et 2 (is_demo=1), listings.id=1, reservations.id=1, préfixe TEST-CONNEXION-20261127223505-af3ba8. Aucun retrait d’aliments n’a été simulé. Les 8 catégories, 6 allergènes et trois migrations initiales sont conservés. Aucune écriture dans foodshare_demo ni dans les bases de tests.

Rapport machine : storage/tests/mysql-native-http-latest.json (ignoré par Git, aucun mot de passe). Commande : `C:\php83\php.exe tests/mysql-native-http.php --allow-foodshare-fixtures`. Chaque relance ajoute de nouvelles fixtures.

[Causes, fichiers et migration](MYSQL-REPAIR.md).

---

# Archives des vérifications précédentes, avant la correction MySQL

Les résultats suivants concernent l’ancien schéma sur une instance isolée. Ils ne constituent pas une validation supplémentaire de la base principale actuelle.

# Vérifications FoodShare — 27 novembre 2026

Les résultats ci-dessous proviennent de commandes réellement exécutées dans ce dossier. Aucune réussite de test n’est déduite de la seule présence d’un bouton ou d’un fichier.

## Environnement et séparation des données

PHP 8.3.30 CLI/serveur de développement, PDO MySQL, MariaDB 10.4.32 sur **127.0.0.1:33077**, base **foodshare_test**, serveur HTTP **127.0.0.1:8089**, Node 22.19 et Chrome sans fenêtre visible avec profil séparé sur le port de débogage 9222. La migration historique a utilisé une nouvelle base de test dédiée, également sur 33077.

La connexion à l’instance MySQL habituelle sur 3306 a été essayée avec les paramètres disponibles et refusée par MySQL (**1045**). Aucune donnée de cette instance n’a été modifiée. Aucun mot de passe réel n’a été demandé, copié dans les sources ou enregistré dans ce rapport. Cette ancienne limitation a été levée par la correction décrite ci-dessus.

## Résultats

| Vérification | Résultat réellement observé |
| --- | --- |
| Syntaxe PHP | 76 fichiers vérifiés, aucune erreur |
| Syntaxe JavaScript | 10 fichiers applicatifs/de test vérifiés, aucune erreur |
| tests/backend-smoke.php | 19 vérifications réussies sur les fonctions historiques de filtrage, distance, disponibilité et CSRF ; cette suite emploie le fichier de démonstration seulement comme fixture |
| tests/public-backend.php | 1 681 contrôles réussis de traductions, FAQ, routes et CSRF |
| tests/members-integration.php | 62 contrôles HTTP/MySQL réussis |
| tests/concurrency.php | 16 contrôles réussis, dont deux courses avec de vrais processus PHP distincts |
| tests/migration-existing.php | 7 contrôles de conservation réussis depuis le schéma historique |
| tests/members-browser.mjs | 13 contrôles Chrome réussis, aucune exception JavaScript collectée |
| Installation neuve | 21 clés étrangères présentes, seconde exécution sans nouvelle migration ni doublon |
| Import de démonstration explicite | 6 annonces ajoutées au premier passage, 0 au second |
| Chemins privés | /assets/../storage/.htaccess, variante encodée %2e%2e et /vendor/composer/installed.json : tous HTTP 403 |
| git diff --check | Aucun problème d’espaces après correction |

Les suites totalisent **1 798 contrôles réussis**, hors contrôles de syntaxe, installation, import et chemins privés listés séparément. Les anciennes suites MySQL/visuelles supposant 24 annonces et des offres payantes n’ont pas été présentées comme réussies sur le nouveau comportement.

## Parcours HTTP réellement exercé

- Accueil visiteur, catalogue SQL, interdiction de réserver sans compte, rejet d’une auto-inscription administrateur.
- Inscription donneur particulier, hachage, redirection initiale, profil avec vraie photo téléversée et coordonnées persistantes.
- Publication de dix portions avec photo ; visibilité de la même annonce par son identifiant dans le catalogue MySQL.
- Rejet serveur d’une quantité nulle, d’une date limite passée et d’un téléversement contenant du code PHP.
- Confidentialité : aucune adresse exacte ni coordonnées GPS de particulier dans le JSON public.
- Inscription bénéficiaire, accès distinct par rôle, contrôle CSRF, favoris et synchronisation sans doublon.
- Réservation de deux portions, stock de huit, confirmation, code unique et gratuité ; informations de retrait révélées après confirmation.
- Champs critiques verrouillés en présence de réservation, avis refusé avant remise.
- Retrait avec le code pendant le créneau, réutilisation refusée, avis autorisé après remise puis doublon refusé.
- Statistiques issues du retrait et de l’avis ; vrai PDF Dompdf reçu avec en-tête %PDF et enregistré dans [rapport-test.pdf](../tests/runtime/rapport-test.pdf).
- Déduplication des vues ; refus d’accès à l’annonce d’un autre donneur et de son code de retrait.
- Rejet d’un e-mail dupliqué.
- Professionnel : justificatif privé, brouillon autorisé mais publication refusée avant validation ; justificatif accessible seulement à l’administrateur ; décision historisée ; publication autorisée ensuite.
- Recherche des donneurs par ville et GPS, rayon de distance, protection du GPS des particuliers.
- Annulation autorisée avec restitution exacte.
- Modification du profil bénéficiaire, photo, préférences et changement réel du mot de passe ; rôle administrateur forgé ignoré.
- Contact enregistré en base avec statut non_configure pour l’e-mail, sans fausse confirmation de livraison.
- Déconnexion vers l’accueil, pages privées protégées, reconnexion avec le nouveau mot de passe et favoris conservés ; suspension effective dès la requête suivante.

## Concurrence et délais

Deux processus PHP sont démarrés simultanément avec des connexions PDO séparées. Sur une annonce d’une seule unité, une demande réussit et l’autre est refusée : une seule réservation existe et le stock vaut zéro. Une seconde course part de deux réservations actives pour le même bénéficiaire : une seule demande supplémentaire réussit, soit exactement trois réservations actives.

La suite vérifie aussi la confirmation manuelle, le code délivré à confirmation, l’absence justifiée seulement après le créneau, le refus de répétition, l’expiration rejouable sans double restitution ni absence automatique, le refus d’une offre expirée, la robustesse des mots de passe et Haversine sur une distance connue. L’invariant stock disponible compris entre zéro et stock total est vérifié sur les données de test.

## Migration depuis l’existant

Le schéma initial de database/foodshare.sql est chargé sans ses données de démonstration dans une base isolée neuve. Des comptes, une annonce, une commande et un favori sont insérés comme fixtures. L’installateur est exécuté deux fois. Les comptes et hachages sont identiques avant/après ; annonce, réservation, favori et stock disponible sont conservés. Le stock total est correctement déduit de cinq unités disponibles et deux réservées, soit sept. Une seule version de migration est enregistrée et l’ancienne offre non certifiée reste masquée.

## Vérification visuelle

Chrome a vérifié l’accueil conservé, la recherche SQL, les favoris visiteurs, la modale de connexion, les favoris prioritaires du bénéficiaire, la carte Leaflet, l’import de favoris, l’historique, les douze indicateurs et cinq graphiques du donneur, la configuration GPS, le formulaire de publication, le thème sombre et le RTL arabe.

Les affichages 1440 × 1000 et 390 × 844 ont été testés sans débordement horizontal sur le catalogue et le tableau de bord donneur. Captures examinées :

- [Donneur ordinateur](../tests/screenshots/members-donor-desktop.png)
- [Donneur mobile](../tests/screenshots/members-donor-mobile.png)
- [Donneur sombre](../tests/screenshots/members-donor-dark.png)
- [Bénéficiaire ordinateur](../tests/screenshots/members-beneficiary-desktop.png)
- [Catalogue mobile](../tests/screenshots/members-catalogue-mobile.png)

## Limites des vérifications

La configuration et les données du MySQL principal, la livraison SMTP/e-mail et les autorisations réelles de géolocalisation sur un téléphone physique ne sont pas vérifiées. Les cartes initialisées et coordonnées de profils ont été testées dans Chrome ; les tuiles nécessitent une connexion réseau. Les comptes et adresses de tests sont explicitement fictifs et restent dans des bases isolées. Les services de test sont arrêtés à la fin de la session ; leurs données et rapports restent sous tests/runtime, exclus de Git.

Les commandes reproductibles figurent dans le README. Le code reste modifié dans l’arbre de travail, avec la sauvegarde initiale Git 0c49170 disponible pour comparaison.

