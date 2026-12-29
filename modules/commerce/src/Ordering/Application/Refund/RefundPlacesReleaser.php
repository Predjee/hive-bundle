<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;

/**
 * Runs once the provider confirms the refund, not when it is asked.
 *
 * @internal
 */
final readonly class RefundPlacesReleaser
{
    public function __construct(
        private SubmissionHoldsInterface $reservations,
    ) {
    }

    #[AsEventListener]
    public function __invoke(OrderRefundedEvent $event): void
    {
        if (Refund::of($event->refund)->releasesPlaces()) {
            $this->reservations->releaseUnits($event->order->getSubmission(), self::units($event->order, $event->refund, $this->reservations->itemsOfOptions($event->order->getSubmission())), $event->order->getState() === OrderState::Refunded);
        }
    }

    /**
     * @param array<string, string> $options what an option of the form keeps, by its value
     *
     * @return array<string, positive-int> refunded units by item reference
     */
    private static function units(OrderInterface $order, RefundInterface $refund, array $options): array
    {
        $quantities = $refund->getQuantities();
        $units = [];
        foreach ($order->getLines() as $line) {
            $reference = $line->getItemReference() ?? $options[(string) $line->getSourceOption()] ?? null;
            $quantity = $quantities[(int) $line->getId()] ?? 0;
            if ($reference !== null && $quantity > 0) {
                $units[$reference] = ($units[$reference] ?? 0) + $quantity;
            }
        }

        return $units;
    }
}
