<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

/**
 * Modele de la table `avis`: notes et commentaires des membres sur les livres.
 */
class Avis
{
    /** @var PDO */
    private $connexionBaseDonnees;

    public function __construct($connexionBaseDonnees)
    {
        $this->connexionBaseDonnees = $connexionBaseDonnees;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getAvisByLivre($idLivre): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT a.*, u.nom AS utilisateur_nom
             FROM avis a
             INNER JOIN utilisateur u ON u.id = a.id_utilisateur
             WHERE a.id_livre = ?
             ORDER BY a.cree_le DESC'
        );
        $requetePreparee->execute([$idLivre]);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMoyenneNoteByLivre($idLivre): ?float
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT AVG(note) FROM avis WHERE id_livre = ?'
        );
        $requetePreparee->execute([$idLivre]);
        $moyenne = $requetePreparee->fetchColumn();

        return $moyenne === false || $moyenne === null ? null : (float) $moyenne;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getAvisByUtilisateurAndLivre($idUtilisateur, $idLivre): ?array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT * FROM avis WHERE id_utilisateur = ? AND id_livre = ? LIMIT 1'
        );
        $requetePreparee->execute([$idUtilisateur, $idLivre]);
        $avis = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        return $avis === false ? null : $avis;
    }

    public function createOrUpdateAvis($idLivre, $idUtilisateur, $note, $commentaire): bool
    {
        $avisExistant = $this->getAvisByUtilisateurAndLivre($idUtilisateur, $idLivre);

        if ($avisExistant !== null) {
            $requeteMiseAJour = $this->connexionBaseDonnees->prepare(
                'UPDATE avis SET note = ?, commentaire = ?, cree_le = ? WHERE id = ?'
            );

            return $requeteMiseAJour->execute([
                $note,
                $commentaire,
                date('Y-m-d H:i:s'),
                (int) $avisExistant['id'],
            ]);
        }

        $requeteInsertion = $this->connexionBaseDonnees->prepare(
            'INSERT INTO avis (id_livre, id_utilisateur, note, commentaire, cree_le)
             VALUES (?, ?, ?, ?, ?)'
        );

        return $requeteInsertion->execute([
            $idLivre,
            $idUtilisateur,
            $note,
            $commentaire,
            date('Y-m-d H:i:s'),
        ]);
    }

    public function deleteByLivre($idLivre): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare('DELETE FROM avis WHERE id_livre = ?');

        return $requetePreparee->execute([$idLivre]);
    }
}
