<?php

declare(strict_types=1);

namespace App\Controller;

class CategorieController extends BaseController
{
    public function create(): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getCategorieModel()->create($this->getRequestValue('nomCategorie'))) {
            $this->session->setFlash('error', 'Categorie invalide ou deja existante.');
        } else {
            $this->session->setFlash('success', 'Categorie ajoutee.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function update($idCategorie): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getCategorieModel()->update($idCategorie, $this->getRequestValue('nomCategorie'))) {
            $this->session->setFlash('error', 'Modification impossible: categorie invalide ou nom deja utilise.');
        } else {
            $this->session->setFlash('success', 'Categorie mise a jour.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function delete($idCategorie): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getCategorieModel()->delete($idCategorie)) {
            $this->session->setFlash('error', 'Suppression impossible: la categorie contient encore des genres.');
        } else {
            $this->session->setFlash('success', 'Categorie supprimee.');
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
