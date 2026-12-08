<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Module "mot de passe oublie".
 *
 * Etape 1: l'utilisateur saisit son email.
 * Etape 2: un code d'authentification aleatoire est genere dans le Modele
 *          (valable 3 minutes) et l'utilisateur saisit ce code + un nouveau
 *          mot de passe.
 *
 * Remarque: ce projet n'a pas de service d'envoi d'email. Le code est donc
 * affiche a l'ecran pour permettre la demonstration. En production, il devra
 * etre envoye par email et jamais affiche.
 */
class MotDePasseController extends BaseController
{
    private const MIN_PASSWORD_LENGTH = 6;

    /**
     * Affiche le formulaire de demande de reinitialisation.
     */
    public function showForgotForm(): void
    {
        $this->renderDemande([]);
    }

    /**
     * Genere le jeton pour l'email saisi, si le compte existe.
     */
    public function requestReset(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/mot-de-passe-oublie');
            return;
        }

        $emailUtilisateur = $this->getRequestValue('emailUtilisateur');

        if ($emailUtilisateur === '' || filter_var($emailUtilisateur, FILTER_VALIDATE_EMAIL) === false) {
            $this->renderDemande(['emailUtilisateur' => 'Merci de saisir un email valide.']);
            return;
        }

        $utilisateurModel = $this->getUtilisateurModel();
        $utilisateur = $utilisateurModel->getUtilisateurByEmail($emailUtilisateur);

        if ($utilisateur === null) {
            // Reponse generique pour ne pas reveler l'existence d'un compte.
            $this->render('auth/mot-de-passe-oublie', [
                'titrePage' => 'Mot de passe oublie',
                'etape' => 'demande',
                'erreurs' => [],
                'emailUtilisateur' => $emailUtilisateur,
                'message' => 'Si un compte existe pour cet email, un code de reinitialisation a ete genere.',
            ]);
            return;
        }

        $codeAuth = $utilisateurModel->createAuthToken((int) $utilisateur['id']);

        $this->render('auth/mot-de-passe-oublie', [
            'titrePage' => 'Reinitialiser le mot de passe',
            'etape' => 'reinitialisation',
            'erreurs' => [],
            'emailUtilisateur' => $emailUtilisateur,
            'codeAuth' => $codeAuth,
            'message' => 'Code genere. Il expire dans 3 minutes.',
        ]);
    }

    /**
     * Verifie le code puis enregistre le nouveau mot de passe.
     */
    public function resetPassword(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/mot-de-passe-oublie');
            return;
        }

        $emailUtilisateur = $this->getRequestValue('emailUtilisateur');
        $codeAuth = $this->getRequestValue('codeAuth');
        $motDePasse = $this->getRequestValue('motDePasse');
        $confirmationMotDePasse = $this->getRequestValue('confirmationMotDePasse');

        $erreurs = $this->validateReinitialisation($codeAuth, $motDePasse, $confirmationMotDePasse);

        if ($erreurs !== []) {
            $this->renderEtapeReinitialisation($emailUtilisateur, $erreurs);
            return;
        }

        $utilisateurModel = $this->getUtilisateurModel();
        $utilisateur = $utilisateurModel->getUtilisateurByEmail($emailUtilisateur);

        if ($utilisateur === null) {
            $this->renderEtapeReinitialisation($emailUtilisateur, [
                'general' => 'Code invalide ou expire. Merci de recommencer.',
            ]);
            return;
        }

        $idUtilisateur = (int) $utilisateur['id'];

        // Le jeton n'est accepte que s'il existe encore et n'est pas expire.
        if ($utilisateurModel->getValidAuthToken($idUtilisateur, $codeAuth) === null) {
            $this->renderEtapeReinitialisation($emailUtilisateur, [
                'general' => 'Code invalide ou expire. Merci de recommencer.',
            ]);
            return;
        }

        $utilisateurModel->updateUtilisateurPassword($idUtilisateur, $motDePasse);
        $utilisateurModel->deleteAuthToken($idUtilisateur);

        $this->session->setFlash('success', 'Mot de passe reinitialise. Vous pouvez vous connecter.');
        $this->redirect('/connexion');
    }

    /**
     * @param array<string,string> $erreurs
     */
    private function renderDemande(array $erreurs): void
    {
        $this->render('auth/mot-de-passe-oublie', [
            'titrePage' => 'Mot de passe oublie',
            'etape' => 'demande',
            'erreurs' => $erreurs,
            'emailUtilisateur' => '',
        ]);
    }

    /**
     * @param array<string,string> $erreurs
     */
    private function renderEtapeReinitialisation(string $emailUtilisateur, array $erreurs): void
    {
        $this->render('auth/mot-de-passe-oublie', [
            'titrePage' => 'Reinitialiser le mot de passe',
            'etape' => 'reinitialisation',
            'erreurs' => $erreurs,
            'emailUtilisateur' => $emailUtilisateur,
        ]);
    }

    /**
     * @return array<string,string>
     */
    private function validateReinitialisation(string $codeAuth, string $motDePasse, string $confirmationMotDePasse): array
    {
        $erreurs = [];

        if ($codeAuth === '') {
            $erreurs['codeAuth'] = 'Le code est obligatoire.';
        }

        if ($motDePasse === '') {
            $erreurs['motDePasse'] = 'Le nouveau mot de passe est obligatoire.';
        } elseif (strlen($motDePasse) < self::MIN_PASSWORD_LENGTH) {
            $erreurs['motDePasse'] = 'Le mot de passe doit contenir au moins ' . self::MIN_PASSWORD_LENGTH . ' caracteres.';
        }

        if ($confirmationMotDePasse !== $motDePasse) {
            $erreurs['confirmationMotDePasse'] = 'Les deux mots de passe ne correspondent pas.';
        }

        return $erreurs;
    }
}
