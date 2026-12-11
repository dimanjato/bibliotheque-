# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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
| Contexte choisi (gargote, papeterie, autre) | Bibliothèque |
| Nom du projet | Bibli |
| Adresse du dépôt Git | https://github.com/dimanjato/bibliotheque-.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Le projet est une bibliothèque : il n'a pas de prix ni de total de commande. Le tri côté serveur et la suppression logique ne sont pas implémentés. Les scripts sont `database/base.sql` et `database/seed.php`, pas `schema.sql` et `seed.sql`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | En cours | |
| 2 | Vérification de l'adresse e-mail | À faire | |
| 3 | Journal des actions sensibles | À faire | |
| 4 | Historique des changements de statut des commandes | À faire | |
| 5 | Tests de sécurité de la partie 1 | À faire | |
| 6 | Jalon de la partie 1 | À faire | |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-08 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-08 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [ ] | | |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-08 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-08 | ETU 1 |
| Message identique que le compte existe ou non | [ ] | | |
| Limite du nombre de demandes par adresse ou par période | [ ] | | |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 3 minutes (180 secondes); la raison précise de cette durée n'est pas documentée.
- Jeton stocké en clair ou haché, avec la raison : Code à six chiffres stocké en clair dans `auth_token`; le code ne documente pas de justification pour ce choix.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : Aucun e-mail ni lien n'est envoyé; le code est affiché à l'écran pour la démonstration.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le délai d'expiration réduit la période pendant laquelle un code intercepté peut être utilisé.
L'usage unique empêche de réutiliser le code après un changement de mot de passe.
Après la réinitialisation, le code est supprimé; une nouvelle demande invalide aussi le précédent.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ ] | | |
| Lien de vérification envoyé à l'inscription | [ ] | | |
| Renvoi possible du lien | [ ] | | |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | | |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | | |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | | |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

La vérification d'adresse e-mail n'est pas implémentée, donc aucune règle d'accès liée à une adresse vérifiée n'est définie. Actuellement, l'éligibilité aux emprunts dépend du statut du compte, validé par un bibliothécaire; une adresse modifiée dans le profil est enregistrée directement après validation du format et de l'unicité.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ ] | | |
| Connexions échouées enregistrées | [ ] | | |
| Suppressions (logiques et définitives) enregistrées | [ ] | | |
| Changements de rôle enregistrés | [ ] | | |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | | |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | | |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | | |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| | |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | | |
| Enregistrement automatique à chaque changement de statut | [ ] | | |
| Affichage chronologique dans le détail d'une commande | [ ] | | |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-08 | ETU 1 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| en_attente | en_cours | Bibliothécaire (validation) |
| en_attente ou en_cours | annule | Membre propriétaire ou bibliothécaire |
| en_cours | rendu (chaque livre; l'emprunt est clos quand tous sont rendus) | Bibliothécaire |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | |
| Jeton de réinitialisation déjà utilisé | Refusé | |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | |
| Plusieurs demandes rapprochées | Limite appliquée | |
| Accès au journal avec un compte non administrateur | Refus (403) | |
| Changement de statut non autorisé par un utilisateur | Refus | |

**Autres tests réalisés :**

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** https://github.com/dimanjato/bibliotheque-/commit/9e706e3daf2d8be53628fce839a640c276fcdafa

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Mot de passe oublié / statuts d'emprunt | Copilot (IA) | Compléter ce suivi selon les fonctions de sécurité du dépôt et les commits `release` | Contrôle du contrôleur et du modèle de jetons, recherche des fonctions d'e-mail/audit/historique; tests non exécutés | Suivi renseigné; aucune modification de code applicatif |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**



---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-08 | | Ajout du flux de mot de passe oublié avec code temporaire et premières transitions d'emprunt | Vérification e-mail, journal d'audit, historique de statuts et tests de sécurité | Aucun service d'envoi d'e-mail |
| 2026-12-11 | | Corrections du cycle de statut des emprunts et tests unitaires associés | Exécuter les tests et réaliser les essais manuels de sécurité | PHPUnit indisponible dans l'environnement d'intégration |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | D'après les commits `release` : flux de réinitialisation du mot de passe, jetons temporaires, gestion des rôles et transitions d'emprunt. |
| Membre 2 (ETU 2) | |

---

## Bilan de la partie 1

**Points réussis :** Le flux de réinitialisation accepte un code aléatoire à six chiffres, limité à trois minutes et supprimé après utilisation. Les transitions d'emprunt sont contrôlées côté serveur.

**Difficultés principales :** Aucun envoi réel d'e-mail ni limitation de demandes n'est implémenté. Le message affiché diffère selon que le compte existe ou non; la vérification d'adresse, le journal d'audit, l'historique des statuts et les essais de sécurité restent à réaliser.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :**

**Points à reprendre avec l'enseignant :**
