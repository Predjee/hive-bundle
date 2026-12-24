<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Flow;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionReservations;
use Yiggle\Hive\Submission\Application\Capacity\CapacityService;
use Yiggle\Hive\Submission\Application\Receipt\NoStoredReceipts;
use Yiggle\Hive\Submission\Application\Receipt\StoredReceiptsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Stores a new submission with its receipt and places, inside the capacity guard so no place is given twice.
 *
 * @internal
 */
final readonly class SubmissionStore
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private StoredReceiptsInterface $receipts = new NoStoredReceipts(),
        private ?CapacityService $capacity = null,
        private ?SubmissionReservations $reservations = null,
    ) {
    }

    /**
     * @param array<string, mixed> $submittedData answers per step uuid
     */
    public function save(FormInterface $form, SubmissionInterface $submission, ReceiptInterface $receipt, array $submittedData): void
    {
        $save = function () use ($form, $submission, $receipt, $submittedData): void {
            $this->receipts->store($submission, $receipt);
            $this->submissions->save($submission);
            $this->reservations?->place($form, $submission, $submittedData);
        };
        if ($this->capacity === null) {
            $save();

            return;
        }
        $this->capacity->guard($form, $submittedData, $save);
    }
}
