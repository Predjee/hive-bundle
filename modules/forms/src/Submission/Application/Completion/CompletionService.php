<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Completion;

use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Shared\Application\Check\Misconfiguration;
use Yiggle\Hive\Submission\Application\Capacity\CapacityExceeded;
use Yiggle\Hive\Submission\Application\Capacity\CapacityService;
use Yiggle\Hive\Submission\Application\Flow\SubmissionFlowData;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;
use Yiggle\Hive\Submission\Application\Message\CompleteSubmission;
use Yiggle\Hive\Submission\Application\Receipt\NoStoredReceipts;
use Yiggle\Hive\Submission\Application\Receipt\StoredReceiptsInterface;
use Yiggle\Hive\Submission\Application\Summary\AnswerSummary;
use Yiggle\Hive\Submission\Application\Summary\AnswerSummaryBuilder;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * The flow driver in UserInterface turns the neutral outcomes into responses.
 *
 * @internal
 */
final readonly class CompletionService
{
    public function __construct(
        private MessageBusInterface $bus,
        private CompletionStateInterface $completionState,
        private SubmissionRepositoryInterface $submissions,
        private AnswerSummaryBuilder $answerSummaries,
        private ?CapacityService $capacity = null,
        private StoredReceiptsInterface $receipts = new NoStoredReceipts(),
    ) {
    }

    /**
     * @return string|null the reason the form takes no submissions, or null when it does
     */
    public function unavailability(FormInterface $form): ?string
    {
        return $this->capacity?->unavailability($form);
    }

    /**
     * It looks like the normal success to the sender, but nothing is stored or mailed.
     */
    public function discard(FormInterface $form): void
    {
        $this->completionState->markCompleted($form->getUuid());
    }

    /**
     * It finishes like the real form, but nothing is stored.
     */
    public function completePreview(FormInterface $form, SubmissionFlowData $data, ReceiptInterface $receipt): void
    {
        $this->completionState->markCompleted(
            $form->getUuid(),
            $form->getSubmissionSettings()->showsSummary() ? new CompletionSummary($this->answerSummaries->ofForm($form, $data->steps), $receipt) : null,
        );
    }

    public function complete(
        FormInterface $form,
        SubmissionFlowData $data,
        string $currency,
        ?string $returnUrl,
        ReceiptInterface $summary,
    ): CompletionOutcome {
        $id = $form->getUuid();
        $result = $this->completed($form, $data, $currency, $returnUrl);
        if ($result instanceof CompletionOutcome) {
            return $result;
        }

        $this->completionState->storeSummary($id, $form->getSubmissionSettings()->showsSummary() ? $this->summaryOf($result->submissionId, $summary) : CompletionSummary::hidden($result->submissionId));

        if ($result->requiresRedirect()) {
            return CompletionOutcome::redirect($result);
        }

        $this->completionState->markCompleted($id);

        return CompletionOutcome::completed();
    }

    /**
     * @return CompletionResult|CompletionOutcome the result, or the refusal when the submission could not be completed
     */
    private function completed(FormInterface $form, SubmissionFlowData $data, string $currency, ?string $returnUrl): CompletionResult|CompletionOutcome
    {
        try {
            return $this->dispatch(new CompleteSubmission(form: $form, data: $data, currency: $currency, returnUrl: $returnUrl));
        } catch (CapacityExceeded $exception) {
            return $exception->reason === CapacityService::OPTION_FULL
                ? CompletionOutcome::optionFull($exception->stepUuid)
                : CompletionOutcome::unavailable($exception->reason);
        } catch (SubmittedDataRejected $exception) {
            return CompletionOutcome::rejected($exception->translationKey, $exception->parameters);
        } catch (CompletionStartFailed $exception) {
            $this->completionState->markHeldResult($form->getUuid(), $exception->submissionUuid, CompletionStatus::Failed);

            return CompletionOutcome::held($exception->submissionUuid);
        }
    }

    /**
     * Exceptions from the synchronous handler are unwrapped so they can be decided on (such as {@see
     * CapacityExceeded}).
     */
    private function dispatch(CompleteSubmission $message): CompletionResult
    {
        try {
            $envelope = $this->bus->dispatch($message);
        } catch (HandlerFailedException $exception) {
            throw $exception->getPrevious() ?? $exception;
        }

        $result = $envelope->last(HandledStamp::class)?->getResult();
        if (! $result instanceof CompletionResult) {
            throw Misconfiguration::synchronousMessage(CompleteSubmission::class);
        }

        return $result;
    }

    /**
     * The flow's receipt when the submission has none.
     */
    private function summaryOf(string $submissionUuid, ReceiptInterface $flowReceipt): CompletionSummary
    {
        $submission = $this->submissions->findByUuid($submissionUuid);
        if ($submission === null) {
            return new CompletionSummary(new AnswerSummary([]), $flowReceipt);
        }

        return new CompletionSummary($this->answerSummaries->ofSubmission($submission), $this->receipts->find($submission) ?? $flowReceipt, $submission->getReference(), $submissionUuid);
    }
}
