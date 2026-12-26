<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\Form\Flow\FormFlowInterface;
use Symfony\Component\Form\FormInterface as SymfonyForm;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Session\SubmissionFlowSession;

/**
 * What a visitor saved with earlier steps and typed in this one, as far as it is right. The rest they fill in when they go on.
 *
 * @internal
 */
final readonly class AnswersSoFar
{
    public function __construct(
        private FlowPages $pages,
    ) {
    }

    /**
     * Kept in the session too, so going back to the page loses nothing.
     *
     * @return array<string, mixed>
     */
    public function keep(Request $request, FormInterface $form): array
    {
        $flow = $this->pages->open($form);
        $step = $flow->getCursor()->getCurrentStep();
        $stored = $flow->getConfig()->getDataStorage()->load();
        $answers = \is_array($stored) ? $stored : [];
        $flow->handleRequest($request);
        $earlier = \is_array($answers[$step] ?? null) ? $answers[$step] : [];
        $answers = array_replace($answers, [
            $step => array_replace($earlier, $this->typed($flow, $step)),
            'currentStep' => $step,
        ]);
        $request->getSession()->set(SubmissionFlowSession::answersKey($form->getUuid()), $answers);

        return $answers;
    }

    /**
     * @param FormFlowInterface<mixed> $flow
     *
     * @return array<string, mixed>
     */
    private function typed(FormFlowInterface $flow, string $step): array
    {
        if (! $flow->isSubmitted() || ! $flow->has($step)) {
            return [];
        }
        $right = array_filter(iterator_to_array($flow->get($step)), static fn (SymfonyForm $field): bool => $field->isSubmitted() && $field->isValid());

        return array_map(static fn (SymfonyForm $field): mixed => $field->getData(), $right);
    }
}
