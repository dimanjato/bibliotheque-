<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Tableau de bord de l'espace administrateur.
 */
class AdminController extends BaseController
{
    public function index(): void
    {
        $administrationModel = $this->getAdministrationModel();

        $this->render('admin/tableau-de-bord', [
            'titrePage' => 'Administration',
            'navActive' => 'tableau-de-bord',
            'statistiques' => $administrationModel->getDashboardStats(),
            'livresLesPlusEmpruntes' => $administrationModel->getLivresLesPlusEmpruntes(),
        ]);
    }
}
