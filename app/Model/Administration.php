<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Donnees du tableau de bord et gestion des comptes staff.
 */
class Administration
{
    private const ROLES_STAFF = ['Bibliothecaire', 'Administrateur'];

    /** @var PDO */
    private $connexionBaseDonnees;

    public function __construct(PDO $connexionBaseDonnees)
    {
        $this->connexionBaseDonnees = $connexionBaseDonnees;
    }

    /**
     * @return array<string,int|float>
     */
    public function getDashboardStats(): array
    {
        $nombreMembres = $this->getCount(
            "SELECT COUNT(*) FROM utilisateur u INNER JOIN role r ON r.id = u.id_role
             WHERE r.nom = 'Utilisateur'"
        );
        $nombreBibliothecaires = $this->getCount(
            "SELECT COUNT(*) FROM utilisateur u INNER JOIN role r ON r.id = u.id_role
             WHERE r.nom = 'Bibliothecaire'"
        );
        $nombreAdministrateurs = $this->getCount(
            "SELECT COUNT(*) FROM utilisateur u INNER JOIN role r ON r.id = u.id_role
             WHERE r.nom = 'Administrateur'"
        );
        $nombreLivres = $this->getCount('SELECT COUNT(*) FROM livre');
        $nombreExemplaires = $this->getCount('SELECT COUNT(*) FROM exemplaire');
        $nombreExemplairesDisponibles = $this->getCount(
            "SELECT COUNT(*) FROM exemplaire WHERE disponible = 1 AND etat IN ('neuf', 'bon_etat')"
        );
        $nombreEmpruntsActifs = $this->getCount(
            "SELECT COUNT(*) FROM emprunt WHERE statut IN ('en_attente', 'en_cours')"
        );
        $nombreEmpruntsEnRetard = $this->getCount(
            "SELECT COUNT(*) FROM emprunt
             WHERE statut = 'en_cours' AND date_retour_prevue IS NOT NULL AND date_retour_prevue < ?",
            [date('Y-m-d')]
        );

        $debutMois = new DateTimeImmutable('first day of this month 00:00:00');
        $debutMoisProchain = $debutMois->modify('+1 month');
        $requeteFrequentation = $this->connexionBaseDonnees->prepare(
            "SELECT COUNT(DISTINCT id_utilisateur) FROM emprunt
             WHERE statut <> 'annule' AND date_emp >= ? AND date_emp < ?"
        );
        $requeteFrequentation->execute([
            $debutMois->format('Y-m-d H:i:s'),
            $debutMoisProchain->format('Y-m-d H:i:s'),
        ]);
        $frequentationMensuelle = (int) $requeteFrequentation->fetchColumn();

        return [
            'nombreMembres' => $nombreMembres,
            'nombreBibliothecaires' => $nombreBibliothecaires,
            'nombreAdministrateurs' => $nombreAdministrateurs,
            'nombreLivres' => $nombreLivres,
            'nombreExemplaires' => $nombreExemplaires,
            'nombreExemplairesDisponibles' => $nombreExemplairesDisponibles,
            'nombreEmpruntsActifs' => $nombreEmpruntsActifs,
            'nombreEmpruntsEnRetard' => $nombreEmpruntsEnRetard,
            'tauxRetard' => $nombreEmpruntsActifs === 0
                ? 0.0
                : round($nombreEmpruntsEnRetard * 100 / $nombreEmpruntsActifs, 1),
            'frequentationMensuelle' => $frequentationMensuelle,
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getLivresLesPlusEmpruntes(int $limite = 5, string $tri = '', string $ordre = ''): array
    {
        $colonnesTriees = [
            'livre' => 'l.titre',
            'auteur' => "a.nom || ' ' || COALESCE(a.prenom, '')",
            'emprunts' => 'nombre_emprunts',
        ];
        $colonneTri = $colonnesTriees[$tri] ?? 'nombre_emprunts';
        $directionTri = strtolower($ordre) === 'asc' ? 'ASC' : 'DESC';

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT l.id, l.titre, a.nom AS auteur_nom, a.prenom AS auteur_prenom,
                    COUNT(em.id) AS nombre_emprunts
             FROM livre l
             INNER JOIN auteur a ON a.id = l.id_auteur
             LEFT JOIN emprunt em ON em.id_livre = l.id AND em.statut <> 'annule'
             GROUP BY l.id, l.titre, a.nom, a.prenom
             HAVING COUNT(em.id) > 0
             ORDER BY " . $colonneTri . " " . $directionTri . ", l.titre ASC
             LIMIT ?"
        );
        $requetePreparee->bindValue(1, max(1, $limite), PDO::PARAM_INT);
        $requetePreparee->execute();

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getStaffAccounts(string $tri = '', string $ordre = ''): array
    {
        $colonnesTriees = [
            'nom' => 'u.nom',
            'email' => 'u.email',
            'role' => 'r.nom',
            'statut' => 'u.statut',
            'inscription' => 'u.date_inscription',
        ];
        $colonneTri = $colonnesTriees[$tri] ?? 'u.nom';
        $directionTri = strtolower($ordre) === 'desc' ? 'DESC' : 'ASC';

        $requetePreparee = $this->connexionBaseDonnees->prepare(
            "SELECT u.id, u.nom, u.email, u.statut, u.date_inscription, r.nom AS role_nom
             FROM utilisateur u
             INNER JOIN role r ON r.id = u.id_role
             WHERE r.nom IN ('Bibliothecaire', 'Administrateur')
             ORDER BY " . $colonneTri . " " . $directionTri . ", u.nom ASC"
        );
        $requetePreparee->execute();

        return $requetePreparee->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createStaffAccount(
        string $nomUtilisateur,
        string $emailUtilisateur,
        string $motDePasse,
        string $nomRole
    ): int {
        if (!in_array($nomRole, self::ROLES_STAFF, true)) {
            throw new RuntimeException('Role staff invalide.');
        }

        $requeteRole = $this->connexionBaseDonnees->prepare(
            'SELECT id FROM role WHERE nom = ? LIMIT 1'
        );
        $requeteRole->execute([$nomRole]);
        $idRole = $requeteRole->fetchColumn();

        if ($idRole === false) {
            throw new RuntimeException('Role staff introuvable.');
        }

        $requeteInsertion = $this->connexionBaseDonnees->prepare(
            'INSERT INTO utilisateur (nom, email, pwd_hash, id_role, statut, date_inscription)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $requeteInsertion->execute([
            $nomUtilisateur,
            $emailUtilisateur,
            password_hash($motDePasse, PASSWORD_DEFAULT),
            (int) $idRole,
            'actif',
            date('Y-m-d H:i:s'),
        ]);

        return (int) $this->connexionBaseDonnees->lastInsertId();
    }

    public function deleteStaffAccount(int $idUtilisateur, int $idAdministrateurConnecte): bool
    {
        if ($idUtilisateur <= 0 || $idUtilisateur === $idAdministrateurConnecte) {
            return false;
        }

        $this->connexionBaseDonnees->beginTransaction();

        try {
            $requeteRole = $this->connexionBaseDonnees->prepare(
                'SELECT r.nom FROM utilisateur u
                 INNER JOIN role r ON r.id = u.id_role
                 WHERE u.id = ? LIMIT 1'
            );
            $requeteRole->execute([$idUtilisateur]);
            $nomRole = $requeteRole->fetchColumn();

            if (!is_string($nomRole) || !in_array($nomRole, self::ROLES_STAFF, true)) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            if ($nomRole === 'Administrateur' && $this->getDashboardAdminCount() <= 1) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            if ($this->hasActivityReferences($idUtilisateur)) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            $requeteJetons = $this->connexionBaseDonnees->prepare(
                'DELETE FROM auth_token WHERE id_utilisateur = ?'
            );
            $requeteJetons->execute([$idUtilisateur]);

            $requeteSuppression = $this->connexionBaseDonnees->prepare(
                "DELETE FROM utilisateur
                 WHERE id = ? AND id_role IN (
                     SELECT id FROM role WHERE nom IN ('Bibliothecaire', 'Administrateur')
                 )"
            );
            $requeteSuppression->execute([$idUtilisateur]);

            if ($requeteSuppression->rowCount() !== 1) {
                $this->connexionBaseDonnees->rollBack();
                return false;
            }

            $this->connexionBaseDonnees->commit();

            return true;
        } catch (Throwable $exception) {
            $this->connexionBaseDonnees->rollBack();
            throw $exception;
        }
    }

    private function getDashboardAdminCount(): int
    {
        return $this->getCount(
            "SELECT COUNT(*) FROM utilisateur u INNER JOIN role r ON r.id = u.id_role
             WHERE r.nom = 'Administrateur'"
        );
    }

    private function hasActivityReferences(int $idUtilisateur): bool
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT
                (SELECT COUNT(*) FROM emprunt WHERE id_utilisateur = ?) +
                (SELECT COUNT(*) FROM avis WHERE id_utilisateur = ?) +
                (SELECT COUNT(*) FROM favori WHERE id_utilisateur = ?) +
                (SELECT COUNT(*) FROM employer WHERE id_utilisateur = ?) AS total'
        );
        $requetePreparee->execute([
            $idUtilisateur,
            $idUtilisateur,
            $idUtilisateur,
            $idUtilisateur,
        ]);

        return (int) $requetePreparee->fetchColumn() > 0;
    }

    /**
     * @param array<int,mixed> $valeursParametres
     */
    private function getCount(string $requeteSql, array $valeursParametres = []): int
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare($requeteSql);
        $requetePreparee->execute($valeursParametres);

        return (int) $requetePreparee->fetchColumn();
    }
}
