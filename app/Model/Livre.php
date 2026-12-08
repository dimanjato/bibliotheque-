<?php

declare(strict_types=1);

namespace App\Model;

use PDO;
use Throwable;

/**
 * Modele de la table `livre` et de ses exemplaires physiques.
 *
 * Fournit le catalogue, les filtres, la fiche detaillee et les operations de
 * gestion utilisees par l'espace bibliothecaire. La disponibilite est calculee
 * a partir des exemplaires (`disponible = 1` et etat neuf ou bon etat).
 */
class Livre
{
    private const SELECT_LIVRE = "SELECT l.id, l.titre, l.annee_pub, l.resume, l.couverture, l.rayon,
            l.id_auteur, l.id_genre, l.id_editeur,
            a.nom AS auteur_nom, a.prenom AS auteur_prenom,
            g.nom AS genre_nom,
            e.nom AS editeur_nom,
            (SELECT COUNT(*) FROM exemplaire ex WHERE ex.id_livre = l.id) AS nombre_exemplaires,
            (SELECT COUNT(*) FROM exemplaire ex
                WHERE ex.id_livre = l.id AND ex.disponible = 1
                  AND ex.etat IN ('neuf', 'bon_etat')) AS nombre_exemplaires_disponibles,
            (SELECT COUNT(*) FROM exemplaire ex WHERE ex.id_livre = l.id AND ex.etat = 'neuf') AS nombre_neuf,
            (SELECT COUNT(*) FROM exemplaire ex WHERE ex.id_livre = l.id AND ex.etat = 'bon_etat') AS nombre_bon_etat,
            (SELECT COUNT(*) FROM exemplaire ex WHERE ex.id_livre = l.id AND ex.etat = 'abime') AS nombre_abime,
            (SELECT COUNT(*) FROM exemplaire ex WHERE ex.id_livre = l.id AND ex.etat = 'perdu') AS nombre_perdu,
            (SELECT COUNT(*) FROM exemplaire ex WHERE ex.id_livre = l.id AND ex.etat = 'en_reparation') AS nombre_en_reparation,
            CASE WHEN (SELECT COUNT(*) FROM exemplaire ex
                WHERE ex.id_livre = l.id AND ex.disponible = 1
                  AND ex.etat IN ('neuf', 'bon_etat')) > 0 THEN 0 ELSE 1 END AS est_emprunte
        FROM livre l
        INNER JOIN auteur a ON a.id = l.id_auteur
        INNER JOIN genre g ON g.id = l.id_genre
        LEFT JOIN editeur e ON e.id = l.id_editeur";

    /** @var PDO */
    private $connexionBaseDonnees;

    public function __construct(PDO $connexionBaseDonnees)
    {
        $this->connexionBaseDonnees = $connexionBaseDonnees;
    }

    /**
     * Retourne les livres avec recherche, genre, auteur, disponibilite et etat.
     *
     * @return array<int,array<string,mixed>>
     */
    public function getLivres(
        string $recherche = '',
        ?int $idGenre = null,
        ?int $idAuteur = null,
        string $disponibilite = '',
        string $etatExemplaire = ''
    ): array {
        $requeteSql = self::SELECT_LIVRE;
        $conditionsSql = [];
        $valeursParametres = [];

        if ($recherche !== '') {
            $conditionsSql[] = '(l.titre LIKE ? OR a.nom LIKE ? OR a.prenom LIKE ?)';
            $motifRecherche = '%' . $recherche . '%';
            $valeursParametres[] = $motifRecherche;
            $valeursParametres[] = $motifRecherche;
            $valeursParametres[] = $motifRecherche;
        }

        if ($idGenre !== null) {
            $conditionsSql[] = 'l.id_genre = ?';
            $valeursParametres[] = $idGenre;
        }

        if ($idAuteur !== null) {
            $conditionsSql[] = 'l.id_auteur = ?';
            $valeursParametres[] = $idAuteur;
        }

        if ($disponibilite === 'disponible') {
            $conditionsSql[] = "(SELECT COUNT(*) FROM exemplaire exd
                WHERE exd.id_livre = l.id AND exd.disponible = 1
                  AND exd.etat IN ('neuf', 'bon_etat')) > 0";
        } elseif ($disponibilite === 'indisponible') {
            $conditionsSql[] = "(SELECT COUNT(*) FROM exemplaire exd
                WHERE exd.id_livre = l.id AND exd.disponible = 1
                  AND exd.etat IN ('neuf', 'bon_etat')) = 0";
        }

        if ($etatExemplaire !== '') {
            $conditionsSql[] = 'EXISTS (SELECT 1 FROM exemplaire exe
                WHERE exe.id_livre = l.id AND exe.etat = ?)';
            $valeursParametres[] = $etatExemplaire;
        }

        if ($conditionsSql !== []) {
            $requeteSql .= ' WHERE ' . implode(' AND ', $conditionsSql);
        }

        $requeteSql .= ' ORDER BY l.titre ASC';

        $requetePreparee = $this->connexionBaseDonnees->prepare($requeteSql);
        $requetePreparee->execute($valeursParametres);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getLivreById(int $idLivre): ?array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            self::SELECT_LIVRE . ' WHERE l.id = ? LIMIT 1'
        );
        $requetePreparee->execute([$idLivre]);
        $livre = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        return $livre === false ? null : $livre;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getGenres(): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT id, nom FROM genre ORDER BY nom ASC'
        );
        $requetePreparee->execute();

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getAuteurs(): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT id, nom, prenom FROM auteur ORDER BY nom ASC, prenom ASC'
        );
        $requetePreparee->execute();

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getEditeurs(): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT id, nom FROM editeur ORDER BY nom ASC'
        );
        $requetePreparee->execute();

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countLivres(): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM livre'
        );
        $requetePreparee->execute();

        return (int) $requetePreparee->fetchColumn();
    }

    public function countExemplaires(): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM exemplaire'
        );
        $requetePreparee->execute();

        return (int) $requetePreparee->fetchColumn();
    }

    public function countExemplairesDisponibles(): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT COUNT(*) FROM exemplaire WHERE disponible = 1 AND etat IN ('neuf', 'bon_etat')"
        );
        $requetePreparee->execute();

        return (int) $requetePreparee->fetchColumn();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getLivresRecents(int $limite): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            self::SELECT_LIVRE . ' ORDER BY l.id DESC LIMIT ?'
        );
        $requetePreparee->bindValue(1, $limite, PDO::PARAM_INT);
        $requetePreparee->execute();

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createLivre(
        string $titre,
        int $idAuteur,
        ?int $anneePublication,
        int $idGenre,
        ?int $idEditeur,
        string $resume,
        string $couverture,
        string $rayon
    ): int {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'INSERT INTO livre (titre, id_auteur, annee_pub, id_genre, id_editeur, resume, couverture, rayon)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $requetePreparee->execute([
            $titre,
            $idAuteur,
            $anneePublication,
            $idGenre,
            $idEditeur,
            $resume,
            $couverture,
            $rayon,
        ]);

        return (int) $this->connexionBaseDonnees->lastInsertId();
    }

    public function updateLivre(
        int $idLivre,
        string $titre,
        int $idAuteur,
        ?int $anneePublication,
        int $idGenre,
        ?int $idEditeur,
        string $resume,
        string $couverture,
        string $rayon
    ): bool {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE livre
             SET titre = ?, id_auteur = ?, annee_pub = ?, id_genre = ?, id_editeur = ?,
                 resume = ?, couverture = ?, rayon = ?
             WHERE id = ?'
        );

        return $requetePreparee->execute([
            $titre,
            $idAuteur,
            $anneePublication,
            $idGenre,
            $idEditeur,
            $resume,
            $couverture,
            $rayon,
            $idLivre,
        ]);
    }

    /**
     * Supprime un livre uniquement s'il n'a aucun emprunt rattache.
     */
    public function deleteLivre(int $idLivre): bool
    {
        $requeteEmprunts = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM emprunt WHERE id_livre = ?'
        );
        $requeteEmprunts->execute([$idLivre]);

        if ((int) $requeteEmprunts->fetchColumn() > 0) {
            return false;
        }

        $this->connexionBaseDonnees->beginTransaction();

        try {
            $this->connexionBaseDonnees->prepare('DELETE FROM favori WHERE id_livre = ?')->execute([$idLivre]);
            $this->connexionBaseDonnees->prepare('DELETE FROM avis WHERE id_livre = ?')->execute([$idLivre]);
            $this->connexionBaseDonnees->prepare('DELETE FROM exemplaire WHERE id_livre = ?')->execute([$idLivre]);
            $this->connexionBaseDonnees->prepare('DELETE FROM livre WHERE id = ?')->execute([$idLivre]);

            $this->connexionBaseDonnees->commit();

            return true;
        } catch (Throwable $exception) {
            $this->connexionBaseDonnees->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getExemplairesByLivre(int $idLivre): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT * FROM exemplaire WHERE id_livre = ? ORDER BY code_inventaire ASC'
        );
        $requetePreparee->execute([$idLivre]);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getExemplaireById(int $idExemplaire): ?array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT * FROM exemplaire WHERE id = ? LIMIT 1'
        );
        $requetePreparee->execute([$idExemplaire]);
        $exemplaire = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        return $exemplaire === false ? null : $exemplaire;
    }

    public function createExemplaire(int $idLivre, string $codeInventaire, string $etat): bool
    {
        $disponible = in_array($etat, ['neuf', 'bon_etat'], true) ? 1 : 0;

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'INSERT INTO exemplaire (id_livre, code_inventaire, etat, disponible, cree_le)
             VALUES (?, ?, ?, ?, ?)'
        );

        return $requetePreparee->execute([
            $idLivre,
            $codeInventaire,
            $etat,
            $disponible,
            date('Y-m-d H:i:s'),
        ]);
    }

    public function updateExemplaire(int $idExemplaire, string $codeInventaire, string $etat, int $disponible): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE exemplaire SET code_inventaire = ?, etat = ?, disponible = ? WHERE id = ?'
        );

        return $requetePreparee->execute([$codeInventaire, $etat, $disponible, $idExemplaire]);
    }

    public function deleteExemplaire(int $idExemplaire): bool
    {
        $requeteEmprunts = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM emprunt WHERE id_exemplaire = ?'
        );
        $requeteEmprunts->execute([$idExemplaire]);

        if ((int) $requeteEmprunts->fetchColumn() > 0) {
            return false;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'DELETE FROM exemplaire WHERE id = ?'
        );

        return $requetePreparee->execute([$idExemplaire]);
    }
}
