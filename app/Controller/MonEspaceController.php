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

        $this->render('utilisateur/tableau-de-bord', [
            'titrePage' => 'Mon espace',
            'navActive' => 'tableau-de-bord',
            'empruntsEnCours' => $empruntsEnCours,
            'historique' => array_slice($historique, 0, 5),
            'nombreFavoris' => $this->getFavoriModel()->countFavorisByUtilisateur($idUtilisateur),
            'totalPenalites' => $empruntModel->getTotalPenalitesByUtilisateur($idUtilisateur),
        ]);
    }
}
