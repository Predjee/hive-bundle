<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Application\Publishing\LiveForm;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

/**
 * Opens a form for the visitor: it remembers where they came from and what a link prefills, and finds the page that
 * replaces the steps, such as a held payment or a closed form.
 *
 * @internal
 */
final readonly class FlowStart
{
    public function __construct(
        private FormRepositoryInterface $forms,
        private FlowReturnUrl $returnUrl,
        private FlowPrefill $prefill,
        private FlowEndStates $endStates,
        private LiveForm $live,
        private AnswersUntilPaid $answers,
    ) {
    }

    /**
     * @param bool $preview an editor's preview: also unpublished or closed forms, and with the changes that wait
     *
     * @return FormInterface|SubmissionFlowResult the form whose steps show, or the result that replaces them
     */
    public function open(Request $request, string $id, bool $preview): FormInterface|SubmissionFlowResult
    {
        $hiveForm = $preview ? $this->forms->findByUuid($id) : $this->live->find($id);
        if ($hiveForm === null) {
            return SubmissionFlowResult::notFound();
        }

        if (! $preview) {
            $this->returnUrl->remember($request, $id);
            $this->answers->forgetWhenPaid($request, $hiveForm);
        }
        $this->prefill->capture($request, $hiveForm);

        return $this->endStates->replacingSteps($request, $hiveForm, $preview) ?? $hiveForm;
    }
}
