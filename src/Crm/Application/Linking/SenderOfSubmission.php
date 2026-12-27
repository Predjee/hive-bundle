<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Crm\Domain\Repository\FormsWithoutContactsInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Notification\Application\Mail\Port\SubmissionSenderInterface;
use Yiggle\Hive\Submission\Application\Answers\AnswersByRoleInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Who sent a submission, with the address and the name the inbox shows: where the confirmation goes, else the first email
 * address that was given.
 *
 * @internal
 */
final readonly class SenderOfSubmission
{
    private const int MAX_NAME_LENGTH = 255;

    public function __construct(
        private SubmissionSenderInterface $sender,
        private AnswersByRoleInterface $answers,
        private FormsWithoutContactsInterface $without,
    ) {
    }

    /**
     * Null without an address, as a name alone does not tell who somebody is, and on a form that makes no contacts.
     */
    public function of(SubmissionInterface $submission): ?NewPerson
    {
        if ($this->without->contains($submission->getForm())) {
            return null;
        }
        $email = $this->sender->emailOf($submission);
        if ($email === null) {
            return null;
        }
        [$first, $last] = $this->byRole($submission) ?? self::split((string) $this->sender->nameOf($submission));

        return new NewPerson($email, $first, $last);
    }

    /**
     * @return array{string, string}|null
     */
    private function byRole(SubmissionInterface $submission): ?array
    {
        $answers = $this->answers->of($submission);
        $first = $answers->text(FieldRole::FirstName, self::MAX_NAME_LENGTH);
        $last = $answers->text(FieldRole::LastName, self::MAX_NAME_LENGTH);

        return $first === null && $last === null ? null : [(string) $first, (string) $last];
    }

    /**
     * @return array{string, string} a full name up to its first space, and the rest
     */
    private static function split(string $name): array
    {
        $parts = explode(' ', trim($name), 2);

        return [$parts[0], $parts[1] ?? ''];
    }
}
