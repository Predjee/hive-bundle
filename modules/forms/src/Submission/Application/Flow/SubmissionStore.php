<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Flow;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Submission\Application\Assisted\AssistedEntryInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionReservations;
use Yiggle\Hive\Submission\Application\Capacity\CapacityService;
use Yiggle\Hive\Submission\Application\Receipt\NoStoredReceipts;
use Yiggle\Hive\Submission\Application\Receipt\StoredReceiptsInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Upload\Application\Storage\UploadFinalizer;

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
        private ?AssistedEntryInterface $assisted = null,
        private ?UploadFinalizer $uploads = null,
    ) {
    }

    /**
     * @param array<string, mixed> $submittedData answers per step uuid
     */
    public function save(FormInterface $form, SubmissionInterface $submission, ReceiptInterface $receipt, array $submittedData): void
    {
        $editor = $this->assisted?->editorOf($form->getUuid());
        if ($editor !== null) {
            Submission::of($submission)->enteredFor($editor);
        }
        try {
            $this->guarded($form, $submission, $receipt, $submittedData);
        } catch (\Throwable $exception) {
            $this->uploads?->undo($submission->getUuid());

            throw $exception;
        }
        $this->uploads?->tidy($form, $submittedData);
        if ($editor !== null) {
            $this->assisted?->finish($submission);
        }
    }

    /**
     * @param array<string, mixed> $submittedData
     */
    private function guarded(FormInterface $form, SubmissionInterface $submission, ReceiptInterface $receipt, array $submittedData): void
    {
        $save = function () use ($form, $submission, $receipt, $submittedData): void {
            $this->receipts->store($submission, $receipt);
            $this->submissions->save($submission);
            $this->reservations?->place($form, $submission, $submittedData);
            // Last, so a refusal costs no copies, and before the commit, so a submission always has its files.
            $this->uploads?->keep($form, $submittedData, $submission->getUuid());
        };
        if ($this->capacity === null) {
            $save();

            return;
        }
        $this->capacity->guard($form, $submittedData, $save);
    }
}
