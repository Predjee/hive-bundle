<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Queue;

/**
 * What a message on the queue was about, in words an administrator recognises.
 *
 * @api
 */
final readonly class MessageSubject
{
    public function __construct(
        public string $title,
        public ?string $reference = null,
    ) {
    }
}
