<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\Repository\ReturnSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * How a customer sends it back.
 *
 * @internal
 */
final readonly class ReturnInstructions
{
    /**
     * From the day they said so, as consumers have by law in the EU.
     */
    private const int DAYS_TO_SEND = 14;

    public function __construct(
        private ReturnSettingsRepositoryInterface $settings,
        private ReturnDestination $destination,
        private ReturnRepositoryInterface $returns,
        private ReturnLink $link,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return array{address: list<string>, text: string, labelPath: ?string, trackingUrl: ?string, sendBefore: \DateTimeImmutable}
     */
    public function of(CustomerReturn $return, string $locale): array
    {
        $label = $this->returns->labelOf($return);

        return [
            'address' => $this->destination->lines($locale),
            'text' => $this->settings->get()->getInstructions()->shownIn($locale),
            'labelPath' => $label === null ? null : $this->link->label($return, $locale),
            'trackingUrl' => $label?->getTrackingUrl(),
            'sendBefore' => $this->clock->dayOf($return->getAnnouncedAt())->modify(\sprintf('+%d days', self::DAYS_TO_SEND)),
        ];
    }
}
