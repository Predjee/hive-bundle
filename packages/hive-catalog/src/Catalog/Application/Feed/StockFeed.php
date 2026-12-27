<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Feed;

use Yiggle\Hive\Catalog\Application\Stock\StockWriter;

/**
 * @internal
 */
final readonly class StockFeed implements StockFeedInterface
{
    private const int BATCH = 200;

    public function __construct(
        private ItemFeedsInterface $feeds,
        private StockWriter $stock,
        private UnseenSalesInterface $sales,
    ) {
    }

    #[\Override]
    public function recount(string $source, iterable $units, \DateTimeImmutable $countedAt): FeedReport
    {
        return $this->feeds->run($source, StockWriter::FIELD, $this->withoutSold($source, $units, $countedAt), fn (FedItem $item, int $left): bool => $this->stock->follow($item->itemId, $left));
    }

    /**
     * @param iterable<string, int> $units
     *
     * @return iterable<string, int> what is really left
     */
    private function withoutSold(string $source, iterable $units, \DateTimeImmutable $countedAt): iterable
    {
        foreach (self::batches($units) as $batch) {
            $articles = array_map(\strval(...), array_keys($batch));
            $sold = $this->sales->unitsUnknownTo($source, $articles, $countedAt);
            foreach ($articles as $article) {
                yield $article => max(0, $batch[$article] - ($sold[$article] ?? 0));
            }
        }
    }

    /**
     * @param iterable<string, int> $units
     *
     * @return iterable<array<array-key, int>>
     */
    private static function batches(iterable $units): iterable
    {
        $batch = [];
        foreach ($units as $article => $counted) {
            $batch[$article] = $counted;
            if (\count($batch) === self::BATCH) {
                yield $batch;
                $batch = [];
            }
        }
        if ($batch !== []) {
            yield $batch;
        }
    }

    #[\Override]
    public function release(string $source): int
    {
        return $this->feeds->release($source, StockWriter::FIELD);
    }
}
