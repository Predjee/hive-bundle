<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Answers;

use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class AnswersByRole implements AnswersByRoleInterface
{
    public function __construct(
        private ConditionEvaluatorInterface $conditions,
    ) {
    }

    #[\Override]
    public function of(SubmissionInterface $submission): RoleAnswers
    {
        $form = $submission->getForm();
        $data = $submission->getData();

        return RoleAnswers::of($form, $this->conditions->visibleFields($form, $data)->filter($data));
    }
}
