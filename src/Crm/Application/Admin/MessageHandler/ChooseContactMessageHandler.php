<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Crm\Application\Admin\Message\ChooseContactMessage;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * The caller checked the permissions and the access to the form.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ChooseContactMessageHandler
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private ContactLinkRepositoryInterface $links,
        private PeopleInterface $people,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return Person|null null when the submission or the contact is gone
     */
    public function __invoke(ChooseContactMessage $message): ?Person
    {
        $submission = $this->submissions->findByUuid($message->submissionUuid);
        $person = $this->people->find($message->contactId);
        if ($submission === null || $person === null) {
            return null;
        }
        $link = $this->links->ofSubmission($message->submissionUuid) ?? new ContactLink(Submission::of($submission), $person->id, $this->clock->now());
        $link->moveTo($person->id, $this->clock->now());
        $this->links->save($link);

        return $person;
    }
}
