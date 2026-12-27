<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * An order with gift cards is paid: make them and mail their codes. Route it in Messenger.
 *
 * @api
 */
final readonly class IssueGiftCards implements QueuedMessageInterface
{
    /**
     * @internal sent when an order is paid
     */
    public function __construct(
        public string $submissionUuid,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.gift_cards';
    }
}
