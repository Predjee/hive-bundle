<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\ProductFeed;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Catalog\Application\Website\ProductPagesInterface;
use Yiggle\Hive\Shop\Application\Website\Offers;

/**
 * What the shop sells, one entry per item that can be ordered, as Google Shopping, Meta and price comparison sites read it.
 *
 * @internal
 */
final readonly class ProductFeed
{
    /**
     * Read this many products at once, so a large catalogue does not fill the memory.
     */
    private const int BATCH = 100;

    /**
     * @param iterable<ProductFeedFieldsInterface> $added
     */
    public function __construct(
        private ProductPagesInterface $pages,
        private ProductViewsInterface $products,
        private Offers $offers,
        private FeedItemFields $fields,
        #[AutowireIterator(ProductFeedFieldsInterface::class)]
        private iterable $added = [],
    ) {
    }

    /**
     * @param string $site scheme and host
     *
     * @return iterable<array<string, string>> fields by name
     */
    public function items(string $locale, string $site): iterable
    {
        $offset = 0;
        do {
            $ids = $this->pages->shown($locale, self::BATCH, $offset);
            $products = array_values($this->products->ofProducts($ids, $locale));
            yield from $this->itemsOf($products, $locale, $site);
            $offset += self::BATCH;
        } while (\count($ids) === self::BATCH);
    }

    /**
     * @param list<ProductView> $products
     *
     * @return iterable<array<string, string>>
     */
    private function itemsOf(array $products, string $locale, string $site): iterable
    {
        $offers = $this->offers->ofItems($products);
        foreach ($products as $product) {
            $path = $this->pages->path($product->id(), null, $locale);
            $items = $path === null ? [] : array_filter($product->items(), static fn (ProductView $item): bool => isset($offers[$item->itemId()]));
            foreach ($items as $item) {
                yield $this->withAdded($this->fields->of($product, $item, $offers[$item->itemId()], $site . $path, $site), $product, $item);
            }
        }
    }

    /**
     * @param array<string, string> $fields
     *
     * @return array<string, string>
     */
    private function withAdded(array $fields, ProductView $product, ProductView $item): array
    {
        foreach ($this->added as $more) {
            $fields = $more->fields($product, $item) + $fields;
        }

        return array_filter($fields, static fn (string $value): bool => $value !== '');
    }
}
