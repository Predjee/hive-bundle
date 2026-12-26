<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * What sending costs to a group of countries.
 *
 * @internal
 */
final readonly class DeliveryRate
{
    /**
     * @param list<string> $countries ISO codes; none means every country no other rate names
     * @param int|null     $freeFrom  sent for free when the goods cost this much, in cents
     * @param int|null     $maxGrams  for goods up to this weight; null for any
     */
    public function __construct(
        public array $countries,
        public int $minor,
        public ?int $freeFrom = null,
        public ?int $maxGrams = null,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $countries = \is_array($data['countries'] ?? null) ? $data['countries'] : [];

        return new self(array_values(array_filter($countries, \is_string(...))), \is_int($data['cents'] ?? null) ? $data['cents'] : 0, \is_int($data['freeFrom'] ?? null) ? $data['freeFrom'] : null, \is_int($data['maxGrams'] ?? null) ? $data['maxGrams'] : null);
    }

    /**
     * @return array{countries: list<string>, cents: int, freeFrom: int|null, maxGrams: int|null}
     */
    public function toArray(): array
    {
        return [
            'countries' => $this->countries,
            'cents' => $this->minor,
            'freeFrom' => $this->freeFrom,
            'maxGrams' => $this->maxGrams,
        ];
    }

    public function carries(int $grams): bool
    {
        return $this->maxGrams === null || $grams <= $this->maxGrams;
    }

    public function costFor(int $goodsMinor): int
    {
        return $this->freeFrom !== null && $goodsMinor >= $this->freeFrom ? 0 : $this->minor;
    }
}
