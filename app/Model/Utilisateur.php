<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

/**
 * Modele de la table `utilisateur`.
 *
 * Contient la logique metier sensible:
 * - hachage / verification du mot de passe (password_hash / password_verify);
 * - generation du jeton d'authentification aleatoire qui expire en 3 minutes.
 *
 * Le jeton est stocke dans la table `auth_token` (voir migration SQL) pour ne
 * jamais modifier la table `utilisateur` existante.
 */
class Utilisateur
{
    /** Duree de vie du jeton d'authentification: 3 minutes. */
    public const AUTH_TOKEN_LIFETIME_SECONDS = 180;

    /** Role attribue par defaut a une nouvelle inscription. */
    private const DEFAULT_ROLE_NAME = 'Utilisateur';

    /** @var PDO */
    private $connexionBaseDonnees;

    public function __construct(PDO $connexionBaseDonnees)
    {
        $this->connexionBaseDonnees = $connexionBaseDonnees;
    }

    /**
     * Cree un nouvel utilisateur et retourne son identifiant.
     *
     * Le mot de passe est toujours hache avant l'insertion en base.
     */
    public function createUtilisateur(string $nomUtilisateur, string $emailUtilisateur, string $motDePasse): int
    {
        $motDePasseHache = password_hash($motDePasse, PASSWORD_DEFAULT);
        $idRole = $this->getOrCreateRoleId(self::DEFAULT_ROLE_NAME);

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'INSERT INTO utilisateur (nom, email, pwd_hash, id_role, statut, date_inscription)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $requetePreparee->execute([
            $nomUtilisateur,
            $emailUtilisateur,
            $motDePasseHache,
            $idRole,
            'en_attente',
            date('Y-m-d H:i:s'),
        ]);

        return (int) $this->connexionBaseDonnees->lastInsertId();
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getUtilisateurByEmail(string $emailUtilisateur): ?array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT u.*, r.nom AS role_nom FROM utilisateur u
             INNER JOIN role r ON r.id = u.id_role
             WHERE u.email = ? LIMIT 1'
        );
        $requetePreparee->execute([$emailUtilisateur]);
        $utilisateur = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        return $utilisateur === false ? null : $utilisateur;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getUtilisateurById(int $idUtilisateur): ?array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT u.*, r.nom AS role_nom FROM utilisateur u
             INNER JOIN role r ON r.id = u.id_role
             WHERE u.id = ? LIMIT 1'
        );
        $requetePreparee->execute([$idUtilisateur]);
        $utilisateur = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        return $utilisateur === false ? null : $utilisateur;
    }

    /**
     * Verifie le mot de passe saisi contre le hash stocke en base.
     *
     * @param array<string,mixed> $utilisateur
     */
    public function verifyUtilisateurPassword(array $utilisateur, string $motDePasse): bool
    {
        return password_verify($motDePasse, (string) $utilisateur['pwd_hash']);
    }

    /**
     * Remplace le mot de passe par un nouveau (deja hache).
     */
    public function updateUtilisateurPassword(int $idUtilisateur, string $motDePasse): bool
    {
        $motDePasseHache = password_hash($motDePasse, PASSWORD_DEFAULT);

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE utilisateur SET pwd_hash = ? WHERE id = ?'
        );

        return $requetePreparee->execute([$motDePasseHache, $idUtilisateur]);
    }

    /**
     * Genere un code d'authentification aleatoire pour un utilisateur.
     *
     * Le code est un nombre a 6 chiffres. On supprime tout ancien jeton de cet
     * utilisateur avant d'enregistrer le nouveau avec sa date d'expiration
     * (maintenant + 3 minutes).
     */
    public function createAuthToken(int $idUtilisateur): string
    {
        $codeAuth = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $dateExpiration = date('Y-m-d H:i:s', time() + self::AUTH_TOKEN_LIFETIME_SECONDS);
        $dateCreation = date('Y-m-d H:i:s');

        $this->deleteAuthToken($idUtilisateur);
        $this->deleteExpiredAuthTokens();

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'INSERT INTO auth_token (id_utilisateur, code, expire_le, cree_le) VALUES (?, ?, ?, ?)'
        );
        $requetePreparee->execute([$idUtilisateur, $codeAuth, $dateExpiration, $dateCreation]);

        return $codeAuth;
    }

    /**
     * Retourne le jeton seulement s'il existe et n'est pas expire.
     *
     * @return array<string,mixed>|null
     */
    public function getValidAuthToken(int $idUtilisateur, string $codeAuth): ?array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT * FROM auth_token WHERE id_utilisateur = ? AND code = ? AND expire_le >= ? LIMIT 1'
        );
        $requetePreparee->execute([$idUtilisateur, $codeAuth, date('Y-m-d H:i:s')]);
        $authToken = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        return $authToken === false ? null : $authToken;
    }

    public function deleteAuthToken(int $idUtilisateur): void
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'DELETE FROM auth_token WHERE id_utilisateur = ?'
        );
        $requetePreparee->execute([$idUtilisateur]);
    }

    /**
     * Nettoie les jetons perimes pour garder la table propre.
     */
    public function deleteExpiredAuthTokens(): void
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'DELETE FROM auth_token WHERE expire_le < ?'
        );
        $requetePreparee->execute([date('Y-m-d H:i:s')]);
    }

    /**
     * Retourne les membres, avec recherche et filtre de statut.
     *
     * @return array<int,array<string,mixed>>
     */
    public function getUtilisateurs(string $recherche = '', string $statut = ''): array
    {
        $requeteSql = 'SELECT u.*, r.nom AS role_nom FROM utilisateur u
            INNER JOIN role r ON r.id = u.id_role';
        $conditionsSql = [];
        $valeursParametres = [];

        if ($recherche !== '') {
            $conditionsSql[] = '(u.nom LIKE ? OR u.email LIKE ?)';
            $motifRecherche = '%' . $recherche . '%';
            $valeursParametres[] = $motifRecherche;
            $valeursParametres[] = $motifRecherche;
        }

        if ($statut !== '') {
            $conditionsSql[] = 'u.statut = ?';
            $valeursParametres[] = $statut;
        }

        if ($conditionsSql !== []) {
            $requeteSql .= ' WHERE ' . implode(' AND ', $conditionsSql);
        }

        $requeteSql .= ' ORDER BY u.nom ASC';

        $requetePreparee = $this->connexionBaseDonnees->prepare($requeteSql);
        $requetePreparee->execute($valeursParametres);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Met a jour les informations personnelles d'un membre.
     */
    public function updateUtilisateurProfil(
        int $idUtilisateur,
        string $nomUtilisateur,
        string $emailUtilisateur,
        string $telephone,
        string $adresse
    ): bool {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, adresse = ? WHERE id = ?'
        );

        return $requetePreparee->execute([
            $nomUtilisateur,
            $emailUtilisateur,
            $telephone,
            $adresse,
            $idUtilisateur,
        ]);
    }

    /**
     * Change le statut d'un compte: en_attente, actif ou bloque.
     */
    public function updateUtilisateurStatut(int $idUtilisateur, string $statut, string $motifBlocage = ''): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE utilisateur SET statut = ?, motif_blocage = ? WHERE id = ?'
        );

        return $requetePreparee->execute([$statut, $motifBlocage, $idUtilisateur]);
    }

    /**
     * Compte les membres, eventuellement pour un statut donne.
     */
    public function countUtilisateurs(string $statut = ''): int
    {
        $requeteSql = 'SELECT COUNT(*) FROM utilisateur';
        $valeursParametres = [];

        if ($statut !== '') {
            $requeteSql .= ' WHERE statut = ?';
            $valeursParametres[] = $statut;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare($requeteSql);
        $requetePreparee->execute($valeursParametres);

        return (int) $requetePreparee->fetchColumn();
    }

    /**
     * Retourne l'id du role demande, en le creant s'il n'existe pas encore.
     */
    private function getOrCreateRoleId(string $nomRole): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT id FROM role WHERE nom = ? LIMIT 1'
        );
        $requetePreparee->execute([$nomRole]);
        $idRole = $requetePreparee->fetchColumn();

        if ($idRole !== false) {
            return (int) $idRole;
        }

        $requeteInsertion = $this->connexionBaseDonnees->prepare(
            'INSERT INTO role (nom) VALUES (?)'
        );
        $requeteInsertion->execute([$nomRole]);

        return (int) $this->connexionBaseDonnees->lastInsertId();
    }
}
