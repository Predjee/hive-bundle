<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\AsOrderLineSource;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\SourceLine;
use Yiggle\Hive\Ordering\Application\OrderLine\SourcePrice;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shop\Application\Cart\CartReader;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Shop\Domain\SaleTerms;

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
        private TermsRepositoryInterface $terms,
        private ShopSettingsRepositoryInterface $settings,
        private FormLocale $locale,
    ) {
    }

    #[\Override]
    public function lines(FormInterface $form): array
    {
        $lines = [];
        $includesTax = $this->settings->find()?->tax()->buyers() !== Buyers::Businesses;
        foreach ($this->carts->of($this->current->token(), $this->locale->of($form))->lines as $line) {
            if ($line->item !== null && $line->isForSale()) {
                $lines[] = new SourceLine(
                    label: self::label($line->name),
                    quantity: $line->units,
                    price: $this->price($line->item, $includesTax),
                    itemReference: ShopAvailability::reference($line->itemId)->value,
                    description: $line->item->shown->sku(),
                );
            }
        }

        return $lines;
    }

    private function price(SellableItem $item, bool $includesTax): SourcePrice
    {
        $terms = $this->terms->ofProduct($item->product->id());
        $sold = SaleTerms::of($terms[$item->id] ?? null, $terms[$item->product->id()] ?? null);

        return new SourcePrice($item->price->minor, $sold->taxCategory, $item->price->currency, $sold->supplyKind, $includesTax);
    }

    /**
     * What an order line can hold.
     */
    private static function label(string $name): string
    {
        return mb_strcut((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $name), 0, SourceLine::MAX_LENGTH);
    }
}
