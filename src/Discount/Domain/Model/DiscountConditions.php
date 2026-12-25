<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * From which amount a discount counts, and over what. Surcharges, such as delivery, never help to reach the amount.
 *
 * @internal
 */
#[ORM\Embeddable]
final readonly class DiscountConditions
{
    /**
     * @param int $minimumMinor 0 for no minimum
     */
    public function __construct(
        #[ORM\Column(name: 'minimum_minor', type: 'integer', options: [
            'default' => 0,
        ])]
        public int $minimumMinor = 0,
        #[ORM\Column(name: 'covers_surcharges', type: 'boolean', options: [
            'default' => true,
        ])]
        public bool $coversSurcharges = true,
    ) {
        if ($minimumMinor < 0) {
            throw new \InvalidArgumentException('The amount a discount counts from is at least zero.');
        }
    }

    public function areMetBy(int $orderedMinor): bool
    {
        return $orderedMinor >= $this->minimumMinor;
    }
}
