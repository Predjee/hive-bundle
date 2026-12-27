<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Review;

use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Submission\Application\Answers\AnswersByRoleInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Who ordered, as they answered it.
 *
 * @internal
 */
final readonly class Reviewer
{
    public function __construct(
        private AnswersByRoleInterface $answers,
    ) {
    }

    /**
     * *Jan B.*, to start with; they can change it.
     */
    public function name(SubmissionInterface $submission): string
    {
        $answers = $this->answers->of($submission);
        $last = $answers->text(FieldRole::LastName, 100);

        return trim($answers->text(FieldRole::FirstName, 60) . ($last === null ? '' : ' ' . mb_strtoupper(mb_substr($last, 0, 1)) . '.'));
    }

    /**
     * The first email address they gave.
     */
    public function email(SubmissionInterface $submission): ?string
    {
        foreach (array_filter($submission->getData(), \is_array(...)) as $step) {
            foreach ($step as $answer) {
                if (\is_string($answer) && filter_var(trim($answer), \FILTER_VALIDATE_EMAIL) !== false) {
                    return trim($answer);
                }
            }
        }

        return null;
    }
}
