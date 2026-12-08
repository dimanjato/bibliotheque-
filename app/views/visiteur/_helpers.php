<?php

/**
 * Fonctions utilitaires partagees par les vues visiteur.
 * Les gardes `function_exists` evitent un conflit si plusieurs partiels
 * definissent la meme fonction.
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

if (!function_exists('getAuteurNomComplet')) {
    /**
     * @param array<string,mixed> $livre
     */
    function getAuteurNomComplet(array $livre): string
    {
        $prenomAuteur = trim((string) ($livre['auteur_prenom'] ?? ''));
        $nomAuteur = trim((string) ($livre['auteur_nom'] ?? ''));

        return trim($prenomAuteur . ' ' . $nomAuteur);
    }
}

if (!function_exists('hasCouverture')) {
    /**
     * @param array<string,mixed> $livre
     */
    function hasCouverture(array $livre): bool
    {
        return !empty($livre['couverture']);
    }
}

if (!function_exists('getUrlCouverture')) {
    function getUrlCouverture(string $baseUrl, int $idLivre): string
    {
        return $baseUrl . 'couverture/' . $idLivre;
    }
}
