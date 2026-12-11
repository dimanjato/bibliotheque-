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
    private const SELECT_LIVRE = "SELECT l.id, l.titre, l.annee_pub, l.resume, l.couverture,
            COALESCE(r.nom, l.rayon) AS rayon,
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
        LEFT JOIN editeur e ON e.id = l.id_editeur
        LEFT JOIN rayon r ON r.id = l.id_rayon";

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
        string $etatExemplaire = '',
        string $tri = '',
        string $ordre = ''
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

        $colonnesTriees = [
            'titre' => 'l.titre',
            'auteur' => "a.nom || ' ' || COALESCE(a.prenom, '')",
            'genre' => 'g.nom',
            'rayon' => 'COALESCE(r.nom, l.rayon)',
            'exemplaires' => 'nombre_exemplaires',
            'disponibles' => 'nombre_exemplaires_disponibles',
        ];
        $colonneTri = $colonnesTriees[$tri] ?? 'l.titre';
        $directionTri = strtolower($ordre) === 'desc' ? 'DESC' : 'ASC';

        $requeteSql .= ' ORDER BY ' . $colonneTri . ' ' . $directionTri;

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
            'SELECT g.id, g.nom, g.id_categorie, c.nom AS categorie_nom
             FROM genre g
             LEFT JOIN categorie c ON c.id = g.id_categorie
             ORDER BY c.nom ASC, g.nom ASC'
        );
        $requetePreparee->execute();

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getCategories(): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT id, nom FROM categorie ORDER BY nom ASC'
        );
        $requetePreparee->execute();

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getRayons(): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT id, nom FROM rayon ORDER BY nom ASC'
        );
        $requetePreparee->execute();

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createCategorie(string $nomCategorie): bool
    {
        $nomCategorie = trim($nomCategorie);

        if ($nomCategorie === '' || $this->hasCategorieName($nomCategorie, null)) {
            return false;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'INSERT INTO categorie (nom) VALUES (?)'
        );

        return $requetePreparee->execute([$nomCategorie]);
    }

    public function updateCategorie(int $idCategorie, string $nomCategorie): bool
    {
        $nomCategorie = trim($nomCategorie);

        if ($nomCategorie === '' || !$this->hasCategorie($idCategorie)
            || $this->hasCategorieName($nomCategorie, $idCategorie)) {
            return false;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE categorie SET nom = ? WHERE id = ?'
        );

        return $requetePreparee->execute([$nomCategorie, $idCategorie]);
    }

    public function deleteCategorie(int $idCategorie): bool
    {
        $requeteGenres = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM genre WHERE id_categorie = ?'
        );
        $requeteGenres->execute([$idCategorie]);

        if ((int) $requeteGenres->fetchColumn() > 0) {
            return false;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'DELETE FROM categorie WHERE id = ?'
        );
        $requetePreparee->execute([$idCategorie]);

        return $requetePreparee->rowCount() === 1;
    }

    public function createGenre(string $nomGenre, int $idCategorie): bool
    {
        $nomGenre = trim($nomGenre);

        if ($nomGenre === '' || !$this->hasCategorie($idCategorie) || $this->hasGenreName($nomGenre, null)) {
            return false;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'INSERT INTO genre (nom, id_categorie) VALUES (?, ?)'
        );

        return $requetePreparee->execute([$nomGenre, $idCategorie]);
    }

    public function updateGenre(int $idGenre, string $nomGenre, int $idCategorie): bool
    {
        $nomGenre = trim($nomGenre);

        if ($nomGenre === '' || !$this->hasGenre($idGenre) || !$this->hasCategorie($idCategorie)
            || $this->hasGenreName($nomGenre, $idGenre)) {
            return false;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE genre SET nom = ?, id_categorie = ? WHERE id = ?'
        );

        return $requetePreparee->execute([$nomGenre, $idCategorie, $idGenre]);
    }

    public function deleteGenre(int $idGenre): bool
    {
        $requeteLivres = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM livre WHERE id_genre = ?'
        );
        $requeteLivres->execute([$idGenre]);

        if ((int) $requeteLivres->fetchColumn() > 0) {
            return false;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'DELETE FROM genre WHERE id = ?'
        );
        $requetePreparee->execute([$idGenre]);

        return $requetePreparee->rowCount() === 1;
    }

    public function createRayon(string $nomRayon): bool
    {
        $nomRayon = trim($nomRayon);

        if ($nomRayon === '' || $this->hasRayonName($nomRayon, null)) {
            return false;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'INSERT INTO rayon (nom) VALUES (?)'
        );

        return $requetePreparee->execute([$nomRayon]);
    }

    public function updateRayon(int $idRayon, string $nomRayon): bool
    {
        $nomRayon = trim($nomRayon);

        if ($nomRayon === '' || !$this->hasRayon($idRayon) || $this->hasRayonName($nomRayon, $idRayon)) {
            return false;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE rayon SET nom = ? WHERE id = ?'
        );

        return $requetePreparee->execute([$nomRayon, $idRayon]);
    }

    public function deleteRayon(int $idRayon): bool
    {
        $requeteRayon = $this->connexionBaseDonnees->prepare(
            'SELECT nom FROM rayon WHERE id = ? LIMIT 1'
        );
        $requeteRayon->execute([$idRayon]);
        $nomRayon = $requeteRayon->fetchColumn();

        if (!is_string($nomRayon)) {
            return false;
        }

        $requeteLivres = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM livre WHERE id_rayon = ? OR rayon = ?'
        );
        $requeteLivres->execute([$idRayon, $nomRayon]);

        if ((int) $requeteLivres->fetchColumn() > 0) {
            return false;
        }

        $requeteSuppression = $this->connexionBaseDonnees->prepare(
            'DELETE FROM rayon WHERE id = ?'
        );
        $requeteSuppression->execute([$idRayon]);

        return $requeteSuppression->rowCount() === 1;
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
        $idRayon = $this->getOrCreateRayonId($rayon);
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'INSERT INTO livre
                (titre, id_auteur, annee_pub, id_genre, id_editeur, resume, couverture, rayon, id_rayon)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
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
            $idRayon,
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
        $idRayon = $this->getOrCreateRayonId($rayon);
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE livre
             SET titre = ?, id_auteur = ?, annee_pub = ?, id_genre = ?, id_editeur = ?,
                 resume = ?, couverture = ?, rayon = ?, id_rayon = ?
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
            $idRayon,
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

    private function getOrCreateRayonId(string $nomRayon): ?int
    {
        $nomRayon = trim($nomRayon);

        if ($nomRayon === '') {
            return null;
        }

        $requeteRayon = $this->connexionBaseDonnees->prepare(
            'SELECT id FROM rayon WHERE nom = ? LIMIT 1'
        );
        $requeteRayon->execute([$nomRayon]);
        $idRayon = $requeteRayon->fetchColumn();

        if ($idRayon !== false) {
            return (int) $idRayon;
        }

        $requeteInsertion = $this->connexionBaseDonnees->prepare(
            'INSERT INTO rayon (nom) VALUES (?)'
        );
        $requeteInsertion->execute([$nomRayon]);

        return (int) $this->connexionBaseDonnees->lastInsertId();
    }

    private function hasCategorie(int $idCategorie): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM categorie WHERE id = ?'
        );
        $requetePreparee->execute([$idCategorie]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    private function hasCategorieName(string $nomCategorie, ?int $idCategorieExclu): bool
    {
        $requeteSql = 'SELECT COUNT(*) FROM categorie WHERE nom = ?';
        $valeursParametres = [$nomCategorie];

        if ($idCategorieExclu !== null) {
            $requeteSql .= ' AND id <> ?';
            $valeursParametres[] = $idCategorieExclu;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare($requeteSql);
        $requetePreparee->execute($valeursParametres);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    private function hasGenre(int $idGenre): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM genre WHERE id = ?'
        );
        $requetePreparee->execute([$idGenre]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    private function hasGenreName(string $nomGenre, ?int $idGenreExclu): bool
    {
        $requeteSql = 'SELECT COUNT(*) FROM genre WHERE nom = ?';
        $valeursParametres = [$nomGenre];

        if ($idGenreExclu !== null) {
            $requeteSql .= ' AND id <> ?';
            $valeursParametres[] = $idGenreExclu;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare($requeteSql);
        $requetePreparee->execute($valeursParametres);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    private function hasRayon(int $idRayon): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM rayon WHERE id = ?'
        );
        $requetePreparee->execute([$idRayon]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    private function hasRayonName(string $nomRayon, ?int $idRayonExclu): bool
    {
        $requeteSql = 'SELECT COUNT(*) FROM rayon WHERE nom = ?';
        $valeursParametres = [$nomRayon];

        if ($idRayonExclu !== null) {
            $requeteSql .= ' AND id <> ?';
            $valeursParametres[] = $idRayonExclu;
        }

        $requetePreparee = $this->connexionBaseDonnees->prepare($requeteSql);
        $requetePreparee->execute($valeursParametres);

        return (int) $requetePreparee->fetchColumn() > 0;
    }
}
