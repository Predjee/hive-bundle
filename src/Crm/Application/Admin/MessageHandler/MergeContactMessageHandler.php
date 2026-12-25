<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Crm\Application\Admin\Message\MergeContactMessage;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Application\Merging\MergeNotPossible;
use Yiggle\Hive\Crm\Application\People\Person;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class MergeContactMessageHandler
{
    public function __construct(
        private MergedContacts $merged,
    ) {
    }

    /**
     * @return Person|null who it was merged into, null when it was taken back
     *
     * @throws MergeNotPossible
     */
    public function __invoke(MergeContactMessage $message): ?Person
    {
        if ($message->intoId === null) {
            $this->merged->undo($message->contactId);

            return null;
        }

        return $this->merged->merge($message->contactId, $message->intoId);
    }
}
