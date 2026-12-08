<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Auteur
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
        $statement = $this->db->prepare('SELECT id, nom, prenom FROM auteur ORDER BY nom ASC, prenom ASC');
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($nom, $prenom): ?int
    {
        $nom = trim($nom);
        $prenom = trim($prenom);

        if ($nom === '') {
            return null;
        }

        $statement = $this->db->prepare('INSERT INTO auteur (nom, prenom) VALUES (?, ?)');
        $statement->execute([$nom, $prenom === '' ? null : $prenom]);

        return (int) $this->db->lastInsertId();
    }
}
