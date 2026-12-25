<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Inbox;

use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\Inbox\StillToDoInterface;

/**
 * @internal
 */
final readonly class OrdersNotHandedOver implements StillToDoInterface
{
    public function __construct(
        private OrderHandoverRepositoryInterface $handovers,
    ) {
    }

    #[\Override]
    public function stillToDoOf(string $formUuid): array
    {
        return $this->handovers->stuckSubmissionsOf($formUuid);
    }
}
