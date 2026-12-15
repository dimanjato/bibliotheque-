<?php

declare(strict_types=1);

namespace App\Controller\api\v1;

use App\Controller\BaseController;
use App\Model\Commande;
use Flight;
use Reponse;

class CommandeControllerV1 extends BaseController
{
    public static function lister(): void
    {
        $liste = Commande::lister();
        // Flight::json($liste);
        Reponse::ok($liste);
    }

    public static function lire($id): void
    {
        $commande = Commande::trouver($id);

        if ($commande === null) {
            // Flight::json(['erreur' => 'Commande introuvable'], 404);
            Reponse::erreur("Commande introuvable", 404);
            return;
        }

        // Flight::json($commande, 200);
        Reponse::ok($commande);
    }
}
