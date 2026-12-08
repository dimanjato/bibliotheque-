<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Editeur
{
    /** @var PDO */
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getAll(): array
    {
        $statement = $this->db->prepare('SELECT id, nom FROM editeur ORDER BY nom ASC');
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($nom): ?int
    {
        $nom = trim($nom);

        if ($nom === '') {
            return null;
        }

        $statement = $this->db->prepare('SELECT id FROM editeur WHERE LOWER(nom) = LOWER(?)');
        $statement->execute([$nom]);

        if ($statement->fetchColumn() !== false) {
            return null;
        }

        $statement = $this->db->prepare('INSERT INTO editeur (nom) VALUES (?)');
        $statement->execute([$nom]);

        return (int) $this->db->lastInsertId();
    }
}
