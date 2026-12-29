<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Doctrine;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Submission\Domain\Event\SubmissionAnonymizedEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Upload\Application\Storage\FileStorageInterface;

/**
 * Takes the answers and files out of a record that stays.
 *
 * @internal
 */
final readonly class AnswersEraser
{
    public function __construct(
        private FileStorageInterface $storage,
        private EventDispatcherInterface $events,
    ) {
    }

    public function erase(SubmissionInterface $submission): void
    {
        $this->storage->deleteSubmissionFiles($submission->getUuid());
        $submission->anonymize();
        $this->events->dispatch(new SubmissionAnonymizedEvent($submission));
    }
}
