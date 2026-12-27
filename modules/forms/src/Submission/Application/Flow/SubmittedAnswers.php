<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Flow;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * The answers a submission keeps: those of the fields the visitor saw, after every data processor.
 *
 * @internal
 */
final readonly class SubmittedAnswers
{
    /**
     * @param iterable<SubmittedDataProcessorInterface> $dataProcessors
     */
    public function __construct(
        private ConditionEvaluatorInterface $conditionEvaluator,
        #[AutowireIterator(SubmittedDataProcessorInterface::class)]
        private iterable $dataProcessors = [],
    ) {
    }

    /**
     * @return array<string, array<string, mixed>> per step uuid
     */
    public function of(FormInterface $form, SubmissionFlowData $data): array
    {
        $submittedData = $this->conditionEvaluator->visibleFields($form, $data->steps)->filter($data->steps);
        foreach ($this->dataProcessors as $processor) {
            $submittedData = $processor->process($form, $submittedData);
        }

        return $submittedData;
    }
}
