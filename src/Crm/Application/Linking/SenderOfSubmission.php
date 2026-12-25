<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Notification\Application\Mail\Port\CustomerMailerInterface;
use Yiggle\Hive\Submission\Application\Admin\PersonNameSubmissionListColumn;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Who sent a submission: the address the confirmation goes to, and the name as the inbox shows it.
 *
 * @internal
 */
final readonly class SenderOfSubmission
{
    private const int MAX_NAME_LENGTH = 255;

    public function __construct(
        private CustomerMailerInterface $customers,
        private ConditionEvaluatorInterface $conditions,
        private PersonNameSubmissionListColumn $names,
    ) {
    }

    /**
     * Null without an address: a name alone does not tell who somebody is.
     */
    public function of(SubmissionInterface $submission): ?NewPerson
    {
        $email = $this->customers->customerAddress($submission);
        if ($email === null) {
            return null;
        }
        [$first, $last] = $this->byRole($submission) ?? self::split($this->names->columns([$submission], 'en')[$submission->getUuid()]['name'] ?? '');

        return new NewPerson($email, $first, $last);
    }

    /**
     * @return array{string, string}|null
     */
    private function byRole(SubmissionInterface $submission): ?array
    {
        $form = $submission->getForm();
        $data = $submission->getData();
        $answers = RoleAnswers::of($form, $this->conditions->visibleFields($form, $data)->filter($data));
        $first = $answers->text(FieldRole::FirstName, self::MAX_NAME_LENGTH);
        $last = $answers->text(FieldRole::LastName, self::MAX_NAME_LENGTH);

        return $first === null && $last === null ? null : [(string) $first, (string) $last];
    }

    /**
     * @return array{string, string} a full name up to its first space, and the rest
     */
    private static function split(string|int|float|bool|null $name): array
    {
        $parts = explode(' ', trim((string) $name), 2);

        return [$parts[0], $parts[1] ?? ''];
    }
}
