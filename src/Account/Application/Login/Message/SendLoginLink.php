<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Login\Message;

/**
 * Handled on the queue, so the page answers as fast for an address nobody is known by. Route it in Messenger.
 *
 * @api
 */
final readonly class SendLoginLink
{
    /**
     * @internal sent by the login page
     *
     * @param string $site scheme and host the link goes to
     */
    public function __construct(
        public string $email,
        public string $locale,
        public string $site,
    ) {
    }
}
