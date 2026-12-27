<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shop\Application\Shipping\ParcelLabels;
use Yiggle\Hive\Shop\Domain\ParcelState;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;

/**
 * The label of the last parcel, and where the carrier says it is.
 *
 * @internal
 */
final readonly class LabelNotice
{
    public function __construct(
        private ParcelLabels $labels,
        private TranslatorInterface $translator,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return list<SubmissionDetailSection>
     */
    public function sections(OrderInterface $order, string $locale): array
    {
        $label = $this->labels->last($order);
        if ($label === null) {
            return [];
        }
        $text = $this->translator->trans('yiggle_hive.shop.shipping.state.' . $label->getState()->value, [
            '{service}' => $label->getService(),
            '{date}' => $this->clock->dateTimeText($label->getStateAt(), $locale),
        ], 'admin', $locale);

        return [
            SubmissionDetailSection::notice($label->getState() === ParcelState::Problem ? NoticeTone::Pending : NoticeTone::Info, $text),
            SubmissionDetailSection::documents([[
                'label' => $this->translator->trans('yiggle_hive.shop.shipping.label', [
                    '{number}' => $label->getTrackingNumber() ?? '',
                ], 'admin', $locale),
                'href' => '/admin/api/hive/shop/labels?ids=' . $label->getParcel()->getSubmissionUuid(),
            ]]),
        ];
    }
}
