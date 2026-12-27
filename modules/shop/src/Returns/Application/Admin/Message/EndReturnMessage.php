<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin\Message;

use Yiggle\Hive\Returns\Domain\ReturnState;

/**
 * @internal
 */
final readonly class EndReturnMessage
{
    public function __construct(
        public string $id,
        public ReturnState $state,
    ) {
    }
}
