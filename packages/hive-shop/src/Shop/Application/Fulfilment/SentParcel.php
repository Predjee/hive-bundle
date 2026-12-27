<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Shop\Domain\Model\ParcelLabel;
use Yiggle\Hive\Shop\Domain\ParcelState;

/**
 * @api
 */
final readonly class SentParcel
{
    /**
     * @param list<string>     $contents "2 × Mug"
     * @param ParcelState|null $state    as far as a shipping service told
     */
    public function __construct(
        public \DateTimeImmutable $sentAt,
        public array $contents,
        public ?string $trackingUrl = null,
        public ?ParcelState $state = null,
    ) {
    }

    /**
     * @internal
     */
    public static function of(Parcel $parcel, ?ParcelLabel $label = null): self
    {
        return new self($parcel->getSentAt(), $parcel->lines(), $parcel->getTrackingUrl(), $label?->getState());
    }
}
