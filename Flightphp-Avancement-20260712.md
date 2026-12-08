# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | RT1234539 |
| ETU 1 (numéro étudiant du membre 1) | 3905 |
| Membre 2 (nom, prénom) | dimanjato |
| ETU 2 (numéro étudiant du membre 2) | 3896 |
| Contexte choisi (gargote, papeterie, autre) | bibliothèque |
| Nom du projet | Bibli |
| Adresse du dépôt Git | https://github.com/dimanjato/bibliotheque-.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | À faire | … |
| 2 | Environnement installé | À faire | … |
| 3 | Premier « Hello » avec Flight | À faire | … |
| 4 | Cahier des charges lu et note de recherche commencée | À faire | … |
| 5 | Modèle de données et base SQLite | À faire | … |
| 6 | Première entité de bout en bout (clients) | À faire | … |
| 7 | Authentification et rôles | À faire | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Membre 1

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.2)
- [x] Composer installé (version : 2.9.5)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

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

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
| --- | --- | --- | --- | --- |
| Consulter la liste des livres et rechercher | Oui | Oui | Oui | Oui |
| Filtrer les livres (catégorie, auteur, disponibilité) | Basique | Oui | Oui | Oui |
| Consulter les détails d'un livre (résumé, avis, rayon) | Sans avis/rayon | Oui | Oui | Oui |
| Consulter les informations pratiques de la bibliothèque | Oui | Oui | Oui | Oui |
| Créer un compte et se connecter | Oui | Oui | Oui | Oui |
| Emprunter / réserver un livre | Non | Oui | Oui | Non |
| Consulter ses emprunts (en cours, historique) et prolonger | Non | Oui | Non | Non |
| Gérer sa liste de souhaits / favoris | Non | Oui | Non | Non |
| Modifier son profil et voir l'historique des pénalités | Non | Oui | Non | Non |
| Voir la liste des livres avec états physiques | Non | Non | Oui | Oui |
| Ajouter, modifier et supprimer des livres / exemplaires | Non | Non | Oui | Oui |
| Voir tous les emprunts et filtrer par retard | Non | Non | Oui | Oui |
| Valider un emprunt et enregistrer un rendu / retard | Non | Non | Oui | Non |
| Gérer les emprunts et valider / bloquer les membres | Non | Non | Oui | Non |
| Créer, modifier et supprimer des comptes staff / rôles | Non | Non | Non | Oui |
| Configurer les règles (durée, quota, pénalités) | Non | Non | Non | Oui |
| Consulter le tableau de bord et les statistiques | Non | Non | Lecture seule | Oui |
| Gérer les catégories, genres et rayons | Non | Non | Lecture seule | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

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

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| À renseigner | Non renseignée | Création du tableau de bord admin, gestion des comptes staff, des règles, des taxonomies et accès au catalogue; tests PHPUnit ajoutés. | Appliquer les migrations, exécuter PHPUnit/PHPStan et tester les parcours dans le navigateur. | PHP et Composer indisponibles dans l'environnement de travail. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
