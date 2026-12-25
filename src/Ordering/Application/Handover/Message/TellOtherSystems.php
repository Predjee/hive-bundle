<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Handover\Message;

/**
 * @internal
 */
final readonly class TellOtherSystems
{
    /**
     * @param string|null $orderId null for every order that is due
     */
    public function __construct(
        public ?string $orderId = null,
    ) {
    }
}
