<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Bridge;

use Yiggle\Hive\Catalog\Application\Sync\IncomingChoice;
use Yiggle\Hive\Catalog\Application\Sync\IncomingItem;
use Yiggle\Hive\Catalog\Application\Sync\IncomingProduct;
use Yiggle\Hive\Catalog\Application\Sync\ProductSyncInterface;
use Yiggle\Hive\Catalog\Application\Sync\SyncReport;

/**
 * A PIM outside the site, in the shape of Akeneo's REST API: a product model per family with its products, values per
 * locale. It is what a bridge in a package of its own looks like, so it uses public types only.
 *
 * @phpstan-type Value array{locale: ?string, data: mixed, labels?: array<string, string>}
 * @phpstan-type Row array{identifier: string, family: string, enabled?: bool, categories?: list<string>, values: array<string, list<Value>>, products?: list<array{identifier: string, values: array<string, list<Value>>}>}
 */
final readonly class OutsidePim
{
    public const string NAME = 'Outside PIM';

    private const array LANGUAGES = [
        'en_US' => 'en',
        'nl_NL' => 'nl',
    ];

    public function __construct(
        private ProductSyncInterface $products,
    ) {
    }

    /**
     * @param list<Row> $rows everything the PIM has, page by page in real life
     */
    public function run(array $rows, \DateTimeImmutable $startedAt): SyncReport
    {
        $report = $this->products->sync(self::NAME, self::products($rows));
        $this->products->switchOffMissing(self::NAME, $startedAt);

        return $report;
    }

    /**
     * @param list<Row> $rows
     *
     * @return iterable<IncomingProduct>
     */
    private static function products(array $rows): iterable
    {
        foreach ($rows as $row) {
            $variants = array_map(static fn (array $product): IncomingItem => new IncomingItem($product['identifier'], $product['identifier'], self::values($product['values'])), $row['products'] ?? []);

            yield new IncomingProduct($row['family'], new IncomingItem($row['identifier'], $row['identifier'], self::values($row['values']), $row['enabled'] ?? null), $row['categories'] ?? null, $variants === [] ? null : $variants);
        }
    }

    /**
     * @param array<string, list<Value>> $values
     *
     * @return array<string, mixed>
     */
    private static function values(array $values): array
    {
        $read = [];
        foreach ($values as $code => $perLocale) {
            foreach ($perLocale as $value) {
                $data = isset($value['labels']) && \is_string($value['data']) ? new IncomingChoice($value['data'], $value['labels']) : $value['data'];
                if ($value['locale'] === null) {
                    $read[$code] = $data;
                    continue;
                }
                $read[$code] = [
                    self::LANGUAGES[$value['locale']] ?? $value['locale'] => $data,
                ] + (\is_array($read[$code] ?? null) ? $read[$code] : []);
            }
        }

        return $read;
    }
}
