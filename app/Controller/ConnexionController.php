<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Module connexion: authentification par email + mot de passe, et deconnexion.
 */
class ConnexionController extends BaseController
{
    /**
     * Affiche le formulaire de connexion.
     */
    public function showForm(): void
    {
        $this->render('auth/connexion', [
            'titrePage' => 'Connexion',
            'erreur' => '',
            'emailUtilisateur' => '',
        ]);
    }

    /**
     * Verifie les identifiants et ouvre la session.
     */
    public function login(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de vous reconnecter.');
            $this->redirect('/connexion');
            return;
        }

        $emailUtilisateur = $this->getRequestValue('emailUtilisateur');
        $motDePasse = $this->getRequestValue('motDePasse');

        if ($emailUtilisateur === '' || $motDePasse === '') {
            $this->render('auth/connexion', [
                'titrePage' => 'Connexion',
                'erreur' => 'Email et mot de passe sont obligatoires.',
                'emailUtilisateur' => $emailUtilisateur,
            ]);
            return;
        }

        $utilisateurModel = $this->getUtilisateurModel();
        $utilisateur = $utilisateurModel->getUtilisateurByEmail($emailUtilisateur);

        // Message volontairement generique: on n'indique pas si l'email existe.
        if ($utilisateur === null || !$utilisateurModel->verifyUtilisateurPassword($utilisateur, $motDePasse)) {
            $this->render('auth/connexion', [
                'titrePage' => 'Connexion',
                'erreur' => 'Email ou mot de passe incorrect.',
                'emailUtilisateur' => $emailUtilisateur,
            ]);
            return;
        }

        $nomRole = (string) $utilisateur['role_nom'];

        $this->session->loginUtilisateur(
            (int) $utilisateur['id'],
            (string) $utilisateur['nom'],
            (int) $utilisateur['id_role'],
            $nomRole,
            (string) $utilisateur['statut']
        );

        $this->session->setFlash('success', 'Connexion reussie. Bienvenue ' . $utilisateur['nom'] . ' !');

        if ($nomRole === 'Administrateur') {
            $this->redirect('/admin');
            return;
        }

        if ($nomRole === 'Bibliothecaire') {
            $this->redirect('/bibliothecaire');
            return;
        }

        $this->redirect('/utilisateur');
    }

    /**
     * Deconnecte l'utilisateur et detruit la session.
     */
    public function logout(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->session->setFlash('error', 'Session expiree, merci de reessayer.');
            $this->redirect('/');
            return;
        }

        $this->session->logoutUtilisateur();
        $this->redirect('/connexion');
    }
}
