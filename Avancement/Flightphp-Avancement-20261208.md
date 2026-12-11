# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Tsilavo RATSIMA |
| ETU 1 (numéro étudiant du membre 1) | 3905 |
| Membre 2 (user git) | Finaritra Daniellah MANJATONIELA |
| ETU 2 (numéro étudiant du membre 2) | 3896 |
| Contexte choisi (gargote, papeterie, autre) | bibliotheque |
| Nom du projet | bibliotheque |
| Adresse du dépôt Git | https://github.com/dimanjato/bibliotheque-.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [ ] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [ ] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Pas de CRUD complet des membres

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 20261208 |
| 2 | Commandes et lignes de commande | En cours | |
| 3 | Tri, recherche et filtres | Terminé | 20261208 |
| 4 | Formulaires complets | Terminé | 20261208 |
| 5 | Suppression logique et suppression définitive | À faire | |
| 6 | Tableau de bord | Terminé | 20261208 |
| 7 | Profil et paramètres | En cours | |
| 8 | Navigation et retours à l'utilisateur | En cours | |
| 9 | Design finalisé | En cours | |
| 10 | Jalon final et démonstration | À faire | |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 20261208 | Les deux |
| Liste des produits avec leur catégorie | [x] | 20261208 | ETU 1 |
| Détail d'un produit | [x] | 20261208 | ETU 1 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 20261208 | ETU 1 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 20261208 | ETU 1 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

`livre` = produit, `categorie` et `genre` : classement, et `rayon` pour l'emplacement. Les clés étrangères : livres -> auteurs, genres, éditeurs et rayons

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 20261208 | ETU 1 |
| Création d'une commande avec plusieurs lignes | [x] | 20261208 | ETU 1 |
| Prix unitaire copié dans la ligne (`unit_price`) | [ ] | | |
| Total de la commande recalculé à chaque modification des lignes | [ ] | | |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 20261208 | ETU 1 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 20261208 | ETU 1 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 20261208 | ETU 1 |
| Annulation d'une commande par le gestionnaire | [x] | 20261208 | ETU 1 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Dans la bibliothèque, il n'y a pas de prix de vente ni de total de commande : une demande peut regrouper plusieurs livres.
Chaque livre est enregistré dans `emprunt_livre`; les exemplaires sont réservés dans une transaction et l'opération est annulée si une copie n'est plus disponible.
À la validation, la date d'échéance est calculée selon la durée configurée; une pénalité éventuelle dépend des jours de retard et du tarif journalier.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Le contrôleur vérifie que l'emprunt appartient au membre avant une prolongation ou une annulation. Le dépôt ne consigne pas de test HTTP manuel où un membre tente d'ouvrir ou modifier l'emprunt d'un autre.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [ ] | | |
| Recherche textuelle | [x] | 20261208 | ETU 1 |
| Filtres (statut, date, catégorie) | [ ] | | |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [ ] | | |
| Message clair quand aucun résultat ne correspond | [x] | 20261208 | ETU 1 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

La page catalogue lit `recherche`, `idGenre`, `idAuteur` et `disponibilite` dans l'URL.
Le contrôleur transmet ces critères au modèle, qui construit la requête avec paramètres SQL préparés.
La pagination conserve les critères dans les liens; la recherche est immédiate et aucun tri sélectionnable ni filtre par date n'est attesté.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :**

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [ ] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | Nom requis; e-mail valide et unique; mot de passe et confirmation requis | Erreurs affichées près des champs |
| Profil | Nom/e-mail requis; e-mail valide et unique; ancien mot de passe vérifié; nouveau mot de passe d'au moins 6 caractères et confirmation identique | Erreurs affichées près des champs |
| Livre | Titre, auteur et genre requis; année de publication non future | Erreurs affichées près des champs |
| Demande d'emprunt | Compte actif, règlement accepté, panier non vide, quota respecté et exemplaires disponibles | Message d'erreur ou de succès après soumission |

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` présent sur les entités concernées
- [ ] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [ ] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La suppression d'un livre est définitive : elle est refusée si le livre a des emprunts; sinon favoris, avis et exemplaires sont supprimés dans une transaction avant le livre. Il n'y a pas de `deleted_at`, et la gestion du catalogue est accessible au bibliothécaire ainsi qu'à l'administrateur.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ ] | | |
| Chiffre d'affaires | [ ] | | |
| Commandes en attente | [x] | 20261208 | ETU 1 |
| Choix de la période | [ ] | | |
| Graphique d'évolution adapté à la donnée | [ ] | | |
| Totaux identiques à ceux des listes | [ ] | | |

**Type de graphique choisi et justification :**

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT l.id, l.titre, a.nom AS auteur_nom, a.prenom AS auteur_prenom,
       COUNT(el.id) AS nombre_emprunts
FROM livre l
INNER JOIN auteur a ON a.id = l.id_auteur
LEFT JOIN emprunt_livre el ON el.id_livre = l.id AND el.statut <> 'annule'
GROUP BY l.id, l.titre, a.nom, a.prenom
HAVING COUNT(el.id) > 0
ORDER BY nombre_emprunts DESC, l.titre ASC
LIMIT ?;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Aucun résultat de test dédié n'est consigné. Le contrôleur ne lit que le nom, l'e-mail, le téléphone et l'adresse pour la mise à jour du profil; il ne traite pas de champ rôle.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :**

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : )
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**



---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** https://github.com/dimanjato/bibliotheque-/commit/0a4516b75f4030fe9ac982195fff00daaa957d50

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Schéma SQL et suivi | Copilot (IA) | Comparer les schémas SQLite, ajouter les tables absentes et compléter le suivi selon la branche `release` | Historique Git `release`, vérification des 13 tables créées et de leur suppression préalable; PHPUnit indisponible | Ajout des cinq tables manquantes avec leurs `DROP`; compte rendu documenté selon les commits |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**



**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**



---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-07 | | Initialisation du projet, règles et base de données | Parcours fonctionnels et validation manuelle | |
| 2026-12-08 | | Authentification, espaces membre/bibliothécaire/admin, catalogue, emprunts, migrations, pagination et tests | Tests manuels, accessibilité et démonstration | PHP/Composer indisponibles pour exécuter PHPUnit |
| 2026-12-11 | | Corrections du cycle d'emprunt et mise à jour du suivi | Vérification intégrée et jalon final | PHPUnit absent de l'environnement |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | D'après les commits `release` : authentification, rôles, catalogue, administration, emprunts, migrations, pagination et corrections/tests, du 7 au 11 décembre. |
| Membre 2 (ETU 2) | D'après les commits `release` : initialisation base/seed, documentation/README, tests et suivi d'avancement, du 7 au 8 décembre. |

---

## Bilan du binôme

**Points réussis :** Le dépôt `release` contient les parcours d'authentification et par rôle, le catalogue, les espaces membre et bibliothécaire, la gestion des emprunts multiples, les pénalités, les tableaux de bord et des tests unitaires ciblés.

**Difficultés principales du projet :** Les tests PHPUnit et les parcours manuels ne sont pas attestés comme exécutés dans cet environnement; PHP/Composer ne sont pas disponibles ici. Le suivi fourni mélange aussi des termes de vente (prix, chiffre d'affaires) avec le domaine bibliothèque.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**

**Points à reprendre avec l'enseignant :**
