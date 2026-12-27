<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Application\Website\Offers;
use Yiggle\Hive\Shop\UserInterface\Controller\Website\ChangeWishListController;
use Yiggle\Hive\Shop\UserInterface\Controller\Website\StockAlertController;

/**
 * For who does not order now: *Mail me when it is back* on what is sold out, and *Keep on my wish list*. The page is the same for every visitor.
 *
 * @internal
 */
#[AsTaggedItem(priority: -20)]
final readonly class BesideTheOrder implements ProductDisplayInterface
{
    public function __construct(
        private Offers $offers,
        private CartUrls $urls,
        private Environment $twig,
        #[Autowire(param: 'yiggle_hive.shop.stock_alerts')]
        private bool $alerts,
        #[Autowire(param: 'yiggle_hive.shop.wish_list')]
        private bool $wishes,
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
        if ($this->offers->of($product, $variant) === null) {
            return '';
        }
        $item = $variant?->identity->variantId ?? ($product->identity->axes === [] ? $product->id() : null);
        $view = [
            'product' => $product,
            'item' => $item,
        ];
        $alert = $this->alerts && $item !== null && ! ($variant ?? $product)->isAvailable() ? $this->urls->to($product->locale, StockAlertController::ROUTE) : null;
        $wish = $this->wishes ? $this->urls->to($product->locale, ChangeWishListController::ADD) : null;

        return ($alert === null ? '' : $this->twig->render('@YiggleHive/shop/_stock_alert.html.twig', [
            ...$view,
            'url' => $alert,
        ])) . ($wish === null ? '' : $this->twig->render('@YiggleHive/shop/_wish.html.twig', [
            ...$view,
            'url' => $wish,
        ]));
    }
}
