<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

/**
 * Modele de la table `livre`.
 *
 * Fournit les livres pour le catalogue visiteur: liste, recherche, filtre par
 * genre et fiche detaillee. La disponibilite est calculee a partir de la table
 * `emprunt` (un livre est emprunte s'il a un emprunt sans date de retour).
 */
class Livre
{
    /**
     * Requete de base reutilisee par toutes les lectures de livres.
     */
    private const SELECT_LIVRE = 'SELECT l.id, l.titre, l.annee_pub, l.resume, l.couverture,
            l.id_auteur, l.id_genre, l.id_editeur,
            a.nom AS auteur_nom, a.prenom AS auteur_prenom,
            g.nom AS genre_nom,
            e.nom AS editeur_nom,
            CASE WHEN EXISTS (
                SELECT 1 FROM emprunt em
                WHERE em.id_livre = l.id AND em.date_retour_effective IS NULL
            ) THEN 1 ELSE 0 END AS est_emprunte
        FROM livre l
        INNER JOIN auteur a ON a.id = l.id_auteur
        INNER JOIN genre g ON g.id = l.id_genre
        LEFT JOIN editeur e ON e.id = l.id_editeur';

    /** @var PDO */
    private $connexionBaseDonnees;

    public function __construct(PDO $connexionBaseDonnees)
    {
        $this->connexionBaseDonnees = $connexionBaseDonnees;
    }

    /**
     * Retourne les livres, eventuellement filtres par recherche et par genre.
     *
     * @return array<int,array<string,mixed>>
     */
    public function getLivres(string $recherche = '', ?int $idGenre = null): array
    {
        $requeteSql = self::SELECT_LIVRE;
        $conditionsSql = [];
        $valeursParametres = [];

        if ($recherche !== '') {
            // Recherche sur le titre ou sur le nom / prenom de l'auteur.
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

        if ($conditionsSql !== []) {
            $requeteSql .= ' WHERE ' . implode(' AND ', $conditionsSql);
        }

        $requeteSql .= ' ORDER BY l.titre ASC';

        $requetePreparee = $this->connexionBaseDonnees->prepare($requeteSql);
        $requetePreparee->execute($valeursParametres);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne un livre precis avec ses informations jointes.
     *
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
     * Retourne tous les genres pour le filtre du catalogue.
     *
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
     * Retourne le nombre total de livres du catalogue.
     */
    public function countLivres(): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM livre'
        );
        $requetePreparee->execute();

        return (int) $requetePreparee->fetchColumn();
    }

    /**
     * Retourne les derniers livres ajoutes (pour la page d'accueil).
     *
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
}
