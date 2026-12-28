<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Retention;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Keeps an editor from deleting what has to be kept, such as an order with an invoice. Retention asks {@see SubmissionRecordHoldInterface}.
 *
 * @api
 */
#[AutoconfigureTag]
interface RemovalGuardInterface
{
    public function keepsSubmission(SubmissionInterface $submission): bool;

    /**
     * Whether a submission of the form has to be kept, as deleting the form deletes them all.
     */
    public function keepsForm(string $formUuid): bool;
}
