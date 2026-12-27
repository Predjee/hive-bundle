<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Shared\Application\Session\SubmissionFlowSession;
use Yiggle\Hive\Submission\Application\Flow\SubmissionFlowData;
use Yiggle\Hive\Submission\Application\Flow\SuggestedAnswersInterface;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowPrefill;
use Yiggle\Hive\Submission\UserInterface\HttpCache\VisitorSession;

/**
 * What the current request brings for a step: the answers the visitor saved earlier, and the values a link suggests or
 * enforces.
 *
 * @internal
 */
final readonly class StepRequestAnswers
{
    public function __construct(
        private RequestStack $requestStack,
        private FlowPrefill $prefill,
        /**
         * @var iterable<SuggestedAnswersInterface>
         */
        #[AutowireIterator(SuggestedAnswersInterface::class)]
        private iterable $suggestions = [],
    ) {
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} suggested and enforced values
     */
    public function prefilled(Step $step): array
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return [[], []];
        }

        $hiveForm = $step->getForm();

        return [
            ($this->prefill->suggested($request, $hiveForm)[$step->getUuid()] ?? []) + $this->known($step),
            $this->prefill->enforced($request, $hiveForm)[$step->getUuid()] ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function known(Step $step): array
    {
        $request = $this->requestStack->getMainRequest();
        if ($request === null || ($request->attributes->get(SubmissionFlowSession::PERSONAL_PAGE) !== true && ! VisitorSession::exists($request))) {
            return [];
        }
        $known = [];
        foreach ($this->suggestions as $suggestion) {
            $known += $suggestion->suggest($step->getForm())[$step->getUuid()] ?? [];
        }

        return $known;
    }

    /**
     * What was saved in the steps so far, with what the server sets itself as it is now, so a rule never waits for a
     * step to be sent. Without a visitor session nothing is saved, and no session is started for it.
     *
     * @return array<string, array<string, mixed>> answers per step
     */
    public function saved(Step $step): array
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return [];
        }
        $form = $step->getForm();
        $saved = VisitorSession::exists($request) ? $request->getSession()->get(SubmissionFlowSession::answersKey($form->getUuid()), []) : [];
        $answers = SubmissionFlowData::fromArray(\is_array($saved) ? $saved : [])->steps;
        foreach ($this->prefill->enforced($request, $form) as $stepUuid => $values) {
            $answers[$stepUuid] = array_replace($answers[$stepUuid] ?? [], $values);
        }

        return $answers;
    }
}
