<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;

class UtilisateurController extends BaseController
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
        $empruntsEnRetard = $empruntModel->getEmpruntsEnRetardByUtilisateur($idUtilisateur);
        $empruntsEnCours = [];
        $historique = [];

        foreach ($emprunts as $emprunt) {
            if (in_array($emprunt['statut'], ['en_attente', 'en_cours'], true)) {
                $empruntsEnCours[] = $emprunt;
            } else {
                $historique[] = $emprunt;
            }
        }
        $paginationEnCours = Pagination::paginate(
            $empruntsEnCours,
            $this->getQueryInt('pageEnCours') ?? 1,
            [],
            'pageEnCours',
            $this->getQueryInt('perPageEnCours') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $this->render('utilisateur/tableau-de-bord', [
            'titrePage' => 'Mon espace',
            'navActive' => 'tableau-de-bord',
            'empruntsEnCours' => $paginationEnCours['items'],
            'nombreEmpruntsEnCours' => $paginationEnCours['totalItems'],
            'paginationEnCours' => $paginationEnCours,
            'historique' => array_slice($historique, 0, 5),
            'nombreFavoris' => $this->getFavoriModel()->countFavorisByUtilisateur($idUtilisateur),
            'totalPenalites' => $empruntModel->getTotalPenalitesByUtilisateur($idUtilisateur),
            'alertesEmprunts' => $empruntModel->getAndMarkValidationNotifications($idUtilisateur),
            'empruntsEnRetard' => $empruntsEnRetard,
        ]);
    }
}
