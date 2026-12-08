<?php

declare(strict_types=1);

namespace App\Controller;

class GenreController extends BaseController
{
    public function create(): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        $idCategorie = (int) $this->getRequestValue('idCategorie');
        if (!$this->getGenreModel()->create($this->getRequestValue('nomGenre'), $idCategorie)) {
            $this->session->setFlash('error', 'Genre invalide, categorie introuvable ou nom deja utilise.');
        } else {
            $this->session->setFlash('success', 'Genre ajoute.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function update($idGenre): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        $idCategorie = (int) $this->getRequestValue('idCategorie');
        if (!$this->getGenreModel()->update($idGenre, $this->getRequestValue('nomGenre'), $idCategorie)) {
            $this->session->setFlash('error', 'Modification impossible: genre invalide, categorie absente ou nom deja utilise.');
        } else {
            $this->session->setFlash('success', 'Genre mis a jour.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function delete($idGenre): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getGenreModel()->delete($idGenre)) {
            $this->session->setFlash('error', 'Suppression impossible: le genre est utilise par un livre.');
        } else {
            $this->session->setFlash('success', 'Genre supprime.');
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
}
