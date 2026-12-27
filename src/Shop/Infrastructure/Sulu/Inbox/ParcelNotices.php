<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;

/**
 * What went out before, for an order that goes in parts.
 *
 * @internal
 */
final readonly class ParcelNotices
{
    public function __construct(
        private TranslatorInterface $translator,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param list<Parcel> $parcels
     *
     * @return list<SubmissionDetailSection>
     */
    public function of(array $parcels, string $locale): array
    {
        return array_map(function (Parcel $parcel) use ($locale): SubmissionDetailSection {
            $notice = SubmissionDetailSection::notice(NoticeTone::Info, $this->translator->trans('yiggle_hive.shop.orders.notice.parcel', [
                '%date%' => $this->clock->dateText($parcel->getSentAt(), $locale),
                '%contents%' => implode(', ', $parcel->lines()),
            ], 'admin', $locale));

            return $parcel->getTrackingUrl() === null ? $notice : $notice->withLink($parcel->getTrackingUrl(), $this->translator->trans('yiggle_hive.shop.orders.notice.follow', [], 'admin', $locale));
        }, $parcels);
    }
}
