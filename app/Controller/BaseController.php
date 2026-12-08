<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Avis;
use App\Model\Administration;
use App\Model\Emprunt;
use App\Model\Favori;
use App\Model\Livre;
use App\Model\Parametre;
use App\Model\Utilisateur;
use App\Utils\SessionManager;
use flight\Engine;
use PDO;

/**
 * Base commune aux controleurs d'authentification.
 *
 * Regroupe les petites actions repetitives: render avec donnees communes,
 * acces a la session, acces a la base, lecture des champs du formulaire.
 */
abstract class BaseController
{
    /** @var Engine<object> */
    protected $app;

    /** @var SessionManager */
    protected $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->session = new SessionManager();
    }

    /**
     * Construit le modele Utilisateur avec la connexion PDO partagee.
     */
    protected function getUtilisateurModel(): Utilisateur
    {
        /** @var PDO $connexionBaseDonnees */
        $connexionBaseDonnees = $this->app->db();

        return new Utilisateur($connexionBaseDonnees);
    }

    /**
     * Retourne l'utilisateur connecte depuis la session, ou null.
     *
     * @return array<string,mixed>|null
     */
    protected function getConnectedUtilisateur(): ?array
    {
        $idUtilisateur = $this->session->getConnectedUtilisateurId();

        if ($idUtilisateur === null) {
            return null;
        }

        return $this->getUtilisateurModel()->getUtilisateurById($idUtilisateur);
    }

    /**
     * Construit le modele Livre avec la connexion PDO partagee.
     */
    protected function getLivreModel(): Livre
    {
        /** @var PDO $connexionBaseDonnees */
        $connexionBaseDonnees = $this->app->db();

        return new Livre($connexionBaseDonnees);
    }

    /**
     * Construit le modele Emprunt avec la connexion PDO partagee.
     */
    protected function getEmpruntModel(): Emprunt
    {
        /** @var PDO $connexionBaseDonnees */
        $connexionBaseDonnees = $this->app->db();

        return new Emprunt($connexionBaseDonnees);
    }

    /**
     * Construit le modele Favori avec la connexion PDO partagee.
     */
    protected function getFavoriModel(): Favori
    {
        /** @var PDO $connexionBaseDonnees */
        $connexionBaseDonnees = $this->app->db();

        return new Favori($connexionBaseDonnees);
    }

    /**
     * Construit le modele Avis avec la connexion PDO partagee.
     */
    protected function getAvisModel(): Avis
    {
        /** @var PDO $connexionBaseDonnees */
        $connexionBaseDonnees = $this->app->db();

        return new Avis($connexionBaseDonnees);
    }

    /**
     * Construit le modele Parametre avec la connexion PDO partagee.
     */
    protected function getParametreModel(): Parametre
    {
        /** @var PDO $connexionBaseDonnees */
        $connexionBaseDonnees = $this->app->db();

        return new Parametre($connexionBaseDonnees);
    }

    /**
     * Construit le modele Administration avec la connexion PDO partagee.
     */
    protected function getAdministrationModel(): Administration
    {
        /** @var PDO $connexionBaseDonnees */
        $connexionBaseDonnees = $this->app->db();

        return new Administration($connexionBaseDonnees);
    }

    /**
     * Rend une vue en injectant les donnees communes (URL de base, CSRF, flash).
     *
     * @param array<string,mixed> $donnees
     */
    protected function render(string $template, array $donnees = []): void
    {
        $donnees['baseUrl'] = $this->getBaseUrl();
        $donnees['csrfToken'] = $this->session->getCsrfToken();
        $donnees['flashMessages'] = $this->session->getFlashMessages();
        $donnees['cspNonce'] = (string) $this->app->get('csp_nonce');
        $donnees['estConnecte'] = $this->session->hasConnectedUtilisateur();
        $donnees['nomUtilisateur'] = $this->session->getConnectedUtilisateurName();
        $donnees['roleUtilisateur'] = $this->session->getConnectedUtilisateurRoleName();
        $donnees['statutUtilisateur'] = $this->session->getConnectedUtilisateurStatut();

        $this->app->render($template, $donnees);
    }

    protected function redirect(string $chemin): void
    {
        $this->app->redirect($chemin);
    }

    /**
     * Lit un champ POST de facon sure (retourne une chaine vide si absent).
     */
    protected function getRequestValue(string $nomChamp): string
    {
        $donneesRequete = $this->app->request()->data;

        if (!isset($donneesRequete->{$nomChamp})) {
            return '';
        }

        return trim((string) $donneesRequete->{$nomChamp});
    }

    /**
     * Lit un parametre de l'URL (?cle=valeur) de facon sure.
     */
    protected function getQueryValue(string $nomParametre): string
    {
        $donneesUrl = $this->app->request()->query;

        if (!isset($donneesUrl->{$nomParametre})) {
            return '';
        }

        return trim((string) $donneesUrl->{$nomParametre});
    }

    /**
     * Lit un parametre d'URL de type entier (retourne null si absent ou invalide).
     */
    protected function getQueryInt(string $nomParametre): ?int
    {
        $valeurUrl = $this->getQueryValue($nomParametre);

        if ($valeurUrl === '' || filter_var($valeurUrl, FILTER_VALIDATE_INT) === false) {
            return null;
        }

        return (int) $valeurUrl;
    }

    protected function hasValidCsrfToken(): bool
    {
        return $this->session->isCsrfTokenValid($this->getRequestValue('csrf_token'));
    }

    /**
     * URL de base normalisee avec un slash final.
     */
    protected function getBaseUrl(): string
    {
        $baseUrl = (string) $this->app->get('flight.base_url');

        if ($baseUrl === '') {
            return '/';
        }

        return rtrim($baseUrl, '/') . '/';
    }
}
