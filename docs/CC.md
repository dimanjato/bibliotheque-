# Cahier des Charges : Application de Gestion de Bibliothèque

---

## 1. Présentation du projet

### 1.1 Objectif

Concevoir et développer une application web de gestion de bibliothèque permettant de digitaliser le catalogue d'ouvrages, d'automatiser le suivi des emprunts et des retours, et d'offrir aux lecteurs un accès en ligne à leurs dossiers et aux livres disponibles.

### 1.2 Utilisateurs cibles (Rôles)

L'application distingue quatre niveaux d'accès :

* **Visiteur** : Internaute non authentifié consultant l'offre publique.
* **Utilisateur (Membre / Lecteur)** : Adhérent inscrit pouvant emprunter des ouvrages et gérer son espace personnel.
* **Bibliothécaire** : Personnel gérant le catalogue, les mouvements physiques (prêts/retours) et le suivi des adhérents.
* **Administrateur** : Gestionnaire système configurant les règles métier, les accès staff et pilotant l'activité via les statistiques.

---

## 2. Spécifications fonctionnelles

### 2.1 Espace Visiteur (Public)

| ID | Fonctionnalité | Description détaillée |
| --- | --- | --- |
| **VIS-01** | Consultation du catalogue | Affichage de la liste des livres avec barre de recherche (titre, auteur) et filtres basiques. |
| **VIS-02** | Détails d'un livre | Consultation de la fiche ouvrage : résumé, auteur, catégorie, couverture et disponibilité générale (sans possibilité d'emprunter). |
| **VIS-03** | Informations pratiques | Accès aux horaires d'ouverture, adresse, règlement intérieur et conditions d'adhésion. |
| **VIS-04** | Authentification | Formulaire de création de compte (inscription soumise à validation) et formulaire de connexion. |

### 2.2 Espace Utilisateur (Membre / Lecteur)

| ID | Fonctionnalité | Description détaillée |
| --- | --- | --- |
| **UTI-01** | Recherche avancée catalogue | Liste des livres avec filtres combinables : catégorie, auteur et disponibilité immédiate. |
| **UTI-02** | Fiche détaillée livre | Affichage complet incluant le résumé, les avis lecteurs et la localisation précise en rayon. |
| **UTI-03** | Emprunt d'un livre | Demande d'emprunt d'un exemplaire disponible (sous réserve de quota non atteint et d'absence de blocage). |
| **UTI-04** | Suivi des emprunts | Visualisation des emprunts en cours (avec date d'échéance) et de l'historique complet des lectures. |
| **UTI-05** | Prolongation d'emprunt | Demande de renouvellement d'un emprunt en cours avant sa date d'échéance (selon les règles configurées). |
| **UTI-06** | Liste de souhaits | Ajout et suppression de livres dans une liste de favoris personnelle. |
| **UTI-07** | Gestion du profil | Modification des informations personnelles et consultation de l'historique des amendes et pénalités. |

### 2.3 Espace Bibliothécaire

| ID | Fonctionnalité | Description détaillée |
| --- | --- | --- |
| **BIB-01** | Inventaire et états des livres | Visualisation des exemplaires avec suivi de leur état physique (*neuf, bon état, abîmé, perdu, en réparation*). |
| **BIB-02** | Gestion du catalogue | Ajout, modification et suppression de fiches livres et de leurs exemplaires associés. |
| **BIB-03** | Suivi global des emprunts | Consultation de l'ensemble des emprunts avec filtre spécifique pour identifier les retards. |
| **BIB-04** | Validation d'emprunt | Confirmation du retrait physique sur place (scan ou validation manuelle) faisant passer l'emprunt en cours. |
| **BIB-05** | Gestion des retours | Enregistrement du rendu d'un livre, contrôle de son état physique et calcul automatique des pénalités de retard. |
| **BIB-06** | Administration des emprunts | Annulation, clôture ou régularisation manuelle d'un dossier d'emprunt. |
| **BIB-07** | Gestion des membres | Validation des nouvelles inscriptions, consultation du dossier lecteur et blocage/déblocage du compte en cas de litige. |

### 2.4 Espace Administrateur

| ID | Fonctionnalité | Description détaillée |
| --- | --- | --- |
| **ADM-01** | Gestion des comptes staff | Création, modification et suppression des comptes Bibliothécaires et Administrateurs, attribution des rôles. |
| **ADM-02** | Configuration des règles métier | Paramétrage global : durée maximale d'emprunt, quota de livres par lecteur, nombre de prolongations autorisées, tarif des pénalités de retard. |
| **ADM-03** | Tableau de bord statistique | Indicateurs clés : palmarès des livres les plus empruntés, taux de retard, fréquentation et état global de l'inventaire. |
| **ADM-04** | Structuration du fonds | Création et gestion des catégories, genres littéraires et emplacements physiques (rayons/étagères). |

---

## 3. Règles de gestion métier

1. **Éligibilité à l'emprunt** : Un utilisateur ne peut emprunter que si son compte est validé par un bibliothécaire, non bloqué pour litige, et s'il n'a pas atteint le plafond simultané d'emprunts défini par l'administrateur.
2. **Disponibilité des exemplaires** : Un titre peut posséder plusieurs exemplaires physiques. Seuls les exemplaires dans l'état *neuf* ou *bon état* et non empruntés sont éligibles au prêt.
3. **Calcul des retards** : Tout livre rendu après sa date d'échéance génère automatiquement une pénalité calculée selon le barème fixé dans la configuration administrateur.
4. **Conditions de prolongation** : Un emprunt ne peut être prolongé s'il est déjà en retard ou si le nombre maximal de renouvellements est atteint.

---

## 4. Contraintes techniques et qualité

* **Architecture** : Application web structurée autour du micro-framework **Flight PHP** (routage, contrôleurs et rendu des vues).
* **Sécurité** : Contrôle d'accès strict par rôle (RBAC) sur chaque route, hachage sécurisé des mots de passe et protection contre les failles courantes (XSS, injections SQL).
* **Conventions de développement** :
* Nommage des fonctions en camelCase associant l'action en anglais et l'entité (ex. `getLivresById`, `updateAuteur`).
* Variables explicites sans aucune abréviation.
* Documentation systématique des blocs contenant de la logique métier.


* **Gestion de version (Git)** : Branches individuelles par développeur fusionnées dans une branche `release` pour validation, puis intégration dans `main` une fois validée.

---

## 5. Livrables attendus

* Code source complet hébergé sur le dépôt Git (branche `main` à jour).
* Script SQL de création de la base de données et jeu de données de test (fixtures incluant les 4 rôles et un échantillon de livres).
* Documentation technique d'installation et de déploiement.