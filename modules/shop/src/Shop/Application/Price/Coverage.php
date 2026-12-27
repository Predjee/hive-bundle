<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

use Yiggle\Hive\Catalog\Application\Website\ProductCollectionsInterface;
use Yiggle\Hive\Shop\Domain\AgreementScope;
use Yiggle\Hive\Shop\Domain\CoveringInterface;

/**
 * What has to be known to say what counts for whom, looked up only when something depends on it.
 *
 * @internal
 */
final readonly class Coverage
{
    public function __construct(
        private ProductCollectionsInterface $collections,
        private VisitorGroups $groups,
    ) {
    }

    /**
     * @template T of CoveringInterface
     *
     * @param list<T> $all
     *
     * @return list<T> those that count for the visitor
     */
    public function forVisitor(array $all): array
    {
        return self::counting($all, self::differ($all) ? $this->groups->ids() : []);
    }

    /**
     * @template T of CoveringInterface
     *
     * @param list<T> $all
     *
     * @return list<T>
     */
    public static function forEverybody(array $all): array
    {
        return self::counting($all, []);
    }

    /**
     * @param list<CoveringInterface> $all
     */
    public static function differ(array $all): bool
    {
        return array_any($all, static fn (CoveringInterface $one): bool => $one->getGroupId() !== null);
    }

    /**
     * @param list<CoveringInterface> $counting
     * @param list<string>            $productIds
     *
     * @return array<string, list<string>> the keys of the collections by product, when one of them is about collections
     */
    public function collections(array $counting, array $productIds): array
    {
        return array_any($counting, static fn (CoveringInterface $one): bool => $one->getScope() === AgreementScope::Collections) ? $this->collections->ofEach($productIds) : [];
    }

    /**
     * @template T of CoveringInterface
     *
     * @param list<T>      $all
     * @param list<string> $groupIds
     *
     * @return list<T>
     */
    private static function counting(array $all, array $groupIds): array
    {
        return array_values(array_filter($all, static fn (CoveringInterface $one): bool => $one->countsFor($groupIds)));
    }
}
