<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Sale;

use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;

/**
 * Between the clock on the wall of the business, which an editor means, and the time zone moments are stored in.
 *
 * @internal
 */
final readonly class SaleMoments
{
    private const string FORMAT = 'Y-m-d\TH:i:s';

    public function __construct(
        private BusinessProfileInterface $business,
    ) {
    }

    /**
     * @param string $field the field it was entered in
     *
     * @throws SaleRefused
     */
    public function read(mixed $entered, string $field): ?\DateTimeImmutable
    {
        if (! \is_string($entered) || $entered === '') {
            return null;
        }
        try {
            return new \DateTimeImmutable($entered, $this->business->timeZone())->setTimezone(new \DateTimeZone(date_default_timezone_get()));
        } catch (\DateMalformedStringException) {
            throw SaleRefused::at($field, 'no_date');
        }
    }

    public function write(?\DateTimeImmutable $moment): ?string
    {
        return $moment?->setTimezone($this->business->timeZone())->format(self::FORMAT);
    }

    /**
     * The last day of something that ends then: until midnight is the day before.
     */
    public function lastDay(\DateTimeImmutable $end): \DateTimeImmutable
    {
        return $end->modify('-1 second')->setTimezone($this->business->timeZone());
    }
}
