<?php

/**
 * Petites fonctions utilitaires pour les vues d'authentification.
 * On evite ainsi de repeter htmlspecialchars partout.
 */
if (!function_exists('escapeView')) {
    /**
     * @param mixed $valeur
     */
    function escapeView($valeur): string
    {
        return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('renderFlashMessages')) {
    /**
     * @param array<int,array{type:string,message:string}> $messages
     */
    function renderFlashMessages(array $messages): void
    {
        foreach ($messages as $message) {
            $typeClasse = ($message['type'] ?? 'error') === 'success' ? 'success' : 'error';
            echo '<div class="alert alert-' . $typeClasse . '">' . escapeView($message['message'] ?? '') . '</div>';
        }
    }
}
