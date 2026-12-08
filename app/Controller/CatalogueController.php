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
        $idAuteur = $this->getQueryInt('idAuteur');
        $disponibilite = $this->getQueryValue('disponibilite');

        $livreModel = $this->getLivreModel();

        $this->render('visiteur/catalogue', [
            'titrePage' => 'Catalogue',
            'navActive' => 'catalogue',
            'recherche' => $recherche,
            'idGenre' => $idGenre,
            'idAuteur' => $idAuteur,
            'disponibilite' => $disponibilite,
            'livres' => $livreModel->getLivres($recherche, $idGenre, $idAuteur, $disponibilite),
            'genres' => $this->getGenreModel()->getAll(),
            'auteurs' => $this->getAuteurModel()->getAll(),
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

        $estFavori = $estConnecte && $favoriModel->isFavori($idUtilisateur, $idLivre);
        $aDejaEmprunte = $estConnecte && $empruntModel->hasOpenEmpruntForLivre($idUtilisateur, $idLivre);
        $compteActif = ($utilisateurConnecte['statut'] ?? '') === 'actif';
        $nombreDisponibles = (int) ($livre['nombre_exemplaires_disponibles'] ?? 0);

        $this->render('visiteur/livre-detail', [
            'titrePage' => (string) $livre['titre'],
            'navActive' => 'catalogue',
            'livre' => $livre,
            'avis' => $avisModel->getAvisByLivre($idLivre),
            'moyenneNotes' => $avisModel->getMoyenneNoteByLivre($idLivre),
            'avisUtilisateur' => $estConnecte
                ? $avisModel->getAvisByUtilisateurAndLivre($idUtilisateur, $idLivre)
                : null,
            'estFavori' => $estFavori,
            'aDejaEmprunte' => $aDejaEmprunte,
            'peutEmprunter' => $estConnecte && $compteActif && $nombreDisponibles > 0 && !$aDejaEmprunte,
            'nombreDisponibles' => $nombreDisponibles,
        ]);
    }
}
