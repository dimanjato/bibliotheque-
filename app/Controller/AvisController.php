<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Publication d'un avis (note + commentaire) par un membre connecte.
 */
class AvisController extends BaseController
{
    public function create(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/catalogue');
            return;
        }

        $idUtilisateur = $this->session->getConnectedUtilisateurId();
        $idLivre = (int) $this->getRequestValue('idLivre');
        $note = (int) $this->getRequestValue('note');
        $commentaire = $this->getRequestValue('commentaire');

        if ($idUtilisateur === null) {
            $this->redirect('/connexion');
            return;
        }

        if ($idLivre <= 0 || $this->getLivreModel()->getLivreById($idLivre) === null) {
            $this->session->setFlash('error', 'Livre introuvable.');
            $this->redirect('/catalogue');
            return;
        }

        if ($note < 1 || $note > 5) {
            $this->session->setFlash('error', 'La note doit etre comprise entre 1 et 5.');
            $this->redirect('/catalogue/' . $idLivre);
            return;
        }

        $this->getAvisModel()->createOrUpdateAvis($idLivre, $idUtilisateur, $note, $commentaire);
        $this->session->setFlash('success', 'Votre avis a ete enregistre.');
        $this->redirect('/catalogue/' . $idLivre);
    }
}
