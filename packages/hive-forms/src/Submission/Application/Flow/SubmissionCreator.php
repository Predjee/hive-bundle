<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Flow;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Completion\CompletionGateInterface;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCreatedEvent;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal This service orchestrates creation of submissions and is considered
 *           an internal implementation detail of the bundle.
 */
final readonly class SubmissionCreator implements SubmissionCreatorInterface
{
    public function __construct(
        private SubmittedAnswers $submittedAnswers,
        private SubmissionAnswerRecorder $answers,
        private PriceCalculatorInterface $priceCalculator,
        private CompletionGateInterface $completionGate,
        private SubmissionStore $store,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * @return array{submission: SubmissionInterface, held: bool}
     */
    public function create(FormInterface $form, SubmissionFlowData $data, string $currency, ?string $returnUrl = null): array
    {
        $submittedData = $this->submittedAnswers->of($form, $data);
        $submission = new Submission(Form::of($form)->original());
        $this->answers->record($submission, $form, $submittedData);
        $receipt = $this->priceCalculator->getReceipt($form, $submittedData);
        $submission->price($receipt->getTotalMinor(), $currency);
        $submission->returnTo($returnUrl);

        // A held submission keeps its place from the start; the gate starts what it waits for once it is stored.
        $held = $this->completionGate->holds($form, $submission);
        $held ? $submission->awaitPayment() : $submission->complete();

        $this->store->save($form, $submission, $receipt, $submittedData);
        $this->eventDispatcher->dispatch(new SubmissionCreatedEvent($form, $submission, $submittedData));

        return [
            'submission' => $submission,
            'held' => $held,
        ];
    }
}
