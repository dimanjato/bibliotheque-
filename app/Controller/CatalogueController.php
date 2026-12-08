<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;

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
        $idAuteur = $this->getQueryInt('idAuteur');
        $disponibilite = $this->getQueryValue('disponibilite');

        $livreModel = $this->getLivreModel();
        $pagination = Pagination::paginate(
            $livreModel->getLivres($recherche, $idGenre, $idAuteur, $disponibilite),
            $this->getQueryInt('page') ?? 1,
            [
                'recherche' => $recherche,
                'idGenre' => $idGenre,
                'idAuteur' => $idAuteur,
                'disponibilite' => $disponibilite,
            ],
            'page',
            $this->getQueryInt('perPage') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $this->render('visiteur/catalogue', [
            'titrePage' => 'Catalogue',
            'navActive' => 'catalogue',
            'recherche' => $recherche,
            'idGenre' => $idGenre,
            'idAuteur' => $idAuteur,
            'disponibilite' => $disponibilite,
            'livres' => $pagination['items'],
            'pagination' => $pagination,
            'genres' => $this->getGenreModel()->getAll(),
            'auteurs' => $this->getAuteurModel()->getAll(),
            'idsPanier' => $this->getIdsPanier(),
        ]);
    }

    /**
     * Affiche la fiche detaillee d'un livre.
     */
    public function show(string $idLivre): void
    {
        $idLivre = (int) $idLivre;
        $livre = $this->getLivreModel()->getLivreById($idLivre);

        if ($livre === null) {
            $this->app->halt(404, 'Livre introuvable.');
            return;
        }

        $idUtilisateur = $this->session->getConnectedUtilisateurId();
        $utilisateurConnecte = $this->getConnectedUtilisateur();
        $estConnecte = $idUtilisateur !== null;
        $avisModel = $this->getAvisModel();
        $favoriModel = $this->getFavoriModel();
        $empruntModel = $this->getEmpruntModel();
        $paginationAvis = Pagination::paginate(
            $avisModel->getAvisByLivre($idLivre),
            $this->getQueryInt('pageAvis') ?? 1,
            [],
            'pageAvis',
            $this->getQueryInt('perPageAvis') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $estFavori = $estConnecte && $favoriModel->isFavori($idUtilisateur, $idLivre);
        $aDejaEmprunte = $estConnecte && $empruntModel->hasOpenEmpruntForLivre($idUtilisateur, $idLivre);
        $compteActif = ($utilisateurConnecte['statut'] ?? '') === 'actif';
        $nombreDisponibles = (int) ($livre['nombre_exemplaires_disponibles'] ?? 0);

        $this->render('visiteur/livre-detail', [
            'titrePage' => (string) $livre['titre'],
            'navActive' => 'catalogue',
            'livre' => $livre,
            'avis' => $paginationAvis['items'],
            'paginationAvis' => $paginationAvis,
            'moyenneNotes' => $avisModel->getMoyenneNoteByLivre($idLivre),
            'avisUtilisateur' => $estConnecte
                ? $avisModel->getAvisByUtilisateurAndLivre($idUtilisateur, $idLivre)
                : null,
            'estFavori' => $estFavori,
            'aDejaEmprunte' => $aDejaEmprunte,
            'peutEmprunter' => $estConnecte && $compteActif && $nombreDisponibles > 0 && !$aDejaEmprunte,
            'estDansPanier' => in_array($idLivre, $this->getIdsPanier(), true),
            'nombreDisponibles' => $nombreDisponibles,
        ]);
    }

    /**
     * @return array<int,int>
     */
    private function getIdsPanier(): array
    {
        $idsPanier = $this->session->get('panier_emprunt', []);

        return is_array($idsPanier) ? array_values(array_map('intval', $idsPanier)) : [];
    }
}
