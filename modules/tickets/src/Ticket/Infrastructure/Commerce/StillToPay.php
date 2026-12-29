<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Commerce;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Ticket\Application\Door\DoorNotesInterface;

/**
 * Of somebody who pays by bank transfer or at the door.
 *
 * @internal
 */
final readonly class StillToPay implements DoorNotesInterface
{
    public function __construct(
        private OrdersOfSubmissionsInterface $orders,
        private TranslatorInterface $translator,
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

    #[\Override]
    public function notes(array $submissionUuids, string $locale): array
    {
        $notes = [];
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
