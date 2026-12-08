<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Genre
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
        $statement = $this->db->prepare(
            'SELECT g.id, g.nom, g.id_categorie, c.nom AS categorie_nom
             FROM genre g LEFT JOIN categorie c ON c.id = g.id_categorie
             ORDER BY c.nom ASC, g.nom ASC'
        );
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($nomGenre, $idCategorie): bool
    {
        $nom = trim($nomGenre);
        if ($nom === '' || !$this->categoryExists($idCategorie) || $this->nameExists($nom)) {
            return false;
        }

        return $this->execute('INSERT INTO genre (nom, id_categorie) VALUES (?, ?)', [$nom, $idCategorie]);
    }

    public function update($idGenre, $nomGenre, $idCategorie): bool
    {
        $nom = trim($nomGenre);
        if (
            $nom === ''
            || !$this->idExists($idGenre)
            || !$this->categoryExists($idCategorie)
            || $this->nameExists($nom, $idGenre)
        ) {
            return false;
        }

        return $this->execute(
            'UPDATE genre SET nom = ?, id_categorie = ? WHERE id = ?',
            [$nom, $idCategorie, $idGenre]
        );
    }

    public function delete($idGenre): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM livre WHERE id_genre = ?');
        $statement->execute([$idGenre]);
        if ((int) $statement->fetchColumn() > 0) {
            return false;
        }

        $statement = $this->db->prepare('DELETE FROM genre WHERE id = ?');
        $statement->execute([$idGenre]);

        return $statement->rowCount() === 1;
    }

    private function idExists($id): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM genre WHERE id = ?');
        $statement->execute([$id]);

        return (int) $statement->fetchColumn() > 0;
    }

    private function categoryExists($id): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM categorie WHERE id = ?');
        $statement->execute([$id]);

        return (int) $statement->fetchColumn() > 0;
    }

    private function nameExists($name, $excludedId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM genre WHERE nom = ?';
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
