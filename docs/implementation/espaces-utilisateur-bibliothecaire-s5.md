# Implementation — Espaces utilisateur et bibliothecaire

Fonctionnalites: **espace membre**, **emprunts**, **favoris**, **avis**, **profil**, **gestion du catalogue**, **gestion des emprunts**, **gestion des membres**.

## 1. Base de donnees

Migrations ajoutees:

- `migrations/05-20261208-espaces-utilisateur-bibliothecaire.sql` (SQLite)
- `migrations/05-20261208-espaces-utilisateur-bibliothecaire.mysql.sql` (MySQL)
- `migrations/06-20261208-fixtures-utilisateurs.sql` / `.mysql.sql` (comptes de demonstration)

Nouvelles tables:

- `exemplaire` : `id_livre`, `code_inventaire`, `etat`, `disponible`, `cree_le`.
- `favori` : `id_utilisateur`, `id_livre`, `cree_le` (unicite utilisateur/livre).
- `avis` : `id_utilisateur`, `id_livre`, `note` (1 a 5), `commentaire`, `cree_le` (unicite utilisateur/livre).
- `parametre` : `cle`, `valeur`, `description`.

Colonnes ajoutees:

- `utilisateur` : `statut` (`en_attente`, `actif`, `bloque`), `telephone`, `adresse`, `date_inscription`, `motif_blocage`.
- `livre` : `rayon`.
- `emprunt` : `statut` (`en_attente`, `en_cours`, `rendu`, `annule`), `nombre_renouvellements`, `date_validation`, `date_rendu`, `penalite`, `id_exemplaire`.

Parametres metier:

| Cle | Valeur |
|-----|--------|
| `duree_emprunt_jours` | 14 |
| `quota_emprunts` | 5 |
| `duree_prolongation_jours` | 7 |
| `max_renouvellements` | 1 |
| `penalite_par_jour` | 0.20 |

Les migrations ont ete appliquees directement a `database/bibliotheque.sqlite` (PHP absent de l'environnement).

## 2. Filtre de role — `app/Middleware/RoleFilter.php`

Filtre reutilisable inspire de CI4/Laravel:

- Constructeur: `new RoleFilter($app, ['Utilisateur'])`.
- Verification de la session, jamais d'un role envoye par le client.
- Redirection vers `/connexion` si non connecte.
- `403` si role non autorise.
- `403` si un compte staff n'est pas `actif`.
- Retourne `false` apres redirection pour interrompre la route Flight.

Routes protegees:

- `/utilisateur/*` : role `Utilisateur`.
- `/bibliothecaire/*` : roles `Bibliothecaire` et `Administrateur`.

## 3. Modeles

- `Livre` : catalogue, filtres (recherche, genre, auteur, disponibilite, etat), CRUD livre, CRUD exemplaire, compteurs.
- `Emprunt` : demande, validation, prolongation, retour avec penalite, annulation, quotas, retards.
- `Utilisateur` : comptes, profils, statuts, validation/blocage.
- `Favori` : ajout, suppression, liste, compteur.
- `Avis` : liste par livre, moyenne, avis d'un membre, creation/mise a jour.
- `Parametre` : lecture des regles metier (`getEntier`, `getDecimal`).

## 4. Controleurs

Espace membre:

- `MonEspaceController::index` : tableau de bord.
- `EmpruntUtilisateurController` : liste, demande, prolongation, annulation.
- `FavoriController` : liste, ajout, suppression.
- `AvisController::create` : note et commentaire.
- `ProfilController` : affichage, mise a jour, changement de mot de passe, penalites.

Espace bibliothecaire:

- `BibliothecaireController::index` : indicateurs et dernieres demandes.
- `LivreGestionController` : liste/filtres, creation, modification, suppression, exemplaires.
- `EmpruntGestionController` : filtres, validation, retour avec etat, annulation.
- `MembreGestionController` : liste, detail, validation, blocage, deblocage.

## 5. Vues (PHP natif)

- `app/views/espace/_header.php`, `_footer.php`, `_helpers.php` : layout commun, navigation selon le role, badges de statut, formats de date/montant.
- `app/views/utilisateur/` : `tableau-de-bord.php`, `emprunts.php`, `favoris.php`, `profil.php`.
- `app/views/bibliothecaire/` : `tableau-de-bord.php`, `livres.php`, `livre-form.php`, `emprunts.php`, `membres.php`, `membre-detail.php`.
- `app/views/visiteur/livre-detail.php` : ajout emprunt, favori, avis et moyenne.
- `public/css/style.css` : styles tableaux, filtres, cartes, formulaires, statuts.

## 6. Routes

Espace membre:

| Methode | URL | Action |
|--------|-----|--------|
| GET | `/utilisateur` | tableau de bord |
| GET | `/utilisateur/emprunts` | liste des emprunts |
| POST | `/utilisateur/emprunts` | demande d'emprunt |
| POST | `/utilisateur/emprunts/{id}/prolonger` | prolongation |
| POST | `/utilisateur/emprunts/{id}/annuler` | annulation |
| GET | `/utilisateur/favoris` | favoris |
| POST | `/utilisateur/favoris` | ajout favori |
| POST | `/utilisateur/favoris/supprimer/{idLivre}` | retrait favori |
| POST | `/utilisateur/avis` | avis |
| GET | `/utilisateur/profil` | profil |
| POST | `/utilisateur/profil` | mise a jour profil |
| POST | `/utilisateur/profil/mot-de-passe` | mot de passe |

Espace bibliothecaire:

| Methode | URL | Action |
|--------|-----|--------|
| GET | `/bibliothecaire` | tableau de bord |
| GET | `/bibliothecaire/livres` | liste/filtres |
| GET | `/bibliothecaire/livres/nouveau` | formulaire creation |
| POST | `/bibliothecaire/livres` | creation |
| GET | `/bibliothecaire/livres/{id}/modifier` | formulaire modification |
| POST | `/bibliothecaire/livres/{id}` | mise a jour |
| POST | `/bibliothecaire/livres/{id}/supprimer` | suppression |
| POST | `/bibliothecaire/livres/{id}/exemplaires` | ajout exemplaire |
| POST | `/bibliothecaire/livres/{id}/exemplaires/{idExemplaire}` | mise a jour exemplaire |
| POST | `/bibliothecaire/livres/{id}/exemplaires/{idExemplaire}/supprimer` | suppression exemplaire |
| GET | `/bibliothecaire/emprunts` | liste/filtres |
| POST | `/bibliothecaire/emprunts/{id}/valider` | validation |
| POST | `/bibliothecaire/emprunts/{id}/retour` | retour |
| POST | `/bibliothecaire/emprunts/{id}/annuler` | annulation |
| GET | `/bibliothecaire/membres` | liste |
| GET | `/bibliothecaire/membres/{id}` | detail |
| POST | `/bibliothecaire/membres/{id}/valider` | validation compte |
| POST | `/bibliothecaire/membres/{id}/bloquer` | blocage |
| POST | `/bibliothecaire/membres/{id}/debloquer` | deblocage |

## 7. Regles metier

- Un membre `en_attente` ou `bloque` ne peut pas demander d'emprunt.
- Quota d'emprunts ouverts: `quota_emprunts`.
- Une seule demande/emprunt ouvert par livre et par membre.
- Une demande reserve l'exemplaire (`disponible = 0`).
- La reservation est effectuee dans la transaction de creation et uniquement si l'exemplaire est encore disponible, rattache au livre et en bon etat.
- La validation fixe `date_retour_prevue` a aujourd'hui + `duree_emprunt_jours`.
- La prolongation est refusee si retard ou `max_renouvellements` atteint.
- Le retour remet l'exemplaire disponible uniquement si son etat est `neuf` ou `bon_etat`.
- Validation, retour et annulation ne reussissent que si la transition d'etat a effectivement modifie un emprunt encore ouvert.
- La penalite est calculee sur les jours de retard et `penalite_par_jour`.
- Les comptes staff non actifs sont refuses par le filtre.
- Les actions sensibles verifient la CSRF et l'appartenance (emprunts du membre, exemplaires du livre).

## 8. Verification

Verifications statiques effectuees:

- Parsing PHP de 69 fichiers avec `php-parser` : aucune erreur de syntaxe.
- Requetes SQL de lecture verifiees avec `node:sqlite` : livres, exemplaires, emprunts, membres en attente, favoris, avis.

Verification manuelle a faire des que PHP est disponible:

1. Se connecter comme membre (`lecteur@test.com` / `password123`).
2. Demander un emprunt depuis une fiche livre.
3. Se connecter comme bibliothecaire (`bibliothecaire@test.com` / `password123`), valider la demande.
4. Enregistrer le retour avec un etat d'exemplaire.
5. Valider un compte membre `attente@test.com`.
6. Tester l'acces `/bibliothecaire` avec un compte membre : doit renvoyer `403`.
7. Tester l'acces `/utilisateur` sans session : doit rediriger vers `/connexion`.

## 9. Remarques

- L'environnement ne contient pas PHP/Composer: les tests PHPUnit et `php runway migrate` restent a executer sur un poste equipe.
- Les vues restent en PHP natif car Twig n'est pas installe dans le `vendor/` fourni.
- Les couvertures sont servies par la route `/couverture/{idLivre}`.

## 10. Poursuite — fiabilisation du cycle d'emprunt

- La creation conditionne maintenant la reservation au livre, a la disponibilite et a l'etat de l'exemplaire; une reservation concurrente echoue et annule la transaction au lieu de creer une demande incoherente.
- Les mises a jour de validation, prolongation, retour et annulation confirment qu'une ligne a effectivement change d'etat avant d'annoncer un succes ou de modifier la disponibilite de l'exemplaire.
- `tests/Unit/EmpruntTest.php` couvre la reservation indisponible et les changements d'etat concurrents. Les tests et PHPStan n'ont pas pu etre executes dans cet environnement, car PHP et Composer ne sont pas disponibles.
