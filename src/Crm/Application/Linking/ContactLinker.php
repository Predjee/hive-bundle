<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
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
        $this->links->save(new ContactLink(Submission::of($submission), $person->id, $this->clock->now()));

        return true;
    }
}
