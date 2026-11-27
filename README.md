# FoodShare

Projet universitaire existant, amélioré en PHP 8+, MySQL/PDO, HTML, CSS et JavaScript vanilla. L’accueil et le catalogue sont deux pages distinctes. Les pages publiques partagent le logo FS, la navigation, le footer, les langues FR/EN/AR, le RTL arabe et les thèmes clair/sombre.

## Démarrer dans votre dossier XAMPP

```powershell
& 'C:\xampp\xampp-control.exe'
```

Dans XAMPP, démarrer **Apache**, puis **MySQL** si les comptes et réservations sont nécessaires.

Ouvrir **http://localhost/Projet_FoodShare/index.php**. Le catalogue autonome de 24 offres de démonstration fonctionne sans MySQL ; aucun compte ni réservation fictifs ne sont créés.

Autre possibilité, depuis le dossier du projet :

```powershell
Set-Location 'C:\xampp\htdocs\Projet_FoodShare'
& 'C:\php83\php.exe' -S 127.0.0.1:8088 -t . router.php
```

Ouvrir **http://127.0.0.1:8088/index.php**. Arrêter avec Ctrl+C.

## Configurer MySQL

Le fichier **config/database.php a été conservé** : port **3308**, base **FoodShare**, utilisateur **root**, mot de passe vide. Renseigner les valeurs de votre instance réelle. Les variables `FOODSHARE_DB_HOST`, `FOODSHARE_DB_PORT`, `FOODSHARE_DB_NAME`, `FOODSHARE_DB_USER` et `FOODSHARE_DB_PASSWORD` sont prioritaires.

- Installation neuve uniquement : importer `database/foodshare.sql` dans phpMyAdmin. Ce fichier crée le schéma et un catalogue de démonstration, avec des prix déjà présents dans le projet.
- Base existante : **ne pas réimporter le jeu initial**.
- Dans la base sélectionnée, importer `database/migrations/20261106_profiles.sql` pour activer le stockage de ville/téléphone à l’inscription.
- Importer `database/migrations/20261106_categories.sql` pour ajouter Conserves et Produits secs. Les catégories existantes restent conservées.

Les migrations sont additives et peuvent être rejouées. L’ancienne inscription reste utilisable sans la migration du profil ; les deux champs supplémentaires sont alors désactivés avec une explication.

Les comptes de démonstration, disponibles uniquement après import initial :

| Compte | E-mail | Mot de passe |
| --- | --- | --- |
| Bénéficiaire | clara@foodshare.test | Partage!2026 |
| Commerce | marche@foodshare.test | Offreur!2026 |
| Association | association@foodshare.test | Offreur!2026 |
| Particulier | camille@foodshare.test | Offreur!2026 |

Ces identités et offres sont des données de démonstration. Ne pas utiliser ces comptes sur une instance publique.

## Fonctionnalités

- Accueil, catalogue public, recherche, filtres cumulables, tri et géolocalisation facultative.
- Détails publics et modale d’authentification pour les visiteurs.
- Favoris visiteurs en localStorage et filtre Mes favoris ; favoris des membres enregistrés en base. Les deux listes restent distinctes.
- Réservation bénéficiaire côté serveur, stock verrouillé dans une transaction et page Mes commandes.
- Traductions centralisées dans `includes/translations.json`, langue mémorisée dans la session et un cookie. Les titres et descriptions des annonces restent dans leur langue d’origine.
- Thème mémorisé en localStorage, appliqué avant les styles pour éviter un flash.
- Guide en cinq étapes et assistant local avec 18 questions, réponses et liens traduits, sans API externe.
- Formulaires d’authentification avec affichage du mot de passe, indication de robustesse et validation.
- Pages À propos, Contact, Conditions, Confidentialité, Ressources, État et Équipe.

Aucun paiement en ligne ni frais obligatoire sur les dons. Les offres à prix réduit déjà existantes ne sont pas modifiées. Les fonctions de publication donneur, administration, annulation, modification du profil et confirmation de remise ne sont pas développées dans cette version ; le chatbot et la page État l’indiquent.

## Informations à compléter

- `config/team.php` : noms, rôles, photos et liens approuvés des quatre membres.
- `config/contact.php` : configuration par variables `FOODSHARE_CONTACT_ENABLED=1`, `FOODSHARE_CONTACT_TO`, `FOODSHARE_CONTACT_FROM`, puis transport PHP `mail()` réellement opérationnel.
- Sans configuration, Contact n’annonce aucun envoi. Si `mail()` accepte un message, la page précise que la livraison n’est pas garantie.
- Conditions et confidentialité : brouillons à valider et compléter avant publication.
- Indicateurs d’impact : affichés comme non mesurés, sans statistiques inventées.

## Vérifier

```powershell
php tests/backend-smoke.php
php tests/public-backend.php
```

Tests Chrome avec Node 22+ et un navigateur démarré en débogage sur 9222 :

```powershell
$env:FOODSHARE_TEST_URL = 'http://127.0.0.1/Projet_FoodShare'
node tests/public-interface.mjs
```

Le navigateur et Node servent uniquement aux tests. **Aucune dépendance de fonctionnement n’a été installée**. Les images et SVG sont locaux ; les polices Google Fonts ont des alternatives système.

Le [compte rendu complet](docs/IMPLEMENTATION.md) contient les fichiers créés/modifiés, toutes les URL, les vérifications manuelles et les limites.
