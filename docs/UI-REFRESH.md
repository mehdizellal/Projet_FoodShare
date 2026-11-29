# Refonte visuelle des espaces FoodShare — 28 novembre 2026

La refonte reste dans le projet existant et concerne uniquement la présentation des espaces Donneur et Bénéficiaire. Aucun traitement métier, aucune fonction PHP existante ni aucun script fonctionnel n’a été modifié.

## Sauvegarde et périmètre

Sauvegarde Git créée avant les changements : **58918f4**, branche **backup/foodshare-before-ui-20261128**. Travail sur **ui/member-spaces-20261128**.

Les styles sont chargés par un nouveau fragment de présentation uniquement dans les vues privées. Chaque sélecteur dépend de la présence de **.member-shell** ; les variantes ciblent .member-shell--donor ou .member-shell--beneficiary. Les anciennes feuilles partagées, l’en-tête, le footer, le chatbot et le composant public des offres restent inchangés. Les navigateurs sans prise en charge du sélecteur utilisé conservent l’ancienne présentation.

La page Offres publique et le formulaire Contact public conservent leur design, même ouverts depuis un compte. Les cartes d’offres présentes dans les tableaux de bord et favoris privés bénéficient du nouveau style. Aucune nouvelle page, route ou fonctionnalité n’a été ajoutée.

## Pages améliorées

| Espace | Vues et améliorations |
| --- | --- |
| Donneur | donneur.php : accueil, douze indicateurs existants, cinq graphiques existants, notifications et avis ; sidebar avec icônes, actions et hiérarchie visuelle |
| Donneur | annonces.php : tableau lisible, badges, actions et défilement horizontal local |
| Donneur | annonce.php : ajout et modification, champs regroupés dans des sections, boutons et fichiers mieux présentés |
| Donneur | reservations-donneur.php et retrait.php : tableaux, formulaires et contrôles de validation |
| Donneur | statistiques.php : filtres, graphiques et bouton PDF ; génération du PDF intacte |
| Donneur | profil-donneur.php : configuration de l’activité, GPS, coordonnées et vérification professionnelle ; profil.php pour les informations personnelles |
| Bénéficiaire | beneficiaire.php : accueil, accès rapides, favoris et réservations côte à côte sur ordinateur, offres recommandées et carte existantes |
| Bénéficiaire | favoris.php : cartes, images, catégories, données réelles et commandes de favoris |
| Bénéficiaire | commandes.php : cartes de réservation, informations de retrait, code, historique et avis existants |
| Bénéficiaire | profil.php et carte.php : formulaires, préférences et carte GPS |

La navigation réutilise les liens et le bouton de menu existants. Le changement de thème et de langue utilise le mécanisme d’origine.

## Fichiers

Trois nouvelles feuilles dédiées :

- assets/css/membres.css : structure privée, navbar/sidebar, formulaires, tableaux, boutons, badges et Leaflet ;
- assets/css/donneur.css : indicateurs, graphiques, accueil et contrôles PDF ;
- assets/css/beneficiaire.css : accueil, cartes d’offres, raccourcis et réservations.

Nouveau fragment : **includes/member-presentation.php**. Vues adaptées : **donneur.php, beneficiaire.php, annonces.php, annonce.php, reservations-donneur.php, retrait.php, statistiques.php, profil-donneur.php, profil.php, favoris.php, commandes.php, carte.php**, plus le balisage du composant **includes/map-panel.php**.

Les adaptations PHP des vues se limitent à l’inclusion du fragment, au balisage, aux classes, aux légendes de présentation et aux groupes de champs. Les conditions métier, appels SQL, noms/valeurs de champs, actions, méthodes, liens, identifiants, data-*, CSRF et scripts restent identiques.

Nouveau contrôle statique : **tests/ui-presentation-contracts.php**. Il compare les appels métier/SQL des treize fichiers de vues/composants avec la sauvegarde Git et contrôle le périmètre des fichiers modifiés.

## Cartes GPS

Conteneurs plus grands et arrondis, bordures et ombres discrètes, zoom modernisé, popups et liste de résultats habillés, filtres mieux disposés et légende. Les marqueurs de donneur restent verts ; la position est orange. Le thème sombre traite seulement les tuiles raster : les coordonnées, marqueurs, événements, visibilité et calculs sont conservés.

Sur téléphone, les filtres s’empilent et les deux actions restent accessibles. La carte conserve une hauteur explicite. Aucun changement de Leaflet, des endpoints ou du JavaScript de géolocalisation.

## Vérifications réellement exécutées

- **16 captures publiques identiques pixel par pixel** avant/après : Accueil, Offres, À propos et Comment ça marche, à 1440 et 390 px, en clair/sombre. Les fichiers et feuilles publiques restent identiques à la sauvegarde.
- **14 comparaisons de contrats privés identiques** : champs fonctionnels, valeurs (hors CSRF et dates par défaut variables), actions/méthodes, liens, identifiants, data-*, données d’offres et statistiques. Les nouveaux fieldsets sont exclus des champs soumis.
- Responsive : les 14 variantes de vues privées à **360 px dans les deux thèmes**, tableaux de bord à **768, 1024, 1440 et 1920 px** ; aucun débordement horizontal de page. Les tableaux défilent dans leur propre conteneur.
- Contrôles navigateur : menu mobile, icône du profil, clair/sombre et persistance, données Chart.js inchangées après bascule, FR/EN/AR et RTL.
- Cartes : initialisation, zoom, sélection d’un point dans le formulaire donneur sans enregistrement ; géolocalisation simulée à 0,0 côté navigateur ; changement de rayon et réponse HTTP 200 de l’API existante.
- Offres : favoris chargés depuis MySQL, ouverture/fermeture du détail, clic Favoris vers son endpoint existant. Historique de réservation dépliable.
- Téléchargement PDF réel : **HTTP 200, signature %PDF-, 23 220 octets** ; aucun changement de génération.
- **15 fichiers PHP concernés valides** et git diff --check sans erreur.
- Aucun changement de configuration, de fonction métier, de SQL, de migration, de JavaScript fonctionnel, de route ou de code d’authentification/session.
- **23 tables : contenus et définitions strictement identiques** avant et après, vérifiés dans deux relevés en lecture seule distincts.

Les tests ont réutilisé les sessions TEST déjà présentes, sans nouvelle connexion ni nouvelle fixture. Les POST métier (compteur de vue et favori) ont été bloqués dans le navigateur. Aucune inscription, réservation, remise, modification de profil ou publication n’a été soumise : ces écritures n’auraient pas respecté l’interdiction de modifier MySQL.

Aucun donneur disposant simultanément de coordonnées publiques et d’une offre disponible n’était présent pendant la recette : les popups de donneurs et les cartes de résultats ont des styles dédiés, mais leur parcours avec un donneur réel géolocalisé n’a pas été forcé en créant des données. Leur JavaScript est inchangé.

## Rapports et aperçus locaux

Rapport consolidé : **storage/ui-qa/final-report.json**. Il réunit les comparaisons publiques/privées, contrôles d’interactions, empreintes de base et requêtes de mutation bloquées. Les scripts et captures de contrôle restent dans storage/ui-qa, ignorés par Git et inaccessibles par HTTP.

Aperçus :

- [Donneur, ordinateur](../storage/ui-qa/after-donneur-1440-light.png)
- [Donneur, sombre](../storage/ui-qa/after-donneur-1440-dark.png)
- [Bénéficiaire, ordinateur](../storage/ui-qa/after-beneficiaire-1440-light.png)
- [Bénéficiaire, téléphone](../storage/ui-qa/after-beneficiaire-360-light.png)
- [Carte, sombre](../storage/ui-qa/after-carte-1440-dark.png)

Lancer depuis le dossier du projet, avec MySQL démarré :

```powershell
C:\php83\php.exe -S 127.0.0.1:8088 -t . router.php
```

Ouvrir **http://localhost:8088/** puis se connecter normalement. Avec Apache/XAMPP : **http://localhost/Projet_FoodShare/**. Le serveur et le navigateur temporaires de recette ont été arrêtés après vérification.
