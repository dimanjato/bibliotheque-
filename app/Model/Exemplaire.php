<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Exemplaire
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
    public function getByLivre($idLivre): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM exemplaire WHERE id_livre = ? ORDER BY code_inventaire ASC'
        );
        $statement->execute([$idLivre]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getById($idExemplaire): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM exemplaire WHERE id = ? LIMIT 1');
        $statement->execute([$idExemplaire]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getAvailableByLivre($idLivre): ?array
    {
        $statement = $this->db->prepare(
            "SELECT * FROM exemplaire
             WHERE id_livre = ? AND disponible = 1 AND etat IN ('neuf', 'bon_etat')
             ORDER BY id ASC LIMIT 1"
        );
        $statement->execute([$idLivre]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function hasStateByLivre($idLivre, $etat): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM exemplaire WHERE id_livre = ? AND etat = ?'
        );
        $statement->execute([$idLivre, $etat]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function countAll(): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM exemplaire');
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function countAvailable(): int
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*) FROM exemplaire WHERE disponible = 1 AND etat IN ('neuf', 'bon_etat')"
        );
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * @return array{reserves:int,en_cours:int}
     */
    public function getReservationStatsByLivre($idLivre): array
    {
        $statement = $this->db->prepare(
            "SELECT
                SUM(CASE WHEN el.statut = 'en_attente' THEN 1 ELSE 0 END) AS reserves,
                SUM(CASE WHEN el.statut = 'en_cours' THEN 1 ELSE 0 END) AS en_cours
             FROM emprunt_livre el
             WHERE el.id_livre = ?"
        );
        $statement->execute([$idLivre]);
        $stats = $statement->fetch(PDO::FETCH_ASSOC);

        return [
            'reserves' => (int) ($stats['reserves'] ?? 0),
            'en_cours' => (int) ($stats['en_cours'] ?? 0),
        ];
    }

    public function create($idLivre, $codeInventaire, $etat): bool
    {
        $disponible = in_array($etat, ['neuf', 'bon_etat'], true) ? 1 : 0;
        $statement = $this->db->prepare(
            'INSERT INTO exemplaire (id_livre, code_inventaire, etat, disponible, cree_le)
             VALUES (?, ?, ?, ?, ?)'
        );

        return $statement->execute([$idLivre, $codeInventaire, $etat, $disponible, date('Y-m-d H:i:s')]);
    }

    public function createInitialForLivre($idLivre): bool
    {
        $prefixeCode = 'AUTO-' . $idLivre;
        $codeInventaire = $prefixeCode;
        $suffixe = 1;

        while ($this->codeInventaireExists($codeInventaire)) {
            $codeInventaire = $prefixeCode . '-' . $suffixe;
            $suffixe++;
        }

        return $this->create($idLivre, $codeInventaire, 'neuf');
    }

    public function update($idExemplaire, $codeInventaire, $etat, $disponible): bool
    {
        $statement = $this->db->prepare(
            'UPDATE exemplaire SET code_inventaire = ?, etat = ?, disponible = ? WHERE id = ?'
        );

        return $statement->execute([$codeInventaire, $etat, $disponible, $idExemplaire]);
    }

    public function reserve($idExemplaire, $idLivre): bool
    {
        $statement = $this->db->prepare(
            "UPDATE exemplaire SET disponible = 0
             WHERE id = ? AND id_livre = ? AND disponible = 1 AND etat IN ('neuf', 'bon_etat')"
        );
        $statement->execute([$idExemplaire, $idLivre]);

        return $statement->rowCount() === 1;
    }

    public function markReturned($idExemplaire, $etat): bool
    {
        $disponible = in_array($etat, ['neuf', 'bon_etat'], true) ? 1 : 0;
        $statement = $this->db->prepare('UPDATE exemplaire SET etat = ?, disponible = ? WHERE id = ?');

        return $statement->execute([$etat, $disponible, $idExemplaire]);
    }

    public function releaseReservation($idExemplaire): bool
    {
        $statement = $this->db->prepare(
            "UPDATE exemplaire SET disponible = 1 WHERE id = ? AND etat IN ('neuf', 'bon_etat')"
        );

        return $statement->execute([$idExemplaire]);
    }

    public function delete($idExemplaire): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM emprunt_livre WHERE id_exemplaire = ?');
        $statement->execute([$idExemplaire]);
        if ((int) $statement->fetchColumn() > 0) {
            return false;
        }

        $statement = $this->db->prepare('DELETE FROM exemplaire WHERE id = ?');
        $statement->execute([$idExemplaire]);

        return $statement->rowCount() === 1;
    }

    public function deleteByLivre($idLivre): bool
    {
        $statement = $this->db->prepare('DELETE FROM exemplaire WHERE id_livre = ?');

        return $statement->execute([$idLivre]);
    }

    private function codeInventaireExists($codeInventaire): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM exemplaire WHERE code_inventaire = ?');
        $statement->execute([$codeInventaire]);

        return (int) $statement->fetchColumn() > 0;
    }
}
