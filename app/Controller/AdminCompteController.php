<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;

/**
 * Creation et suppression des comptes bibliothecaire et administrateur.
 */
class AdminCompteController extends BaseController
{
    private const ROLES_STAFF = ['Bibliothecaire', 'Administrateur'];

    public function index(): void
    {
        $this->renderComptes();
    }

    public function create(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/admin/comptes');
            return;
        }

        $nomUtilisateur = $this->getRequestValue('nomUtilisateur');
        $emailUtilisateur = $this->getRequestValue('emailUtilisateur');
        $motDePasse = $this->getRequestValue('motDePasse');
        $nomRole = $this->getRequestValue('nomRole');
        $erreurs = $this->validateStaffAccount($nomUtilisateur, $emailUtilisateur, $motDePasse, $nomRole);

        if ($erreurs === [] && $this->getUtilisateurModel()->getUtilisateurByEmail($emailUtilisateur) !== null) {
            $erreurs['emailUtilisateur'] = 'Cette adresse email est deja utilisee.';
        }

        if ($erreurs !== []) {
            $this->renderComptes($erreurs, [
                'nomUtilisateur' => $nomUtilisateur,
                'emailUtilisateur' => $emailUtilisateur,
                'nomRole' => $nomRole,
            ]);
            return;
        }

        $this->getAdministrationModel()->createStaffAccount(
            $nomUtilisateur,
            $emailUtilisateur,
            $motDePasse,
            $nomRole
        );
        $this->session->setFlash('success', 'Compte staff cree et active.');
        $this->redirect('/admin/comptes');
    }

    public function delete(int $idUtilisateur): void
    {
        $idUtilisateur = (int) $idUtilisateur;
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/admin/comptes');
            return;
        }

        $idAdministrateurConnecte = $this->session->getConnectedUtilisateurId();

        if ($idAdministrateurConnecte === null
            || !$this->getAdministrationModel()->deleteStaffAccount($idUtilisateur, $idAdministrateurConnecte)) {
            $this->session->setFlash(
                'error',
                'Suppression impossible: le compte est protege, utilise par des donnees ou serait le dernier administrateur.'
            );
            $this->redirect('/admin/comptes');
            return;
        }

        $this->session->setFlash('success', 'Compte staff supprime.');
        $this->redirect('/admin/comptes');
    }

    /**
     * @param array<string,string> $erreurs
     * @param array<string,string> $anciennesValeurs
     */
    private function renderComptes($erreurs = [], $anciennesValeurs = []): void
    {
        $pagination = Pagination::paginate(
            $this->getAdministrationModel()->getStaffAccounts(),
            $this->getQueryInt('page') ?? 1,
            [],
            'page',
            $this->getQueryInt('perPage') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $this->render('admin/comptes', [
            'titrePage' => 'Gestion des comptes staff',
            'navActive' => 'comptes',
            'comptesStaff' => $pagination['items'],
            'pagination' => $pagination,
            'erreurs' => $erreurs,
            'anciennesValeurs' => $anciennesValeurs,
            'rolesStaff' => self::ROLES_STAFF,
            'idAdministrateurConnecte' => $this->session->getConnectedUtilisateurId(),
        ]);
    }

    /**
     * @return array<string,string>
     */
    private function validateStaffAccount(
        $nomUtilisateur,
        $emailUtilisateur,
        $motDePasse,
        $nomRole
    ): array {
        $erreurs = [];

        if ($nomUtilisateur === '') {
            $erreurs['nomUtilisateur'] = 'Le nom est obligatoire.';
        }

        if (filter_var($emailUtilisateur, FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['emailUtilisateur'] = "Saisissez une adresse email valide.";
        }

        if (strlen($motDePasse) < 8) {
            $erreurs['motDePasse'] = 'Le mot de passe doit contenir au moins 8 caracteres.';
        }

        if (!in_array($nomRole, self::ROLES_STAFF, true)) {
            $erreurs['nomRole'] = 'Selectionnez un role staff valide.';
        }

        return $erreurs;
    }
}
