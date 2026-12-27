<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Twig\Environment;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Application\Cart\ItemStock;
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
        private ItemStock $stock,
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

        $itemId = $variant?->identity->variantId ?? ($product->identity->axes === [] ? $product->id() : null);

        $terms = $this->termsOf($product, $variant);

        return $this->twig->render(self::TEMPLATE, [
            'url' => $url,
            'product' => $product,
            'item' => $itemId,
            'later' => $itemId === null ? null : $this->later($itemId, $product->id()),
            'max' => Cart::MAX_UNITS,
            'final' => $terms->withdrawal === WithdrawalRight::Excluded,
            'question' => $terms->question,
        ]);
    }

    /**
     * In about how many days, once nothing is left.
     */
    private function later(string $itemId, string $productId): ?int
    {
        $later = $this->stock->of([
            $itemId => $productId,
        ], null)['later'][$itemId] ?? null;

        return $later?->inStock === 0 ? $later->days : null;
    }

    private function termsOf(ProductView $product, ?ProductView $variant): SaleTerms
    {
        $terms = $this->terms->ofProduct($product->id());

        return SaleTerms::of($terms[$variant?->identity->variantId ?? ''] ?? null, $terms[$product->id()] ?? null);
    }
}
