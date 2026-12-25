<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;
use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Finds or makes the contact of a submission by its email address. A contact that is there keeps the name it has, as editors may
 * have corrected it.
 *
 * @internal
 */
final readonly class ContactLinker
{
    private const string LOCK = 'yiggle_hive.contact.';

    public function __construct(
        private SenderOfSubmission $senders,
        private PeopleInterface $people,
        private ContactLinkRepositoryInterface $links,
        #[Autowire(service: 'lock.factory')]
        private LockFactory $locks,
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
        $person = $this->contactOf($sender);
        // Last, so a failure before it is tried again as a whole.
        $this->details->keep($submission, $person);
        $this->links->save(new ContactLink(Submission::of($submission), $person->id, $this->clock->now()));

        return true;
    }

    /**
     * Two submissions of one new person at the same moment make one contact.
     */
    private function contactOf(NewPerson $sender): Person
    {
        $lock = $this->locks->createLock(self::LOCK . hash('xxh128', mb_strtolower($sender->email)));
        $lock->acquire(true);
        try {
            return $this->people->ofEmail($sender->email) ?? $this->people->add($sender);
        } finally {
            $lock->release();
        }
    }
}
