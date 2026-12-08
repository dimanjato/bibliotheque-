<?php

require_once __DIR__ . '/../visiteur/_helpers.php';

if (!function_exists('formatDateFr')) {
    function formatDateFr(?string $date): string
    {
        if ($date === null || trim($date) === '') {
            return '—';
        }

        try {
            return (new DateTimeImmutable(substr($date, 0, 10)))->format('d/m/Y');
        } catch (Exception $exception) {
            return '—';
        }
    }
}

if (!function_exists('formatMontant')) {
    function formatMontant(float $montant): string
    {
        return number_format($montant, 2, ',', ' ') . ' EUR';
    }
}

if (!function_exists('renderStatutEmprunt')) {
    function renderStatutEmprunt(string $statut): void
    {
        $libelles = [
            'en_attente' => ['En attente', 'orange'],
            'en_cours' => ['En cours', 'blue'],
            'reserve' => ['Réservé', 'orange'],
            'rendu' => ['Rendu', 'green'],
            'annule' => ['Annulé', 'gray'],
        ];
        [$libelle, $couleur] = $libelles[$statut] ?? [$statut, 'gray'];

        echo '<span class="pill ' . escapeView($couleur) . '">' . escapeView($libelle) . '</span>';
    }
}

if (!function_exists('renderStatutCompte')) {
    function renderStatutCompte(string $statut): void
    {
        $libelles = [
            'actif' => ['Actif', 'green'],
            'en_attente' => ['En attente', 'orange'],
            'bloque' => ['Bloqué', 'red'],
        ];
        [$libelle, $couleur] = $libelles[$statut] ?? [$statut, 'gray'];

        echo '<span class="pill ' . escapeView($couleur) . '">' . escapeView($libelle) . '</span>';
    }
}

if (!function_exists('getLibelleEtatExemplaire')) {
    function getLibelleEtatExemplaire(string $etat): string
    {
        $libelles = [
            'neuf' => 'Neuf',
            'bon_etat' => 'Bon état',
            'abime' => 'Abîmé',
            'perdu' => 'Perdu',
            'en_reparation' => 'En réparation',
        ];

        return $libelles[$etat] ?? $etat;
    }
}
