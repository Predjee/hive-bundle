<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Feed;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\ItemFeed;
use Yiggle\Hive\Catalog\Domain\Repository\ItemFeedRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
final readonly class ItemFeeds implements ItemFeedsInterface
{
    private const int BATCH = 200;

    public function __construct(
        private ProductRepositoryInterface $products,
        private ItemFeedRepositoryInterface $feeds,
    ) {
    }

    #[\Override]
    public function run(string $source, string $field, iterable $values, callable $write): FeedReport
    {
        if ($source === '' || mb_strlen($source) > ItemFeed::MAX_SOURCE) {
            throw new \InvalidArgumentException(\sprintf('A source has a name of 1 to %d characters.', ItemFeed::MAX_SOURCE));
        }
        $report = new FeedReport();
        $batch = [];
        foreach ($values as $articleNumber => $value) {
            $batch[(string) $articleNumber] = $value;
            if (\count($batch) === self::BATCH) {
                $report = $this->batch($source, $field, $batch, $write, $report);
                $batch = [];
            }
        }

        return $batch === [] ? $report : $this->batch($source, $field, $batch, $write, $report);
    }

    #[\Override]
    public function release(string $source, string $field): int
    {
        return $this->feeds->release($source, $field);
    }

    #[\Override]
    public function guard(string $itemId, string $field): void
    {
        $source = $this->feeds->sourceOf($itemId, $field);
        if ($source !== null) {
            throw CatalogRuleViolation::at($field, 'yiggle_hive.catalog.error.from_source', [
                '{source}' => $source,
            ]);
        }
    }

    /**
     * @template T
     *
     * @param array<array-key, T>        $values
     * @param callable(FedItem, T): bool $write
     */
    private function batch(string $source, string $field, array $values, callable $write, FeedReport $report): FeedReport
    {
        $items = $this->products->itemsBySku(array_map(\strval(...), array_keys($values)));
        $changed = 0;
        $unknown = $report->unknown;
        foreach ($values as $articleNumber => $value) {
            $item = $items[mb_strtolower((string) $articleNumber)] ?? null;
            if ($item === null) {
                $unknown[] = (string) $articleNumber;

                continue;
            }
            $changed += $write(new FedItem($item['productId'], $item['itemId'], (string) $articleNumber), $value) ? 1 : 0;
        }
        $this->feeds->keep(array_column($items, 'productId', 'itemId'), $field, $source);
        $this->products->saveAndForget();

        return new FeedReport($report->changed + $changed, $report->unchanged + \count($values) - $changed - (\count($unknown) - \count($report->unknown)), $unknown);
    }
}
