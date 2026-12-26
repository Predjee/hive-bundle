<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Login\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * Handled on the queue, so the page answers as fast for an address nobody is known by. Route it in Messenger.
 *
 * @api
 */
final readonly class SendLoginLink implements QueuedMessageInterface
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

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.login_link';
    }
}
