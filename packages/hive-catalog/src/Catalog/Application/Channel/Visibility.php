<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Channel;

use Yiggle\Hive\Catalog\Application\Product\CompletenessCalculator;
use Yiggle\Hive\Catalog\Domain\Model\CompletenessScore;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * Whether visitors see a product: switched on, complete in their language and shown on the website they are on.
 *
 * @internal
 */
final readonly class Visibility
{
    public function __construct(
        private CompletenessCalculator $completeness,
        private ProductChannels $channels,
    ) {
    }

    public function score(Product $product, ?Variant $variant, string $locale): CompletenessScore
    {
        return $this->completeness->score($product, $variant, $locale);
    }

    public function isOnHere(Product $product, ?Variant $variant): bool
    {
        return ($variant?->isEnabled() ?? $product->isEnabled()) && $this->channels->isShownHere($product->getId());
    }

    /**
     * On any channel.
     */
    public function isShown(Product $product, string $locale): bool
    {
        return $product->isEnabled() && $this->completeness->score($product, null, $locale)->complete;
    }

    /**
     * @return list<string> none when there is one
     */
    public function channelsOf(Product $product): array
    {
        return $this->channels->shownOn($product->getId());
    }
}
