<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

/**
 * Modele de la table `utilisateur`.
 *
 * Contient la logique de compte et de mot de passe. Les roles et jetons
 * d'authentification sont geres par leurs modeles dedies.
 */
class Utilisateur
{
    /** Role attribue par defaut a une nouvelle inscription. */
    private const DEFAULT_ROLE_NAME = 'Utilisateur';

    /** @var PDO */
    private $connexionBaseDonnees;

    public function __construct($connexionBaseDonnees)
    {
        $this->connexionBaseDonnees = $connexionBaseDonnees;
    }
    /**
     * Cree un nouvel utilisateur et retourne son identifiant.
     *
     * Le mot de passe est toujours hache avant l'insertion en base.
     */
    public function createUtilisateur($nomUtilisateur, $emailUtilisateur, $motDePasse): int
    {
        $motDePasseHache = password_hash($motDePasse, PASSWORD_DEFAULT);
        $idRole = (new Role($this->connexionBaseDonnees))->getOrCreateId(self::DEFAULT_ROLE_NAME);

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
    public function getUtilisateurByEmail($emailUtilisateur): ?array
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
    public function getUtilisateurById($idUtilisateur): ?array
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
    public function verifyUtilisateurPassword($utilisateur, $motDePasse): bool
    {
        return password_verify($motDePasse, (string) $utilisateur['pwd_hash']);
    }

    /**
     * Remplace le mot de passe par un nouveau (deja hache).
     */
    public function updateUtilisateurPassword($idUtilisateur, $motDePasse): bool
    {
        $motDePasseHache = password_hash($motDePasse, PASSWORD_DEFAULT);

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE utilisateur SET pwd_hash = ? WHERE id = ?'
        );

        return $requetePreparee->execute([$motDePasseHache, $idUtilisateur]);
    }

    /**
     * Retourne les membres, avec recherche et filtre de statut.
     *
     * @return array<int,array<string,mixed>>
     */
    public function getUtilisateurs($recherche = '', $statut = ''): array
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
        $idUtilisateur,
        $nomUtilisateur,
        $emailUtilisateur,
        $telephone,
        $adresse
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
    public function updateUtilisateurStatut($idUtilisateur, $statut, $motifBlocage = ''): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE utilisateur SET statut = ?, motif_blocage = ? WHERE id = ?'
        );

        return $requetePreparee->execute([$statut, $motifBlocage, $idUtilisateur]);
    }

    /**
     * Compte les membres, eventuellement pour un statut donne.
     */
    public function countUtilisateurs($statut = ''): int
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

}
