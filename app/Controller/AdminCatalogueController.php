<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Gestion des categories, genres et emplacements du catalogue.
 */
class AdminCatalogueController extends BaseController
{
    public function index(): void
    {
        $this->renderCatalogue();
    }

    public function createCategorie(): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getLivreModel()->createCategorie($this->getRequestValue('nomCategorie'))) {
            $this->session->setFlash('error', 'Categorie invalide ou deja existante.');
        } else {
            $this->session->setFlash('success', 'Categorie ajoutee.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function updateCategorie(string $idCategorie): void
    {
        $idCategorie = (int) $idCategorie;
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getLivreModel()->updateCategorie($idCategorie, $this->getRequestValue('nomCategorie'))) {
            $this->session->setFlash('error', 'Modification impossible: categorie invalide ou nom deja utilise.');
        } else {
            $this->session->setFlash('success', 'Categorie mise a jour.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function deleteCategorie(string $idCategorie): void
    {
        $idCategorie = (int) $idCategorie;
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getLivreModel()->deleteCategorie($idCategorie)) {
            $this->session->setFlash('error', 'Suppression impossible: la categorie contient encore des genres.');
        } else {
            $this->session->setFlash('success', 'Categorie supprimee.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function createGenre(): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        $idCategorie = (int) $this->getRequestValue('idCategorie');

        if (!$this->getLivreModel()->createGenre($this->getRequestValue('nomGenre'), $idCategorie)) {
            $this->session->setFlash('error', 'Genre invalide, categorie introuvable ou nom deja utilise.');
        } else {
            $this->session->setFlash('success', 'Genre ajoute.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function updateGenre(string $idGenre): void
    {
        $idGenre = (int) $idGenre;
        if (!$this->verifierCsrf()) {
            return;
        }

        $idCategorie = (int) $this->getRequestValue('idCategorie');

        if (!$this->getLivreModel()->updateGenre(
            $idGenre,
            $this->getRequestValue('nomGenre'),
            $idCategorie
        )) {
            $this->session->setFlash('error', 'Modification impossible: genre invalide, categorie absente ou nom deja utilise.');
        } else {
            $this->session->setFlash('success', 'Genre mis a jour.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function deleteGenre(string $idGenre): void
    {
        $idGenre = (int) $idGenre;
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getLivreModel()->deleteGenre($idGenre)) {
            $this->session->setFlash('error', 'Suppression impossible: le genre est utilise par un livre.');
        } else {
            $this->session->setFlash('success', 'Genre supprime.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function createRayon(): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getLivreModel()->createRayon($this->getRequestValue('nomRayon'))) {
            $this->session->setFlash('error', 'Emplacement invalide ou deja existant.');
        } else {
            $this->session->setFlash('success', 'Emplacement ajoute.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function updateRayon(string $idRayon): void
    {
        $idRayon = (int) $idRayon;
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getLivreModel()->updateRayon($idRayon, $this->getRequestValue('nomRayon'))) {
            $this->session->setFlash('error', 'Modification impossible: emplacement invalide ou nom deja utilise.');
        } else {
            $this->session->setFlash('success', 'Emplacement mis a jour.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function deleteRayon(string $idRayon): void
    {
        $idRayon = (int) $idRayon;
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getLivreModel()->deleteRayon($idRayon)) {
            $this->session->setFlash('error', 'Suppression impossible: un livre est encore associe a cet emplacement.');
        } else {
            $this->session->setFlash('success', 'Emplacement supprime.');
        }

        $this->redirect('/admin/catalogue');
    }

    private function verifierCsrf(): bool
    {
        if ($this->hasValidCsrfToken()) {
            return true;
        }

        $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
        $this->redirect('/admin/catalogue');

        return false;
    }

    private function renderCatalogue(): void
    {
        $livreModel = $this->getLivreModel();
        $this->render('admin/catalogue', [
            'titrePage' => 'Referentiels du catalogue',
            'navActive' => 'catalogue-administration',
            'categories' => $livreModel->getCategories(),
            'genres' => $livreModel->getGenres(),
            'rayons' => $livreModel->getRayons(),
        ]);
    }
}
