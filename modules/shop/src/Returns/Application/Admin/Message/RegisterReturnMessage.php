<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin\Message;

use Yiggle\Hive\Returns\Domain\ReturnReason;

/**
 * @internal
 */
final readonly class RegisterReturnMessage
{
    /**
     * @param array<int, int> $units by the id of the order line
     */
    public function __construct(
        public string $submissionUuid,
        public array $units,
        public ?ReturnReason $reason,
        public bool $tellCustomer,
    ) {
    }
}
