<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Application\Order\ItemsByName;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Application\Fulfilment\AddressLines;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;

/**
 * How and where an order goes, in a sentence or two.
 *
 * @internal
 */
final readonly class FulfilmentNotice
{
    private const string LABEL = 'yiggle_hive.shop.orders.';

    public function __construct(
        private TranslatorInterface $translator,
        private SiteClock $clock,
        private ParcelRepositoryInterface $parcels,
        private ParcelNotices $parcelNotices,
        private LabelNotice $label,
        private SubmissionHoldsInterface $holds,
    ) {
    }

    public function of(OrderInterface $order, Fulfilment $fulfilment, string $locale): SubmissionDetailSection
    {
        $notice = SubmissionDetailSection::notice(self::tone($order, $fulfilment), $this->text($order, $fulfilment, $locale));

        return $fulfilment->getTrackingUrl() === null ? $notice : $notice->withLink($fulfilment->getTrackingUrl(), $this->trans('notice.follow', [], $locale));
    }

    private static function tone(OrderInterface $order, Fulfilment $fulfilment): NoticeTone
    {
        return $fulfilment->getState() === FulfilmentState::Open && $order->getState() === OrderState::Placed && $order->getTotal()->minor > 0 ? NoticeTone::Pending : NoticeTone::Info;
    }

    private function text(OrderInterface $order, Fulfilment $fulfilment, string $locale): string
    {
        $key = 'notice.' . ($fulfilment->getState() === FulfilmentState::Open ? $fulfilment->getWay()->value . ($fulfilment->getMethod() === null ? '_any' : '') : $fulfilment->getState()->value);
        $sentences = [
            $this->trans($key, [
                '%method%' => (string) $fulfilment->getMethod(),
                '%address%' => implode(', ', AddressLines::of($order, $locale)),
                '%date%' => $this->clock->dateText($fulfilment->getChangedAt() ?? $order->getPlacedAt(), $locale),
            ], $locale),
            self::tone($order, $fulfilment) === NoticeTone::Pending ? $this->trans('notice.unpaid', [], $locale) : null,
            $this->awaited($order, $fulfilment, $locale),
        ];

        return Joined::with(' ', $sentences);
    }

    private function awaited(OrderInterface $order, Fulfilment $fulfilment, string $locale): ?string
    {
        $awaited = $fulfilment->getState() === FulfilmentState::Open ? $this->holds->itemsAwaited($order->getSubmission()) : [];

        return $awaited === [] ? null : $this->trans('notice.awaited', [
            '%items%' => ItemsByName::of($order, $awaited),
        ], $locale);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function trans(string $key, array $parameters, string $locale): string
    {
        return $this->translator->trans(self::LABEL . $key, $parameters, 'admin', $locale);
    }

    /**
     * The label of the last parcel, and what went out in parts, for below the notice.
     *
     * @return list<SubmissionDetailSection>
     */
    public function parcels(Fulfilment $fulfilment, string $locale): array
    {
        $parcels = $this->parcels->ofSubmission($fulfilment->getSubmissionUuid());

        $inParts = \count($parcels) > 1 || $fulfilment->getState() === FulfilmentState::Open;

        return [...$parcels === [] ? [] : $this->label->sections($fulfilment->getOrder(), $locale), ...$inParts ? $this->parcelNotices->of($parcels, $locale) : []];
    }
}
