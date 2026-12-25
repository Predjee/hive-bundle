<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Form;

use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\OptionListsInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shop\Application\Cart\ItemTerms;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;
use Yiggle\Hive\Shop\Application\Cart\SellableItems;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;

/**
 * Products as choices in any form, each variant a choice of its own, with the price, tax and stock of the shop.
 *
 * @internal
 */
#[AsOptionSource(self::KEY)]
final readonly class ProductOptions implements OptionListsInterface
{
    public const string KEY = 'shop_products';

    public function __construct(
        private ProductLists $lists,
        private SellableItems $items,
        private ItemTerms $terms,
        private Prices $prices,
        private FormPaymentSettingsRepositoryInterface $payments,
        private MoneyFormatter $money,
    ) {
    }

    #[\Override]
    public function lists(string $locale): array
    {
        return $this->lists->names($locale);
    }

    #[\Override]
    public function options(string $list, OptionRequest $request): array
    {
        // The price is an amount in the shop's currency, which a form in another one would charge as its own.
        if ($request->form !== null && $this->currencyOf($request->form) !== $this->prices->currency->code) {
            return [];
        }
        $items = array_values($this->items->ofProducts($this->lists->productIds($list, $request->locale), $request->locale));
        $terms = $this->terms->of($items);
        $names = array_count_values(array_map(static fn (SellableItem $item): string => $item->label(), $items));
        $options = [];
        foreach ($items as $item) {
            $sold = $terms[$item->id];
            $option = new SourceOption($item->id, self::label($item, $names[$item->label()] > 1), $item->price->minor, $sold->taxCategory, ShopAvailability::reference($item->id)->value, $sold->supplyKind)
                ->withHint($this->money->format($item->price->minor, $item->price->currency, $request->locale));
            $options[] = $item->isSoldOut() ? $option->soldOut() : $option;
        }

        return $options;
    }

    #[\Override]
    public function pricesIncludeTax(): bool
    {
        return $this->terms->pricesIncludeTax();
    }

    private function currencyOf(FormInterface $form): string
    {
        return $this->payments->settingsFor($form)->getCurrency();
    }

    /**
     * Two products of the same name are told apart by their article numbers.
     */
    private static function label(SellableItem $item, bool $isShared): string
    {
        $sku = $isShared ? ' (' . $item->shown->sku() . ')' : '';

        return mb_strcut($item->label(), 0, SourceOption::MAX_LENGTH - \strlen($sku)) . $sku;
    }
}
