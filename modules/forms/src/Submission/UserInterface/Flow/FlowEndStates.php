<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Completion\CompletionService;
use Yiggle\Hive\Submission\Application\Completion\CompletionStateInterface;
use Yiggle\Hive\Submission\Application\Completion\HeldResultType;
use Yiggle\Hive\Submission\Application\Completion\HeldSubmissions;

/**
 * @internal
 */
final readonly class FlowEndStates
{
    private const string SOLD_OUT = 'sold_out';

    private const string FILL_IN_AGAIN = 'hive_again';

    public function __construct(
        private CompletionService $completion,
        private CompletionStateInterface $completionState,
        private HeldSubmissions $heldSubmissions,
    ) {
    }

    /**
     * @param bool $preview an editor's preview has no held submission and is never unavailable
     *
     * @return SubmissionFlowResult|null null when the steps show
     */
    public function replacingSteps(Request $request, FormInterface $hiveForm, bool $preview): ?SubmissionFlowResult
    {
        $held = $preview ? null : $this->held($request, $hiveForm);
        if ($held !== null) {
            return $held;
        }

        $id = $hiveForm->getUuid();
        if ($this->completionState->consume($id)) {
            return SubmissionFlowResult::completed($hiveForm, $this->completionState->getSummary($id));
        }

        $unavailable = $preview ? null : $this->completion->unavailability($hiveForm);

        return $unavailable === null ? null : SubmissionFlowResult::unavailable($hiveForm, $unavailable);
    }

    /**
     * Null when none is held.
     */
    public function held(Request $request, FormInterface $hiveForm): ?SubmissionFlowResult
    {
        $isPost = $request->isMethod('POST');
        if ($isPost && $request->request->has(self::FILL_IN_AGAIN)) {
            return $this->heldSubmissions->release($hiveForm, $request->request->getString('_token'))
                ? SubmissionFlowResult::response(new RedirectResponse($request->getUri(), Response::HTTP_SEE_OTHER))
                : SubmissionFlowResult::response(new Response('', Response::HTTP_FORBIDDEN));
        }
        $held = $this->heldSubmissions->heldResult(
            $hiveForm,
            refresh: $isPost,
            retryToken: $isPost && $request->request->has('hive_retry') ? $request->request->getString('_token') : null,
        );

        return match ($held?->type) {
            null => null,
            HeldResultType::NotFound => SubmissionFlowResult::notFound(),
            HeldResultType::Forbidden => SubmissionFlowResult::response(new Response('', Response::HTTP_FORBIDDEN)),
            HeldResultType::Redirect => SubmissionFlowResult::redirectOutOfFrame($request, $hiveForm, (string) $held->redirectUrl),
            HeldResultType::SoldOut => SubmissionFlowResult::unavailable($hiveForm, self::SOLD_OUT, Response::HTTP_CONFLICT),
            HeldResultType::Show => SubmissionFlowResult::completed($hiveForm, $held->summary, $held->status, $held->retryToken),
        };
    }
}
