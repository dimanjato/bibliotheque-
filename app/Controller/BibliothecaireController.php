<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Tableau de bord de l'espace bibliothecaire.
 */
class BibliothecaireController extends BaseController
{
    public function index(): void
    {
        $livreModel = $this->getLivreModel();
        $exemplaireModel = $this->getExemplaireModel();
        $empruntModel = $this->getEmpruntModel();
        $utilisateurModel = $this->getUtilisateurModel();
        $parametreModel = $this->getParametreModel();
        $seuilStockBas = $parametreModel->getEntier('seuil_stock_bas', 2);
        $nombreLivresStockBas = $livreModel->countLivresStockBas($seuilStockBas);

        $this->render('bibliothecaire/tableau-de-bord', [
            'titrePage' => 'Espace bibliothecaire',
            'navActive' => 'tableau-de-bord',
            'nombreLivres' => $livreModel->countLivres(),
            'nombreExemplaires' => $exemplaireModel->countAll(),
            'nombreExemplairesDisponibles' => $exemplaireModel->countAvailable(),
            'empruntsEnAttente' => $empruntModel->countEmpruntsByStatut('en_attente'),
            'empruntsEnCours' => $empruntModel->countEmpruntsByStatut('en_cours'),
            'empruntsEnRetard' => $empruntModel->countEmpruntsEnRetard(),
            'prolongationsNonLues' => $empruntModel->countProlongationsNonLues(),
            'membresEnAttente' => $utilisateurModel->countUtilisateurs('en_attente'),
            'derniersEmprunts' => array_slice($empruntModel->getAllEmprunts(), 0, 6),
            'seuilStockBas' => $seuilStockBas,
            'nombreLivresStockBas' => $nombreLivresStockBas,
        ]);
    }
}
