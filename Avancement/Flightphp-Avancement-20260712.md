# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Tsilavo RATSIMA (RT1234539) |
| ETU 1 (numéro étudiant du membre 1) | 3905 |
| Membre 2 (nom, prénom) | Finaritra Daniellah MANJATONIELA (dimanjato) |
| ETU 2 (numéro étudiant du membre 2) | 3896 |
| Contexte choisi (gargote, papeterie, autre) | bibliothèque |
| Nom du projet | Bibli |
| Adresse du dépôt Git | https://github.com/dimanjato/bibliotheque-.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 2026-12-07 |
| 2 | Environnement installé | Terminé | 2026-12-07 |
| 3 | Premier « Hello » avec Flight | Terminé | 2026-12-07 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 2026-12-07 |
| 5 | Modèle de données et base SQLite | Terminé | 2026-12-08 |
| 6 | Première entité de bout en bout (clients) | En cours | |
| 7 | Authentification et rôles | Terminé | 2026-12-08 |
| 8 | Maquettes et retours visuels | En cours | |
| 9 | Jalon de fin de séance | En cours | |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Membre 1

**Difficultés rencontrées :**

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.2)
- [x] Composer installé (version : 2.9.5)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Les commits `fix env` puis `test env` montrent des ajustements de configuration; l'historique ne précise pas davantage l'erreur initiale.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Lancement de la requete depuis le navigateur
get la route qui le correspont
Flight renvoie la reponse

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

Dans l'application, le rôle « Gestionnaire » correspond au bibliothécaire.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
| --- | --- | --- | --- | --- |
| Consulter la liste des livres et rechercher | Oui | Oui | Oui | Oui |
| Filtrer les livres (catégorie, auteur, disponibilité) | Basique | Oui | Oui | Oui |
| Consulter les détails d'un livre (résumé, avis, rayon) | Oui | Oui | Oui | Oui |
| Consulter les informations pratiques de la bibliothèque | Oui | Oui | Oui | Oui |
| Créer un compte et se connecter | Oui | Oui | Oui | Oui |
| Emprunter / réserver un livre | Non | Oui | Non | Non |
| Consulter ses emprunts (en cours, historique) et prolonger | Non | Oui | Non | Non |
| Gérer sa liste de souhaits / favoris | Non | Oui | Non | Non |
| Modifier son profil et voir l'historique des pénalités | Non | Oui | Non | Non |
| Voir la liste des livres avec états physiques | Non | Non | Oui | Oui |
| Ajouter, modifier et supprimer des livres / exemplaires | Non | Non | Oui | Oui |
| Voir tous les emprunts et filtrer par retard | Non | Non | Oui | Non |
| Valider un emprunt et enregistrer un rendu / retard | Non | Non | Oui | Non |
| Gérer les emprunts et valider / bloquer les membres | Non | Non | Oui | Non |
| Créer, modifier et supprimer des comptes staff / rôles | Non | Non | Non | Oui |
| Configurer les règles (durée, quota, pénalités) | Non | Non | Non | Oui |
| Consulter le tableau de bord et les statistiques | Non | Oui (personnelles) | Oui | Oui |
| Gérer les catégories, genres et rayons | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Règles métier de la bibliothèque | Un compte membre doit être validé pour emprunter; les demandes respectent le quota et la disponibilité des exemplaires. Les retards entraînent une pénalité et une prolongation est refusée si l'emprunt est en retard ou si le nombre maximal de renouvellements est atteint. | `docs/CC.md`, `docs/Doc.md` |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Le modèle sépare les comptes (`utilisateur`, `role`), les livres et leurs référentiels (auteur, genre, catégorie, éditeur, rayon), les exemplaires physiques et les emprunts. `emprunt_livre` permet de rattacher plusieurs livres à une demande; les favoris, avis, paramètres et jetons d'authentification ont leurs propres tables. Les clés étrangères et contraintes d'unicité protègent les liens et les valeurs uniques; il n'y a pas de suppression logique, et la suppression d'un livre est refusée s'il a des emprunts.

**Difficultés rencontrées :** Les noms utilisés par le projet sont `database/base.sql`, `database/seed.php` et des migrations, plutôt que `schema.sql` et `seed.sql`. Les notes d'implémentation indiquent que les migrations ont parfois été appliquées directement à SQLite lorsque PHP/Composer n'étaient pas disponibles dans l'environnement de travail.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 2026-12-08 | ETU 1 |
| Pagination | [x] | 2026-12-08 | ETU 1 |
| Détail | [x] | 2026-12-08 | ETU 1 |
| Page 404 pour un identifiant inexistant | [x] | 2026-12-08 | ETU 1 |
| Formulaire de création avec validation côté serveur | [x] | 2026-12-08 | ETU 1 |
| Modification | [x] | 2026-12-08 | ETU 1 |
| Suppression avec confirmation | [ ] | | |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

L'entité « client » correspond au membre (`utilisateur` avec le rôle `Utilisateur`). Les contrôleurs sont séparés par responsabilité et délèguent l'accès SQL aux modèles PDO; la liste est paginée et les identifiants inexistants renvoient 404. L'inscription et le profil assurent la création et la modification par le membre; le personnel peut consulter, valider ou bloquer un compte, mais il n'existe pas de suppression de membre.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 2026-12-08 | ETU 1 |
| Connexion avec mot de passe haché | [x] | 2026-12-08 | ETU 1 |
| Déconnexion | [x] | 2026-12-08 | ETU 1 |
| Protection des pages selon le rôle | [x] | 2026-12-08 | ETU 1 |
| Contrôle des droits sur chaque route | [x] | 2026-12-08 | ETU 1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Aucun résultat de test manuel de changement d'identifiant n'est consigné dans les commits. Les routes sont regroupées derrière `RoleFilter`; un membre sans le rôle autorisé reçoit un refus d'accès, et les actions d'emprunt vérifient également l'appartenance au membre connecté.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Le CSS utilise une palette bleu marine/bleu (`#17243b`, `#2f75dc`), un fond clair (`#f4f6fb`) et une pile de polices `Inter, Segoe UI, Arial`. Les composants réutilisent des styles communs pour les boutons, formulaires, tableaux et badges; des règles responsive existent pour les écrans sous 900 px et 600 px.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit :** https://github.com/dimanjato/bibliotheque-/commit/0a4516b75f4030fe9ac982195fff00daaa957d50

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-07 | | Initialisation du dépôt, règles de travail, première route Flight, configuration et documentation | Modèle complet, authentification et espaces selon les rôles | Ajustements d'environnement visibles dans les commits, détail non consigné |
| 2026-12-08 | | Base/seed, migrations, authentification, rôles, catalogue, emprunts, espaces membre/bibliothécaire/admin, pagination, documentation et tests unitaires | Tests manuels, tests PHPUnit/PHPStan et maquettes | Les notes d'implémentation signalent l'absence de PHP/Composer dans l'environnement d'intégration |
| 2026-12-11 | | Corrections du cycle d'emprunt et mise à jour des fichiers d'avancement | Vérification intégrée et démonstration finale | PHPUnit non disponible dans l'environnement courant |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | D'après les commits `release` : authentification, rôles, catalogue, administration, emprunts, migrations, pagination et corrections/tests, du 7 au 11 décembre. |
| Membre 2 | D'après les commits `release` : initialisation base/seed, documentation/README, tests et suivi d'avancement, du 7 au 8 décembre. |

---

## Bilan du binôme

**Points réussis :** Le dépôt `release` contient les bases de données et fixtures, l'authentification et les rôles, le catalogue, les espaces membre et bibliothécaire, les emprunts multiples et leurs règles, l'administration, la pagination et des tests unitaires ciblés.

**Difficultés principales du projet :** Les commits montrent plusieurs corrections successives de configuration et du cycle d'emprunt. Des tests manuels et l'exécution de PHPUnit/PHPStan dans l'environnement d'intégration restent à confirmer.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**

**Points à reprendre avec l'enseignant :**
