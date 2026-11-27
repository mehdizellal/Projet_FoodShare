# FoodShare — compte rendu de la refonte du 6 novembre 2026

## Audit et corrections

Le projet était composé de pages PHP, de composants dans includes/, d’un dépôt de données PDO, de trois scripts JavaScript et de styles partagés. Aucun framework ni contrôleur MVC supplémentaire n’a été introduit. Aucun dépôt Git n’est présent dans ce workspace ; les fichiers existants ont été modifiés sans suppression ni réinitialisation.

**Cause exacte du bug Accueil :** index.php exécutait directement `require __DIR__ . '/offres.php';`. Il affiche maintenant une véritable page d’accueil, avec l’état actif Accueil ; offres.php conserve le catalogue. Les liens du logo, du menu et du footer passent par fs_url().

**Autre correction de navigation :** sur Windows, dirname() réintroduisait un antislash après la remontée du dossier actions à la racine. fs_url() normalise aussi ce résultat. Les redirections et le cookie de langue fonctionnent à la racine et en sous-dossier.

**Correction responsive :** le champ antipourriel Contact masqué avec une position négative provoquait un débordement en RTL. Il est désormais masqué sans quitter le viewport. La restauration des boutons conserve aussi l’état indisponible du formulaire Contact non configuré.

## Architecture conservée et ajouts

- Composants partagés header/footer, nouveau monogramme FS original, favicon et version SVG complète.
- Couleurs par variables CSS et thème sombre commun ; Poppins, Inter et Noto Sans Arabic, avec alternatives système.
- Changement de langue par POST protégé CSRF, liste blanche de pages de retour, session et cookie HttpOnly/SameSite ; pas de duplication des pages.
- Traductions des éléments d’interface uniquement. Les noms, descriptions et titres d’offres ne sont pas traduits automatiquement.
- Assistant de FAQ local : 18 intentions, questions et réponses dans les trois langues, détection simple de mots-clés, suggestions, lien utile et réponse de secours. Ce composant n’est pas un service d’IA externe.
- Guide de cinq étapes avec SVG réutilisés et maquettes HTML/CSS identifiées comme démonstrations visuelles.
- Ville/téléphone stockés dans une table de profil séparée après migration ; anciens comptes et schéma existant conservés.
- Inscription bénéficiaire ou offreur avec sous-types particulier, commerce et association. Commerce correspond au donneur professionnel. Aucun rôle administrateur/modérateur public.
- Filtres de catégories issus de MySQL quand disponible ; catégories de démonstration sans base. Les nouvelles catégories sont ajoutées par une migration facultative.
- Favoris locaux consultables via Mes favoris, sans fusion automatique avec les favoris authentifiés.
- Contact compatible avec mail() : aucune fausse confirmation si le service n’est pas configuré.
- Fondateurs configurables sans identités ou photographies inventées. Conditions/confidentialité explicitement présentées comme brouillons.

Les fonctions existantes password_hash/password_verify, PDO préparé, CSRF, sessions HttpOnly/SameSite, régénération de session, échappement et contrôle de rôle ont été conservées. Les réservations restent transactionnelles et les donneurs/visiteurs sont refusés côté serveur.

## Fichiers modifiés

- `a-propos.php`
- `actions/reserver.php`
- `actions/toggle_favori.php`
- `assets/images/logo.svg`
- `assets/js/favoris.js`
- `assets/js/filters.js`
- `assets/js/main.js`
- `commandes.php`
- `comment-ca-marche.php`
- `connexion.php`
- `deconnexion.php`
- `includes/about-strip.php`
- `includes/bootstrap.php`
- `includes/filters.php`
- `includes/footer.php`
- `includes/header.php`
- `includes/hero.php`
- `includes/info-sidebar.php`
- `includes/offre-card.php`
- `includes/repository.php`
- `index.php`
- `inscription.php`
- `offres.php`
- `tests/browser-smoke.mjs`
- `tests/browser-report.json` (résultat de test)
- `README.md`

## Fichiers créés

- `actions/langue.php`
- `assets/css/theme.css`
- `assets/images/favicon.svg`
- `assets/images/logo-full.svg`
- `assets/js/chatbot.js`
- `assets/js/experience.js`
- `assets/js/i18n.js`
- `conditions.php`
- `confidentialite.php`
- `config/contact.php`
- `config/team.php`
- `contact.php`
- `database/migrations/20261106_categories.sql`
- `database/migrations/20261106_profiles.sql`
- `equipe.php`
- `includes/chatbot.php`
- `includes/faq.json`
- `includes/faq.php`
- `includes/i18n.php`
- `includes/team.php`
- `includes/translations.json`
- `sources.php`
- `status.php`
- `tests/public-backend.php`
- `tests/public-interface.mjs`
- `docs/IMPLEMENTATION.md`
- `tests/public-report.json`
- `tests/screenshots/public-about-dark.png`
- `tests/screenshots/public-home-ar-dark.png`
- `tests/screenshots/public-home-fr-desktop.png`
- `tests/screenshots/public-login-fr-desktop.png`
- `tests/screenshots/public-offers-ar-mobile.png`

Les résultats de tests sont dans `tests/public-report.json` et les nouvelles captures dans `tests/screenshots/public-*.png`.

## Dépendances et SQL

Aucun package Composer/npm, framework, service d’IA, clé API ou passerelle de paiement ajouté.

La configuration MySQL personnalisée d’origine est conservée : 127.0.0.1:3308, FoodShare, root. L’instance de test utilise exclusivement 33077 et une nouvelle base temporaire ; elle ne modifie pas votre configuration ni votre base.

Sur **votre base existante sélectionnée** dans phpMyAdmin, exécuter les deux fichiers :
1. `database/migrations/20261106_profiles.sql` : CREATE TABLE IF NOT EXISTS user_profiles, liée à users par clé étrangère ; aucune altération des utilisateurs.
2. `database/migrations/20261106_categories.sql` : INSERT IGNORE des catégories conserves et produits-secs ; aucune offre existante modifiée.

Pour une installation neuve, importer d’abord database/foodshare.sql, puis les migrations. Ne pas relancer l’import initial sur les données de travail. Le générateur historique tests/build-seed.php recrée uniquement le schéma et le catalogue initiaux ; appliquer ensuite les migrations.

## Démarrage et URL locales

```powershell
Set-Location 'C:\xampp\htdocs\Projet_FoodShare'
& 'C:\xampp\xampp-control.exe'
```

Démarrer Apache et MySQL dans le panneau XAMPP. Pour le catalogue de démonstration, Apache suffit.

| Page | URL |
| --- | --- |
| Accueil | http://localhost/Projet_FoodShare/index.php |
| Offres | http://localhost/Projet_FoodShare/offres.php |
| À propos | http://localhost/Projet_FoodShare/a-propos.php |
| Guide et assistant | http://localhost/Projet_FoodShare/comment-ca-marche.php |
| FAQ | http://localhost/Projet_FoodShare/comment-ca-marche.php#faq |
| Connexion | http://localhost/Projet_FoodShare/connexion.php |
| Inscription | http://localhost/Projet_FoodShare/inscription.php |
| Réservations protégées | http://localhost/Projet_FoodShare/commandes.php |
| Contact | http://localhost/Projet_FoodShare/contact.php |
| Conditions | http://localhost/Projet_FoodShare/conditions.php |
| Confidentialité | http://localhost/Projet_FoodShare/confidentialite.php |
| Ressources | http://localhost/Projet_FoodShare/sources.php |
| État | http://localhost/Projet_FoodShare/status.php |
| Équipe | http://localhost/Projet_FoodShare/equipe.php |

Alternative sans Apache :

```powershell
& 'C:\php83\php.exe' -S 127.0.0.1:8088 -t . router.php
```

Ouvrir http://127.0.0.1:8088/index.php. Les mêmes fichiers PHP s’utilisent après cette origine.

## Parcours de vérification manuelle

1. Depuis Offres, À propos puis Connexion, cliquer sur Accueil et sur le logo : vérifier la page d’accueil et son lien actif. Revenir au catalogue.
2. Rechercher « legumes », saisir une ville/code postal, combiner une catégorie, une disponibilité et un type d’offreur. Réinitialiser, changer le tri et la page.
3. En visiteur, ajouter deux cœurs, activer Mes favoris, recharger, retirer un favori. Vérifier que les données restent propres au navigateur.
4. Ouvrir une offre et essayer de réserver : la modale propose Connexion, Créer un compte et Continuer à explorer. Aucun formulaire de réservation visiteur n’est présent.
5. Choisir EN puis AR : vérifier navbar, formulaires, catalogue et FAQ. En arabe, vérifier l’alignement RTL et l’absence de défilement horizontal. Recharger et changer de page.
6. Passer au thème sombre, naviguer puis recharger : le thème doit rester sombre. Vérifier les cartes, champs, modales, footer et assistant.
7. Dans Comment ça marche, vérifier les cinq étapes. Ouvrir FoodShare Assistant, utiliser une suggestion, saisir une question sur les favoris, le paiement, l’annulation et une question inconnue. Vérifier les réponses honnêtes sur les modules absents.
8. Créer un compte bénéficiaire sur une base configurée. Tester afficher/masquer, robustesse et confirmation du mot de passe. Après les migrations, saisir ville/téléphone et vérifier leur stockage.
9. Réserver une petite quantité, retrouver la commande et vérifier le stock. Se déconnecter puis vérifier que commandes.php redirige vers Connexion. Vérifier le refus de réservation avec un compte donneur.
10. Ouvrir tous les liens du footer. Contact doit signaler son indisponibilité tant que l’envoi n’est pas configuré. Équipe doit afficher des avatars neutres et les informations à compléter.
11. Refaire les contrôles à 360, 390, 768, 1280 et 1600 px, au clavier et avec les animations réduites.

## Tests et résultats

- Syntaxe : 41 fichiers PHP et 6 scripts JavaScript, aucune erreur.
- Suite backend historique : **19 vérifications réussies**.
- Traductions/FAQ/CSRF/URLs : **1 417 contrôles réussis**, dont couverture complète des trois langues.
- Suite HTTP/MySQL historique : **23 vérifications réussies** sur MariaDB 10.4.32 isolé.
- Profils, rôles, langues et migrations : **44 contrôles HTTP/MySQL supplémentaires réussis** (1 461 contrôles avec la couverture précédente).
- Chrome : **9 groupes de tests réussis**, dont **72 vérifications responsive** sur 12 pages × 3 langues × 2 largeurs (360 et 1 440 px), puis contrôles supplémentaires à 390, 768, 1 280 et 1 600 px.
- Recherche, catégories, ville, pagination, tris et géolocalisation, favoris après rechargement, refus visiteur 401 et CSRF 403, modale, 18 intentions FAQ dans les trois langues, réponse inconnue, langues/thèmes persistants, formulaires et liens internes contrôlés.
- Suite Chrome historique adaptée : **9 groupes supplémentaires réussis**, dont les largeurs 320, 390, 768, 1 024 et 1 408 px.
- **Aucune exception JavaScript non interceptée**.
- HTTP réel sous Apache dans /Projet_FoodShare : accueil et catalogue séparés, préférences et parcours publics vérifiés. Le contrôle responsive a notamment révélé puis confirmé la correction du débordement RTL Contact.
- Les tests complets ont été finalisés sur http://127.0.0.1:8089 avec MySQL isolé pour couvrir les fonctions de données sans modifier votre environnement de travail.

Commandes backend :

```powershell
php tests/backend-smoke.php
php tests/public-backend.php
```

Le test HTTP/MySQL historique nécessite une base isolée **33077** initialisée et un serveur PHP **8089** pointant sur elle :

```powershell
$env:FOODSHARE_TEST_DATABASE = 'isolated-33077'
php tests/mysql-integration.php
php tests/public-backend.php
```

Les tests de profils ajoutent temporairement leurs propres comptes puis les suppriment. Les tests de migration ne s’exécutent que dans cette instance isolée.

Pour reproduire les tests Chrome :

```powershell
Start-Process -FilePath 'C:\Program Files\Google\Chrome\Application\chrome.exe' -ArgumentList '--headless=new','--disable-gpu','--remote-debugging-port=9222','--user-data-dir=C:\Users\user\AppData\Local\Temp\foodshare-interface-chrome','--no-first-run','about:blank' -WindowStyle Hidden
$env:FOODSHARE_TEST_URL = 'http://127.0.0.1/Projet_FoodShare'
node tests/public-interface.mjs
```

Cette commande utilise un profil Chrome distinct. Le script de test vide les cookies de ce profil et le stockage local de l’origine testée pour repartir d’un état connu.

## Informations manquantes et limites

- Noms de famille, rôle exact, photographies et liens des quatre fondateurs : à renseigner dans config/team.php.
- Destinataire, expéditeur et transport mail réels : à configurer. Aucun e-mail réel n’a été envoyé pendant les tests.
- Votre connexion MySQL configurée sur 3308 n’était pas disponible pendant les contrôles publics. Les opérations métier ont été testées sur une instance MariaDB distincte. Aucune migration n’a été appliquée à votre base de travail.
- Conditions/confidentialité : brouillons sans validation juridique, responsable du service, durées de conservation et contact à compléter.
- Mesures d’impact : aucun indicateur vérifié fourni ; aucune statistique inventée.
- Pas de vrais screenshots de référence joints au brief : les illustrations existantes ont été réutilisées et les étapes identifiées comme démonstrations.
- Publication/gestion donneur, administration/modération, annulation, modification du profil et confirmation de remise : modules déjà absents, documentés comme restant à développer, sans interface trompeuse.
- Accessibilité vérifiée par la structure, le focus, le clavier et les styles de réduction de mouvement ; pas d’audit externe WCAG, lecteur d’écran réel ou appareil physique. Tests visuels sous Chrome uniquement.
- Les sources d’images déjà consignées dans le projet ont été reprises ; aucune licence n’a été réauditée.
