<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Twig\Environment;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Application\Website\Offers;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Shop\Domain\SaleTerms;
use Yiggle\Hive\Shop\Domain\WithdrawalRight;
use Yiggle\Hive\Shop\UserInterface\Controller\Website\AddToCartController;

/**
 * *Add to cart* on a product's page, below its price. The page is the same for every visitor.
 *
 * @internal
 */
#[AsTaggedItem(priority: -10)]
final readonly class OrderButton implements ProductDisplayInterface
{
    private const string TEMPLATE = '@YiggleHive/shop/_order.html.twig';

    public function __construct(
        private Offers $offers,
        private CartUrls $urls,
        private Environment $twig,
        private TermsRepositoryInterface $terms,
    ) {
    }

    #[\Override]
    public function cards(array $products): array
    {
        return [];
    }

    #[\Override]
    public function page(ProductView $product, ?ProductView $variant): string
    {
        $url = $this->urls->to($product->locale, AddToCartController::ROUTE);
        if ($url === null || ! ($variant ?? $product)->isAvailable() || $this->offers->of($product, $variant) === null) {
            return '';
        }

        return $this->twig->render(self::TEMPLATE, [
            'url' => $url,
            'product' => $product,
            'item' => $variant?->identity->variantId ?? ($product->identity->axes === [] ? $product->id() : null),
            'max' => Cart::MAX_UNITS,
            'final' => $this->isFinal($product, $variant),
        ]);
    }

    private function isFinal(ProductView $product, ?ProductView $variant): bool
    {
        $terms = $this->terms->ofProduct($product->id());

        return SaleTerms::of($terms[$variant?->identity->variantId ?? ''] ?? null, $terms[$product->id()] ?? null)->withdrawal === WithdrawalRight::Excluded;
    }

    #[\Override]
    public function offer(ProductView $product, ProductView $shown): array
    {
        return [];
    }
}
