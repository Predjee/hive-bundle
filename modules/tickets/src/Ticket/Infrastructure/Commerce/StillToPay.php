<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Commerce;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Payment\Application\Export\LatestPaymentStatusesInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Ticket\Application\Door\DoorNotesInterface;

/**
 * Of somebody who pays by bank transfer or at the door, or whose bank took the money back.
 *
 * @internal
 */
final readonly class StillToPay implements DoorNotesInterface
{
    public function __construct(
        private OrdersOfSubmissionsInterface $orders,
        private LatestPaymentStatusesInterface $payments,
        private TranslatorInterface $translator,
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

    #[\Override]
    public function notes(array $submissionUuids, string $locale): array
    {
        $takenBack = array_filter($this->payments->latestStatusesOf($submissionUuids), static fn (PaymentStatus $status): bool => $status === PaymentStatus::ChargedBack);
        $notes = array_map(fn (): string => $this->translator->trans('yiggle_hive.tickets.door.taken_back', [], 'admin', $locale), $takenBack);
        foreach ($this->orders->ordersOf($submissionUuids) as $submission => $order) {
            $open = $order->getOpenAmount();
            if ($open->minor > 0) {
                $notes[$submission] = $this->translator->trans('yiggle_hive.tickets.door.to_pay', [
                    '%amount%' => $this->money->format($open->minor, $open->currency, $locale),
                ], 'admin', $locale);
            }
        }

        return $notes;
    }
}
