<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Writes products to a stream in a format, a few at a time, so a large catalogue never fills the memory.
 *
 * @internal
 */
final readonly class CatalogExport
{
    private const int CHUNK = 50;

    public function __construct(
        private ProductRepositoryInterface $products,
        private ProductRows $rows,
    ) {
    }

    /**
     * @param list<string>                  $productIds
     * @param array<string, TransferColumn> $columns
     * @param list<string>                  $locales    the first holds the values that are not translated
     * @param resource                      $stream
     */
    public function write(CatalogFormatInterface $format, array $productIds, array $columns, array $locales, $stream): void
    {
        $format->write($this->lines($productIds, $columns, $locales), $stream);
    }

    /**
     * @param list<string>                  $productIds
     * @param array<string, TransferColumn> $columns
     * @param list<string>                  $locales
     *
     * @return \Generator<list<string>>
     */
    private function lines(array $productIds, array $columns, array $locales): \Generator
    {
        yield array_keys($columns);
        foreach (array_chunk($productIds, self::CHUNK) as $chunk) {
            foreach ($chunk as $id) {
                $product = $this->products->get($id);
                if ($product !== null) {
                    yield from $this->rows->of($product, $columns, $locales);
                }
            }
            $this->products->forget();
        }
    }
}
