<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

/**
 * Modele de la table `favori`: liste de souhaits personnelle des membres.
 */
class Favori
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
    public function getFavorisByUtilisateur($idUtilisateur): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT l.id, l.titre, l.annee_pub, l.couverture, l.rayon,
                    a.nom AS auteur_nom, a.prenom AS auteur_prenom,
                    g.nom AS genre_nom,
                    CASE WHEN (
                        SELECT COUNT(*) FROM exemplaire ex
                        WHERE ex.id_livre = l.id AND ex.disponible = 1
                          AND ex.etat IN ('neuf', 'bon_etat')
                    ) > 0 THEN 0 ELSE 1 END AS est_emprunte,
                    f.cree_le
             FROM favori f
             INNER JOIN livre l ON l.id = f.id_livre
             INNER JOIN auteur a ON a.id = l.id_auteur
             INNER JOIN genre g ON g.id = l.id_genre
             WHERE f.id_utilisateur = ?
             ORDER BY f.cree_le DESC"
        );
        $requetePreparee->execute([$idUtilisateur]);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isFavori($idUtilisateur, $idLivre): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM favori WHERE id_utilisateur = ? AND id_livre = ?'
        );
        $requetePreparee->execute([$idUtilisateur, $idLivre]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    public function addFavori($idUtilisateur, $idLivre): bool
    {
        if ($this->isFavori($idUtilisateur, $idLivre)) {
            return true;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'INSERT INTO favori (id_utilisateur, id_livre, cree_le) VALUES (?, ?, ?)'
        );

        return $requetePreparee->execute([$idUtilisateur, $idLivre, date('Y-m-d H:i:s')]);
    }

    public function removeFavori($idUtilisateur, $idLivre): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'DELETE FROM favori WHERE id_utilisateur = ? AND id_livre = ?'
        );

        return $requetePreparee->execute([$idUtilisateur, $idLivre]);
    }

    public function countFavorisByUtilisateur($idUtilisateur): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM favori WHERE id_utilisateur = ?'
        );
        $requetePreparee->execute([$idUtilisateur]);

        return (int) $requetePreparee->fetchColumn();
    }

    public function deleteByLivre($idLivre): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare('DELETE FROM favori WHERE id_livre = ?');

        return $requetePreparee->execute([$idLivre]);
    }
}
