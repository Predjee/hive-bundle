<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Notes who sent a submission, and what it says about them.
 *
 * @internal
 */
final readonly class ContactLinker
{
    public function __construct(
        private SenderOfSubmission $senders,
        private SenderContact $contacts,
        private ContactLinkRepositoryInterface $links,
        private ClockInterface $clock,
        private SenderDetails $details,
        private PeopleInterface $people,
    ) {
    }

    /**
     * @return bool whether it was linked now
     */
    public function link(SubmissionInterface $submission): bool
    {
        $sender = $this->links->ofSubmission($submission->getUuid()) === null ? $this->senders->of($submission) : null;
        if ($sender === null) {
            return false;
        }
        $person = $this->contacts->of($sender);
        // Last, so a failure before it is tried again as a whole.
        $this->details->keep($submission, $person);
        $this->links->save(new ContactLink($submission, $person->id, $this->clock->now()));

        return true;
    }

    /**
     * Moves it along when the address it was linked by was corrected. A contact an editor chose stays.
     */
    public function follow(SubmissionInterface $submission, string $previousEmail): void
    {
        $link = $this->links->ofSubmission($submission->getUuid());
        $sender = $link === null ? null : $this->senders->of($submission);
        if ($link === null || $sender === null || mb_strtolower((string) $this->people->find($link->getContactId())?->email) !== mb_strtolower($previousEmail)) {
            return;
        }
        $person = $this->contacts->of($sender);
        $this->details->keep($submission, $person);
        $link->moveTo($person->id, $this->clock->now());
        $this->links->save($link);
    }
}
