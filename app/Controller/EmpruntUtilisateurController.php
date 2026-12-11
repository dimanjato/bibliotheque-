<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;
use RuntimeException;

/**
 * Emprunts du membre: demande, prolongation et annulation d'une demande.
 */
class EmpruntUtilisateurController extends BaseController
{
    private const CLE_PANIER = 'panier_emprunt';

    public function index(): void
    {
        $idUtilisateur = $this->session->getConnectedUtilisateurId();

        if ($idUtilisateur === null) {
            $this->redirect('/connexion');
            return;
        }

        $empruntModel = $this->getEmpruntModel();
        $filtreRetard = $this->getQueryValue('retard') === '1';
        $emprunts = $filtreRetard
            ? $empruntModel->getEmpruntsEnRetardByUtilisateur($idUtilisateur)
            : $empruntModel->getEmpruntsByUtilisateur($idUtilisateur);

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
            'titrePage' => $filtreRetard ? 'Mes emprunts en retard' : 'Mes emprunts',
            'navActive' => 'emprunts',
            'filtreRetard' => $filtreRetard,
            'empruntsEnCours' => $paginationEnCours['items'],
            'paginationEnCours' => $paginationEnCours,
            'historique' => $paginationHistorique['items'],
            'paginationHistorique' => $paginationHistorique,
            'maxRenouvellements' => $this->getParametreModel()->getEntier('max_renouvellements', 1),
            'alertesEmprunts' => $empruntModel->getAndMarkValidationNotifications($idUtilisateur),
        ]);
    }

    public function panier(): void
    {
        $idsLivres = $this->getPanierIds();
        $livresPanier = [];
        $livreModel = $this->getLivreModel();
        $exemplaireModel = $this->getExemplaireModel();

        foreach ($idsLivres as $idLivre) {
            $livre = $livreModel->getLivreById($idLivre);
            $livresPanier[] = [
                'id' => $idLivre,
                'livre' => $livre,
                'disponible' => $livre !== null && (int) $livre['nombre_exemplaires_disponibles'] > 0
                    && $exemplaireModel->getAvailableByLivre($idLivre) !== null,
            ];
        }

        $parametres = $this->getParametreModel();
        $this->render('utilisateur/panier', [
            'titrePage' => 'Mon panier d’emprunt',
            'navActive' => 'panier',
            'livresPanier' => $livresPanier,
            'dureeEmpruntJours' => $parametres->getEntier('duree_emprunt_jours', 14),
            'quotaEmprunts' => $parametres->getEntier('quota_emprunts', 5),
            'penaliteParJour' => $parametres->getDecimal('penalite_par_jour', 0.20),
        ]);
    }

    public function ajouterAuPanier(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/catalogue');
            return;
        }

        $utilisateur = $this->getConnectedUtilisateur();
        $idLivre = (int) $this->getRequestValue('idLivre');
        if ($utilisateur === null) {
            $this->session->setFlash('error', 'Veuillez vous connecter pour reserver un livre.');
            $this->redirect('/connexion');
            return;
        }
        if (($utilisateur['statut'] ?? '') !== 'actif') {
            $this->session->setFlash('error', 'Votre compte doit etre valide par un bibliothecaire pour emprunter.');
            $this->redirect('/catalogue/' . $idLivre);
            return;
        }

        $livre = $idLivre > 0 ? $this->getLivreModel()->getLivreById($idLivre) : null;
        if ($livre === null) {
            $this->session->setFlash('error', 'Livre introuvable.');
            $this->redirect('/catalogue');
            return;
        }

        $empruntModel = $this->getEmpruntModel();
        $idsLivres = $this->getPanierIds();
        if ($empruntModel->hasOpenEmpruntForLivre((int) $utilisateur['id'], $idLivre)) {
            $this->session->setFlash('error', 'Vous avez deja une demande ou un emprunt en cours pour ce livre.');
            $this->redirect('/catalogue/' . $idLivre);
            return;
        }
        if (in_array($idLivre, $idsLivres, true)) {
            $this->session->setFlash('success', 'Ce livre est deja dans votre panier.');
            $this->redirect('/utilisateur/panier');
            return;
        }

        $quotaEmprunts = $this->getParametreModel()->getEntier('quota_emprunts', 5);
        if ($empruntModel->countOpenEmpruntsByUtilisateur((int) $utilisateur['id']) + count($idsLivres) >= $quotaEmprunts) {
            $this->session->setFlash('error', 'Le quota d’emprunts serait depasse.');
            $this->redirect('/utilisateur/panier');
            return;
        }
        if ((int) $livre['nombre_exemplaires_disponibles'] === 0
            || $this->getExemplaireModel()->getAvailableByLivre($idLivre) === null
        ) {
            $this->session->setFlash('error', 'Aucun exemplaire disponible pour ce livre.');
            $this->redirect('/catalogue/' . $idLivre);
            return;
        }

        $idsLivres[] = $idLivre;
        $this->session->set(self::CLE_PANIER, $idsLivres);
        $this->session->setFlash('success', 'Livre ajoute au panier d’emprunt.');
        $this->redirect('/utilisateur/panier');
    }

    public function retirerDuPanier(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/utilisateur/panier');
            return;
        }

        $idLivre = (int) $this->getRequestValue('idLivre');
        $idsLivres = array_values(array_filter($this->getPanierIds(), static function ($idPanier) use ($idLivre): bool {
            return $idPanier !== $idLivre;
        }));
        $this->session->set(self::CLE_PANIER, $idsLivres);
        $this->session->setFlash('success', 'Livre retire du panier.');
        $this->redirect('/utilisateur/panier');
    }

    public function create(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/utilisateur/panier');
            return;
        }

        $utilisateur = $this->getConnectedUtilisateur();
        if ($utilisateur === null) {
            $this->session->setFlash('error', 'Veuillez vous connecter pour emprunter un livre.');
            $this->redirect('/connexion');
            return;
        }
        if (($utilisateur['statut'] ?? '') !== 'actif') {
            $this->session->setFlash('error', 'Votre compte doit etre valide par un bibliothecaire pour emprunter.');
            $this->redirect('/utilisateur/panier');
            return;
        }
        if ($this->getRequestValue('accepterReglement') !== '1') {
            $this->session->setFlash('error', 'Veuillez accepter le reglement avant d’envoyer la demande.');
            $this->redirect('/utilisateur/panier');
            return;
        }

        $idsLivres = $this->getPanierIds();
        if ($idsLivres === []) {
            $this->session->setFlash('error', 'Votre panier est vide.');
            $this->redirect('/utilisateur/panier');
            return;
        }

        $empruntModel = $this->getEmpruntModel();
        $parametreModel = $this->getParametreModel();
        $quotaEmprunts = $parametreModel->getEntier('quota_emprunts', 5);
        $dureeEmpruntJours = $parametreModel->getEntier('duree_emprunt_jours', 14);

        if ($empruntModel->countOpenEmpruntsByUtilisateur((int) $utilisateur['id']) + count($idsLivres) > $quotaEmprunts) {
            $this->session->setFlash('error', 'Le quota d’emprunts serait depasse. Modifiez votre panier.');
            $this->redirect('/utilisateur/panier');
            return;
        }

        $copiesSelectionnees = [];
        foreach ($idsLivres as $idLivre) {
            $livre = $this->getLivreModel()->getLivreById($idLivre);
            $exemplaire = $this->getExemplaireModel()->getAvailableByLivre($idLivre);
            if (
                $livre === null
                || $exemplaire === null
                || $empruntModel->hasOpenEmpruntForLivre((int) $utilisateur['id'], $idLivre)
            ) {
                $this->session->setFlash('error', 'Un livre du panier n’est plus disponible. Verifiez votre panier.');
                $this->redirect('/utilisateur/panier');
                return;
            }
            $copiesSelectionnees[] = [
                'id_livre' => $idLivre,
                'id_exemplaire' => (int) $exemplaire['id'],
            ];
        }

        try {
            $empruntModel->createDemande(
                $copiesSelectionnees,
                (int) $utilisateur['id'],
                $dureeEmpruntJours
            );
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() !== 'Un exemplaire sélectionné n’est plus disponible.') {
                throw $exception;
            }
            $this->session->setFlash('error', 'Un livre du panier vient d’être reserve. Verifiez votre panier.');
            $this->redirect('/utilisateur/panier');
            return;
        }

        $this->session->remove(self::CLE_PANIER);
        $this->session->setFlash('success', 'Votre demande de reservation a ete envoyee au bibliothecaire.');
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

    /**
     * @return array<int,int>
     */
    private function getPanierIds(): array
    {
        $idsLivres = $this->session->get(self::CLE_PANIER, []);
        if (!is_array($idsLivres)) {
            return [];
        }

        $idsLivres = array_map('intval', $idsLivres);
        $idsLivres = array_filter($idsLivres, static function ($idLivre): bool {
            return $idLivre > 0;
        });

        return array_values(array_unique($idsLivres));
    }
}
