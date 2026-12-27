<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

/**
 * What a customer chose at *Delivery*: a method, or a method and the pick-up point it brings the goods to.
 *
 * @internal
 */
final readonly class DeliveryChoice
{
    private const string SEPARATOR = '|';

    public function __construct(
        public string $methodId,
        public ?string $pickupPoint = null,
    ) {
    }

    public static function of(string $answer): self
    {
        $parts = explode(self::SEPARATOR, $answer, 2);

        return new self($parts[0], $parts[1] ?? null);
    }

    /**
     * What the field stores.
     */
    public function answer(): string
    {
        return $this->pickupPoint === null ? $this->methodId : $this->methodId . self::SEPARATOR . $this->pickupPoint;
    }
}
