<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking\Message;

/**
 * @internal
 */
final readonly class LinkContact
{
    public function __construct(
        public string $submissionUuid,
    ) {
    }
}
