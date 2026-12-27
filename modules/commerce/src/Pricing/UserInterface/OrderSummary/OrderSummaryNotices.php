<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\UserInterface\OrderSummary;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNotice;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNoticeProviderInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * The bundle's own notices, then those of the host.
 *
 * @internal
 */
final readonly class OrderSummaryNotices
{
    /**
     * @param iterable<OrderSummaryNoticeProviderInterface> $providers
     */
    public function __construct(
        private PriceChangeWatch $priceChanges,
        private DiscountMinimumNotice $discountMinimum,
        #[AutowireIterator(OrderSummaryNoticeProviderInterface::class)]
        private iterable $providers = [],
    ) {
    }

    /**
     * @return list<OrderSummaryNotice>
     */
    public function of(FormInterface $form, ReceiptInterface $receipt): array
    {
        $notices = [
            ...$this->priceChanges->notices($form, $receipt),
            ...$this->discountMinimum->notices($form, $receipt),
        ];
        $total = new Money($receipt->getTotalMinor(), $receipt->getCurrency());
        foreach ($this->providers as $provider) {
            $notices = [...$notices, ...array_values([...$provider->notices($form, $total)])];
        }

        return $notices;
    }
}
