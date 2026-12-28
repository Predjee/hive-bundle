<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Answers;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The answer the confirmation goes to, as it was typed.
 *
 * @internal
 */
final readonly class CustomerEmailAnswer
{
    private function __construct(
        public string $key,
        public string $email,
    ) {
    }

    /**
     * Null when the form mails no customer, or nothing was filled in.
     */
    public static function of(SubmissionInterface $submission): ?self
    {
        $field = (string) $submission->getForm()->getMailSettings()->customerMail()->toField();
        foreach ($field === '' ? [] : $submission->getData() as $step => $given) {
            $email = \is_array($given) ? $given[$field] ?? null : null;
            if (\is_string($email) && $email !== '') {
                return new self($step . '::' . $field, $email);
            }
        }

        return null;
    }
}
