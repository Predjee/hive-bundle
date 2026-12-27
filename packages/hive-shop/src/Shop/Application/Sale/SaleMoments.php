<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Sale;

use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * The beginning and end of a sale as an editor enters them, with the field to blame when one cannot be read.
 *
 * @internal
 */
final readonly class SaleMoments
{
    public function __construct(
        private SiteClock $clock,
    ) {
    }

    /**
     * @param string $field the field it was entered in
     *
     * @throws SaleRefused
     */
    public function read(mixed $entered, string $field): ?\DateTimeImmutable
    {
        try {
            return $this->clock->read($entered);
        } catch (\InvalidArgumentException) {
            throw SaleRefused::at($field, 'no_date');
        }
    }

    public function write(?\DateTimeImmutable $moment): ?string
    {
        return $this->clock->write($moment);
    }
}
