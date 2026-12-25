<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Sync;

use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Application\Transfer\ImportTargets;
use Yiggle\Hive\Catalog\Application\Transfer\ImportWriter;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductLevel;
use Yiggle\Hive\Catalog\Domain\Model\ProductOrigin;

/**
 * Writes one incoming product through the writers an import uses, and then marks what the source filled in as its own.
 *
 * @internal
 */
final readonly class IncomingProductWriter
{
    public function __construct(
        private ImportTargets $targets,
        private ImportWriter $writer,
        private IncomingValues $values,
        private WebsitePublicationInterface $website,
    ) {
    }

    /**
     * @throws ItemRefused when the product belongs to another source
     */
    public function find(string $source, IncomingProduct $incoming): ?Product
    {
        $product = $this->targets->product($incoming->item->externalId, (string) $incoming->item->sku);
        $other = $product?->getOrigin()->source;
        if ($other !== null && $other !== $source) {
            throw new ItemRefused('yiggle_hive.catalog.sync.error.other_source', [
                '{source}' => $other,
            ]);
        }

        return $product;
    }

    /**
     * @throws CatalogRuleViolation|InvalidAttributeInput|ItemRefused
     */
    public function write(string $source, IncomingProduct $incoming, ?Product $product): Product
    {
        $type = $this->targets->type($incoming->productType, $product);
        $back = $product?->getOrigin()->gone === true;
        // The source may change what is read-only for everyone else.
        $product?->comeFrom(ProductOrigin::here());
        $identity = self::identity($incoming->item, $back ? true : null);
        $categories = $incoming->categories === null ? null : $this->targets->categoriesOf($incoming->categories);
        $written = $this->writer->product($product, $type, $this->values->payloads($type, $type->productLevel(), $incoming->item, $identity), $categories)
            ?? throw new \LogicException('A product is always written in the main language.');
        if ($incoming->variants !== null) {
            $this->variants($written, $incoming->variants);
        }
        $written->comeFrom(self::origin($source, $incoming));
        $this->website->productChanged($written);

        return $written;
    }

    /**
     * @param list<IncomingItem> $variants
     */
    private function variants(Product $product, array $variants): void
    {
        $named = [];
        foreach ($variants as $incoming) {
            $variant = $this->targets->variant($product, $incoming->externalId, (string) $incoming->sku);
            $identity = self::identity($incoming, true);
            $written = $this->writer->variant($product, $variant, $this->values->payloads($product->getProductType(), ProductLevel::Variant, $incoming, $identity));
            $named[$written?->getId()] = true;
        }
        // Orders and carts still point at a variant that is gone, so it is switched off and not removed.
        foreach ($product->getVariants() as $variant) {
            if (! isset($named[$variant->getId()])) {
                $variant->enable(false);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function identity(IncomingItem $item, ?bool $enabled): array
    {
        return array_filter([
            'externalId' => $item->externalId,
            'sku' => $item->sku,
            'enabled' => $item->enabled ?? $enabled,
        ], static fn (string|bool|null $value): bool => $value !== null);
    }

    private static function origin(string $source, IncomingProduct $incoming): ProductOrigin
    {
        $fields = array_keys(array_filter([
            ProductOrigin::SKU => $incoming->item->sku !== null,
            ProductOrigin::ENABLED => $incoming->item->enabled !== null,
            ProductOrigin::CATEGORIES => $incoming->categories !== null,
            ProductOrigin::VARIANTS => $incoming->variants !== null,
        ]));
        $items = [$incoming->item, ...($incoming->variants ?? [])];

        return ProductOrigin::from($source, $fields, array_merge(...array_map(static fn (IncomingItem $item): array => array_keys($item->values), $items)));
    }
}
