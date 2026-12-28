<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\Form\Flow\FormFlowInterface;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Submission\Application\Completion\CompletionOutcomeType;
use Yiggle\Hive\Submission\Application\Completion\CompletionService;
use Yiggle\Hive\Submission\Application\Flow\SubmissionFlowData;

/**
 * In an editor's preview it shows the success page without storing anything.
 *
 * @internal
 */
final readonly class FlowFinisher
{
    public function __construct(
        private CompletionService $completion,
        private FlowGate $gate,
        private FlowPrefill $prefill,
        private FlowReturnUrl $returnUrl,
        private FlowOutcomes $outcomes,
        private AnswersUntilPaid $answers,
    ) {
    }

    /**
     * @param FormFlowInterface<mixed> $flow
     */
    public function finish(Request $request, FormFlowInterface $flow, FormInterface $hiveForm, ReceiptInterface $receipt, string $currency): SubmissionFlowResult
    {
        $refused = $this->gate->refusesFinish($request, $flow, $hiveForm, $receipt);
        if ($refused !== null) {
            return $refused;
        }

        $outcome = $this->completion->complete(
            form: $hiveForm,
            data: $this->answers($flow),
            currency: $currency,
            returnUrl: $this->returnUrl->of($request, $hiveForm->getUuid()),
            summary: $receipt,
        );
        if ($outcome->isRefusal()) {
            return $this->outcomes->refused($hiveForm, $flow, $receipt, $outcome);
        }

        if ($outcome->type === CompletionOutcomeType::Unavailable) {
            $flow->getConfig()->getDataStorage()->clear();

            return $this->outcomes->unavailable($hiveForm, $outcome);
        }
        $outcome->sent === null ? $this->answers->forget($request, $hiveForm) : $this->answers->keep($request, $hiveForm, $outcome->sent->submissionId);

        return $this->outcomes->finished($request, $hiveForm, $outcome);
    }

    /**
     * No submission is created, so no mail, payment or webhook follows.
     *
     * @param FormFlowInterface<mixed> $flow
     */
    public function finishPreview(Request $request, FormFlowInterface $flow, FormInterface $hiveForm, ReceiptInterface $receipt): SubmissionFlowResult
    {
        $data = $this->answers($flow);
        $flow->getConfig()->getDataStorage()->clear();
        $this->prefill->forget($request, $hiveForm);
        $this->completion->completePreview($hiveForm, $data, $receipt);

        return SubmissionFlowResult::redirect($request->getSchemeAndHttpHost() . $request->getPathInfo());
    }

    /**
     * The storage only holds steps saved by an earlier move, so the step just submitted lives in the flow data.
     * Finishing through skipped steps leaves stale storage behind.
     *
     * @param FormFlowInterface<mixed> $flow
     */
    private function answers(FormFlowInterface $flow): SubmissionFlowData
    {
        $stored = $flow->getConfig()->getDataStorage()->load();
        $current = $flow->getData();

        return SubmissionFlowData::fromArray(array_replace(\is_array($stored) ? $stored : [], \is_array($current) ? $current : []));
    }
}
