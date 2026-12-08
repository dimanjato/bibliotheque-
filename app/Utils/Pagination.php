<?php

declare(strict_types=1);

namespace App\Utils;

class Pagination
{
    public const DEFAULT_ITEMS_PER_PAGE = 10;
    private const MIN_ITEMS_PER_PAGE = 1;
    private const MAX_ITEMS_PER_PAGE = 100;

    /**
     * @param array<int,mixed> $items
     * @param array<string,int|string|null> $queryParams
     * @return array{
     *     items:array<int,mixed>,
     *     currentPage:int,
     *     totalPages:int,
     *     totalItems:int,
     *     perPage:int,
     *     pageParam:string,
     *     perPageParam:string,
     *     queryParams:array<string,int|string|null>
     * }
     */
    public static function paginate(
        array $items,
        int $page,
        array $queryParams = [],
        string $pageParam = 'page',
        int $requestedPerPage = self::DEFAULT_ITEMS_PER_PAGE
    ): array {
        $perPage = min(
            max($requestedPerPage, self::MIN_ITEMS_PER_PAGE),
            self::MAX_ITEMS_PER_PAGE
        );
        $totalItems = count($items);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = min(max(1, $page), $totalPages);
        $queryParams = array_filter(
            $queryParams,
            static function ($value): bool {
                return $value !== null && $value !== '';
            }
        );

        return [
            'items' => array_slice($items, ($currentPage - 1) * $perPage, $perPage),
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
            'perPage' => $perPage,
            'pageParam' => $pageParam,
            'perPageParam' => 'perPage' . substr($pageParam, 4),
            'queryParams' => $queryParams,
        ];
    }
}
