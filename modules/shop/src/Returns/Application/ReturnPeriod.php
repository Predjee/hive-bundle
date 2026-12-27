<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Returns\Domain\Repository\ReturnSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Shop\Domain\Model\ParcelLabel;
use Yiggle\Hive\Shop\Domain\ParcelState;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelLabelRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;

/**
 * How long a customer can announce a return.
 *
 * @internal
 */
final readonly class ReturnPeriod
{
    /**
     * It starts when they have the goods. While no carrier says when that was, this many days after they left.
     */
    private const int DAYS_UNDERWAY = 7;

    public function __construct(
        private ReturnSettingsRepositoryInterface $settings,
        private FulfilmentRepositoryInterface $fulfilments,
        private ParcelRepositoryInterface $parcels,
        private ParcelLabelRepositoryInterface $labels,
        private SiteClock $clock,
    ) {
    }

    /**
     * The last day, null while the customer has nothing.
     */
    public function lastDay(OrderInterface $order): ?\DateTimeImmutable
    {
        $since = $this->since($order->getSubmission()->getUuid());

        return $since === null ? null : $this->clock->dayOf($since)->modify(\sprintf('+%d days', $this->settings->get()->getDays()));
    }

    public function isOpen(OrderInterface $order): bool
    {
        $lastDay = $this->lastDay($order);

        return $lastDay !== null && $this->clock->today() <= $lastDay;
    }

    /**
     * Since the last parcel, as the law counts for an order that comes in parts.
     */
    private function since(string $submissionUuid): ?\DateTimeImmutable
    {
        $parcels = $this->parcels->ofSubmission($submissionUuid);
        if ($parcels !== []) {
            $labels = $this->labels->ofParcels($parcels);

            return max(array_map(static fn (Parcel $parcel): \DateTimeImmutable => self::arrival($parcel, $labels[$parcel->getId()] ?? null), $parcels));
        }
        $fulfilment = $this->fulfilments->ofSubmission($submissionUuid);
        $at = $fulfilment?->getChangedAt();

        return match ($at === null ? null : $fulfilment?->getState()) {
            FulfilmentState::PickedUp => $at,
            FulfilmentState::Sent => $at === null ? null : self::afterTheWay($at),
            default => null,
        };
    }

    private static function arrival(Parcel $parcel, ?ParcelLabel $label): \DateTimeImmutable
    {
        return $label?->getState() === ParcelState::Delivered ? $label->getStateAt() : self::afterTheWay($parcel->getSentAt());
    }

    private static function afterTheWay(\DateTimeImmutable $sentAt): \DateTimeImmutable
    {
        return $sentAt->modify(\sprintf('+%d days', self::DAYS_UNDERWAY));
    }
}
