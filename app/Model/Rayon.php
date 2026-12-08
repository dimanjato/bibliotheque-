<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Rayon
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
        $statement = $this->db->prepare('SELECT id, nom FROM rayon ORDER BY nom ASC');
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($nomRayon): bool
    {
        $nom = trim($nomRayon);
        if ($nom === '' || $this->nameExists($nom)) {
            return false;
        }

        return $this->execute('INSERT INTO rayon (nom) VALUES (?)', [$nom]);
    }

    public function update($idRayon, $nomRayon): bool
    {
        $nom = trim($nomRayon);
        if ($nom === '' || !$this->idExists($idRayon) || $this->nameExists($nom, $idRayon)) {
            return false;
        }

        return $this->execute('UPDATE rayon SET nom = ? WHERE id = ?', [$nom, $idRayon]);
    }

    public function delete($idRayon): bool
    {
        $statement = $this->db->prepare('SELECT nom FROM rayon WHERE id = ? LIMIT 1');
        $statement->execute([$idRayon]);
        $rayon = $statement->fetch(PDO::FETCH_ASSOC);
        if ($rayon === false) {
            return false;
        }

        $statement = $this->db->prepare('SELECT COUNT(*) FROM livre WHERE id_rayon = ? OR rayon = ?');
        $statement->execute([$idRayon, $rayon['nom']]);
        if ((int) $statement->fetchColumn() > 0) {
            return false;
        }

        $statement = $this->db->prepare('DELETE FROM rayon WHERE id = ?');
        $statement->execute([$idRayon]);

        return $statement->rowCount() === 1;
    }

    public function getOrCreateId($nomRayon): ?int
    {
        $nom = trim($nomRayon);
        if ($nom === '') {
            return null;
        }

        $statement = $this->db->prepare('SELECT id FROM rayon WHERE nom = ? LIMIT 1');
        $statement->execute([$nom]);
        $existingId = $statement->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        $this->execute('INSERT INTO rayon (nom) VALUES (?)', [$nom]);

        return (int) $this->db->lastInsertId();
    }

    private function idExists($id): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM rayon WHERE id = ?');
        $statement->execute([$id]);

        return (int) $statement->fetchColumn() > 0;
    }

    private function nameExists($name, $excludedId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM rayon WHERE nom = ?';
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
