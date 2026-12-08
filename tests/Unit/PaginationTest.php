<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Pagination;
use PHPUnit\Framework\TestCase;

class PaginationTest extends TestCase
{
    public function testPaginateReturnsRequestedPageAndPreservesFilters(): void
    {
        $pagination = Pagination::paginate(range(1, 23), 2, ['recherche' => 'Dune']);

        self::assertSame(range(11, 20), $pagination['items']);
        self::assertSame(2, $pagination['currentPage']);
        self::assertSame(3, $pagination['totalPages']);
        self::assertSame(23, $pagination['totalItems']);
        self::assertSame(['recherche' => 'Dune'], $pagination['queryParams']);
    }

    public function testPaginateClampsOutOfRangePages(): void
    {
        $pagination = Pagination::paginate(range(1, 23), 99);

        self::assertSame(3, $pagination['currentPage']);
        self::assertSame([21, 22, 23], $pagination['items']);
    }

    public function testPaginateUsesRequestedPageSize(): void
    {
        $pagination = Pagination::paginate(range(1, 60), 2, [], 'page', 25);

        self::assertSame(range(26, 50), $pagination['items']);
        self::assertSame(25, $pagination['perPage']);
        self::assertSame(3, $pagination['totalPages']);
        self::assertSame('perPage', $pagination['perPageParam']);
    }

    public function testPaginateClampsRequestedPageSizeToSupportedRange(): void
    {
        $paginationTooSmall = Pagination::paginate(range(1, 25), 1, [], 'page', 0);
        $paginationTooLarge = Pagination::paginate(range(1, 150), 1, [], 'page', 200);

        self::assertSame(1, $paginationTooSmall['perPage']);
        self::assertCount(1, $paginationTooSmall['items']);
        self::assertSame(100, $paginationTooLarge['perPage']);
        self::assertCount(100, $paginationTooLarge['items']);
    }

    public function testPaginateEmptyListHasNoResults(): void
    {
        $pagination = Pagination::paginate([], 1);

        self::assertSame([], $pagination['items']);
        self::assertSame(0, $pagination['totalItems']);
        self::assertSame(1, $pagination['totalPages']);
    }
}
