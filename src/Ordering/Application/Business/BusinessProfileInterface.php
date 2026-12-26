<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Business;

use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * What the business settings say about the seller, for what sells beside forms.
 *
 * @api
 *
 * @use-only
 */
interface BusinessProfileInterface
{
    /**
     * False until an administrator saved the settings once; the rest then answers what applies by default.
     */
    public function isSetUp(): bool;

    /**
     * ISO 3166-1 alpha-2.
     */
    public function country(): string;

    public function chargesTax(): bool;

    public function buyers(): Buyers;

    public function salesRegion(): SalesRegion;

    /**
     * Where a day of the business begins and ends, whatever the server runs in.
     */
    public function timeZone(): \DateTimeZone;

    /**
     * Where the business reads its mail; null when none is given.
     */
    public function email(): ?string;
}
