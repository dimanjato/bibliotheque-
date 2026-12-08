# Reste à faire — Projet Bibliothèque

Cette liste est basée sur la vérification du code actuel du projet, de la base `database/bibliotheque.sqlite` et de [readmeprojet.md](./readmeprojet.md).
Le document d'avancement de niveau 2 vise une gargote ou une papeterie : pour ce projet,
les équivalences sont **produit → livre**, **client → membre** et **commande → emprunt**.
Ne pas cocher une fonction propre à une boutique si elle n'a pas d'équivalent pertinent
dans la bibliothèque.

## Déjà présent dans le projet

- Inscription, connexion, déconnexion et réinitialisation par code temporaire (3 min) ; les mots de passe sont hachés (`password_hash` / `password_verify`), avec protection CSRF et en-têtes de sécurité (`SecurityHeadersMiddleware`).
- Rôles (`Visiteur`, `Utilisateur`, `Bibliothecaire`, `Administrateur`) et restriction des routes par `RoleFilter` (y compris vérification d'appartenance des emprunts côté membre et blocage des comptes staff inactifs).
- Catalogue public (`/catalogue`, `/catalogue/{id}`, `/couverture/{id}`, `/informations`) avec filtres combinables en `GET` (recherche, genre, auteur, disponibilité) conservés dans l'URL, favoris et avis lecteurs.
- Gestion des livres et exemplaires physiques (`LivreGestionController`, accessible aux bibliothécaires et administrateurs) et des catégories, genres et rayons (`AdminCatalogueController`), avec blocage de suppression si des données liées existent.
- Parcours d'emprunt complet : demande, validation, retour avec état d'exemplaire et calcul de pénalité, annulation et prolongation (`EmpruntUtilisateurController`, `EmpruntGestionController`).
- Paramètres administrables en base (`AdminReglesController`) pour la durée et le quota de prêt, les prolongations et les pénalités.
- Profil membre (`ProfilController` : nom, email, téléphone, adresse, sans champ `role`) et changement de mot de passe avec vérification de l'ancien.
- Gestion des membres côté bibliothécaire (`MembreGestionController`) : liste filtrable, fiche détaillée (emprunts, pénalités), validation, blocage avec motif et déblocage.
- Gestion des comptes staff côté administrateur (`AdminCompteController`) avec protections contre la suppression du compte connecté, du dernier administrateur et des comptes liés à l'activité.
- Tableaux de bord adaptés aux trois rôles (`MonEspaceController`, `BibliothecaireController`, `AdminController`).
- Interface responsive (`public/css/style.css` avec paliers `900px` / `600px` et menu tiroir dans `public/js/navigation.js`), messages flash succès/erreur, états de liste vide, confirmations avant suppression/annulation, conservation des saisies et erreurs près des champs sur les formulaires principaux (`inscription`, `profil`, `livre-form`, `admin/comptes`, `admin/regles`).
- Socle de tests et d'analyse présent dans le dépôt : 10 fichiers de tests dans `tests/Unit/`, `phpunit.xml.dist` et `phpstan.neon.dist` (niveau 8).

## Priorités restantes

### 1. Fiabiliser l'installation et la base de données

- [x] Corriger la commande `composer instal` dans `readmeprojet.md` en `composer install`.
- [ ] Documenter comment créer une base vide et appliquer les migrations sur une installation neuve :
  - Actuellement, `migrations/02-...` à `07-...` modifient des tables (`utilisateur`, `role`, `livre`, `emprunt`, `genre`, etc.) créées par `database/base.sql`, qui n'est pas intégrée dans `migrations/`.
  - `database/bibliotheque.sqlite` contient déjà les tables `categorie` et `rayon`, mais `07-20261208-admin-taxonomies.sql` n'est pas enregistrée dans `_migrations`.
- [ ] Tester la procédure depuis un état propre, sans dépendre de `database/bibliotheque.sqlite` déjà présent (et vérifier comment créer le premier compte administrateur).
- [ ] Expliquer dans `readmeprojet.md` (et/ou `README.md`) les prérequis, la configuration locale (`app/config/config.php`, `.env`) et les commandes pour migrer et lancer l'application.
- [ ] Vérifier que les comptes affichés dans `readmeprojet.md` correspondent exactement aux fixtures de démonstration et ne contiennent aucun vrai mot de passe :
  - `admin@test.com` et `utilisateur1@test.com` sont présents dans `database/bibliotheque.sqlite` mais absents de `migrations/06-20261208-fixtures-utilisateurs.sql`.
  - `lecteur@test.com` est actuellement au statut `bloque` dans `database/bibliotheque.sqlite`.

### 2. Compléter les parcours et les règles métier

- [ ] Vérifier la couverture de la gestion des membres (`MembreGestionController`) : liste, détail, validation, blocage et déblocage existent déjà ; **création, modification et suppression par le staff sont absentes** (les ajouter si exigées, ou documenter que l'inscription et le profil membre remplacent ces écrans).
- [ ] Décider et documenter la règle de suppression (logique vs définitive) : le code actuel bloque la suppression physique en présence d'emprunts ou d'activité (`Livre::deleteLivre`, `Livre::deleteExemplaire`, `Administration::deleteStaffAccount`, `AdminCatalogueController`), sans colonne `deleted_at`.
- [ ] Tester et tracer les permissions de chaque opération sensible (modification, suppression, validation, accès à un emprunt d'un autre membre) avec un compte non autorisé ou non connecté.
- [ ] Décider si le parcours d'emprunt mono-livre actuel (`emprunt.id_livre` / `emprunt.id_exemplaire`) répond au niveau 2 ou s'il faut exploiter `emprunt_livre` pour gérer un emprunt multi-lignes.

### 3. Recherche, formulaires et retours utilisateur

- [ ] Ajouter un tri choisi par l'utilisateur côté serveur sur les listes pertinentes (catalogue, livres, emprunts, membres) et conserver le paramètre de tri dans l'URL ; les tris actuels sont fixes (`l.titre ASC`, `em.date_emp DESC`, `u.nom ASC`).
- [x] Conserver recherche et filtres dans l'URL (`GET` sur `/catalogue`, `/bibliothecaire/livres`, `/bibliothecaire/emprunts`, `/bibliothecaire/membres`).
- [ ] Ajouter un délai de déclenchement (debounce) si une recherche automatique serveur est utilisée (`public/js/navigation.js` filtre actuellement uniquement les éléments déjà chargés dans le DOM via `[data-filter]` sans délai).
- [ ] Compléter la validation et la robustesse des formulaires :
  - Erreurs près des champs et conservation des saisies déjà en place sur `inscription`, `profil`, `livre-form`, `admin/comptes` et `admin/regles` ; vérifier les formulaires secondaires (exemplaires, avis, blocage membre).
  - Ajouter une protection contre les doubles soumissions (désactivation du bouton au submit ou jeton à usage unique) — actuellement absente.
  - Dresser le tableau récapitulatif des règles de validation par formulaire pour le document d'avancement.
- [ ] Vérifier les états de liste vide (déjà en place), les retours arrière / rafraîchissement du navigateur, et ajouter un texte ou une icône systématique aux alertes/badges pour ne pas reposer uniquement sur la couleur.
- [ ] Ajouter un fil d'Ariane sur les écrans de détail/formulaire et des indicateurs visuels de chargement si nécessaire (seuls des liens « Retour » existent aujourd'hui).

### 4. Tests et validation

- [ ] Configurer une commande `composer test` reproductible : `phpunit.xml.dist` et 10 tests dans `tests/Unit/` existent, mais `phpunit/phpunit` n'est pas installé dans `composer.json` / `vendor/` et le script `test` n'est pas défini dans `composer.json`.
- [ ] Configurer et exécuter `composer analyse` : `phpstan.neon.dist` (niveau 8) existe, mais `phpstan/phpstan` n'est pas installé dans `composer.json` / `vendor/` et le script `analyse` n'est pas défini dans `composer.json`.
- [ ] Ajouter un test automatisé qui tente d'envoyer un champ `role` / `id_role` vers `ProfilController::update()` et confirme que le rôle reste inchangé (le contrôleur ignore déjà ce champ, mais ce n'est pas encore testé).
- [ ] Exécuter la suite PHPUnit complète (y compris les modifications locales de `tests/Unit/EmpruntTest.php`), puis tester de bout en bout le parcours complet : inscription, validation du compte, demande d'emprunt, validation par un bibliothécaire, retour et calcul d'une pénalité.
- [ ] Tester les règles de droits avec des comptes membre, bibliothécaire et administrateur (et vérifier les retours `403` / redirection `/connexion`).

### 5. Tableau de bord, interface et livraison

- [ ] Confirmer les indicateurs des tableaux de bord et vérifier la cohérence des totaux avec les listes.
- [ ] Ajouter une période sélectionnable ou un graphique d'évolution sur le tableau de bord si cela fait partie des attentes adaptées du sujet (non présents actuellement).
- [ ] Tester l'affichage réel sur téléphone (les règles CSS `@media` existent déjà) et mesurer le contraste avec un outil ; consigner la valeur mesurée.
- [ ] Faire tester le parcours d'emprunt par une personne extérieure au binôme et noter les retours.
- [ ] Mettre à jour `readmeprojet.md` avec les étapes d'installation, configuration, migration, lancement et démonstration.
- [ ] Préparer le scénario de démonstration et vérifier que les migrations et données de test fonctionnent depuis une base neuve.
- [ ] Compléter le document d'avancement : identités/ETU, dates, répartition, résultats de tests, requêtes SQL, journal de séance et usage de l'IA.
- [ ] Nettoyer et finaliser le dépôt Git : traiter les fichiers modifiés/non suivis sur la branche `dani` (`app/log/exception.log`, `database/bibliotheque.sqlite`, `tests/Unit/EmpruntTest.php`, `readmeprojet.md`, `reste a faire.md`), puis préparer un historique clair pour la livraison (`release` / `main`).

## Première séquence conseillée

1. Installer PHPUnit et PHPStan dans `composer.json` (`composer test` / `composer analyse`) et exécuter les tests existants.
2. Fiabiliser l'initialisation depuis zéro (`base.sql` + `migrations/` + fixtures incluant un compte admin de démo) et mettre à jour `readmeprojet.md`.
3. Ajouter le tri côté serveur, la protection contre le double envoi, le fil d'Ariane et le test de non-modification du rôle sur le profil.
4. Exécuter le parcours complet d'emprunt et la vérification des droits avec les trois rôles.
5. Compléter les essais d'interface (mobile, contraste, test extérieur), le document d'avancement, la démonstration et la livraison Git.
