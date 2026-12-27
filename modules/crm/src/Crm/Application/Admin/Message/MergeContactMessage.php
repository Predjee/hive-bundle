<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\Message;

/**
 * @internal
 */
final readonly class MergeContactMessage
{
    /**
     * @param string|null $intoId null takes an earlier merge back
     */
    public function __construct(
        public string $contactId,
        public ?string $intoId,
    ) {
    }
}
