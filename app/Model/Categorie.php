<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Categorie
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
        $statement = $this->db->prepare('SELECT id, nom FROM categorie ORDER BY nom ASC');
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($nomCategorie): bool
    {
        $nom = trim($nomCategorie);
        if ($nom === '' || $this->nameExists($nom)) {
            return false;
        }

        return $this->execute('INSERT INTO categorie (nom) VALUES (?)', [$nom]);
    }

    public function update($idCategorie, $nomCategorie): bool
    {
        $nom = trim($nomCategorie);
        if ($nom === '' || !$this->idExists($idCategorie) || $this->nameExists($nom, $idCategorie)) {
            return false;
        }

        return $this->execute('UPDATE categorie SET nom = ? WHERE id = ?', [$nom, $idCategorie]);
    }

    public function delete($idCategorie): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM genre WHERE id_categorie = ?');
        $statement->execute([$idCategorie]);
        if ((int) $statement->fetchColumn() > 0) {
            return false;
        }

        $statement = $this->db->prepare('DELETE FROM categorie WHERE id = ?');
        $statement->execute([$idCategorie]);

        return $statement->rowCount() === 1;
    }

    private function idExists($id): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM categorie WHERE id = ?');
        $statement->execute([$id]);

        return (int) $statement->fetchColumn() > 0;
    }

    private function nameExists($name, $excludedId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM categorie WHERE nom = ?';
        $params = [$name];
        if ($excludedId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludedId;
        }

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    private function execute($sql, $params): bool
    {
        $statement = $this->db->prepare($sql);

        return $statement->execute($params);
    }
}
