<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Page d'accueil publique: presente la bibliotheque et quelques livres recents.
 */
class AccueilController extends BaseController
{
    public function index(): void
    {
        $livreModel = $this->getLivreModel();

        $this->render('visiteur/accueil', [
            'titrePage' => 'Accueil',
            'navActive' => 'accueil',
            'livresRecents' => $livreModel->getLivresRecents(3),
            'nombreLivres' => $livreModel->countLivres(),
        ]);
    }
}
