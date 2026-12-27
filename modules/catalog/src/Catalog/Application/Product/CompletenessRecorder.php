<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\CompletenessRepositoryInterface;

/**
 * Records a product's and its variants' completeness in every content locale, changing rows in place.
 *
 * @internal
 */
final readonly class CompletenessRecorder
{
    public function __construct(
        private CompletenessCalculator $calculator,
        private CompletenessRepositoryInterface $completeness,
        private ContentLocalesInterface $locales,
    ) {
    }

    public function refresh(Product $product): void
    {
        $rows = [];
        foreach ($this->completeness->of($product) as $row) {
            $rows[$row->getOwnerId() . '|' . $row->getLocale()] = $row;
        }
        foreach ($this->locales->all() as $locale) {
            foreach ([null, ...$product->getVariants()] as $variant) {
                $owner = $variant?->getId() ?? $product->getId();
                $row = $rows[$owner . '|' . $locale] ?? $this->create($product, $variant, $owner, $locale);
                $row->record($this->calculator->score($product, $variant, $locale));
            }
        }
    }

    private function create(Product $product, ?Variant $variant, string $owner, string $locale): Completeness
    {
        $row = new Completeness($product, $variant, $owner, $locale);
        $this->completeness->add($row);

        return $row;
    }
}
