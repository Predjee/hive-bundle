<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What a submission answered to the fields the sender saw.
 *
 * @internal
 */
final readonly class SubmissionAnswers
{
    public function __construct(
        private ConditionEvaluatorInterface $conditions,
    ) {
    }

    public function byRole(SubmissionInterface $submission): RoleAnswers
    {
        $form = $submission->getForm();
        $data = $submission->getData();

        return RoleAnswers::of($form, $this->conditions->visibleFields($form, $data)->filter($data));
    }
}
