<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Receipt;

use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What a submission cost, as it was when it was sent.
 *
 * @api
 * @use-only
 */
interface SubmissionReceiptsInterface
{
    /**
     * @param array<string, mixed> $visibleData per step uuid, the answers on visible fields
     */
    public function of(SubmissionInterface $submission, array $visibleData): ReceiptInterface;
}
