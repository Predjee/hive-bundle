<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Brand\Message;

/**
 * @internal
 */
final readonly class ModifyHouseStyleMessage
{
    /**
     * @param array<string, mixed> $data the screen's values, as sent
     */
    public function __construct(
        public array $data,
    ) {
    }
}
