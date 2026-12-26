<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\UserInterface\OrderSummary;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\Receipt;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNotice;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNoticeKind;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;

/**
 * Says how much more to order for a code that needs a larger order.
 *
 * @internal
 */
final readonly class DiscountMinimumNotice
{
    public function __construct(
        private MoneyFormatter $money,
        private FormLocaleInterface $locale,
    ) {
    }

    /**
     * @return list<OrderSummaryNotice>
     */
    public function notices(FormInterface $form, ReceiptInterface $receipt): array
    {
        $unmet = $receipt instanceof Receipt ? $receipt->unmetDiscount : null;
        if ($unmet === null) {
            return [];
        }
        $money = fn (int $minor): string => $this->money->format($minor, $receipt->getCurrency(), $this->locale->of($form));

        return [new OrderSummaryNotice(OrderSummaryNoticeKind::DiscountMinimum, $unmet->code, [
            '%minimum%' => $money($unmet->minimumMinor),
            '%missing%' => $money($unmet->missingMinor()),
        ])];
    }
}
