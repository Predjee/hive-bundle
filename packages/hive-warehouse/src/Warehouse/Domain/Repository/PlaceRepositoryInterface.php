<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Domain\Repository;

use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\PlaceNotFound;

/**
 * @internal
 */
interface PlaceRepositoryInterface
{
    /**
     * @throws PlaceNotFound
     */
    public function get(string $id): Place;

    public function withCode(string $code): ?Place;

    /**
     * @param list<string> $codes
     *
     * @return list<string> those that are there already
     */
    public function taken(array $codes): array;

    public function add(Place ...$places): void;

    public function remove(Place $place): void;

    /**
     * In the order of the shelves.
     *
     * @param string|null  $code    a part of it
     *
     * @return array{list<Place>, int} a page, and how many there are
     */
    public function page(?string $code, int $page, int $limit): array;
}
