<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Sert les images de couverture stockees dans le dossier `uploads/` du projet.
 *
 * On passe par un controleur (plutot qu'un lien direct) pour que les images
 * restent hors du dossier public et soient servies par une route connue.
 */
class CouvertureController extends BaseController
{
    public function show(string $idLivre): void
    {
        $idLivre = (int) $idLivre;
        $livre = $this->getLivreModel()->getLivreById($idLivre);

        if ($livre === null || empty($livre['couverture'])) {
            $this->app->halt(404, 'Couverture introuvable.');
            return;
        }

        $cheminFichier = $this->getCheminFichierCouverture((string) $livre['couverture']);

        if ($cheminFichier === null) {
            $this->app->halt(404, 'Couverture introuvable.');
            return;
        }

        $this->app->response()->header('Content-Type', $this->getTypeMime($cheminFichier));
        $this->app->response()->header('Cache-Control', 'public, max-age=86400');
        $this->app->response()->write((string) file_get_contents($cheminFichier));
    }

    /**
     * Construit le chemin absolu du fichier a partir du chemin stocke en base.
     *
     * `basename` empeche toute tentative de sortie du dossier uploads.
     */
    private function getCheminFichierCouverture(string $couvertureStockee): ?string
    {
        $nomFichier = basename($couvertureStockee);
        $cheminFichier = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $nomFichier;

        return is_file($cheminFichier) ? $cheminFichier : null;
    }

    private function getTypeMime(string $cheminFichier): string
    {
        $extension = strtolower(pathinfo($cheminFichier, PATHINFO_EXTENSION));

        $typesMime = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];

        return $typesMime[$extension] ?? 'application/octet-stream';
    }
}
