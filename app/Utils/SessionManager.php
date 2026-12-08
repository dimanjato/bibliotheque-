<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Petite enveloppe autour des sessions PHP.
 *
 * Toute la lecture/ecriture de $_SESSION passe par cette classe (regle projet:
 * pas de $_SESSION directement dans les controleurs/models). On centralise ici
 * la configuration du cookie, les messages flash et le jeton CSRF.
 */
final class SessionManager
{
    private const FLASH_KEY = 'flash_messages';
    private const CSRF_KEY = 'csrf_token';
    private const USER_ID_KEY = 'utilisateur_id';
    private const USER_NAME_KEY = 'utilisateur_nom';
    private const USER_ROLE_ID_KEY = 'utilisateur_role_id';
    private const USER_ROLE_NAME_KEY = 'utilisateur_role_nom';
    private const USER_STATUS_KEY = 'utilisateur_statut';

    public function __construct()
    {
        $this->start();
    }

    /**
     * Demarre la session une seule fois avec des options de cookie sures.
     */
    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $cookieOptions = [
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ];

        // Secure=true uniquement quand la requete arrive en HTTPS.
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $cookieOptions['secure'] = true;
        }

        session_set_cookie_params($cookieOptions);
        session_start();
    }

    /**
     * @param mixed $defaultValue
     * @return mixed
     */
    public function get(string $key, $defaultValue = null)
    {
        return $_SESSION[$key] ?? $defaultValue;
    }

    /**
     * @param mixed $value
     */
    public function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Regenere l'identifiant de session (a faire apres une connexion).
     */
    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Detruit completement la session (deconnexion).
     */
    public function destroy(): void
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Enregistre un message qui sera affiche une seule fois sur la page suivante.
     */
    public function setFlash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * Recupere puis vide les messages flash.
     *
     * @return array<int,array{type:string,message:string}>
     */
    public function getFlashMessages(): array
    {
        $messages = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);

        return is_array($messages) ? $messages : [];
    }

    /**
     * Retourne le jeton CSRF de la session, en le creant au premier appel.
     */
    public function getCsrfToken(): string
    {
        if (empty($_SESSION[self::CSRF_KEY])) {
            $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION[self::CSRF_KEY];
    }

    /**
     * Compare le jeton envoye par le formulaire avec celui de la session.
     * hash_equals evite les attaques par timing.
     */
    public function isCsrfTokenValid(?string $tokenEnvoye): bool
    {
        $tokenSession = $_SESSION[self::CSRF_KEY] ?? '';

        if (!is_string($tokenEnvoye) || $tokenEnvoye === '' || $tokenSession === '') {
            return false;
        }

        return hash_equals((string) $tokenSession, $tokenEnvoye);
    }

    /**
     * Enregistre l'utilisateur connecte et ses droits en session.
     */
    public function loginUtilisateur(
        int $idUtilisateur,
        string $nomUtilisateur,
        int $idRole,
        string $nomRole,
        string $statut
    ): void {
        $this->regenerate();
        $this->set(self::USER_ID_KEY, $idUtilisateur);
        $this->set(self::USER_NAME_KEY, $nomUtilisateur);
        $this->set(self::USER_ROLE_ID_KEY, $idRole);
        $this->set(self::USER_ROLE_NAME_KEY, $nomRole);
        $this->set(self::USER_STATUS_KEY, $statut);
    }

    public function setConnectedUtilisateurName(string $nomUtilisateur): void
    {
        $this->set(self::USER_NAME_KEY, $nomUtilisateur);
    }

    public function setConnectedUtilisateurStatut(string $statut): void
    {
        $this->set(self::USER_STATUS_KEY, $statut);
    }

    public function logoutUtilisateur(): void
    {
        $this->destroy();
    }

    public function hasConnectedUtilisateur(): bool
    {
        return $this->get(self::USER_ID_KEY) !== null;
    }

    public function getConnectedUtilisateurId(): ?int
    {
        $idUtilisateur = $this->get(self::USER_ID_KEY);

        return $idUtilisateur === null ? null : (int) $idUtilisateur;
    }

    public function getConnectedUtilisateurName(): string
    {
        return (string) $this->get(self::USER_NAME_KEY, '');
    }

    public function getConnectedUtilisateurRoleId(): ?int
    {
        $idRole = $this->get(self::USER_ROLE_ID_KEY);

        return $idRole === null ? null : (int) $idRole;
    }

    public function getConnectedUtilisateurRoleName(): string
    {
        return (string) $this->get(self::USER_ROLE_NAME_KEY, '');
    }

    public function getConnectedUtilisateurStatut(): string
    {
        return (string) $this->get(self::USER_STATUS_KEY, 'en_attente');
    }

    public function hasConnectedUtilisateurRole(string ...$nomsRolesAutorises): bool
    {
        $nomRole = $this->getConnectedUtilisateurRoleName();

        return $nomRole !== '' && in_array($nomRole, $nomsRolesAutorises, true);
    }
}
