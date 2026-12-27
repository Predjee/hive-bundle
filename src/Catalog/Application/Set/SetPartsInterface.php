<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Set;

/**
 * Products that are sold as one: a gift box, or a kit with everything for a job.
 *
 * @api
 *
 * @use-only
 */
interface SetPartsInterface
{
    /**
     * What is in these items.
     *
     * @param list<string> $itemIds
     *
     * @return array<string, array<string, int>> the units of each part by its item id, by set; an item that is no set is left out
     */
    public function of(array $itemIds): array;

    /**
     * The units with those of the parts of each set among them, which stays in it itself.
     *
     * @param array<string, int> $units by item id
     *
     * @return array<string, int>
     */
    public function withParts(array $units): array;

    /**
     * How many of each set its parts are enough for.
     *
     * @param array<string, array<string, int>> $sets  as `of()` gives them
     * @param array<string, int>                $units of the parts, by item id; one that is not counted is left out
     *
     * @return array<string, int> by set; one with only parts that are not counted is left out, and one that lost a part is at 0
     */
    public function enoughFor(array $sets, array $units): array;

    /**
     * @param list<string> $articleNumbers of parts
     *
     * @return array<string, array<string, int>> how many units are in each set, by the article number of the set, by that of the part
     */
    public function holding(array $articleNumbers): array;
}
