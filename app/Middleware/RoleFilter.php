<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\SessionManager;
use flight\Engine;

/**
 * Filtre de route base sur le role connecte.
 *
 * S'utilise comme un middleware de groupe, a la maniere des filtres CI4 ou des
 * middlewares Laravel:
 *
 *   $filtreUtilisateur = new RoleFilter($app, ['Utilisateur']);
 *   $router->group('/utilisateur', $callback, [$filtreUtilisateur]);
 *
 * Le role est lu dans la session, jamais dans la requete cliente.
 */
class RoleFilter
{
    /** @var Engine<object> */
    private $app;

    /** @var array<int,string> */
    private $nomsRolesAutorises;

    /**
     * @param Engine<object> $app
     * @param array<int,string> $nomsRolesAutorises
     */
    public function __construct(Engine $app, array $nomsRolesAutorises)
    {
        $this->app = $app;
        $this->nomsRolesAutorises = $nomsRolesAutorises;
    }

    /**
     * Retourne false pour interrompre la route apres une redirection.
     *
     * @param array<string,mixed> $params
     */
    public function before(array $params): bool
    {
        $session = new SessionManager();

        if (!$session->hasConnectedUtilisateur()) {
            $session->setFlash('error', 'Veuillez vous connecter pour acceder a cet espace.');

            $baseUrl = (string) $this->app->get('flight.base_url');
            $urlConnexion = $baseUrl === '' || $baseUrl === '/'
                ? '/connexion'
                : rtrim($baseUrl, '/') . '/connexion';

            $this->app->response()->header('Location', $urlConnexion);
            $this->app->halt(302, '');
            return false;
        }

        if (!$session->hasConnectedUtilisateurRole(...$this->nomsRolesAutorises)) {
            $this->app->halt(403, 'Acces refuse: votre role ne permet pas de consulter cette page.');
            return false;
        }

        $nomRole = $session->getConnectedUtilisateurRoleName();
        $estRoleStaff = in_array($nomRole, ['Bibliothecaire', 'Administrateur'], true);

        if ($estRoleStaff && $session->getConnectedUtilisateurStatut() !== 'actif') {
            $this->app->halt(403, 'Acces refuse: compte staff inactif.');
            return false;
        }

        return true;
    }
}
