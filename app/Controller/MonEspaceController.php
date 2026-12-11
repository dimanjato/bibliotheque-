<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Tableau de bord de l'espace membre.
 */
class MonEspaceController extends BaseController
{
    public function index(): void
    {
        $idUtilisateur = $this->session->getConnectedUtilisateurId();

        if ($idUtilisateur === null) {
            $this->redirect('/connexion');
            return;
        }

        $empruntModel = $this->getEmpruntModel();
        $emprunts = $empruntModel->getEmpruntsByUtilisateur($idUtilisateur);

        $empruntsEnCours = [];
        $historique = [];

        foreach ($emprunts as $emprunt) {
            if (in_array($emprunt['statut'], ['en_attente', 'en_cours'], true)) {
                $empruntsEnCours[] = $emprunt;
            } else {
                $historique[] = $emprunt;
            }
        }

        $triEnCours = $this->getQueryValue('triEnCours');
        $ordreEnCours = $this->getQueryValue('ordreEnCours');
        $triHistorique = $this->getQueryValue('triHistorique');
        $ordreHistorique = $this->getQueryValue('ordreHistorique');

        $this->trierEmprunts($empruntsEnCours, $triEnCours, $ordreEnCours);
        $this->trierEmprunts($historique, $triHistorique, $ordreHistorique);

        $this->render('utilisateur/tableau-de-bord', [
            'titrePage' => 'Mon espace',
            'navActive' => 'tableau-de-bord',
            'empruntsEnCours' => $empruntsEnCours,
            'historique' => array_slice($historique, 0, 5),
            'triEnCours' => $triEnCours,
            'ordreEnCours' => $ordreEnCours,
            'triHistorique' => $triHistorique,
            'ordreHistorique' => $ordreHistorique,
            'nombreFavoris' => $this->getFavoriModel()->countFavorisByUtilisateur($idUtilisateur),
            'totalPenalites' => $empruntModel->getTotalPenalitesByUtilisateur($idUtilisateur),
        ]);
    }

    /**
     * @param array<int,array<string,mixed>> $emprunts
     */
    private function trierEmprunts(array &$emprunts, string $tri, string $ordre): void
    {
        $colonnesTriees = [
            'livre' => 'titre',
            'statut' => 'statut',
            'retour' => 'date_retour_prevue',
            'retour_effectif' => 'date_retour_effective',
            'penalite' => 'penalite',
        ];

        $colonne = $colonnesTriees[$tri] ?? null;
        if ($colonne === null) {
            return;
        }

        $direction = strtolower($ordre) === 'desc' ? -1 : 1;
        usort($emprunts, function (array $premier, array $second) use ($colonne, $direction): int {
            $valeurPremier = $premier[$colonne] ?? '';
            $valeurSecond = $second[$colonne] ?? '';

            if ($colonne === 'penalite') {
                $comparaison = (float) $valeurPremier <=> (float) $valeurSecond;
            } else {
                $comparaison = strcmp(strtolower((string) $valeurPremier), strtolower((string) $valeurSecond));
            }

            return $comparaison * $direction;
        });
    }
}
