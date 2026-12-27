<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Shop\Domain\ParcelState;

/**
 * What a shipping service tells about a parcel it made the label of, from its webhook or when you ask for it.
 *
 * @api
 *
 * @use-only
 */
interface ParcelNewsInterface
{
    /**
     * Older news than what is known changes nothing, and telling the same twice neither.
     *
     * @param string $service   the name of the service
     * @param string $reference of the label
     *
     * @return bool whether there is such a parcel
     */
    public function tell(string $service, string $reference, ParcelState $state, \DateTimeImmutable $at): bool;
}
