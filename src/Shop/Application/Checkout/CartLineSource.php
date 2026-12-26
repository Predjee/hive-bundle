<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\AnsweredOrderLinesInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\AsOrderLineSource;
use Yiggle\Hive\Ordering\Application\OrderLine\SourceLine;
use Yiggle\Hive\Ordering\Application\OrderLine\SourcePrice;
use Yiggle\Hive\Ordering\Application\OrderLine\TaxedOrderLinesInterface;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shop\Application\Cart\CartLineView;
use Yiggle\Hive\Shop\Application\Cart\CartReader;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Application\Cart\ItemTerms;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;
use Yiggle\Hive\Shop\Application\Delivery\ChosenDelivery;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Domain\DeliveryWay;

/**
 * What is in the cart, as lines of the order, in the language the visitor shops in, as a product may not
 * have the one of the checkout form.
 *
 * @internal
 */
#[AsOrderLineSource(self::KEY, kind: CheckoutFormKind::KEY)]
final readonly class CartLineSource implements AnsweredOrderLinesInterface, TaxedOrderLinesInterface
{
    public const string KEY = 'shop_cart';

    public function __construct(
        private CurrentCartInterface $current,
        private CartReader $carts,
        private ItemTerms $terms,
        private FormLocaleInterface $locale,
        private ChosenDelivery $delivery,
    ) {
    }

    #[\Override]
    public function lines(FormInterface $form): array
    {
        return $this->linesWith($form, []);
    }

    #[\Override]
    public function taxCategories(): array
    {
        return $this->terms->taxCategories();
    }

    /**
     * Goods the customer collects are supplied in the shop, which decides their tax.
     */
    #[\Override]
    public function linesWith(FormInterface $form, array $answers): array
    {
        $isCollected = $this->delivery->in($form, $answers)?->getWay() === DeliveryWay::PickUp;
        $cart = $this->carts->of($this->current->token(), $this->current->locale() ?? $this->locale->of($form));
        $terms = $this->terms->of(array_values(array_filter(array_map(static fn (CartLineView $line): ?SellableItem => $line->item, $cart->lines))));
        $includesTax = $this->terms->pricesIncludeTax();
        $lines = [];
        foreach ($cart->lines as $line) {
            if ($line->item !== null && $line->isForSale()) {
                $sold = $terms[$line->itemId];
                $lines[] = new SourceLine(
                    label: $line->item->label(),
                    quantity: $line->units,
                    price: new SourcePrice($line->item->price->minor, $sold->taxCategory, $line->item->price->currency, $isCollected && $sold->needsShipping() ? SupplyKind::GoodsCollected : $sold->supplyKind, $includesTax),
                    itemReference: ShopAvailability::reference($line->itemId)->value,
                    description: $line->item->shown->sku(),
                    articleNumber: $line->item->shown->sku(),
                );
            }
        }

        return $lines;
    }
}
