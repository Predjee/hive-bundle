<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Answers;

use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What a submission answered to the fields with a role, such as the name and the address, of those the sender saw.
 *
 * @api
 *
 * @use-only
 */
interface AnswersByRoleInterface
{
    public function of(SubmissionInterface $submission): RoleAnswers;
}
