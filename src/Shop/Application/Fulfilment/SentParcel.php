<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Shop\Domain\Model\Parcel;

/**
 * @api
 */
final readonly class SentParcel
{
    /**
     * @param list<string> $contents "2 × Mug"
     */
    public function __construct(
        public \DateTimeImmutable $sentAt,
        public array $contents,
        public ?string $trackingUrl = null,
    ) {
    }

    /**
     * @internal
     */
    public static function of(Parcel $parcel): self
    {
        return new self($parcel->getSentAt(), $parcel->lines(), $parcel->getTrackingUrl());
    }
}
