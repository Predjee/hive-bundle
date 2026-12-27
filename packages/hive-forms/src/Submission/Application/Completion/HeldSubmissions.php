<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Completion;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Capacity\CapacityExceeded;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * The submission a visitor's form waits on, such as an open payment: shown, retried or let go.
 *
 * @internal
 */
final readonly class HeldSubmissions
{
    public function __construct(
        private CompletionStateInterface $completionState,
        private CompletionGateInterface $completionGate,
        private SubmissionRepositoryInterface $submissions,
    ) {
    }

    /**
     * @param bool        $refresh    asks the gate for the current status instead of the one stored with the result
     * @param string|null $retryToken the token of a requested retry, null when no retry was requested
     *
     * @return HeldResult|null null when no submission is held for this form
     */
    public function heldResult(FormInterface $form, bool $refresh, ?string $retryToken): ?HeldResult
    {
        $id = $form->getUuid();
        $uuid = $this->completionState->getSubmissionUuid($id);
        if ($uuid === null) {
            return null;
        }

        $submission = $this->submissions->findByUuid($uuid);
        if ($submission === null || $submission->getForm()->getUuid() !== $id) {
            return HeldResult::notFound();
        }

        $status = $this->heldStatus($id, $submission, $refresh);
        $expectedToken = $this->completionState->getRetryToken($id);
        if ($retryToken !== null) {
            $status = $this->retried($form, $submission, $status, hash_equals($expectedToken, $retryToken));
            if ($status instanceof HeldResult) {
                return $status;
            }
        }

        return $this->shown($id, $status, $expectedToken);
    }

    /**
     * Lets the visitor start a new submission while one is held. False for a wrong token or when nothing is held.
     */
    public function release(FormInterface $form, string $token): bool
    {
        $id = $form->getUuid();
        if ($this->completionState->getSubmissionUuid($id) === null || ! hash_equals($this->completionState->getRetryToken($id), $token)) {
            return false;
        }
        $this->completionState->clear($id);

        return true;
    }

    private function retried(FormInterface $form, SubmissionInterface $submission, CompletionStatus $status, bool $validToken): HeldResult|CompletionStatus
    {
        if (! $validToken) {
            return HeldResult::forbidden();
        }

        return $status->isRetryable() ? $this->retry($form, $submission) : $status;
    }

    /**
     * A settled submission is shown once, so the next visit starts an empty form; one the visitor may still pay stays.
     */
    private function shown(string $formId, CompletionStatus $status, string $token): HeldResult
    {
        $summary = $this->completionState->getSummary($formId);
        if ($status->isSettled()) {
            $this->completionState->clear($formId);

            return HeldResult::show($status, $summary, null);
        }

        return HeldResult::show($status, $summary, $token);
    }

    /**
     * A gate that cannot answer now leaves it pending.
     */
    private function heldStatus(string $formId, SubmissionInterface $submission, bool $refresh): CompletionStatus
    {
        try {
            $status = $this->completionState->consumeHeldStatus($formId);

            return $status === null || $refresh ? $this->completionGate->status($submission) : $status;
        } catch (\Throwable) {
            return CompletionStatus::Pending;
        }
    }

    /**
     * @return HeldResult|CompletionStatus a result that replaces the page, or the status to show on it
     */
    private function retry(FormInterface $form, SubmissionInterface $submission): HeldResult|CompletionStatus
    {
        try {
            $redirectUrl = $this->completionGate->start($form, $submission);
            $this->completionState->markHeldResult($form->getUuid(), $submission->getUuid(), CompletionStatus::Pending);

            return $redirectUrl !== null && $redirectUrl !== '' ? HeldResult::redirect($redirectUrl) : CompletionStatus::Pending;
        } catch (CompletionStartFailed $exception) {
            // The gate has recorded the failed attempt.
            return $exception->getPrevious() instanceof CapacityExceeded ? HeldResult::soldOut() : CompletionStatus::Failed;
        }
    }
}
