# Implementation — Module authentification

Fonctionnalites: **inscription**, **connexion**, **reinitialisation du mot de passe**.

## 1. Base de donnees

Table existante utilisee: `utilisateur` (`nom`, `email`, `pwd_hash`, `id_role`).

Nouvelle table ajoutee par migration (SQLite et MySQL):

- `auth_token` : `id_utilisateur`, `code`, `expire_le`, `cree_le`.

Migration:

- `migrations/02-20261208-auth-utilisateur.sql` (SQLite)
- `migrations/02-20261208-auth-utilisateur.mysql.sql` (MySQL)

Application classique:

```bash
php runway migrate
```

La migration insere aussi les roles de base (`Visiteur`, `Utilisateur`, `Bibliothecaire`, `Administrateur`) et est idempotente (`CREATE TABLE IF NOT EXISTS`, `INSERT OR IGNORE` / `INSERT IGNORE`).

> Remarque environnement: `php runway migrate` depend de `flight\database\SimplePdo`, qui n'est pas present dans le `vendor/` fourni (la connexion web utilise deja `PdoWrapper`). Pour cette raison la migration a ete appliquee directement a `database/bibliotheque.sqlite` : la table `auth_token` existe et les 4 roles sont presents. Le fichier de migration reste la source de verite.

## 2. Modele — `app/Model/Utilisateur.php`

- `createUtilisateur(...)` : hache le mot de passe avec `password_hash()` puis insere.
- `getUtilisateurByEmail(...)` / `getUtilisateurById(...)` : lecture avec requetes preparees.
- `verifyUtilisateurPassword(...)` : `password_verify()`.
- `updateUtilisateurPassword(...)` : re-hache le nouveau mot de passe.
- `createAuthToken(...)` : genere un **code aleatoire a 6 chiffres** (`random_int`), supprime l'ancien, puis enregistre le nouveau avec expiration **maintenant + 3 minutes** (`AUTH_TOKEN_LIFETIME_SECONDS = 180`).
- `getValidAuthToken(...)` : retourne le jeton uniquement s'il existe et n'est **pas expire**.
- `deleteAuthToken(...)` / `deleteExpiredAuthTokens(...)`.

## 3. Session et securite — `app/Utils/SessionManager.php`

- Demarrage de session avec cookie `HttpOnly` + `SameSite=Lax` (et `Secure` si HTTPS).
- `session_regenerate_id()` apres connexion.
- Messages flash.
- Jeton **CSRF** (`hash_equals`) verifie sur chaque formulaire POST.
- Tous les acces a `$_SESSION` passent par cette classe.

## 4. Controleurs

- `BaseController` : acces au modele, session, CSRF, render commun.
- `InscriptionController` : `showForm` / `register` (nom, email, mot de passe + confirmation, email unique).
- `ConnexionController` : `showForm` / `login` / `logout`.
- `MotDePasseController` : `showForgotForm` / `requestReset` / `resetPassword`.

## 5. Vues (PHP views, `app/views/auth/`)

- `inscription.php`, `connexion.php`, `mot-de-passe-oublie.php`.
- Style repris de `bibliotheque_html` via `public/css/style.css`.
- Toggle mot de passe: `public/js/auth.js` (bouton « Afficher / Masquer »).
- Le script est charge avec le nonce CSP genere par le middleware.

## 6. Routes (`app/config/routes.php`)

| Methode | URL | Action |
|--------|-----|--------|
| GET | `/inscription` | formulaire inscription |
| POST | `/inscription` | creation du compte |
| GET | `/connexion` | formulaire connexion |
| POST | `/connexion` | authentification |
| POST | `/deconnexion` | deconnexion |
| GET | `/mot-de-passe-oublie` | demande de reinitialisation |
| POST | `/mot-de-passe-oublie` | generation du jeton |
| POST | `/reinitialiser-mot-de-passe` | verification du jeton + nouveau mot de passe |

## 7. Verification manuelle

1. Ouvrir `/inscription`, creer un compte.
2. Se connecter sur `/connexion`.
3. Se deconnecter.
4. Aller sur `/mot-de-passe-oublie`, saisir l'email.
5. Recopier le code affiche (voir remarque ci-dessous), choisir un nouveau mot de passe.
6. Se reconnecter avec le nouveau mot de passe.

## 8. Remarques

- Le projet n'a pas de service d'envoi d'email: le code est **affiche a l'ecran** pour la demonstration. En production, il faut l'envoyer par email et ne jamais l'afficher.
- Le jeton est valable **3 minutes**; apres expiration il faut recommencer la demande.
- Les vues utilisent le moteur de vues PHP natif de Flight (le projet n'embarque pas Twig dans `composer.json`) et la connexion `PdoWrapper` deja enregistree comme service `db`.
