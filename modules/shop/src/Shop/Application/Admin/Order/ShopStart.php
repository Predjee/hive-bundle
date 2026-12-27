<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogScreens;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Form\Application\Admin\FormKindScreens;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\PriceRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;

/**
 * What an editor does before the first order can come in, in order, and what of it is done.
 *
 * @internal
 */
final readonly class ShopStart
{
    public function __construct(
        private BusinessProfileInterface $business,
        private PriceRepositoryInterface $prices,
        private DeliveryMethodRepositoryInterface $delivery,
        private ShopFormsInterface $forms,
        private ContentLocalesInterface $locales,
        private UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * @return list<array{key: string, done: bool, view: string, attributes: array<string, string>}>
     */
    public function steps(): array
    {
        $locale = [
            'locale' => $this->locales->all()[0],
        ];

        return [
            self::step('business', $this->business->email() !== null, OrderingAdminKeys::SHOP_SETTINGS_VIEW),
            self::step('product', $this->prices->hasAny(), CatalogScreens::PRODUCTS, $locale),
            self::step('delivery', array_any($this->delivery->all(), static fn (DeliveryMethod $method): bool => $method->isActive()), ShopAdminKeys::DELIVERY_LIST_VIEW, $locale),
            self::step('checkout', $this->forms->online(CheckoutFormKind::KEY) !== [], FormKindScreens::listView(CheckoutFormKind::KEY)),
        ];
    }

    /**
     * Where visitors find every product, for the site's menu.
     */
    public function productsUrl(): string
    {
        return $this->urls->generate(CatalogScreens::PRODUCTS_PAGE, [
            '_locale' => $this->locales->all()[0],
        ], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    /**
     * @param array<string, string> $attributes
     *
     * @return array{key: string, done: bool, view: string, attributes: array<string, string>}
     */
    private static function step(string $key, bool $done, string $view, array $attributes = []): array
    {
        return [
            'key' => $key,
            'done' => $done,
            'view' => $view,
            'attributes' => $attributes,
        ];
    }
}
