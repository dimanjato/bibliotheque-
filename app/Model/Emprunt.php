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
    private const SELECT_EMPRUNT = 'SELECT em.*, u.nom AS utilisateur_nom, u.email AS utilisateur_email,
        (SELECT COUNT(*) FROM emprunt_prolongation ep
         WHERE ep.id_emprunt = em.id AND ep.notification_lue = 0) AS prolongations_non_lues
        FROM emprunt em
        INNER JOIN utilisateur u ON u.id = em.id_utilisateur';

    /** @var PDO */
    private $connexionBaseDonnees;

    public function __construct($connexionBaseDonnees)
    {
        $this->connexionBaseDonnees = $connexionBaseDonnees;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getEmpruntsByUtilisateur($idUtilisateur): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            self::SELECT_EMPRUNT . " WHERE em.id_utilisateur = ?
             ORDER BY CASE WHEN em.statut IN ('en_attente', 'en_cours') THEN 0 ELSE 1 END,
                      em.date_emp DESC"
        );
        $requetePreparee->execute([$idUtilisateur]);

        return $this->ajouterLivres($requetePreparee->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Retourne uniquement les emprunts encore en cours et échus du membre.
     *
     * @return array<int,array<string,mixed>>
     */
    public function getEmpruntsEnRetardByUtilisateur(int $idUtilisateur): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            self::SELECT_EMPRUNT . "
             WHERE em.id_utilisateur = ?
               AND em.statut = 'en_cours'
               AND em.date_retour_prevue IS NOT NULL
               AND em.date_retour_prevue < ?
               AND EXISTS (
                   SELECT 1
                   FROM emprunt_livre el_retard
                   WHERE el_retard.id_emprunt = em.id
                     AND el_retard.statut = 'en_cours'
               )
             ORDER BY em.date_retour_prevue ASC"
        );
        $requetePreparee->execute([$idUtilisateur, date('Y-m-d')]);

        return $this->ajouterLivres($requetePreparee->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getEmpruntById($idEmprunt): ?array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            self::SELECT_EMPRUNT . ' WHERE em.id = ? LIMIT 1'
        );
        $requetePreparee->execute([$idEmprunt]);
        $emprunt = $requetePreparee->fetch(PDO::FETCH_ASSOC);

        if ($emprunt === false) {
            return null;
        }

        return $this->ajouterLivres([$emprunt])[0];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getAllEmprunts($statut = '', $retardUniquement = false, $recherche = ''): array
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
            $conditionsSql[] = '(EXISTS (
                SELECT 1 FROM emprunt_livre el
                INNER JOIN livre l ON l.id = el.id_livre
                WHERE el.id_emprunt = em.id AND l.titre LIKE ?
            ) OR u.nom LIKE ? OR u.email LIKE ?)';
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

        return $this->ajouterLivres($requetePreparee->fetchAll(PDO::FETCH_ASSOC));
    }

    public function hasEmpruntsByLivre($idLivre): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM emprunt_livre WHERE id_livre = ?'
        );
        $requetePreparee->execute([$idLivre]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    public function hasOpenEmpruntForLivre($idUtilisateur, $idLivre): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT COUNT(*) FROM emprunt_livre el
             INNER JOIN emprunt em ON em.id = el.id_emprunt
             WHERE em.id_utilisateur = ? AND el.id_livre = ?
               AND em.statut IN ('en_attente', 'en_cours')
               AND el.statut IN ('en_attente', 'en_cours')"
        );
        $requetePreparee->execute([$idUtilisateur, $idLivre]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    public function hasActiveEmpruntForExemplaire($idExemplaire): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT COUNT(*) FROM emprunt_livre el
             INNER JOIN emprunt em ON em.id = el.id_emprunt
             WHERE el.id_exemplaire = ? AND em.statut IN ('en_attente', 'en_cours')
               AND el.statut IN ('en_attente', 'en_cours')"
        );
        $requetePreparee->execute([$idExemplaire]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    /**
     * @param array<int,array{id_livre:int,id_exemplaire:int}> $exemplaires
     */
    public function createDemande($exemplaires, $idUtilisateur, $dureeEmpruntJours): int
    {
        if ($exemplaires === []) {
            throw new \InvalidArgumentException('La demande doit contenir au moins un livre.');
        }

        $this->connexionBaseDonnees->beginTransaction();

        try {
            $exemplairesUniques = [];
            foreach ($exemplaires as $exemplaire) {
                $idLivre = (int) ($exemplaire['id_livre'] ?? 0);
                $idExemplaire = (int) ($exemplaire['id_exemplaire'] ?? 0);

                if ($idLivre <= 0 || $idExemplaire <= 0 || isset($exemplairesUniques[$idLivre])) {
                    throw new \InvalidArgumentException('La sélection des livres est invalide.');
                }
                if (!$this->getExemplaireModel()->reserve($idExemplaire, $idLivre)) {
                    throw new \RuntimeException('Un exemplaire sélectionné n’est plus disponible.');
                }
                $exemplairesUniques[$idLivre] = $idExemplaire;
            }

            $dateDemande = new DateTimeImmutable();
            $dateRetourPrevue = $dateDemande->modify('+' . $dureeEmpruntJours . ' days');
            $premierIdLivre = (int) array_key_first($exemplairesUniques);
            $premierIdExemplaire = $exemplairesUniques[$premierIdLivre];
            $requeteInsertion = $this->connexionBaseDonnees->prepare(
                "INSERT INTO emprunt
                    (id_livre, id_utilisateur, id_exemplaire, date_emp, date_retour_prevue, statut, nombre_renouvellements, penalite)
                 VALUES (?, ?, ?, ?, ?, 'en_attente', 0, 0)"
            );
            $requeteInsertion->execute([
                $premierIdLivre,
                $idUtilisateur,
                $premierIdExemplaire,
                $dateDemande->format('Y-m-d H:i:s'),
                $dateRetourPrevue->format('Y-m-d H:i:s'),
            ]);
            $idEmprunt = (int) $this->connexionBaseDonnees->lastInsertId();

            $requeteLivre = $this->connexionBaseDonnees->prepare(
                "INSERT INTO emprunt_livre (id_emprunt, id_livre, id_exemplaire, statut)
                 VALUES (?, ?, ?, 'en_attente')"
            );
            foreach ($exemplairesUniques as $idLivre => $idExemplaire) {
                $requeteLivre->execute([$idEmprunt, $idLivre, $idExemplaire]);
            }

            $this->connexionBaseDonnees->commit();

            return $idEmprunt;
        } catch (Throwable $exception) {
            if ($this->connexionBaseDonnees->inTransaction()) {
                $this->connexionBaseDonnees->rollBack();
            }
            throw $exception;
        }
    }

    public function validateEmprunt($idEmprunt, $dureeEmpruntJours): bool
    {
        $maintenant = date('Y-m-d H:i:s');
        $dateRetourPrevue = date('Y-m-d H:i:s', strtotime('+' . $dureeEmpruntJours . ' days'));

        $this->connexionBaseDonnees->beginTransaction();

        try {
            $requetePreparee = $this->connexionBaseDonnees->prepare(
            "UPDATE emprunt
             SET statut = 'en_cours', date_emp = ?, date_validation = ?, date_retour_prevue = ?,
                 validation_non_lue = 0
             WHERE id = ? AND statut = 'en_attente'
               AND EXISTS (SELECT 1 FROM emprunt_livre WHERE id_emprunt = emprunt.id)"
            );

            $requetePreparee->execute([$maintenant, $maintenant, $dateRetourPrevue, $idEmprunt]);

            if ($requetePreparee->rowCount() !== 1) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            $this->connexionBaseDonnees->prepare(
                "UPDATE emprunt_livre SET statut = 'en_cours' WHERE id_emprunt = ? AND statut = 'en_attente'"
            )->execute([$idEmprunt]);
            $this->connexionBaseDonnees->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connexionBaseDonnees->inTransaction()) {
                $this->connexionBaseDonnees->rollBack();
            }
            throw $exception;
        }
    }

    public function renewEmprunt($idEmprunt, $joursProlongation, $maxRenouvellements): bool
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

        $ancienneDateRetour = (string) $emprunt['date_retour_prevue'];
        $nouvelleDateRetourFormatee = $nouvelleDateRetour->format('Y-m-d H:i:s');
        $this->connexionBaseDonnees->beginTransaction();

        try {
            $requetePreparee = $this->connexionBaseDonnees->prepare(
                'UPDATE emprunt SET date_retour_prevue = ?, nombre_renouvellements = nombre_renouvellements + 1
                 WHERE id = ? AND statut = \'en_cours\'
                   AND nombre_renouvellements < ? AND date_retour_prevue >= ?
                   AND date_retour_prevue = ?'
            );
            $requetePreparee->execute([
                $nouvelleDateRetourFormatee,
                $idEmprunt,
                $maxRenouvellements,
                date('Y-m-d'),
                $ancienneDateRetour,
            ]);

            if ($requetePreparee->rowCount() !== 1) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            $requeteCompteur = $this->connexionBaseDonnees->prepare(
                'SELECT nombre_renouvellements FROM emprunt WHERE id = ?'
            );
            $requeteCompteur->execute([$idEmprunt]);
            $nombreRenouvellement = (int) $requeteCompteur->fetchColumn();

            $requeteNotification = $this->connexionBaseDonnees->prepare(
                'INSERT INTO emprunt_prolongation
                    (id_emprunt, date_prolongation, ancienne_date_retour_prevue,
                     nouvelle_date_retour_prevue, nombre_renouvellement)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $requeteNotification->execute([
                $idEmprunt,
                date('Y-m-d H:i:s'),
                $ancienneDateRetour,
                $nouvelleDateRetourFormatee,
                $nombreRenouvellement,
            ]);
            $this->connexionBaseDonnees->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connexionBaseDonnees->inTransaction()) {
                $this->connexionBaseDonnees->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getProlongationsByEmprunt($idEmprunt): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT id, date_prolongation, ancienne_date_retour_prevue,
                    nouvelle_date_retour_prevue, nombre_renouvellement, notification_lue
             FROM emprunt_prolongation
             WHERE id_emprunt = ?
             ORDER BY nombre_renouvellement ASC'
        );
        $requetePreparee->execute([$idEmprunt]);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countProlongationsNonLues(): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM emprunt_prolongation WHERE notification_lue = 0'
        );
        $requetePreparee->execute();

        return (int) $requetePreparee->fetchColumn();
    }

    public function marquerProlongationsCommeLues($idEmprunt, $idsProlongations): bool
    {
        $idsProlongations = array_values(array_unique(array_filter(
            array_map('intval', $idsProlongations),
            static function ($idProlongation): bool {
                return $idProlongation > 0;
            }
        )));
        if ($idsProlongations === []) {
            return true;
        }

        $placeholders = implode(',', array_fill(0, count($idsProlongations), '?'));
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "UPDATE emprunt_prolongation SET notification_lue = 1
             WHERE id_emprunt = ? AND id IN ({$placeholders}) AND notification_lue = 0"
        );

        return $requetePreparee->execute(array_merge([$idEmprunt], $idsProlongations));
    }

    public function returnEmprunt($idEmprunt, $idEmpruntLivre, $etatExemplaire, $tauxPenaliteParJour): bool
    {
        $emprunt = $this->getEmpruntById($idEmprunt);

        if ($emprunt === null || $emprunt['statut'] !== 'en_cours' || empty($emprunt['date_retour_prevue'])) {
            return false;
        }

        $ligneEmprunt = null;
        foreach ($emprunt['livres'] as $livre) {
            if ((int) $livre['id_emprunt_livre'] === (int) $idEmpruntLivre) {
                $ligneEmprunt = $livre;
                break;
            }
        }

        if ($ligneEmprunt === null || $ligneEmprunt['statut_livre'] !== 'en_cours') {
            return false;
        }

        $nombreJoursRetard = $this->getNombreJoursRetard((string) $emprunt['date_retour_prevue']);
        $montantPenalite = round($nombreJoursRetard * $tauxPenaliteParJour, 2);
        $maintenant = date('Y-m-d H:i:s');

        $this->connexionBaseDonnees->beginTransaction();

        try {
            $requeteLivre = $this->connexionBaseDonnees->prepare(
                "UPDATE emprunt_livre
                 SET statut = 'rendu', date_retour_effective = ?, penalite = ?, etat_retour = ?
                 WHERE id = ? AND id_emprunt = ? AND statut = 'en_cours'"
            );
            $requeteLivre->execute([
                $maintenant,
                $montantPenalite,
                $etatExemplaire,
                $idEmpruntLivre,
                $idEmprunt,
            ]);

            if ($requeteLivre->rowCount() !== 1) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            if (!empty($ligneEmprunt['id_exemplaire'])) {
                if (!$this->getExemplaireModel()->markReturned((int) $ligneEmprunt['id_exemplaire'], $etatExemplaire)) {
                    throw new \RuntimeException('Impossible de mettre a jour l’exemplaire rendu.');
                }
            }

            $requeteLivresRestants = $this->connexionBaseDonnees->prepare(
                "SELECT COUNT(*) FROM emprunt_livre
                 WHERE id_emprunt = ? AND statut = 'en_cours'"
            );
            $requeteLivresRestants->execute([$idEmprunt]);

            $nombreLivresRestants = (int) $requeteLivresRestants->fetchColumn();
            $statutEmpruntAttendu = 'en_cours';

            if ($nombreLivresRestants === 0) {
                $requeteEmprunt = $this->connexionBaseDonnees->prepare(
                    "UPDATE emprunt
                     SET statut = 'rendu', date_retour_effective = ?, date_rendu = ?,
                         penalite = (SELECT COALESCE(SUM(penalite), 0) FROM emprunt_livre WHERE id_emprunt = ?)
                     WHERE id = ? AND statut = 'en_cours'"
                );
                $requeteEmprunt->execute([$maintenant, $maintenant, $idEmprunt, $idEmprunt]);
                $statutEmpruntAttendu = 'rendu';
            } else {
                $requeteEmprunt = $this->connexionBaseDonnees->prepare(
                    'UPDATE emprunt
                     SET penalite = (SELECT COALESCE(SUM(penalite), 0) FROM emprunt_livre WHERE id_emprunt = ?)
                     WHERE id = ? AND statut = \'en_cours\''
                );
                $requeteEmprunt->execute([$idEmprunt, $idEmprunt]);
            }
            $requeteStatutEmprunt = $this->connexionBaseDonnees->prepare(
                'SELECT statut FROM emprunt WHERE id = ?'
            );
            $requeteStatutEmprunt->execute([$idEmprunt]);
            if ($requeteStatutEmprunt->fetchColumn() !== $statutEmpruntAttendu) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            $this->connexionBaseDonnees->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connexionBaseDonnees->inTransaction()) {
                $this->connexionBaseDonnees->rollBack();
            }
            throw $exception;
        }
    }

    public function cancelEmprunt($idEmprunt): bool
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

            foreach ($emprunt['livres'] as $livre) {
                if (
                    in_array($livre['statut_livre'], ['en_attente', 'en_cours'], true)
                    && !empty($livre['id_exemplaire'])
                ) {
                    $this->getExemplaireModel()->releaseReservation((int) $livre['id_exemplaire']);
                }
            }

            $this->connexionBaseDonnees->prepare(
                "UPDATE emprunt_livre SET statut = 'annule'
                 WHERE id_emprunt = ? AND statut IN ('en_attente', 'en_cours')"
            )->execute([$idEmprunt]);

            $this->connexionBaseDonnees->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connexionBaseDonnees->inTransaction()) {
                $this->connexionBaseDonnees->rollBack();
            }
            throw $exception;
        }
    }

    public function countOpenEmpruntsByUtilisateur($idUtilisateur): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT COUNT(*) FROM emprunt_livre el
             INNER JOIN emprunt em ON em.id = el.id_emprunt
             WHERE em.id_utilisateur = ? AND em.statut IN ('en_attente', 'en_cours')
               AND el.statut IN ('en_attente', 'en_cours')"
        );
        $requetePreparee->execute([$idUtilisateur]);

        return (int) $requetePreparee->fetchColumn();
    }

    public function countEmpruntsByStatut($statut): int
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

    public function getTotalPenalitesByUtilisateur($idUtilisateur): float
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT COALESCE(SUM(el.penalite), 0)
             FROM emprunt_livre el
             INNER JOIN emprunt em ON em.id = el.id_emprunt
             WHERE em.id_utilisateur = ?'
        );
        $requetePreparee->execute([$idUtilisateur]);

        return (float) $requetePreparee->fetchColumn();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getPenalitesByUtilisateur($idUtilisateur): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT el.id AS id_emprunt_livre, el.date_retour_effective, el.penalite,
                    l.titre, em.date_retour_prevue, em.id_utilisateur
             FROM emprunt_livre el
             INNER JOIN emprunt em ON em.id = el.id_emprunt
             INNER JOIN livre l ON l.id = el.id_livre
             WHERE em.id_utilisateur = ? AND el.penalite > 0
             ORDER BY el.date_retour_effective DESC"
        );
        $requetePreparee->execute([$idUtilisateur]);

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getAndMarkValidationNotifications($idUtilisateur): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT em.id, em.date_validation, GROUP_CONCAT(l.titre, ', ') AS titres_livres
             FROM emprunt em
             INNER JOIN emprunt_livre el ON el.id_emprunt = em.id
             INNER JOIN livre l ON l.id = el.id_livre
             WHERE em.id_utilisateur = ? AND em.validation_non_lue = 0
               AND em.statut IN ('en_cours', 'rendu')
             GROUP BY em.id, em.date_validation
             ORDER BY em.date_validation DESC"
        );
        $requetePreparee->execute([$idUtilisateur]);
        $notifications = $requetePreparee->fetchAll(PDO::FETCH_ASSOC);

        if ($notifications !== []) {
            $idsEmprunts = array_map('intval', array_column($notifications, 'id'));
            $placeholders = implode(',', array_fill(0, count($idsEmprunts), '?'));
            $requeteMarquerLues = $this->connexionBaseDonnees->prepare(
                "UPDATE emprunt SET validation_non_lue = 1
                 WHERE id_utilisateur = ? AND id IN ({$placeholders}) AND validation_non_lue = 0"
            );
            $requeteMarquerLues->execute(array_merge([$idUtilisateur], $idsEmprunts));
        }

        return $notifications;
    }

    /**
     * @param array<int,array<string,mixed>> $emprunts
     * @return array<int,array<string,mixed>>
     */
    private function ajouterLivres(array $emprunts): array
    {
        foreach ($emprunts as &$emprunt) {
            $requeteLivres = $this->connexionBaseDonnees->prepare(
                'SELECT el.id AS id_emprunt_livre, el.id_livre, el.id_exemplaire,
                        el.statut AS statut_livre, el.date_retour_effective,
                        el.penalite AS penalite_livre, el.etat_retour,
                        l.titre, l.couverture, l.rayon,
                        a.nom AS auteur_nom, a.prenom AS auteur_prenom,
                        g.nom AS genre_nom,
                        ex.code_inventaire, ex.etat AS exemplaire_etat
                 FROM emprunt_livre el
                 INNER JOIN livre l ON l.id = el.id_livre
                 INNER JOIN auteur a ON a.id = l.id_auteur
                 INNER JOIN genre g ON g.id = l.id_genre
                 LEFT JOIN exemplaire ex ON ex.id = el.id_exemplaire
                 WHERE el.id_emprunt = ?
                 ORDER BY el.id ASC'
            );
            $requeteLivres->execute([(int) $emprunt['id']]);
            $emprunt['livres'] = $requeteLivres->fetchAll(PDO::FETCH_ASSOC);
        }
        unset($emprunt);

        return $emprunts;
    }

    /**
     * @param array<string,mixed> $emprunt
     */
    public function isEmpruntEnRetard($emprunt): bool
    {
        if (($emprunt['statut'] ?? '') !== 'en_cours' || empty($emprunt['date_retour_prevue'])) {
            return false;
        }

        return substr((string) $emprunt['date_retour_prevue'], 0, 10) < date('Y-m-d');
    }

    private function getNombreJoursRetard($dateRetourPrevue): int
    {
        $datePrevue = new DateTimeImmutable(substr($dateRetourPrevue, 0, 10));
        $dateRetour = new DateTimeImmutable(date('Y-m-d'));

        if ($dateRetour <= $datePrevue) {
            return 0;
        }

        return (int) $datePrevue->diff($dateRetour)->days;
    }

    private function getExemplaireModel(): Exemplaire
    {
        return new Exemplaire($this->connexionBaseDonnees);
    }
}
