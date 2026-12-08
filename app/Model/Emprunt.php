<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use PDO;
use Throwable;

/**
 * Modele de la table `emprunt`.
 *
 * Gere le cycle de vie d'un emprunt: demande par le membre, validation par le
 * bibliothecaire, prolongation, retour avec calcul de penalite et annulation.
 */
class Emprunt
{
    private const SELECT_EMPRUNT = "SELECT em.*,
            l.titre, l.couverture, l.rayon,
            a.nom AS auteur_nom, a.prenom AS auteur_prenom,
            g.nom AS genre_nom,
            u.nom AS utilisateur_nom, u.email AS utilisateur_email,
            ex.code_inventaire, ex.etat AS exemplaire_etat
        FROM emprunt em
        INNER JOIN livre l ON l.id = em.id_livre
        INNER JOIN auteur a ON a.id = l.id_auteur
        INNER JOIN genre g ON g.id = l.id_genre
        INNER JOIN utilisateur u ON u.id = em.id_utilisateur
        LEFT JOIN exemplaire ex ON ex.id = em.id_exemplaire";

    /** @var PDO */
    private $connexionBaseDonnees;

    public function __construct(PDO $connexionBaseDonnees)
    {
        $this->connexionBaseDonnees = $connexionBaseDonnees;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getEmpruntsByUtilisateur(int $idUtilisateur): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            self::SELECT_EMPRUNT . " WHERE em.id_utilisateur = ?
             ORDER BY CASE WHEN em.statut IN ('en_attente', 'en_cours') THEN 0 ELSE 1 END,
                      em.date_emp DESC"
        );
        $requetePreparee->execute([$idUtilisateur]);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getEmpruntById(int $idEmprunt): ?array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            self::SELECT_EMPRUNT . ' WHERE em.id = ? LIMIT 1'
        );
        $requetePreparee->execute([$idEmprunt]);
        $emprunt = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        return $emprunt === false ? null : $emprunt;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getAllEmprunts(string $statut = '', bool $retardUniquement = false, string $recherche = ''): array
    {
        $requeteSql = self::SELECT_EMPRUNT;
        $conditionsSql = [];
        $valeursParametres = [];

        if ($statut !== '') {
            $conditionsSql[] = 'em.statut = ?';
            $valeursParametres[] = $statut;
        }

        if ($retardUniquement) {
            $conditionsSql[] = "em.statut = 'en_cours' AND em.date_retour_prevue IS NOT NULL AND em.date_retour_prevue < ?";
            $valeursParametres[] = date('Y-m-d');
        }

        if ($recherche !== '') {
            $conditionsSql[] = '(l.titre LIKE ? OR u.nom LIKE ? OR u.email LIKE ?)';
            $motifRecherche = '%' . $recherche . '%';
            $valeursParametres[] = $motifRecherche;
            $valeursParametres[] = $motifRecherche;
            $valeursParametres[] = $motifRecherche;
        }

        if ($conditionsSql !== []) {
            $requeteSql .= ' WHERE ' . implode(' AND ', $conditionsSql);
        }

        $requeteSql .= ' ORDER BY em.date_emp DESC';

        $requetePreparee = $this->connexionBaseDonnees->prepare($requeteSql);
        $requetePreparee->execute($valeursParametres);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getAvailableExemplaire(int $idLivre): ?array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT * FROM exemplaire
             WHERE id_livre = ? AND disponible = 1 AND etat IN ('neuf', 'bon_etat')
             ORDER BY id ASC LIMIT 1"
        );
        $requetePreparee->execute([$idLivre]);
        $exemplaire = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        return $exemplaire === false ? null : $exemplaire;
    }

    public function hasOpenEmpruntForLivre(int $idUtilisateur, int $idLivre): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT COUNT(*) FROM emprunt
             WHERE id_utilisateur = ? AND id_livre = ? AND statut IN ('en_attente', 'en_cours')"
        );
        $requetePreparee->execute([$idUtilisateur, $idLivre]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    public function hasActiveEmpruntForExemplaire(int $idExemplaire): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT COUNT(*) FROM emprunt
             WHERE id_exemplaire = ? AND statut IN ('en_attente', 'en_cours')"
        );
        $requetePreparee->execute([$idExemplaire]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    public function createDemande(
        int $idLivre,
        int $idUtilisateur,
        int $idExemplaire,
        int $dureeEmpruntJours
    ): int
    {
        $this->connexionBaseDonnees->beginTransaction();

        try {
            $requeteExemplaire = $this->connexionBaseDonnees->prepare(
                "UPDATE exemplaire SET disponible = 0
                 WHERE id = ? AND id_livre = ? AND disponible = 1
                   AND etat IN ('neuf', 'bon_etat')"
            );
            $requeteExemplaire->execute([$idExemplaire, $idLivre]);

            if ($requeteExemplaire->rowCount() !== 1) {
                throw new \RuntimeException('Aucun exemplaire disponible pour cette demande.');
            }

            $dateDemande = new DateTimeImmutable();
            $dateRetourPrevue = $dateDemande->modify('+' . $dureeEmpruntJours . ' days');
            $requeteInsertion = $this->connexionBaseDonnees->prepare(
                "INSERT INTO emprunt
                    (id_livre, id_utilisateur, id_exemplaire, date_emp, date_retour_prevue, statut, nombre_renouvellements, penalite)
                 VALUES (?, ?, ?, ?, ?, 'en_attente', 0, 0)"
            );
            $requeteInsertion->execute([
                $idLivre,
                $idUtilisateur,
                $idExemplaire,
                $dateDemande->format('Y-m-d H:i:s'),
                $dateRetourPrevue->format('Y-m-d H:i:s'),
            ]);
            $idEmprunt = (int) $this->connexionBaseDonnees->lastInsertId();

            $this->connexionBaseDonnees->commit();

            return $idEmprunt;
        } catch (Throwable $exception) {
            $this->connexionBaseDonnees->rollBack();
            throw $exception;
        }
    }

    public function validateEmprunt(int $idEmprunt, int $dureeEmpruntJours): bool
    {
        $maintenant = date('Y-m-d H:i:s');
        $dateRetourPrevue = date('Y-m-d H:i:s', strtotime('+' . $dureeEmpruntJours . ' days'));

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "UPDATE emprunt
             SET statut = 'en_cours', date_emp = ?, date_validation = ?, date_retour_prevue = ?
             WHERE id = ? AND statut = 'en_attente'"
        );

        $requetePreparee->execute([$maintenant, $maintenant, $dateRetourPrevue, $idEmprunt]);

        return $requetePreparee->rowCount() === 1;
    }

    public function renewEmprunt(int $idEmprunt, int $joursProlongation, int $maxRenouvellements): bool
    {
        $emprunt = $this->getEmpruntById($idEmprunt);

        if ($emprunt === null || $emprunt['statut'] !== 'en_cours') {
            return false;
        }

        if ($this->isEmpruntEnRetard($emprunt) || empty($emprunt['date_retour_prevue'])) {
            return false;
        }

        if ((int) $emprunt['nombre_renouvellements'] >= $maxRenouvellements) {
            return false;
        }

        $dateRetourPrevue = new DateTimeImmutable((string) $emprunt['date_retour_prevue']);
        $nouvelleDateRetour = $dateRetourPrevue->modify('+' . $joursProlongation . ' days');

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'UPDATE emprunt SET date_retour_prevue = ?, nombre_renouvellements = nombre_renouvellements + 1
             WHERE id = ? AND statut = \'en_cours\'
               AND nombre_renouvellements < ? AND date_retour_prevue >= ?
               AND date_retour_prevue = ?'
        );

        $requetePreparee->execute([
            $nouvelleDateRetour->format('Y-m-d H:i:s'),
            $idEmprunt,
            $maxRenouvellements,
            date('Y-m-d'),
            (string) $emprunt['date_retour_prevue'],
        ]);

        return $requetePreparee->rowCount() === 1;
    }

    public function returnEmprunt(int $idEmprunt, string $etatExemplaire, float $tauxPenaliteParJour): bool
    {
        $emprunt = $this->getEmpruntById($idEmprunt);

        if ($emprunt === null || $emprunt['statut'] !== 'en_cours' || empty($emprunt['date_retour_prevue'])) {
            return false;
        }

        $nombreJoursRetard = $this->getNombreJoursRetard((string) $emprunt['date_retour_prevue']);
        $montantPenalite = round($nombreJoursRetard * $tauxPenaliteParJour, 2);
        $maintenant = date('Y-m-d H:i:s');

        $this->connexionBaseDonnees->beginTransaction();

        try {
            $requeteEmprunt = $this->connexionBaseDonnees->prepare(
                "UPDATE emprunt
                 SET statut = 'rendu', date_retour_effective = ?, date_rendu = ?, penalite = ?
                 WHERE id = ? AND statut = 'en_cours' AND date_retour_prevue = ?"
            );
            $requeteEmprunt->execute([
                $maintenant,
                $maintenant,
                $montantPenalite,
                $idEmprunt,
                (string) $emprunt['date_retour_prevue'],
            ]);

            if ($requeteEmprunt->rowCount() !== 1) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            if (!empty($emprunt['id_exemplaire'])) {
                $disponible = in_array($etatExemplaire, ['neuf', 'bon_etat'], true) ? 1 : 0;
                $requeteExemplaire = $this->connexionBaseDonnees->prepare(
                    'UPDATE exemplaire SET etat = ?, disponible = ? WHERE id = ?'
                );
                $requeteExemplaire->execute([$etatExemplaire, $disponible, (int) $emprunt['id_exemplaire']]);
            }

            $this->connexionBaseDonnees->commit();

            return true;
        } catch (Throwable $exception) {
            $this->connexionBaseDonnees->rollBack();
            throw $exception;
        }
    }

    public function cancelEmprunt(int $idEmprunt): bool
    {
        $emprunt = $this->getEmpruntById($idEmprunt);

        if ($emprunt === null || !in_array($emprunt['statut'], ['en_attente', 'en_cours'], true)) {
            return false;
        }

        $this->connexionBaseDonnees->beginTransaction();

        try {
            $requeteEmprunt = $this->connexionBaseDonnees->prepare(
                "UPDATE emprunt SET statut = 'annule'
                 WHERE id = ? AND statut IN ('en_attente', 'en_cours')"
            );
            $requeteEmprunt->execute([$idEmprunt]);

            if ($requeteEmprunt->rowCount() !== 1) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            if (!empty($emprunt['id_exemplaire'])) {
                $requeteExemplaire = $this->connexionBaseDonnees->prepare(
                    "UPDATE exemplaire SET disponible = 1
                     WHERE id = ? AND etat IN ('neuf', 'bon_etat')"
                );
                $requeteExemplaire->execute([(int) $emprunt['id_exemplaire']]);
            }

            $this->connexionBaseDonnees->commit();

            return true;
        } catch (Throwable $exception) {
            $this->connexionBaseDonnees->rollBack();
            throw $exception;
        }
    }

    public function countOpenEmpruntsByUtilisateur(int $idUtilisateur): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT COUNT(*) FROM emprunt
             WHERE id_utilisateur = ? AND statut IN ('en_attente', 'en_cours')"
        );
        $requetePreparee->execute([$idUtilisateur]);

        return (int) $requetePreparee->fetchColumn();
    }

    public function countEmpruntsByStatut(string $statut): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM emprunt WHERE statut = ?'
        );
        $requetePreparee->execute([$statut]);

        return (int) $requetePreparee->fetchColumn();
    }

    public function countEmpruntsEnRetard(): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT COUNT(*) FROM emprunt
             WHERE statut = 'en_cours' AND date_retour_prevue IS NOT NULL AND date_retour_prevue < ?"
        );
        $requetePreparee->execute([date('Y-m-d')]);

        return (int) $requetePreparee->fetchColumn();
    }

    public function getTotalPenalitesByUtilisateur(int $idUtilisateur): float
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COALESCE(SUM(penalite), 0) FROM emprunt WHERE id_utilisateur = ?'
        );
        $requetePreparee->execute([$idUtilisateur]);

        return (float) $requetePreparee->fetchColumn();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getPenalitesByUtilisateur(int $idUtilisateur): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            self::SELECT_EMPRUNT . ' WHERE em.id_utilisateur = ? AND em.penalite > 0
             ORDER BY em.date_rendu DESC'
        );
        $requetePreparee->execute([$idUtilisateur]);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string,mixed> $emprunt
     */
    public function isEmpruntEnRetard(array $emprunt): bool
    {
        if (($emprunt['statut'] ?? '') !== 'en_cours' || empty($emprunt['date_retour_prevue'])) {
            return false;
        }

        return substr((string) $emprunt['date_retour_prevue'], 0, 10) < date('Y-m-d');
    }

    private function getNombreJoursRetard(string $dateRetourPrevue): int
    {
        $datePrevue = new DateTimeImmutable(substr($dateRetourPrevue, 0, 10));
        $dateRetour = new DateTimeImmutable(date('Y-m-d'));

        if ($dateRetour <= $datePrevue) {
            return 0;
        }

        return (int) $datePrevue->diff($dateRetour)->days;
    }
}
