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
        $empruntModel = $this->getEmpruntModel();
        $utilisateurModel = $this->getUtilisateurModel();

        $this->render('bibliothecaire/tableau-de-bord', [
            'titrePage' => 'Espace bibliothecaire',
            'navActive' => 'tableau-de-bord',
            'nombreLivres' => $livreModel->countLivres(),
            'nombreExemplaires' => $livreModel->countExemplaires(),
            'nombreExemplairesDisponibles' => $livreModel->countExemplairesDisponibles(),
            'empruntsEnAttente' => $empruntModel->countEmpruntsByStatut('en_attente'),
            'empruntsEnCours' => $empruntModel->countEmpruntsByStatut('en_cours'),
            'empruntsEnRetard' => $empruntModel->countEmpruntsEnRetard(),
            'membresEnAttente' => $utilisateurModel->countUtilisateurs('en_attente'),
            'derniersEmprunts' => array_slice($empruntModel->getAllEmprunts(), 0, 6),
        ]);
    }
}
