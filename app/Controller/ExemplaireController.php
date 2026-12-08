<?php

declare(strict_types=1);

namespace App\Controller;

class ExemplaireController extends BaseController
{
    private const STATES = ['neuf', 'bon_etat', 'abime', 'perdu', 'en_reparation'];

    public function create($idLivre): void
    {
        if (!$this->verifierCsrf($idLivre)) {
            return;
        }
        if ($this->getLivreModel()->getLivreById($idLivre) === null) {
            $this->app->halt(404, 'Livre introuvable.');
            return;
        }

        $codeInventaire = $this->getRequestValue('codeInventaire');
        $etat = $this->getRequestValue('etat');
        if ($codeInventaire === '' || !in_array($etat, self::STATES, true)) {
            $this->session->setFlash('error', 'Code d\'inventaire et etat valides sont obligatoires.');
            $this->redirect($this->editUrl($idLivre));
            return;
        }

        $this->getExemplaireModel()->create($idLivre, $codeInventaire, $etat);
        $this->session->setFlash('success', 'Exemplaire ajoute.');
        $this->redirect($this->editUrl($idLivre));
    }

    public function update($idLivre, $idExemplaire): void
    {
        if (!$this->verifierCsrf($idLivre)) {
            return;
        }
        $exemplaire = $this->getExemplaireModel()->getById($idExemplaire);
        if ($exemplaire === null || (int) $exemplaire['id_livre'] !== (int) $idLivre) {
            $this->app->halt(404, 'Exemplaire introuvable pour ce livre.');
            return;
        }

        $codeInventaire = $this->getRequestValue('codeInventaire');
        $etat = $this->getRequestValue('etat');
        if ($codeInventaire === '' || !in_array($etat, self::STATES, true)) {
            $this->session->setFlash('error', 'Code d\'inventaire et etat valides sont obligatoires.');
            $this->redirect($this->editUrl($idLivre));
            return;
        }

        $isRequestedAvailable = $this->getRequestValue('disponible') === '1';
        $hasActiveLoan = $this->getEmpruntModel()->hasActiveEmpruntForExemplaire($idExemplaire);
        $available = $isRequestedAvailable
            && !$hasActiveLoan
            && in_array($etat, ['neuf', 'bon_etat'], true) ? 1 : 0;
        $this->getExemplaireModel()->update($idExemplaire, $codeInventaire, $etat, $available);
        $this->session->setFlash('success', 'Exemplaire mis a jour.');
        $this->redirect($this->editUrl($idLivre));
    }

    public function delete($idLivre, $idExemplaire): void
    {
        if (!$this->verifierCsrf($idLivre)) {
            return;
        }
        $exemplaire = $this->getExemplaireModel()->getById($idExemplaire);
        if ($exemplaire === null || (int) $exemplaire['id_livre'] !== (int) $idLivre) {
            $this->app->halt(404, 'Exemplaire introuvable pour ce livre.');
            return;
        }

        if ($this->getExemplaireModel()->delete($idExemplaire)) {
            $this->session->setFlash('success', 'Exemplaire supprime.');
        } else {
            $this->session->setFlash('error', 'Suppression impossible: cet exemplaire possede un historique d\'emprunts.');
        }

        $this->redirect($this->editUrl($idLivre));
    }

    private function verifierCsrf($idLivre): bool
    {
        if ($this->hasValidCsrfToken()) {
            return true;
        }

        $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
        $this->redirect($this->editUrl($idLivre));

        return false;
    }

    private function editUrl($idLivre): string
    {
        return '/bibliothecaire/livres/' . $idLivre . '/modifier';
    }
}
