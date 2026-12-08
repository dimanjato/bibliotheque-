<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Pagination;

class AdminCatalogueController extends BaseController
{
    public function index(): void
    {
        $categories = $this->getCategorieModel()->getAll();
        $genres = $this->getGenreModel()->getAll();
        $rayons = $this->getRayonModel()->getAll();
        $pageCategories = $this->getQueryInt('pageCategories') ?? 1;
        $pageGenres = $this->getQueryInt('pageGenres') ?? 1;
        $pageRayons = $this->getQueryInt('pageRayons') ?? 1;
        $perPageCategories = $this->getQueryInt('perPageCategories') ?? Pagination::DEFAULT_ITEMS_PER_PAGE;
        $perPageGenres = $this->getQueryInt('perPageGenres') ?? Pagination::DEFAULT_ITEMS_PER_PAGE;
        $perPageRayons = $this->getQueryInt('perPageRayons') ?? Pagination::DEFAULT_ITEMS_PER_PAGE;
        $paginationCategories = Pagination::paginate(
            $categories,
            $pageCategories,
            [
                'pageGenres' => $pageGenres,
                'perPageGenres' => $perPageGenres,
                'pageRayons' => $pageRayons,
                'perPageRayons' => $perPageRayons,
            ],
            'pageCategories',
            $perPageCategories
        );
        $paginationGenres = Pagination::paginate(
            $genres,
            $pageGenres,
            [
                'pageCategories' => $paginationCategories['currentPage'],
                'perPageCategories' => $paginationCategories['perPage'],
                'pageRayons' => $pageRayons,
                'perPageRayons' => $perPageRayons,
            ],
            'pageGenres',
            $perPageGenres
        );
        $paginationRayons = Pagination::paginate(
            $rayons,
            $pageRayons,
            [
                'pageCategories' => $paginationCategories['currentPage'],
                'perPageCategories' => $paginationCategories['perPage'],
                'pageGenres' => $paginationGenres['currentPage'],
                'perPageGenres' => $paginationGenres['perPage'],
            ],
            'pageRayons',
            $perPageRayons
        );

        $this->render('admin/catalogue', [
            'titrePage' => 'Referentiels du catalogue',
            'navActive' => 'catalogue-administration',
            'categories' => $categories,
            'genres' => $genres,
            'rayons' => $rayons,
            'paginationCategories' => $paginationCategories,
            'paginationGenres' => $paginationGenres,
            'paginationRayons' => $paginationRayons,
        ]);
    }
}
