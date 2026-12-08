<?php

declare(strict_types=1);

namespace App\Controller;

class EditeurController extends BaseController
{
    public function createForm(): void
    {
        $idLivre = $this->getQueryInt('idLivre') ?? 0;

        if ($idLivre > 0 && $this->getLivreModel()->getLivreById($idLivre) === null) {
            $this->app->halt(404, 'Livre introuvable.');
            return;
        }

        $this->render('bibliothecaire/referentiel-form', [
            'type' => 'editeur',
            'titrePage' => 'Ajouter un éditeur',
            'idLivre' => $idLivre,
            'actionFormulaire' => 'bibliothecaire/editeurs',
            'urlRetour' => $idLivre > 0
                ? 'bibliothecaire/livres/' . $idLivre . '/modifier'
                : 'bibliothecaire/livres/nouveau',
        ]);
    }

    public function create(): void
    {
        $idLivre = (int) $this->getRequestValue('idLivre');

        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirectToAddForm($idLivre);
            return;
        }

        if ($idLivre > 0 && $this->getLivreModel()->getLivreById($idLivre) === null) {
            $this->app->halt(404, 'Livre introuvable.');
            return;
        }

        $idEditeur = $this->getEditeurModel()->create($this->getRequestValue('nom'));

        if ($idEditeur === null) {
            $this->session->setFlash('error', 'Le nom de l’editeur est obligatoire et doit etre unique.');
            $this->redirectToAddForm($idLivre);
            return;
        }

        $this->session->setFlash('success', 'Editeur ajoute.');
        $this->redirectToLivreForm($idLivre, $idEditeur);
    }

    private function redirectToAddForm($idLivre): void
    {
        $chemin = '/bibliothecaire/editeurs/nouveau';
        if ($idLivre > 0) {
            $chemin .= '?idLivre=' . $idLivre;
        }

        $this->redirect($chemin);
    }

    private function redirectToLivreForm($idLivre, $idEditeur = null): void
    {
        if ($idLivre > 0 && $this->getLivreModel()->getLivreById($idLivre) !== null) {
            $chemin = '/bibliothecaire/livres/' . $idLivre . '/modifier';
            if ($idEditeur !== null) {
                $chemin .= '?idEditeur=' . $idEditeur;
            }

            $this->redirect($chemin);
            return;
        }

        $chemin = '/bibliothecaire/livres/nouveau';
        if ($idEditeur !== null) {
            $chemin .= '?idEditeur=' . $idEditeur;
        }

        $this->redirect($chemin);
    }
}
