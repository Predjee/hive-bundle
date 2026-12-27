<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Yiggle\Hive\Catalog\Application\Set\SetContent;
use Yiggle\Hive\Catalog\Application\Set\SetContentsInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\AnsweredOrderLinesInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\AsOrderLineSource;
use Yiggle\Hive\Ordering\Application\OrderLine\SourceGoods;
use Yiggle\Hive\Ordering\Application\OrderLine\SourceLine;
use Yiggle\Hive\Ordering\Application\OrderLine\SourcePrice;
use Yiggle\Hive\Ordering\Application\OrderLine\TaxedOrderLinesInterface;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shared\Domain\Money\Money;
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
 * have the one of the checkout form. What a promotion gives for less is a line of its own, so tax, stock, refunds and
 * invoices need to know nothing of promotions.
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
        private SetContentsInterface $sets,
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
        $locale = $this->current->locale() ?? $this->locale->of($form);
        $cart = $this->carts->of($this->current->token(), $locale);
        $terms = $this->terms->of(array_values(array_filter(array_map(static fn (CartLineView $line): ?SellableItem => $line->item, $cart->lines))));
        $includesTax = $this->terms->pricesIncludeTax();
        $contents = $this->sets->contents(array_map(static fn (CartLineView $line): string => $line->itemId, $cart->lines), $locale);
        $lines = [];
        foreach ($cart->lines as $line) {
            if ($line->item !== null && $line->isForSale()) {
                $sold = $terms[$line->itemId];
                $supply = $isCollected && $sold->needsShipping() ? SupplyKind::GoodsCollected : $sold->supplyKind;
                array_push($lines, ...self::ordered($line, $line->item, array_map(static fn (SetContent $part): string => $part->text(), $contents[$line->itemId] ?? []), static fn (Money $price): SourcePrice => new SourcePrice($price->minor, $sold->taxCategory, $price->currency, $supply, $includesTax, $line->item->usual()->minor)));
            }
        }

        return $lines;
    }

    /**
     * @param list<string>                 $contents of a set
     * @param \Closure(Money): SourcePrice $priced
     *
     * @return list<SourceLine>
     */
    private static function ordered(CartLineView $line, SellableItem $item, array $contents, \Closure $priced): array
    {
        $lines = [];
        $before = 0;
        foreach ($line->pieces() as $piece) {
            $written = $line->texts->part($before, $piece->units)->lines();
            $before += $piece->units;
            $lines[] = new SourceLine(
                label: $item->label(),
                quantity: $piece->units,
                price: $priced($piece->price),
                itemReference: ShopAvailability::reference($line->itemId)->value,
                description: mb_strcut(Joined::with(' · ', [$item->shown->sku(), $piece->name, ...$written, implode(', ', $contents)]), 0, SourceLine::MAX_DESCRIPTION_LENGTH),
                goods: new SourceGoods($item->shown->sku(), $written === [] ? null : implode("\n", $written), $contents === [] ? null : implode("\n", $contents)),
            );
        }

        return $lines;
    }
}
