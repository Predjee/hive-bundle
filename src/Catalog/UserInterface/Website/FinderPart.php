<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Website;

use Yiggle\Hive\Catalog\Application\Fit\Finder;
use Yiggle\Hive\Catalog\Application\Fit\FinderRequest;
use Yiggle\Hive\Catalog\Application\Fit\FinderView;
use Yiggle\Hive\Catalog\Application\Fit\ProductFits;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;

/**
 * What the template of a finder draws, whether it is on a page or its own answer.
 *
 * @internal
 */
final readonly class FinderPart
{
    public const string TEMPLATE = '@YiggleHive/catalog/_finder.html.twig';

    public function __construct(
        private Finder $finder,
        private ProductFits $fits,
        private ProductViewProviderInterface $products,
        private FinderPlace $place,
    ) {
    }

    /**
     * @param array<array-key, mixed> $query `category`, `product` or `q` for where it stands, and what the visitor answered
     *
     * @return array{finder: FinderView, context: array<string, string>, locale: string, url: string|null, fits: bool|null}|null
     */
    public function of(string $code, array $query, string $locale): ?array
    {
        $finder = $this->finder->view($code, FinderRequest::fromQuery($query), $locale);
        if ($finder === null) {
            return null;
        }
        $context = FinderPlace::context($query);

        return [
            'finder' => $finder,
            'context' => $context,
            'locale' => $locale,
            'url' => $finder->found === null ? null : $this->place->resultUrl($code, $finder->found->id, $context, $locale),
            'fits' => $finder->found === null ? null : $this->fitsProduct($context['product'] ?? null, $code, $finder->found->id, $locale),
        ];
    }

    private function fitsProduct(?string $productId, string $code, string $subjectId, string $locale): ?bool
    {
        $product = $productId === null ? null : $this->products->product($productId, $locale);

        return $product instanceof ProductView && $product->isShown() ? $this->fits->fits($product, $code, $subjectId) : null;
    }
}
