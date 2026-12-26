<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Links to products in a file: written as article numbers, read as article numbers, external IDs or ids.
 *
 * @internal
 */
final readonly class LinkedItemCells
{
    private const string VARIANT = 'variant:';

    public function __construct(
        private ProductRepositoryInterface $products,
    ) {
    }

    /**
     * @param mixed $links as the product form has them: ids, with their kind when variants can be linked
     */
    public function toCell(mixed $links): string
    {
        $ids = array_map(self::bare(...), array_filter(\is_array($links) ? $links : [], is_string(...)));
        if ($ids === []) {
            return '';
        }
        $numbers = $this->products->skusOf(array_values($ids));

        return implode(CellCodec::SEPARATOR, array_map(fn (string $id): string => $numbers[$id] ?? $this->products->get($id)?->getExternalId() ?? $id, $ids));
    }

    /**
     * @param array<string, string>         $cells
     * @param array<string, TransferColumn> $columns
     * @param list<string>                  $expected keys of products that are not there yet and may be left out
     *
     * @return array<string, string> the cells, with ids in those that link
     *
     * @throws ItemRefused
     */
    public function resolve(array $cells, array $columns, array $expected): array
    {
        foreach ($cells as $key => $cell) {
            $targets = ($columns[$key] ?? null)?->shape->links;
            if ($targets !== null) {
                $cells[$key] = implode(CellCodec::SEPARATOR, $this->links(CellCodec::list($cell), $targets, $expected));
            }
        }

        return $cells;
    }

    /**
     * @param list<string> $numbers
     * @param list<string> $expected
     *
     * @return list<string>
     *
     * @throws ItemRefused
     */
    private function links(array $numbers, string $targets, array $expected): array
    {
        $items = $numbers === [] ? [] : $this->products->itemsBySku($numbers);
        $links = [];
        foreach ($numbers as $number) {
            $item = $items[mb_strtolower($number)] ?? $this->byId(self::bare($number));
            if ($item !== null) {
                $links[] = self::link($item, $targets);
            } elseif (! \in_array($number, $expected, true)) {
                throw new ItemRefused('yiggle_hive.catalog.transfer.error.unknown_product', [
                    '{product}' => $number,
                ]);
            }
        }

        return $links;
    }

    /**
     * @param array{itemId: string, productId: string} $item
     */
    private static function link(array $item, string $targets): string
    {
        return $targets === 'products' || $item['itemId'] === $item['productId'] ? $item['productId'] : self::VARIANT . $item['itemId'];
    }

    /**
     * @return array{itemId: string, productId: string}|null
     */
    private function byId(string $id): ?array
    {
        $product = $this->products->get($id) ?? $this->products->byExternalId($id);
        if ($product instanceof Product) {
            return [
                'itemId' => $product->getId(),
                'productId' => $product->getId(),
            ];
        }
        foreach ($this->products->ofVariant($id)?->getVariants() ?? [] as $variant) {
            if (\in_array($id, [$variant->getId(), $variant->getExternalId()], true)) {
                return [
                    'itemId' => $variant->getId(),
                    'productId' => $variant->getProduct()->getId(),
                ];
            }
        }

        return null;
    }

    private static function bare(string $link): string
    {
        return (string) preg_replace('/^(product|variant):/', '', $link);
    }
}
