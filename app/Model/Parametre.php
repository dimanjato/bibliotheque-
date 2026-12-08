<?php

declare(strict_types=1);

namespace App\Model;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Modele de la table `parametre` (cle / valeur).
 *
 * Centralise les regles metier configurables: duree d'emprunt, quota,
 * prolongation, nombre de renouvellements et penalite par jour.
 */
class Parametre
{
    /** @var PDO */
    private $connexionBaseDonnees;

    public function __construct(PDO $connexionBaseDonnees)
    {
        $this->connexionBaseDonnees = $connexionBaseDonnees;
    }

    public function getValeur(string $cle, string $valeurParDefaut = ''): string
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT valeur FROM parametre WHERE cle = ? LIMIT 1'
        );
        $requetePreparee->execute([$cle]);
        $valeur = $requetePreparee->fetchColumn();

        return $valeur === false ? $valeurParDefaut : (string) $valeur;
    }

    public function getEntier(string $cle, int $valeurParDefaut): int
    {
        $valeur = $this->getValeur($cle, (string) $valeurParDefaut);

        return (int) $valeur;
    }

    public function getDecimal(string $cle, float $valeurParDefaut): float
    {
        $valeur = $this->getValeur($cle, (string) $valeurParDefaut);

        return (float) $valeur;
    }

    /**
     * @return array<string,string>
     */
    public function getAll(): array
    {
        $requetePreparee = $this->connexionBaseDonnees->prepare(
            'SELECT cle, valeur FROM parametre ORDER BY cle ASC'
        );
        $requetePreparee->execute();

        $parametres = [];
        foreach ($requetePreparee->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $parametres[(string) $ligne['cle']] = (string) $ligne['valeur'];
        }

        return $parametres;
    }

    public function updateValeur(string $cle, string $valeur): bool
    {
        $requeteExistence = $this->connexionBaseDonnees->prepare(
            'SELECT COUNT(*) FROM parametre WHERE cle = ?'
        );
        $requeteExistence->execute([$cle]);

        if ((int) $requeteExistence->fetchColumn() > 0) {
            $requeteMiseAJour = $this->connexionBaseDonnees->prepare(
                'UPDATE parametre SET valeur = ? WHERE cle = ?'
            );

            return $requeteMiseAJour->execute([$valeur, $cle]);
        }

        $requeteInsertion = $this->connexionBaseDonnees->prepare(
            'INSERT INTO parametre (cle, valeur) VALUES (?, ?)'
        );

        return $requeteInsertion->execute([$cle, $valeur]);
    }

    /**
     * @param array<string,string> $valeurs
     */
    public function updateValeurs(array $valeurs): bool
    {
        $this->connexionBaseDonnees->beginTransaction();

        try {
            foreach ($valeurs as $cle => $valeur) {
                if (!$this->updateValeur($cle, $valeur)) {
                    throw new RuntimeException('La mise a jour du parametre ' . $cle . ' a echoue.');
                }
            }

            $this->connexionBaseDonnees->commit();

            return true;
        } catch (Throwable $exception) {
            $this->connexionBaseDonnees->rollBack();
            throw $exception;
        }
    }
}
