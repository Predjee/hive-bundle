<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The detail pane of the inbox. The row lets the inbox update the person in its list in place after an action.
 *
 * @internal
 */
final readonly class SubmissionDetailView
{
    public function __construct(
        private SubmissionDetailBuilder $details,
        private SubmissionListRows $rows,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(SubmissionInterface $submission, string $locale): array
    {
        return [
            ...$this->details->build($submission, $locale),
            'cancellable' => $submission->getStatus()->canBeCancelled(),
            'followUp' => $submission->getForm()->getSubmissionSettings()->followsUp(),
            'row' => $this->rows->one($submission, $locale),
        ];
    }
}
