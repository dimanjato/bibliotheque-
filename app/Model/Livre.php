<?php

declare(strict_types=1);

namespace App\Model;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

class Livre
{
    private const BASE_LIVRE_SQL = 'SELECT l.id, l.titre, l.annee_pub, l.resume, l.couverture,
            COALESCE(r.nom, l.rayon) AS rayon,
            l.id_auteur, l.id_genre, l.id_editeur,
            a.nom AS auteur_nom, a.prenom AS auteur_prenom,
            g.nom AS genre_nom,
            e.nom AS editeur_nom
        FROM livre l
        INNER JOIN auteur a ON a.id = l.id_auteur
        INNER JOIN genre g ON g.id = l.id_genre
        LEFT JOIN editeur e ON e.id = l.id_editeur
        LEFT JOIN rayon r ON r.id = l.id_rayon';
    private const STOCK_DISPONIBLE_SQL = "(SELECT COUNT(*) FROM exemplaire ex
        WHERE ex.id_livre = l.id AND ex.disponible = 1 AND ex.etat IN ('neuf', 'bon_etat'))";

    /** @var PDO */
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getLivres(
        $recherche = '',
        $idGenre = null,
        $idAuteur = null,
        $disponibilite = '',
        $etatExemplaire = '',
        ?int $seuilStockBas = null
    ): array {
        $sql = self::BASE_LIVRE_SQL;
        $params = [];

        $sql .= ' WHERE ' . $this->conditionLivreActif();
        if ($seuilStockBas !== null) {
            $sql .= ' AND ' . self::STOCK_DISPONIBLE_SQL . ' <= ?';
            $params[] = $seuilStockBas;
        }
        $sql .= $this->buildFiltreRecherche($recherche, $params);
        $sql .= $this->buildFiltreEgalite('l.id_genre', $idGenre, $params);
        $sql .= $this->buildFiltreEgalite('l.id_auteur', $idAuteur, $params);
        $sql .= ' ORDER BY l.titre ASC';

        $requetePreparee = $this->db->prepare($sql);
        foreach ($params as $index => $parametre) {
            $requetePreparee->bindValue(
                $index + 1,
                $parametre,
                is_int($parametre) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $requetePreparee->execute();
        $livres = $requetePreparee->fetchAll(PDO::FETCH_ASSOC);

        return $this->enrichirEtFiltrerLivres($livres, $disponibilite, $etatExemplaire);
    }

    public function getLivreById($idLivre): ?array
    {
        $sql = self::BASE_LIVRE_SQL
            . ' WHERE ' . $this->conditionLivreActif()
            . ' AND l.id = ? LIMIT 1';
        $livre = $this->fetchOne($sql, [$idLivre]);

        if ($livre === null) {
            return null;
        }

        return $this->enrichirLivre($livre);
    }

    public function getLivresRecents($limite): array
    {
        $sql = self::BASE_LIVRE_SQL
            . ' WHERE ' . $this->conditionLivreActif()
            . ' ORDER BY l.id DESC LIMIT ?';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(1, $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $this->enrichirEtFiltrerLivres($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function countLivres(): int
    {
        return $this->fetchCount(
            'SELECT COUNT(*) FROM livre l WHERE ' . $this->conditionLivreActif()
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getLivresStockBas(int $seuil): array
    {
        $livres = $this->getLivres('', null, null, '', '', $seuil);
        foreach ($livres as &$livre) {
            $livre['stock_bas'] = true;
        }
        unset($livre);

        return $livres;
    }

    public function countLivresStockBas(int $seuil): int
    {
        $sql = 'SELECT COUNT(*) FROM livre l
            WHERE ' . $this->conditionLivreActif()
            . ' AND ' . self::STOCK_DISPONIBLE_SQL . ' <= ?';
        $statement = $this->db->prepare($sql);
        $statement->bindValue(1, $seuil, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function createLivre(
        $titre,
        $idAuteur,
        $anneePublication,
        $idGenre,
        $idEditeur,
        $resume,
        $couverture,
        $rayon
    ): int {
        $this->validerAnneePublication($anneePublication);
        $this->db->beginTransaction();

        try {
            $idRayon = $this->getRayonModel()->getOrCreateId($rayon);
            $this->execute(
                'INSERT INTO livre
                    (titre, id_auteur, annee_pub, id_genre, id_editeur, resume, couverture, rayon, id_rayon)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$titre, $idAuteur, $anneePublication, $idGenre, $idEditeur, $resume, $couverture, $rayon, $idRayon]
            );
            $idLivre = (int) $this->db->lastInsertId();

            if (!$this->getExemplaireModel()->createInitialForLivre($idLivre)) {
                throw new RuntimeException('Impossible de creer l’exemplaire initial du livre.');
            }

            $this->db->commit();

            return $idLivre;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function updateLivre(
        $idLivre,
        $titre,
        $idAuteur,
        $anneePublication,
        $idGenre,
        $idEditeur,
        $resume,
        $couverture,
        $rayon
    ): bool {
        $this->validerAnneePublication($anneePublication);
        $idRayon = $this->getRayonModel()->getOrCreateId($rayon);

        return $this->execute(
            'UPDATE livre
             SET titre = ?, id_auteur = ?, annee_pub = ?, id_genre = ?, id_editeur = ?,
                 resume = ?, couverture = ?, rayon = ?, id_rayon = ?
             WHERE id = ?',
            [$titre, $idAuteur, $anneePublication, $idGenre, $idEditeur, $resume, $couverture, $rayon, $idRayon, $idLivre]
        );
    }

    private function validerAnneePublication($anneePublication): void
    {
        if ($anneePublication === null || $anneePublication === '') {
            return;
        }

        if (is_numeric($anneePublication) && (int) $anneePublication > (int) date('Y')) {
            throw new InvalidArgumentException('L’annee de publication ne peut pas etre dans le futur.');
        }
    }

    public function deleteLivre($idLivre): bool
    {
        if ($this->getEmpruntModel()->hasEmpruntsByLivre($idLivre)) {
            return false;
        }

        if ($this->getLivreById($idLivre) === null) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $this->ajouterEtatLivre($idLivre, 'Supprime', 'Suppression depuis la gestion du catalogue');
            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getLivresSupprimes(): array
    {
        $sql = self::BASE_LIVRE_SQL
            . ' WHERE NOT EXISTS (
                SELECT 1
                FROM livre_etat le_verif
                JOIN etat_livre el_verif ON el_verif.id = le_verif.id_etat
                WHERE le_verif.id_livre = l.id
                  AND le_verif.id = (
                      SELECT MAX(le_max.id)
                      FROM livre_etat le_max
                      WHERE le_max.id_livre = l.id
                  )
                  AND el_verif.libelle = \'Actif\'
            )
            AND EXISTS (
                SELECT 1
                FROM livre_etat le_supprime
                JOIN etat_livre el_supprime ON el_supprime.id = le_supprime.id_etat
                WHERE le_supprime.id_livre = l.id
                  AND le_supprime.id = (
                      SELECT MAX(le_max.id)
                      FROM livre_etat le_max
                      WHERE le_max.id_livre = l.id
                  )
                  AND el_supprime.libelle = \'Supprime\'
            )
            ORDER BY l.titre ASC';

        return $this->fetchAll($sql);
    }

    public function restaurerLivre($idLivre): bool
    {
        $livreSupprime = $this->fetchOne(
            'SELECT l.id
             FROM livre l
             WHERE l.id = ?
               AND EXISTS (
                   SELECT 1
                   FROM livre_etat le
                   JOIN etat_livre el ON el.id = le.id_etat
                   WHERE le.id_livre = l.id
                     AND le.id = (
                         SELECT MAX(le_max.id)
                         FROM livre_etat le_max
                         WHERE le_max.id_livre = l.id
                     )
                     AND el.libelle = \'Supprime\'
               )
             LIMIT 1',
            [$idLivre]
        );

        if ($livreSupprime === null) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            $this->ajouterEtatLivre($idLivre, 'Actif', 'Restauration depuis la corbeille');
            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function supprimerDefinitivementLivre($idLivre, $idAdministrateur): bool
    {
        $livresSupprimes = $this->getLivresSupprimes();
        $livre = null;

        foreach ($livresSupprimes as $livreSupprime) {
            if ((int) $livreSupprime['id'] === (int) $idLivre) {
                $livre = $livreSupprime;
                break;
            }
        }

        if ($livre === null || $this->getEmpruntModel()->hasEmpruntsByLivre($idLivre)) {
            return false;
        }

        $auteur = trim(
            (string) ($livre['auteur_prenom'] ?? '')
            . ' '
            . (string) ($livre['auteur_nom'] ?? '')
        );

        $this->db->beginTransaction();

        try {
            $this->execute(
                'INSERT INTO journal_suppression_livre
                 (id_livre_original, titre, auteur, id_administrateur, date_suppression, raison)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    (int) $idLivre,
                    (string) $livre['titre'],
                    $auteur,
                    $idAdministrateur > 0 ? $idAdministrateur : null,
                    date('Y-m-d H:i:s'),
                    'Suppression definitive par un administrateur',
                ]
            );

            $this->execute('DELETE FROM livre_etat WHERE id_livre = ?', [$idLivre]);
            $this->execute('DELETE FROM favori WHERE id_livre = ?', [$idLivre]);
            $this->execute('DELETE FROM avis WHERE id_livre = ?', [$idLivre]);
            $this->execute('DELETE FROM exemplaire WHERE id_livre = ?', [$idLivre]);
            $this->execute('DELETE FROM livre WHERE id = ?', [$idLivre]);

            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getJournalSuppressionsLivres(): array
    {
        $requete = $this->db->prepare(
            'SELECT j.*, u.nom AS administrateur_nom
             FROM journal_suppression_livre j
             LEFT JOIN utilisateur u ON u.id = j.id_administrateur
             ORDER BY j.date_suppression DESC, j.id DESC'
        );
        $requete->execute();

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    private function conditionLivreActif(): string
    {
        return "NOT EXISTS (
            SELECT 1
            FROM livre_etat le
            JOIN etat_livre el ON el.id = le.id_etat
            WHERE le.id_livre = l.id
              AND le.id = (
                  SELECT MAX(le_max.id)
                  FROM livre_etat le_max
                  WHERE le_max.id_livre = l.id
              )
              AND el.libelle = 'Supprime'
        )";
    }

    private function ajouterEtatLivre($idLivre, $nomEtat, $raison): void
    {
        $etat = $this->fetchOne(
            'SELECT id FROM etat_livre WHERE libelle = ? LIMIT 1',
            [$nomEtat]
        );

        if ($etat === null) {
            throw new RuntimeException('Etat de livre introuvable: ' . $nomEtat);
        }

        $this->execute(
            'INSERT INTO livre_etat (id_livre, daty, id_etat, raison) VALUES (?, ?, ?, ?)',
            [$idLivre, date('Y-m-d H:i:s'), (int) $etat['id'], $raison]
        );
    }

    private function enrichirEtFiltrerLivres(
        $livres,
        $disponibilite = '',
        $etatExemplaire = ''
    ): array {
        $resultat = [];

        foreach ($livres as $livre) {
            $enrichi = $this->enrichirLivre($livre);

            if ($disponibilite === 'disponible' && $enrichi['nombre_exemplaires_disponibles'] === 0) {
                continue;
            }
            if ($disponibilite === 'indisponible' && $enrichi['nombre_exemplaires_disponibles'] > 0) {
                continue;
            }
            if ($etatExemplaire !== '' && !$this->aExemplaireEtat((int) $livre['id'], $etatExemplaire)) {
                continue;
            }

            $resultat[] = $enrichi;
        }

        return $resultat;
    }

    private function enrichirLivre($livre): array
    {
        $exemplaires = $this->getExemplaireModel()->getByLivre((int) $livre['id']);
        $reservations = $this->getExemplaireModel()->getReservationStatsByLivre((int) $livre['id']);
        $stats = $this->calculerStatsExemplaires($exemplaires, $reservations);

        return $livre + $stats;
    }

    private function calculerStatsExemplaires($exemplaires, $reservations): array
    {
        $disponibles = 0;
        $etats = [
            'neuf' => 0,
            'bon_etat' => 0,
            'abime' => 0,
            'perdu' => 0,
            'en_reparation' => 0,
        ];

        foreach ($exemplaires as $ex) {
            $etat = (string) ($ex['etat'] ?? '');
            if (array_key_exists($etat, $etats)) {
                $etats[$etat]++;
            }
            if ((int) ($ex['disponible'] ?? 0) === 1 && in_array($etat, ['neuf', 'bon_etat'], true)) {
                $disponibles++;
            }
        }

        $nombreDisponibles = $disponibles;
        $nombreReserves = $reservations['reserves'];
        $nombreEmpruntes = $reservations['en_cours'];
        $estReserve = $nombreDisponibles === 0 && $nombreReserves > 0;
        $estEmprunte = $nombreDisponibles === 0 && !$estReserve && $nombreEmpruntes > 0;
        $statutDisponibilite = $nombreDisponibles > 0
            ? 'disponible'
            : ($estReserve ? 'reserve' : ($estEmprunte ? 'emprunte' : 'indisponible'));

        return [
            'nombre_exemplaires' => count($exemplaires),
            'nombre_exemplaires_disponibles' => $nombreDisponibles,
            'nombre_exemplaires_reserves' => $nombreReserves,
            'nombre_exemplaires_empruntes' => $nombreEmpruntes,
            'nombre_neuf' => $etats['neuf'],
            'nombre_bon_etat' => $etats['bon_etat'],
            'nombre_abime' => $etats['abime'],
            'nombre_perdu' => $etats['perdu'],
            'nombre_en_reparation' => $etats['en_reparation'],
            'est_reserve' => $estReserve ? 1 : 0,
            'est_emprunte' => $estEmprunte ? 1 : 0,
            'statut_disponibilite' => $statutDisponibilite,
        ];
    }

    private function aExemplaireEtat($idLivre, $etat): bool
    {
        return $this->getExemplaireModel()->hasStateByLivre($idLivre, $etat);
    }

    private function buildFiltreRecherche($recherche, &$params): string
    {
        if ($recherche === '') {
            return '';
        }

        $motif = '%' . $recherche . '%';
        array_push($params, $motif, $motif, $motif);

        return ' AND (l.titre LIKE ? OR a.nom LIKE ? OR a.prenom LIKE ?)';
    }

    private function buildFiltreEgalite($colonne, $valeur, &$params): string
    {
        if ($valeur === null) {
            return '';
        }

        $params[] = $valeur;
        return ' AND ' . $colonne . ' = ?';
    }

    private function getRayonModel(): Rayon
    {
        return new Rayon($this->db);
    }

    private function getExemplaireModel(): Exemplaire
    {
        return new Exemplaire($this->db);
    }

    private function getEmpruntModel(): Emprunt
    {
        return new Emprunt($this->db);
    }

    private function getFavoriModel(): Favori
    {
        return new Favori($this->db);
    }

    private function getAvisModel(): Avis
    {
        return new Avis($this->db);
    }

    private function execute($sql, $params = []): bool
    {
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    private function fetchAll($sql, $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fetchOne($sql, $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    private function fetchCount($sql, $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }
}
