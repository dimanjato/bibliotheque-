<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class AuthToken
{
    public const LIFETIME_SECONDS = 180;

    /** @var PDO */
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function create($idUtilisateur): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiry = date('Y-m-d H:i:s', time() + self::LIFETIME_SECONDS);
        $created = date('Y-m-d H:i:s');

        $this->deleteByUser($idUtilisateur);
        $this->deleteExpired();

        $statement = $this->db->prepare(
            'INSERT INTO auth_token (id_utilisateur, code, expire_le, cree_le) VALUES (?, ?, ?, ?)'
        );
        $statement->execute([$idUtilisateur, $code, $expiry, $created]);

        return $code;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getValid($idUtilisateur, $code): ?array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM auth_token WHERE id_utilisateur = ? AND code = ? AND expire_le >= ? LIMIT 1'
        );
        $statement->execute([$idUtilisateur, $code, date('Y-m-d H:i:s')]);
        $token = $statement->fetch(PDO::FETCH_ASSOC);

        return $token === false ? null : $token;
    }

    public function deleteByUser($idUtilisateur): void
    {
        $statement = $this->db->prepare('DELETE FROM auth_token WHERE id_utilisateur = ?');
        $statement->execute([$idUtilisateur]);
    }

    public function deleteExpired(): void
    {
        $statement = $this->db->prepare('DELETE FROM auth_token WHERE expire_le < ?');
        $statement->execute([date('Y-m-d H:i:s')]);
    }
}
