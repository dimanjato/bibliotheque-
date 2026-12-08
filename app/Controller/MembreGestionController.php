<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;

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
        $pagination = Pagination::paginate(
            $membres,
            $this->getQueryInt('page') ?? 1,
            ['recherche' => $recherche, 'statut' => $statut],
            'page',
            $this->getQueryInt('perPage') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $this->render('bibliothecaire/membres', [
            'titrePage' => 'Gestion des membres',
            'navActive' => 'membres',
            'recherche' => $recherche,
            'statut' => $statut,
            'membres' => $pagination['items'],
            'pagination' => $pagination,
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

        $pageEmprunts = $this->getQueryInt('pageEmprunts') ?? 1;
        $pagePenalites = $this->getQueryInt('pagePenalites') ?? 1;
        $perPageEmprunts = $this->getQueryInt('perPageEmprunts') ?? Pagination::DEFAULT_ITEMS_PER_PAGE;
        $perPagePenalites = $this->getQueryInt('perPagePenalites') ?? Pagination::DEFAULT_ITEMS_PER_PAGE;
        $paginationEmprunts = Pagination::paginate(
            $empruntModel->getEmpruntsByUtilisateur($idUtilisateur),
            $pageEmprunts,
            ['pagePenalites' => $pagePenalites, 'perPagePenalites' => $perPagePenalites],
            'pageEmprunts',
            $perPageEmprunts
        );
        $paginationPenalites = Pagination::paginate(
            $empruntModel->getPenalitesByUtilisateur($idUtilisateur),
            $pagePenalites,
            [
                'pageEmprunts' => $paginationEmprunts['currentPage'],
                'perPageEmprunts' => $paginationEmprunts['perPage'],
            ],
            'pagePenalites',
            $perPagePenalites
        );

        $this->render('bibliothecaire/membre-detail', [
            'titrePage' => 'Membre: ' . $utilisateur['nom'],
            'navActive' => 'membres',
            'membre' => $utilisateur,
            'emprunts' => $paginationEmprunts['items'],
            'paginationEmprunts' => $paginationEmprunts,
            'penalites' => $paginationPenalites['items'],
            'paginationPenalites' => $paginationPenalites,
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
