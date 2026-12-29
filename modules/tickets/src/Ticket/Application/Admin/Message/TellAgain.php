<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * Those who did not hear it, and money that did not go back.
 *
 * @internal
 */
final readonly class TellAgain
{
    public function __construct(
        public string $newsId,
    ) {
    }
}
