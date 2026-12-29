<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Gate;

use Yiggle\Hive\Ticket\Domain\Model\Gate;

/**
 * The link that connects a phone to a door.
 *
 * @internal
 */
interface GateLinkInterface
{
    /**
     * @param string $site where the door is opened, such as `https://example.com`
     */
    public function of(Gate $gate, string $site, string $locale): string;

    public function isKeyOf(Gate $gate, string $key): bool;
}
