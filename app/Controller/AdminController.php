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
        $tri = $this->getQueryValue('tri');
        $ordre = $this->getQueryValue('ordre');

        $this->render('admin/tableau-de-bord', [
            'titrePage' => 'Administration',
            'navActive' => 'tableau-de-bord',
            'statistiques' => $administrationModel->getDashboardStats(),
            'tri' => $tri,
            'ordre' => $ordre,
            'livresLesPlusEmpruntes' => $administrationModel->getLivresLesPlusEmpruntes(5, $tri, $ordre),
        ]);
    }
}
