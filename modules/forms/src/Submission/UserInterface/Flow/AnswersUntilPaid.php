<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Session\SubmissionFlowSession;
use Yiggle\Hive\Submission\Application\Completion\CompletionGateInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Submission\UserInterface\HttpCache\VisitorSession;

/**
 * Who goes back from the payment page, or whose payment fails, finds the form as they left it. Once it is paid the answers go, so the next
 * submission starts empty.
 *
 * @internal
 */
final readonly class AnswersUntilPaid
{
    private const string SENT_AS = 'hive_sent_as_';

    public function __construct(
        private CompletionGateInterface $gate,
        private SubmissionRepositoryInterface $submissions,
        private FlowPrefill $prefill,
    ) {
    }

    public function keep(Request $request, FormInterface $form, string $submissionUuid): void
    {
        $request->getSession()->set(self::SENT_AS . $form->getUuid(), $submissionUuid);
    }

    public function forget(Request $request, FormInterface $form): void
    {
        if (! VisitorSession::exists($request)) {
            return;
        }
        $request->getSession()->remove(SubmissionFlowSession::answersKey($form->getUuid()));
        $request->getSession()->remove(self::SENT_AS . $form->getUuid());
        $this->prefill->forget($request, $form);
    }

    /**
     * Only when the page is opened, as asking can take a request to the payment provider.
     */
    public function forgetWhenPaid(Request $request, FormInterface $form): void
    {
        $uuid = $request->isMethod('GET') && VisitorSession::exists($request) ? $request->getSession()->get(self::SENT_AS . $form->getUuid()) : null;
        if (\is_string($uuid) && $this->isPaid($uuid)) {
            $this->forget($request, $form);
        }
    }

    private function isPaid(string $uuid): bool
    {
        try {
            $submission = $this->submissions->findByUuid($uuid);

            return $submission === null || $this->gate->status($submission)->isSettled();
        } catch (\Throwable) {
            return false;
        }
    }
}
