<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Form\Flow\FormFlowInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Submission\Application\Completion\CompletionOutcome;
use Yiggle\Hive\Submission\Application\Completion\CompletionOutcomeType;
use Yiggle\Hive\Submission\Application\SubmissionPlace;
use Yiggle\Hive\Submission\UserInterface\Assisted\AssistedEntry;

/**
 * What the visitor sees once the form is sent: the step with the reason it was refused, or where they go next.
 *
 * @internal
 */
final readonly class FlowOutcomes
{
    public function __construct(
        private FlowEndStates $endStates,
        private FlowReturnUrl $returnUrl,
        private FlowPages $pages,
        private SubmissionPlace $place,
        private LoggerInterface $logger = new NullLogger(),
        private ?AssistedEntry $assisted = null,
    ) {
    }

    /**
     * @param FormFlowInterface<mixed> $flow
     */
    public function refused(FormInterface $hiveForm, FormFlowInterface $flow, ReceiptInterface $receipt, CompletionOutcome $outcome): SubmissionFlowResult
    {
        [$message, $parameters] = $outcome->refusalMessage($hiveForm);
        $this->logger->notice('Yiggle Hive: submission refused.', [
            'form' => $hiveForm->getUuid(),
            'reason' => $message,
        ]);

        return $this->pages->refused($hiveForm, $flow, $receipt, $message, Response::HTTP_CONFLICT, $parameters);
    }

    public function unavailable(FormInterface $hiveForm, CompletionOutcome $outcome): SubmissionFlowResult
    {
        $this->logger->notice('Yiggle Hive: submission refused, no places left.', [
            'form' => $hiveForm->getUuid(),
            'reason' => $outcome->unavailableReason,
        ]);

        return SubmissionFlowResult::unavailable($hiveForm, (string) $outcome->unavailableReason, Response::HTTP_CONFLICT);
    }

    public function finished(Request $request, FormInterface $hiveForm, CompletionOutcome $outcome): SubmissionFlowResult
    {
        // An editor goes back to the admin, to what they just filled in.
        $entered = $this->assisted?->takeFinished($request, $hiveForm->getUuid());
        if ($entered !== null) {
            return SubmissionFlowResult::redirectOutOfFrame($request, $hiveForm, $request->getSchemeAndHttpHost() . '/admin/#' . $this->place->of($hiveForm, $entered));
        }

        return match ($outcome->type) {
            CompletionOutcomeType::Held => $this->endStates->held($request, $hiveForm) ?? SubmissionFlowResult::notFound(),
            CompletionOutcomeType::Redirect => SubmissionFlowResult::redirectOutOfFrame($request, $hiveForm, (string) $outcome->sent?->redirectUrl),
            default => SubmissionFlowResult::redirect($this->returnUrl->afterFinishing($request, $hiveForm->getUuid())),
        };
    }
}
