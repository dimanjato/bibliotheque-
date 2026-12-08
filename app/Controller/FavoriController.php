<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;

/**
 * Liste de souhaits / favoris du membre.
 */
class FavoriController extends BaseController
{
    public function index(): void
    {
        $idUtilisateur = $this->session->getConnectedUtilisateurId();

        if ($idUtilisateur === null) {
            $this->redirect('/connexion');
            return;
        }

        $pagination = Pagination::paginate(
            $this->getFavoriModel()->getFavorisByUtilisateur($idUtilisateur),
            $this->getQueryInt('page') ?? 1,
            [],
            'page',
            $this->getQueryInt('perPage') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $this->render('utilisateur/favoris', [
            'titrePage' => 'Mes favoris',
            'navActive' => 'favoris',
            'favoris' => $pagination['items'],
            'pagination' => $pagination,
        ]);
    }

    public function add(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/catalogue');
            return;
        }

        $idUtilisateur = $this->session->getConnectedUtilisateurId();
        $idLivre = (int) $this->getRequestValue('idLivre');

        if ($idUtilisateur === null) {
            $this->session->setFlash('error', 'Veuillez vous connecter pour ajouter un favori.');
            $this->redirect('/connexion');
            return;
        }

        if ($idLivre <= 0 || $this->getLivreModel()->getLivreById($idLivre) === null) {
            $this->session->setFlash('error', 'Livre introuvable.');
            $this->redirect('/catalogue');
            return;
        }

        $this->getFavoriModel()->addFavori($idUtilisateur, $idLivre);
        $this->session->setFlash('success', 'Livre ajoute a vos favoris.');
        $this->redirect('/catalogue/' . $idLivre);
    }

    public function remove(string $idLivre): void
    {
        $idLivre = (int) $idLivre;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/utilisateur/favoris');
            return;
        }

        $idUtilisateur = $this->session->getConnectedUtilisateurId();

        if ($idUtilisateur === null) {
            $this->redirect('/connexion');
            return;
        }

        $this->getFavoriModel()->removeFavori($idUtilisateur, $idLivre);
        $this->session->setFlash('success', 'Livre retire de vos favoris.');
        $this->redirect('/utilisateur/favoris');
    }
}
