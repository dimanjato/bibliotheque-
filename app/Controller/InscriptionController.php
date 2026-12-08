<?php

declare(strict_types=1);

namespace App\Controller;

use PDOException;

/**
 * Module inscription: creation d'un compte avec nom, email et mot de passe.
 */
class InscriptionController extends BaseController
{
    private const MIN_PASSWORD_LENGTH = 6;

    /**
     * Affiche le formulaire d'inscription.
     */
    public function showForm(): void
    {
        $this->render('auth/inscription', [
            'titrePage' => 'Inscription',
            'erreurs' => [],
            'anciennesValeurs' => [
                'nomUtilisateur' => '',
                'emailUtilisateur' => '',
            ],
        ]);
    }

    /**
     * Traite la soumission du formulaire d'inscription.
     */
    public function register(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/inscription');
            return;
        }

        $nomUtilisateur = $this->getRequestValue('nomUtilisateur');
        $emailUtilisateur = $this->getRequestValue('emailUtilisateur');
        $motDePasse = $this->getRequestValue('motDePasse');
        $confirmationMotDePasse = $this->getRequestValue('confirmationMotDePasse');

        $erreurs = $this->validateInscription($nomUtilisateur, $emailUtilisateur, $motDePasse, $confirmationMotDePasse);

        $utilisateurModel = $this->getUtilisateurModel();

        if (!isset($erreurs['emailUtilisateur']) && $utilisateurModel->getUtilisateurByEmail($emailUtilisateur) !== null) {
            $erreurs['emailUtilisateur'] = 'Un compte existe deja avec cet email.';
        }

        if ($erreurs !== []) {
            $this->render('auth/inscription', [
                'titrePage' => 'Inscription',
                'erreurs' => $erreurs,
                'anciennesValeurs' => [
                    'nomUtilisateur' => $nomUtilisateur,
                    'emailUtilisateur' => $emailUtilisateur,
                ],
            ]);
            return;
        }

        try {
            $utilisateurModel->createUtilisateur($nomUtilisateur, $emailUtilisateur, $motDePasse);
        } catch (PDOException $exception) {
            $this->render('auth/inscription', [
                'titrePage' => 'Inscription',
                'erreurs' => ['general' => "L'inscription a echoue. Merci de reessayer."],
                'anciennesValeurs' => [
                    'nomUtilisateur' => $nomUtilisateur,
                    'emailUtilisateur' => $emailUtilisateur,
                ],
            ]);
            return;
        }

        $this->session->setFlash('success', 'Compte cree avec succes. Vous pouvez maintenant vous connecter.');
        $this->redirect('/connexion');
    }

    /**
     * Valide les champs et retourne la liste des erreurs.
     *
     * @return array<string,string>
     */
    private function validateInscription(
        string $nomUtilisateur,
        string $emailUtilisateur,
        string $motDePasse,
        string $confirmationMotDePasse
    ): array {
        $erreurs = [];

        if ($nomUtilisateur === '') {
            $erreurs['nomUtilisateur'] = 'Le nom est obligatoire.';
        }

        if ($emailUtilisateur === '') {
            $erreurs['emailUtilisateur'] = "L'email est obligatoire.";
        } elseif (filter_var($emailUtilisateur, FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['emailUtilisateur'] = "L'email n'est pas valide.";
        }

        if ($motDePasse === '') {
            $erreurs['motDePasse'] = 'Le mot de passe est obligatoire.';
        } elseif (strlen($motDePasse) < self::MIN_PASSWORD_LENGTH) {
            $erreurs['motDePasse'] = 'Le mot de passe doit contenir au moins ' . self::MIN_PASSWORD_LENGTH . ' caracteres.';
        }

        if ($confirmationMotDePasse !== $motDePasse) {
            $erreurs['confirmationMotDePasse'] = 'Les deux mots de passe ne correspondent pas.';
        }

        return $erreurs;
    }
}
