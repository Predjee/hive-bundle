<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;

/**
 * A delivery method as a customer reads it, with what it costs.
 *
 * @internal
 */
final readonly class DeliveryOptionTexts
{
    public function __construct(
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
    ) {
    }

    public function list(string $locale): string
    {
        return $this->translator->trans('yiggle_hive.shop.delivery.option_list', [], 'admin', $locale);
    }

    public function of(DeliveryMethod $method, int $cost, TaxCategory $goods, string $locale): SourceOption
    {
        $name = mb_strcut($method->getNames()->shownIn($locale), 0, SourceOption::MAX_LENGTH);

        return new SourceOption($method->getId(), $name, $cost, $method->getTaxCategory() ?? $goods, supplyKind: SupplyKind::GoodsSent)
            ->asSurcharge()
            ->withHint($cost === 0 ? $this->translator->trans('yiggle_hive.shop.delivery.free', [], 'yiggle_hive', $locale) : $this->money->format($cost, $method->getCurrency(), $locale));
    }
}
