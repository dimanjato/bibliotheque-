<?php

declare(strict_types=1);

namespace App\Controller;

class RayonController extends BaseController
{
    public function create(): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getRayonModel()->create($this->getRequestValue('nomRayon'))) {
            $this->session->setFlash('error', 'Emplacement invalide ou deja existant.');
        } else {
            $this->session->setFlash('success', 'Emplacement ajoute.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function update($idRayon): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getRayonModel()->update($idRayon, $this->getRequestValue('nomRayon'))) {
            $this->session->setFlash('error', 'Modification impossible: emplacement invalide ou nom deja utilise.');
        } else {
            $this->session->setFlash('success', 'Emplacement mis a jour.');
        }

        $this->redirect('/admin/catalogue');
    }

    public function delete($idRayon): void
    {
        if (!$this->verifierCsrf()) {
            return;
        }

        if (!$this->getRayonModel()->delete($idRayon)) {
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
}
