<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Set;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\SetPartRepositoryInterface;

/**
 * @internal
 */
final readonly class SetParts implements SetPartsInterface
{
    public function __construct(
        private SetPartRepositoryInterface $parts,
        private ProductDirectoryInterface $directory,
        private ProductRepositoryInterface $products,
    ) {
    }

    #[\Override]
    public function of(array $itemIds): array
    {
        return $this->parts->ofSets($itemIds);
    }

    #[\Override]
    public function withParts(array $units): array
    {
        $all = $units;
        foreach ($this->of(array_map(strval(...), array_keys($units))) as $setId => $parts) {
            foreach ($parts as $partId => $each) {
                $all[$partId] = ($all[$partId] ?? 0) + $each * $units[$setId];
            }
        }

        return $all;
    }

    #[\Override]
    public function enoughFor(array $sets, array $units): array
    {
        $there = $this->directory->skusOf(self::partIds($sets));
        $enough = [];
        foreach ($sets as $setId => $parts) {
            $counted = array_intersect_key($units, $parts);
            $each = array_map(static fn (string $partId): int => intdiv(max(0, $counted[$partId]), $parts[$partId]), array_map(strval(...), array_keys($counted)));
            if (array_diff_key($parts, $there) !== []) {
                $enough[$setId] = 0;
            } elseif ($each !== []) {
                $enough[$setId] = min($each);
            }
        }

        return $enough;
    }

    #[\Override]
    public function holding(array $articleNumbers): array
    {
        $partIds = array_map(static fn (array $item): string => $item['itemId'], $articleNumbers === [] ? [] : $this->products->itemsBySku($articleNumbers));
        $sets = $this->of(array_map(strval(...), array_keys($this->parts->setsWith(array_values($partIds)))));
        $skus = $this->directory->skusOf(array_map(strval(...), array_keys($sets)));
        $holding = [];
        foreach ($articleNumbers as $number) {
            $partId = $partIds[mb_strtolower($number)] ?? '';
            foreach ($sets as $setId => $parts) {
                if (isset($parts[$partId], $skus[$setId])) {
                    $holding[$number][$skus[$setId]] = $parts[$partId];
                }
            }
        }

        return $holding;
    }

    /**
     * @param array<string, array<string, int>> $sets
     *
     * @return list<string>
     */
    public static function partIds(array $sets): array
    {
        return array_values(array_unique(array_merge(...array_map(static fn (array $parts): array => array_map(strval(...), array_keys($parts)), array_values($sets)))));
    }
}
