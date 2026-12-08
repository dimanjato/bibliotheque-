<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;
use Throwable;

/**
 * Emprunts du membre: demande, prolongation et annulation d'une demande.
 */
class EmpruntUtilisateurController extends BaseController
{
    public function index(): void
    {
        $idUtilisateur = $this->session->getConnectedUtilisateurId();

        if ($idUtilisateur === null) {
            $this->redirect('/connexion');
            return;
        }

        $empruntModel = $this->getEmpruntModel();
        $emprunts = $empruntModel->getEmpruntsByUtilisateur($idUtilisateur);

        $empruntsEnCours = [];
        $historique = [];

        foreach ($emprunts as $emprunt) {
            if (in_array($emprunt['statut'], ['en_attente', 'en_cours'], true)) {
                $empruntsEnCours[] = $emprunt;
            } else {
                $historique[] = $emprunt;
            }
        }
        $perPageEnCours = $this->getQueryInt('perPageEnCours') ?? Pagination::DEFAULT_ITEMS_PER_PAGE;
        $perPageHistorique = $this->getQueryInt('perPageHistorique') ?? Pagination::DEFAULT_ITEMS_PER_PAGE;
        $paginationEnCours = Pagination::paginate(
            $empruntsEnCours,
            $this->getQueryInt('pageEnCours') ?? 1,
            [
                'pageHistorique' => $this->getQueryInt('pageHistorique') ?? 1,
                'perPageHistorique' => $perPageHistorique,
            ],
            'pageEnCours',
            $perPageEnCours
        );
        $paginationHistorique = Pagination::paginate(
            $historique,
            $this->getQueryInt('pageHistorique') ?? 1,
            [
                'pageEnCours' => $paginationEnCours['currentPage'],
                'perPageEnCours' => $paginationEnCours['perPage'],
            ],
            'pageHistorique',
            $perPageHistorique
        );

        $this->render('utilisateur/emprunts', [
            'titrePage' => 'Mes emprunts',
            'navActive' => 'emprunts',
            'empruntsEnCours' => $paginationEnCours['items'],
            'paginationEnCours' => $paginationEnCours,
            'historique' => $paginationHistorique['items'],
            'paginationHistorique' => $paginationHistorique,
            'maxRenouvellements' => $this->getParametreModel()->getEntier('max_renouvellements', 1),
        ]);
    }

    public function create(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/catalogue');
            return;
        }

        $idLivre = (int) $this->getRequestValue('idLivre');
        $utilisateur = $this->getConnectedUtilisateur();

        if ($utilisateur === null) {
            $this->session->setFlash('error', 'Veuillez vous connecter pour emprunter un livre.');
            $this->redirect('/connexion');
            return;
        }

        if ($idLivre <= 0) {
            $this->session->setFlash('error', 'Livre introuvable.');
            $this->redirect('/catalogue');
            return;
        }

        if (($utilisateur['statut'] ?? '') !== 'actif') {
            $this->session->setFlash('error', 'Votre compte doit etre valide par un bibliothecaire pour emprunter.');
            $this->redirect('/catalogue/' . $idLivre);
            return;
        }

        $empruntModel = $this->getEmpruntModel();
        $parametreModel = $this->getParametreModel();
        $quotaEmprunts = $parametreModel->getEntier('quota_emprunts', 5);
        $dureeEmpruntJours = $parametreModel->getEntier('duree_emprunt_jours', 14);

        if ($empruntModel->countOpenEmpruntsByUtilisateur((int) $utilisateur['id']) >= $quotaEmprunts) {
            $this->session->setFlash('error', 'Quota d\'emprunts atteint. Rendez un livre avant d\'en emprunter un autre.');
            $this->redirect('/catalogue/' . $idLivre);
            return;
        }

        if ($empruntModel->hasOpenEmpruntForLivre((int) $utilisateur['id'], $idLivre)) {
            $this->session->setFlash('error', 'Vous avez deja une demande ou un emprunt en cours pour ce livre.');
            $this->redirect('/catalogue/' . $idLivre);
            return;
        }

        $exemplaire = $this->getExemplaireModel()->getAvailableByLivre($idLivre);

        if ($exemplaire === null) {
            $this->session->setFlash('error', 'Aucun exemplaire disponible pour ce livre.');
            $this->redirect('/catalogue/' . $idLivre);
            return;
        }

        try {
            $empruntModel->createDemande(
                $idLivre,
                (int) $utilisateur['id'],
                (int) $exemplaire['id'],
                $dureeEmpruntJours
            );
        } catch (Throwable $exception) {
            $this->session->setFlash('error', 'La demande d\'emprunt a echoue. Merci de reessayer.');
            $this->redirect('/catalogue/' . $idLivre);
            return;
        }

        $this->session->setFlash('success', 'Demande d\'emprunt envoyee. Presentez-vous a la bibliotheque pour la validation.');
        $this->redirect('/utilisateur/emprunts');
    }

    public function renew(string $idEmprunt): void
    {
        $idEmprunt = (int) $idEmprunt;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/utilisateur/emprunts');
            return;
        }

        $idUtilisateur = $this->session->getConnectedUtilisateurId();
        $empruntModel = $this->getEmpruntModel();
        $emprunt = $empruntModel->getEmpruntById($idEmprunt);

        if ($idUtilisateur === null || $emprunt === null || (int) $emprunt['id_utilisateur'] !== $idUtilisateur) {
            $this->app->halt(403, 'Emprunt introuvable ou acces refuse.');
            return;
        }

        $parametreModel = $this->getParametreModel();
        $prolongationReussie = $empruntModel->renewEmprunt(
            $idEmprunt,
            $parametreModel->getEntier('duree_prolongation_jours', 7),
            $parametreModel->getEntier('max_renouvellements', 1)
        );

        if ($prolongationReussie) {
            $this->session->setFlash('success', 'Emprunt prolonge avec succes.');
        } else {
            $this->session->setFlash('error', 'Prolongation impossible: emprunt en retard ou nombre maximal de renouvellements atteint.');
        }

        $this->redirect('/utilisateur/emprunts');
    }

    public function cancel(string $idEmprunt): void
    {
        $idEmprunt = (int) $idEmprunt;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/utilisateur/emprunts');
            return;
        }

        $idUtilisateur = $this->session->getConnectedUtilisateurId();
        $empruntModel = $this->getEmpruntModel();
        $emprunt = $empruntModel->getEmpruntById($idEmprunt);

        if ($idUtilisateur === null || $emprunt === null || (int) $emprunt['id_utilisateur'] !== $idUtilisateur) {
            $this->app->halt(403, 'Emprunt introuvable ou acces refuse.');
            return;
        }

        if ($empruntModel->cancelEmprunt($idEmprunt)) {
            $this->session->setFlash('success', 'Demande d\'emprunt annulee.');
        } else {
            $this->session->setFlash('error', 'Cette demande ne peut plus etre annulee.');
        }

        $this->redirect('/utilisateur/emprunts');
    }
}
