<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Answers;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The answer the confirmation goes to, as it was typed, so a mistake in it can be corrected.
 *
 * @internal
 */
final readonly class CustomerEmailAnswer
{
    /**
     * @param array<string, mixed> $answers
     */
    private function __construct(
        private array $answers,
        private string $step,
        private string $field,
        public string $email,
    ) {
    }

    /**
     * Null when the form mails no customer, or nothing was filled in.
     */
    public static function of(SubmissionInterface $submission): ?self
    {
        $field = (string) $submission->getForm()->getMailSettings()->customerMail()->toField();
        $answers = $submission->getData();
        foreach ($field === '' ? [] : $answers as $step => $given) {
            $email = \is_array($given) ? $given[$field] ?? null : null;
            if (\is_string($email) && $email !== '') {
                return new self($answers, $step, $field, $email);
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed> every answer, with this address in place of the old one
     */
    public function replacedBy(string $email): array
    {
        $given = $this->answers[$this->step];

        return [
            ...$this->answers,
            $this->step => [
                ...(\is_array($given) ? $given : []),
                $this->field => $email,
            ],
        ];
    }
}
