<?php

declare(strict_types=1);

namespace App\Controller;

class AdminCatalogueController extends BaseController
{
    public function index(): void
    {
        $this->render('admin/catalogue', [
            'titrePage' => 'Referentiels du catalogue',
            'navActive' => 'catalogue-administration',
            'categories' => $this->getCategorieModel()->getAll(),
            'genres' => $this->getGenreModel()->getAll(),
            'rayons' => $this->getRayonModel()->getAll(),
        ]);
    }
}
