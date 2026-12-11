<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Tableau de bord de l'espace administrateur.
 */
class AdminController extends BaseController
{
    public function index(): void
    {
        $administrationModel = $this->getAdministrationModel();
        $livreModel = $this->getLivreModel();
        $seuilStockBas = $this->getParametreModel()->getEntier('seuil_stock_bas', 2);
        $livresStockBas = $livreModel->getLivresStockBas($seuilStockBas);

        $this->render('admin/tableau-de-bord', [
            'titrePage' => 'Administration',
            'navActive' => 'tableau-de-bord',
            'statistiques' => $administrationModel->getDashboardStats(),
            'livresLesPlusEmpruntes' => $administrationModel->getLivresLesPlusEmpruntes(),
            'seuilStockBas' => $seuilStockBas,
            'livresStockBas' => $livresStockBas,
        ]);
    }

    public function corbeilleLivres(): void
    {
        $livreModel = $this->getLivreModel();

        $this->render('admin/corbeille-livres', [
            'titrePage' => 'Corbeille définitive des livres',
            'navActive' => 'corbeille-admin',
            'livresSupprimes' => $livreModel->getLivresSupprimes(),
            'journalSuppressions' => $livreModel->getJournalSuppressionsLivres(),
        ]);
    }

    public function supprimerDefinitivementLivre(string $idLivre): void
    {
        $idLivre = (int) $idLivre;

        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/admin/livres/corbeille');
            return;
        }

        $idAdministrateur = $this->session->getConnectedUtilisateurId();

        if ($idAdministrateur === null
            || !$this->getLivreModel()->supprimerDefinitivementLivre($idLivre, $idAdministrateur)) {
            $this->session->setFlash(
                'error',
                'Suppression definitive impossible: le livre est introuvable, encore actif ou utilise par un emprunt.'
            );
            $this->redirect('/admin/livres/corbeille');
            return;
        }

        $this->session->setFlash('success', 'Livre supprime definitivement. L’action a ete ajoutee au journal.');
        $this->redirect('/admin/livres/corbeille');
    }
}
