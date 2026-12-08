<?php

declare(strict_types=1);

namespace App\Controller;

class AuteurController extends BaseController
{
    public function createForm(): void
    {
        $idLivre = $this->getQueryInt('idLivre') ?? 0;

        if ($idLivre > 0 && $this->getLivreModel()->getLivreById($idLivre) === null) {
            $this->app->halt(404, 'Livre introuvable.');
            return;
        }

        $this->render('bibliothecaire/referentiel-form', [
            'type' => 'auteur',
            'titrePage' => 'Ajouter un auteur',
            'idLivre' => $idLivre,
            'actionFormulaire' => 'bibliothecaire/auteurs',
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

        $idAuteur = $this->getAuteurModel()->create(
            $this->getRequestValue('nom'),
            $this->getRequestValue('prenom')
        );

        if ($idAuteur === null) {
            $this->session->setFlash('error', 'Le nom de l\'auteur est obligatoire.');
            $this->redirectToAddForm($idLivre);
            return;
        }

        $this->session->setFlash('success', 'Auteur ajoute.');
        $this->redirectToLivreForm($idLivre, $idAuteur);
    }

    private function redirectToAddForm($idLivre): void
    {
        $chemin = '/bibliothecaire/auteurs/nouveau';
        if ($idLivre > 0) {
            $chemin .= '?idLivre=' . $idLivre;
        }

        $this->redirect($chemin);
    }

    private function redirectToLivreForm($idLivre, $idAuteur = null): void
    {
        if ($idLivre > 0 && $this->getLivreModel()->getLivreById($idLivre) !== null) {
            $chemin = '/bibliothecaire/livres/' . $idLivre . '/modifier';
            if ($idAuteur !== null) {
                $chemin .= '?idAuteur=' . $idAuteur;
            }

            $this->redirect($chemin);
            return;
        }

        $chemin = '/bibliothecaire/livres/nouveau';
        if ($idAuteur !== null) {
            $chemin .= '?idAuteur=' . $idAuteur;
        }

        $this->redirect($chemin);
    }
}
