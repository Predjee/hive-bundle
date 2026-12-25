<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\AsOrderLineSource;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\SourceLine;
use Yiggle\Hive\Ordering\Application\OrderLine\SourcePrice;
use Yiggle\Hive\Shop\Application\Cart\CartLineView;
use Yiggle\Hive\Shop\Application\Cart\CartReader;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Application\Cart\ItemTerms;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;

/**
 * What is in the cart, as lines of the order, in the language of the checkout form.
 *
 * @internal
 */
#[AsOrderLineSource(self::KEY, kind: CheckoutFormKind::KEY)]
final readonly class CartLineSource implements OrderLineSourceInterface
{
    public const string KEY = 'shop_cart';

    public function __construct(
        private CurrentCartInterface $current,
        private CartReader $carts,
        private ItemTerms $terms,
        private FormLocale $locale,
    ) {
    }

    #[\Override]
    public function lines(FormInterface $form): array
    {
        $cart = $this->carts->of($this->current->token(), $this->locale->of($form));
        $terms = $this->terms->of(array_values(array_filter(array_map(static fn (CartLineView $line): ?SellableItem => $line->item, $cart->lines))));
        $includesTax = $this->terms->pricesIncludeTax();
        $lines = [];
        foreach ($cart->lines as $line) {
            if ($line->item !== null && $line->isForSale()) {
                $sold = $terms[$line->itemId];
                $lines[] = new SourceLine(
                    label: $line->item->label(),
                    quantity: $line->units,
                    price: new SourcePrice($line->item->price->minor, $sold->taxCategory, $line->item->price->currency, $sold->supplyKind, $includesTax),
                    itemReference: ShopAvailability::reference($line->itemId)->value,
                    description: $line->item->shown->sku(),
                );
            }
        }

        return $lines;
    }
}
