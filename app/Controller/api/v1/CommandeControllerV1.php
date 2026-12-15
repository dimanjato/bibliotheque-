<?php

declare(strict_types=1);

namespace App\Controller\api\v1;

use App\Controller\BaseController;
use App\Model\Commande;
use Flight;

class CommandeControllerV1 extends BaseController
{
    public static function lister(): void
    {
        $liste = Commande::lister();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        $commande = Commande::trouver($id);

        if ($commande === null) {
            Flight::json(['erreur' => 'Commande introuvable'], 404);
            return;
        }

        Flight::json($commande, 200);
    }
}
