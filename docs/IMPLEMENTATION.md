# Implémentation FoodShare — espaces donneur et bénéficiaire

Développement dans le projet existant, sans application séparée. Sauvegarde Git initiale : **0c49170**. Les pages publiques, images, composants partagés et données historiques sont conservés. Le catalogue n’utilise plus le fichier de démonstration comme source de secours.

## Livrables

- Connexion PDO centralisée et .env ignoré par Git ; installateur CLI, migration contrôlée et suivi schema_migrations.
- Inscription, connexion, suspension et redirections par rôle ; déconnexion détruisant la session et son cookie.
- Profil donneur initial avec photo et GPS, validation professionnelle par administrateur, justificatifs privés.
- Publication et gestion des annonces dans listings, cinq photos, allergènes, dates, conformité, contrôle de propriété et protection des données réservées.
- Tableaux de bord donneur/bénéficiaire, favoris SQL et import explicite du navigateur, catalogue SQL paginé, recommandations réelles.
- Réservations transactionnelles, plafond de trois, demandes manuelles, instantanés de retrait, code unique, annulation, refus, absence et expiration historisés.
- Avis après retrait, statistiques SQL, cinq graphiques Chart.js, export PDF Dompdf avec logo et période.
- Carte Leaflet/OpenStreetMap, géolocalisation facultative, rayons 1/3/5/10/25 km, liste par ville sans GPS de particulier.
- Administration minimale : validations motivées, historique, catégories, consultation/suspension de comptes et lecture des messages.
- Messages de contact enregistrés ; distinction entre stockage en base et envoi réel d’e-mail.
- 68 fonctions personnalisées documentées dans le README avec les onze éléments demandés.
- [MLD réel](MLD.md), [rapport des tests](TESTS.md), exemples de configuration et import facultatif de données fictives.

## Exécution locale

La connexion principale a été corrigée sur foodshare:3306 et vérifiée avec foodshare_app. Exécuter `php database/install.php` pour les migrations, avec les paramètres administrateur locaux de .env. Le [diagnostic MySQL](MYSQL-REPAIR.md) décrit la migration native et les 34 contrôles réels sur Apache ; les tests historiques sur 33077 ne sont pas les résultats de cette correction.

Apache : **http://localhost/Projet_FoodShare/index.php**.

Serveur de développement : `php -S 127.0.0.1:8088 -t . router.php`, puis **http://127.0.0.1:8088/index.php**.

Un professionnel doit être validé avant publication. Pour la démonstration immédiate sans vérification professionnelle, utiliser un donneur particulier ou créer l’administrateur dédié via la commande CLI documentée. La gratuité est appliquée par défaut. Les limites GPS privées, quantités entières, QR optionnel absent et e-mail non configuré sont documentés dans le README.

## Fichiers modifiés

```text
.gitignore
.htaccess
README.md
actions/langue.php
actions/rechercher_offres.php
actions/reserver.php
actions/toggle_favori.php
assets/js/filters.js
assets/js/main.js
commandes.php
confidentialite.php
config/database.php
connexion.php
contact.php
deconnexion.php
docs/IMPLEMENTATION.md
includes/bootstrap.php
includes/faq.json
includes/header.php
includes/offre-card.php
includes/repository.php
includes/translations.json
inscription.php
offres.php
router.php
status.php
```

## Fichiers créés

```text
.env.example
actions/donneurs-proches.php
actions/sync-favoris.php
actions/vue.php
admin.php
annonce.php
annonces.php
assets/css/espace.css
assets/js/espace.js
assets/vendor/CHART-LICENSE.md
assets/vendor/chart.umd.js
assets/vendor/leaflet/LICENSE
assets/vendor/leaflet/leaflet.css
assets/vendor/leaflet/leaflet.js
beneficiaire.php
carte.php
composer.json
composer.lock
database/admin.php
database/document-functions.php
database/expire.php
database/install.php
database/migrations/20261127_members.php
database/migrations/20261127_members.sql
database/schema.sql
database/seed-demo.php
docs/MLD.md
docs/TESTS.md
docs/functions-metadata.json
donneur.php
favoris.php
includes/auth.php
includes/domain.php
includes/listings.php
includes/map-panel.php
includes/reservations.php
includes/space-ui.php
includes/statistics.php
includes/stats-panel.php
justificatif.php
profil-donneur.php
profil.php
rapport.php
reservations-donneur.php
retrait.php
statistiques.php
storage/.htaccess
tests/concurrency.php
tests/members-browser.mjs
tests/members-integration.php
tests/migration-existing.php
tests/reservation-worker.php
tests/screenshots/members-beneficiary-desktop.png
tests/screenshots/members-catalogue-mobile.png
tests/screenshots/members-donor-dark.png
tests/screenshots/members-donor-desktop.png
tests/screenshots/members-donor-mobile.png
uploads/.htaccess
```

Le fichier .env local est exclu de Git. Son port et son compte applicatif ont été corrigés après tests ; les secrets restent exclusivement dans ce fichier, sans modification du mot de passe root.

Les bibliothèques PHP installées par Composer dans vendor/, données de test sous tests/runtime, photos et justificatifs téléversés ne sont pas ajoutés à Git. Les protections storage/.htaccess et uploads/.htaccess sont versionnables. Les captures réussies sont conservées dans tests/screenshots.

## Cohérence des données

Une annonce possède un seul identifiant dans listings et une réservation un seul identifiant dans reservations. Les vues fs_* fournissent les alias nécessaires aux pages existantes. Les réservations figent adresse, instructions, créneau, prix et unité. Les clés uniques empêchent doublons de favoris, avis et consultations journalières. Les 27 clés étrangères conservent les rattachements. Aucun compte ni annonce du MySQL habituel n’a été supprimé ou écrasé.

Les statistiques distinguent date de publication, date de création de demande et date de remise. L’impact utilise uniquement les retraits confirmés, séparés par unité. Les données de démonstration sont explicites, importées une seule fois et sans GPS inventé.
