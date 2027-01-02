<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Access;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Opens gates of one make, for when something else than the gate read the code: a phone at the door, or a till. A gate that reads and
 * asks by itself does not need it, see {@see AccessPointsInterface}.
 *
 * @api
 */
#[AutoconfigureTag]
interface GateOpenerInterface
{
    /**
     * Of this make, such as `assa_abloy`; it is stored with what a gate belongs to, so it never changes.
     */
    public function key(): string;

    /**
     * @return array<string, string> names by your own id, for an editor to choose from
     */
    public function gates(): array;

    /**
     * For one person, now. Somebody stands in front of it, so give up within seconds.
     *
     * @throws GateStaysClosed
     */
    public function open(string $gate): void;
}
