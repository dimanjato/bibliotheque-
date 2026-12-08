<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Catalogue visiteur: liste des livres (recherche + filtre par genre) et fiche
 * detaillee d'un livre.
 */
class CatalogueController extends BaseController
{
    /**
     * Affiche la liste des livres avec la recherche et le filtre par genre.
     */
    public function index(): void
    {
        $recherche = $this->getQueryValue('recherche');
        $idGenre = $this->getQueryInt('idGenre');

        $livreModel = $this->getLivreModel();

        $this->render('visiteur/catalogue', [
            'titrePage' => 'Catalogue',
            'navActive' => 'catalogue',
            'recherche' => $recherche,
            'idGenre' => $idGenre,
            'livres' => $livreModel->getLivres($recherche, $idGenre),
            'genres' => $livreModel->getGenres(),
        ]);
    }

    /**
     * Affiche la fiche detaillee d'un livre.
     */
    public function show(int $idLivre): void
    {
        $livre = $this->getLivreModel()->getLivreById($idLivre);

        if ($livre === null) {
            $this->app->halt(404, 'Livre introuvable.');
            return;
        }

        $this->render('visiteur/livre-detail', [
            'titrePage' => (string) $livre['titre'],
            'navActive' => 'catalogue',
            'livre' => $livre,
        ]);
    }
}
