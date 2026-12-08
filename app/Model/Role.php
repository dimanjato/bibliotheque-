<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Role
{
    /** @var PDO */
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getOrCreateId($nomRole): int
    {
        $statement = $this->db->prepare('SELECT id FROM role WHERE nom = ? LIMIT 1');
        $statement->execute([$nomRole]);
        $idRole = $statement->fetchColumn();

        if ($idRole !== false) {
            return (int) $idRole;
        }

        $statement = $this->db->prepare('INSERT INTO role (nom) VALUES (?)');
        $statement->execute([$nomRole]);

        return (int) $this->db->lastInsertId();
    }

    public function getIdByName($nomRole): ?int
    {
        $statement = $this->db->prepare('SELECT id FROM role WHERE nom = ? LIMIT 1');
        $statement->execute([$nomRole]);
        $idRole = $statement->fetchColumn();

        return $idRole === false ? null : (int) $idRole;
    }

    public function countUsersByName($nomRole): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM utilisateur u INNER JOIN role r ON r.id = u.id_role WHERE r.nom = ?'
        );
        $statement->execute([$nomRole]);

        return (int) $statement->fetchColumn();
    }

    public function getUserRoleName($idUtilisateur): ?string
    {
        $statement = $this->db->prepare(
            'SELECT r.nom FROM utilisateur u INNER JOIN role r ON r.id = u.id_role WHERE u.id = ? LIMIT 1'
        );
        $statement->execute([$idUtilisateur]);
        $nom = $statement->fetchColumn();

        return $nom === false ? null : (string) $nom;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getStaffAccounts(): array
    {
        $statement = $this->db->prepare(
            "SELECT u.id, u.nom, u.email, u.statut, u.date_inscription, r.nom AS role_nom
             FROM utilisateur u INNER JOIN role r ON r.id = u.id_role
             WHERE r.nom IN ('Bibliothecaire', 'Administrateur')
             ORDER BY r.nom ASC, u.nom ASC"
        );
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
