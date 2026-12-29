<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Completion;

use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Submission\Application\Summary\AnswerSummary;

/**
 * For a form that costs money, also the receipt. The reference is the number editors know it by; a preview has none.
 *
 * @api
 */
final readonly class CompletionSummary
{
    public function __construct(
        public AnswerSummary $answers,
        public ?ReceiptInterface $receipt,
        public ?string $reference = null,
        public ?string $submissionUuid = null,
    ) {
    }

    /**
     * The form does not repeat the answers after sending; what others show there still needs to know what was sent.
     */
    public static function hidden(?string $submissionUuid): self
    {
        return new self(new AnswerSummary([]), null, submissionUuid: $submissionUuid);
    }
}
