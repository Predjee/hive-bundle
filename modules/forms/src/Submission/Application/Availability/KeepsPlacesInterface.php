<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Availability;

/**
 * An availability that keeps places for people, such as at an event, and no goods. A submission that holds only these is a registration, not an order.
 *
 * @api
 */
interface KeepsPlacesInterface extends AvailabilityInterface
{
}
