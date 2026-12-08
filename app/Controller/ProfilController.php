<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;

/**
 * Gestion du profil du membre: informations personnelles, mot de passe et
 * historique des penalites.
 */
class ProfilController extends BaseController
{
    private const MIN_PASSWORD_LENGTH = 6;

    public function show(): void
    {
        $this->renderProfil();
    }

    public function update(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/utilisateur/profil');
            return;
        }

        $utilisateur = $this->getConnectedUtilisateur();

        if ($utilisateur === null) {
            $this->redirect('/connexion');
            return;
        }

        $nomUtilisateur = $this->getRequestValue('nomUtilisateur');
        $emailUtilisateur = $this->getRequestValue('emailUtilisateur');
        $telephone = $this->getRequestValue('telephone');
        $adresse = $this->getRequestValue('adresse');

        $erreurs = $this->validateProfil($nomUtilisateur, $emailUtilisateur);

        $utilisateurModel = $this->getUtilisateurModel();
        $emailExistant = $utilisateurModel->getUtilisateurByEmail($emailUtilisateur);

        if ($emailExistant !== null && (int) $emailExistant['id'] !== (int) $utilisateur['id']) {
            $erreurs['emailUtilisateur'] = 'Cet email est deja utilise par un autre compte.';
        }

        if ($erreurs !== []) {
            $this->renderProfil($erreurs, [
                'nomUtilisateur' => $nomUtilisateur,
                'emailUtilisateur' => $emailUtilisateur,
                'telephone' => $telephone,
                'adresse' => $adresse,
            ]);
            return;
        }

        $utilisateurModel->updateUtilisateurProfil(
            (int) $utilisateur['id'],
            $nomUtilisateur,
            $emailUtilisateur,
            $telephone,
            $adresse
        );

        $this->session->setConnectedUtilisateurName($nomUtilisateur);
        $this->session->setFlash('success', 'Profil mis a jour.');
        $this->redirect('/utilisateur/profil');
    }

    public function updatePassword(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/utilisateur/profil');
            return;
        }

        $utilisateur = $this->getConnectedUtilisateur();

        if ($utilisateur === null) {
            $this->redirect('/connexion');
            return;
        }

        $motDePasseActuel = $this->getRequestValue('motDePasseActuel');
        $nouveauMotDePasse = $this->getRequestValue('nouveauMotDePasse');
        $confirmationMotDePasse = $this->getRequestValue('confirmationMotDePasse');

        $utilisateurModel = $this->getUtilisateurModel();
        $erreursMotDePasse = [];

        if (!$utilisateurModel->verifyUtilisateurPassword($utilisateur, $motDePasseActuel)) {
            $erreursMotDePasse['motDePasseActuel'] = 'Le mot de passe actuel est incorrect.';
        }

        if (strlen($nouveauMotDePasse) < self::MIN_PASSWORD_LENGTH) {
            $erreursMotDePasse['nouveauMotDePasse'] = 'Le nouveau mot de passe doit contenir au moins ' . self::MIN_PASSWORD_LENGTH . ' caracteres.';
        }

        if ($nouveauMotDePasse !== $confirmationMotDePasse) {
            $erreursMotDePasse['confirmationMotDePasse'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if ($erreursMotDePasse !== []) {
            $this->renderProfil([], [], $erreursMotDePasse);
            return;
        }

        $utilisateurModel->updateUtilisateurPassword((int) $utilisateur['id'], $nouveauMotDePasse);
        $this->session->setFlash('success', 'Mot de passe modifie.');
        $this->redirect('/utilisateur/profil');
    }

    /**
     * @param array<string,string> $erreurs
     * @param array<string,string> $anciennesValeurs
     * @param array<string,string> $erreursMotDePasse
     */
    private function renderProfil(
        $erreurs = [],
        $anciennesValeurs = [],
        $erreursMotDePasse = []
    ): void {
        $utilisateur = $this->getConnectedUtilisateur();

        if ($utilisateur === null) {
            $this->redirect('/connexion');
            return;
        }

        $empruntModel = $this->getEmpruntModel();
        $paginationPenalites = Pagination::paginate(
            $empruntModel->getPenalitesByUtilisateur((int) $utilisateur['id']),
            $this->getQueryInt('pagePenalites') ?? 1,
            [],
            'pagePenalites',
            $this->getQueryInt('perPagePenalites') ?? Pagination::DEFAULT_ITEMS_PER_PAGE
        );

        $this->render('utilisateur/profil', [
            'titrePage' => 'Mon profil',
            'navActive' => 'profil',
            'utilisateur' => $utilisateur,
            'penalites' => $paginationPenalites['items'],
            'pagination' => $paginationPenalites,
            'totalPenalites' => $empruntModel->getTotalPenalitesByUtilisateur((int) $utilisateur['id']),
            'erreurs' => $erreurs,
            'anciennesValeurs' => $anciennesValeurs,
            'erreursMotDePasse' => $erreursMotDePasse,
        ]);
    }

    /**
     * @return array<string,string>
     */
    private function validateProfil($nomUtilisateur, $emailUtilisateur): array
    {
        $erreurs = [];

        if ($nomUtilisateur === '') {
            $erreurs['nomUtilisateur'] = 'Le nom est obligatoire.';
        }

        if ($emailUtilisateur === '') {
            $erreurs['emailUtilisateur'] = "L'email est obligatoire.";
        } elseif (filter_var($emailUtilisateur, FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['emailUtilisateur'] = "L'email n'est pas valide.";
        }

        return $erreurs;
    }
}
