<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Validation, blocage et consultation des membres par le bibliothecaire.
 */
class MembreGestionController extends BaseController
{
    public function index(): void
    {
        $recherche = $this->getQueryValue('recherche');
        $statut = $this->getQueryValue('statut');

        $membres = [];
        foreach ($this->getUtilisateurModel()->getUtilisateurs($recherche, $statut) as $utilisateur) {
            if (($utilisateur['role_nom'] ?? '') === 'Utilisateur') {
                $membres[] = $utilisateur;
            }
        }

        $this->render('bibliothecaire/membres', [
            'titrePage' => 'Gestion des membres',
            'navActive' => 'membres',
            'recherche' => $recherche,
            'statut' => $statut,
            'membres' => $membres,
        ]);
    }

    public function show(string $idUtilisateur): void
    {
        $idUtilisateur = (int) $idUtilisateur;
        $utilisateur = $this->getMembre($idUtilisateur);

        if ($utilisateur === null) {
            $this->app->halt(404, 'Membre introuvable.');
            return;
        }

        $empruntModel = $this->getEmpruntModel();

        $this->render('bibliothecaire/membre-detail', [
            'titrePage' => 'Membre: ' . $utilisateur['nom'],
            'navActive' => 'membres',
            'membre' => $utilisateur,
            'emprunts' => $empruntModel->getEmpruntsByUtilisateur($idUtilisateur),
            'penalites' => $empruntModel->getPenalitesByUtilisateur($idUtilisateur),
            'totalPenalites' => $empruntModel->getTotalPenalitesByUtilisateur($idUtilisateur),
        ]);
    }

    public function validateAccount(string $idUtilisateur): void
    {
        $idUtilisateur = (int) $idUtilisateur;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/membres');
            return;
        }

        if ($this->getMembre($idUtilisateur) === null) {
            $this->app->halt(404, 'Membre introuvable.');
            return;
        }

        $this->getUtilisateurModel()->updateUtilisateurStatut($idUtilisateur, 'actif');
        $this->session->setFlash('success', 'Compte membre valide.');
        $this->redirect('/bibliothecaire/membres/' . $idUtilisateur);
    }

    public function block(string $idUtilisateur): void
    {
        $idUtilisateur = (int) $idUtilisateur;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/membres');
            return;
        }

        if ($this->getMembre($idUtilisateur) === null) {
            $this->app->halt(404, 'Membre introuvable.');
            return;
        }

        $motifBlocage = $this->getRequestValue('motifBlocage');

        if ($motifBlocage === '') {
            $this->session->setFlash('error', 'Le motif de blocage est obligatoire.');
            $this->redirect('/bibliothecaire/membres/' . $idUtilisateur);
            return;
        }

        $this->getUtilisateurModel()->updateUtilisateurStatut($idUtilisateur, 'bloque', $motifBlocage);
        $this->session->setFlash('success', 'Compte membre bloque.');
        $this->redirect('/bibliothecaire/membres/' . $idUtilisateur);
    }

    public function unblock(string $idUtilisateur): void
    {
        $idUtilisateur = (int) $idUtilisateur;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/bibliothecaire/membres');
            return;
        }

        if ($this->getMembre($idUtilisateur) === null) {
            $this->app->halt(404, 'Membre introuvable.');
            return;
        }

        $this->getUtilisateurModel()->updateUtilisateurStatut((int) $idUtilisateur, 'actif');
        $this->session->setFlash('success', 'Compte membre debloque.');
        $this->redirect('/bibliothecaire/membres/' . $idUtilisateur);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function getMembre($idUtilisateur): ?array
    {
        $utilisateur = $this->getUtilisateurModel()->getUtilisateurById($idUtilisateur);

        if ($utilisateur === null || ($utilisateur['role_nom'] ?? '') !== 'Utilisateur') {
            return null;
        }

        return $utilisateur;
    }
}
