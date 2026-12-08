<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Page publique des informations pratiques (horaires, adresse, reglement).
 */
class InformationController extends BaseController
{
    public function informations(): void
    {
        $this->render('visiteur/informations', [
            'titrePage' => 'Informations pratiques',
            'navActive' => 'informations',
        ]);
    }
}
