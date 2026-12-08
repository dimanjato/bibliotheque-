# Espace administrateur — S5

## Périmètre réalisé

- Tableau de bord avec inventaire, disponibilité, emprunts actifs, retards, fréquentation du mois et livres les plus empruntés.
- Création et suppression de comptes bibliothécaire/administrateur. Les mots de passe sont hachés; la suppression du compte connecté, du dernier administrateur et des comptes liés à l'activité est refusée.
- Configuration des règles de prêt dans une transaction.
- Gestion des catégories, genres et emplacements. Une suppression est refusée tant que des genres ou livres y sont associés.
- Accès administrateur à la gestion des livres et exemplaires. Les opérations sur les prêts et les dossiers des membres restent réservées aux bibliothécaires.
- Formulaires POST protégés par jeton CSRF, messages flash et confirmation avant suppression.

Les contrôleurs et modèles suivent les conventions du projet. Les vues utilisent le moteur PHP actuellement configuré dans `app/config/config.php` et les partiels existants.

## Base de données

Les migrations `07-20261208-admin-taxonomies.sql` et `07-20261208-admin-taxonomies.mysql.sql` ajoutent les catégories et les rayons structurés. Les genres existants sont associés à « Non classé » et les valeurs de rayon existantes sont conservées puis reliées à leur nouvel identifiant.

La migration doit être appliquée avec `php runway migrate` dans un environnement PHP. Elle n'ajoute pas de compte administrateur avec un mot de passe par défaut. Une installation neuve doit donc recevoir un premier compte administrateur par une procédure de déploiement autorisée avant l'accès à `/admin`.

## Validation

- La migration SQLite a été exécutée sur une base mémoire avec des genres et rayons historiques; le rattachement des données a été vérifié.
- Elle a aussi été vérifiée sur une copie temporaire de la base applicative existante; la base de travail n'a pas été modifiée.
- Des tests PHPUnit couvrent le hachage du mot de passe, les règles de suppression des comptes staff et le rattachement des données par migration.
- PHPUnit, PHPStan et le test HTTP des parcours admin restent à exécuter dans un environnement disposant de PHP et Composer. Ces exécutables ne sont pas disponibles dans l'environnement de travail utilisé.
