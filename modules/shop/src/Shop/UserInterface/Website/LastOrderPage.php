<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Submission\Application\Completion\CompletionStateInterface;
use Yiggle\Hive\Submission\Application\Completion\CompletionStatus;

/**
 * A form shows once how it ended, so the next one starts empty. A phone loads the page again when somebody comes back from their mail, and *Your
 * cart is empty* then looks as if the order is lost: the checkout shows it for a while, or until there is something in the cart again.
 *
 * @internal
 */
final readonly class LastOrderPage
{
    private const string FIRST_SHOWN = 'hive_last_order_shown';

    private const int SECONDS = 1800;

    public function __construct(
        private CompletionStateInterface $completion,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @template T
     *
     * @param \Closure(): T $show
     *
     * @return T
     */
    public function shown(Request $request, string $formId, \Closure $show): mixed
    {
        $submission = $this->completion->getSubmissionUuid($formId);
        $summary = $this->completion->getSummary($formId);
        $page = $show();
        if ($this->completion->hasEnded($formId)) {
            return $page;
        }
        $session = $request->getSession();
        $now = $this->clock->now()->getTimestamp();
        $first = $session->get(self::FIRST_SHOWN);
        if (\is_int($first) && $first + self::SECONDS < $now) {
            $session->remove(self::FIRST_SHOWN);
            $this->completion->clear($formId);

            return $page;
        }
        $session->set(self::FIRST_SHOWN, \is_int($first) ? $first : $now);
        $submission === null ? $this->completion->markCompleted($formId) : $this->completion->markHeldResult($formId, $submission, CompletionStatus::Completed);
        if ($summary !== null) {
            $this->completion->storeSummary($formId, $summary);
        }

        return $page;
    }

    /**
     * Something new is in the cart.
     */
    public function leave(Request $request, string $formId): void
    {
        $this->completion->leaveSettled($formId);
        if (! $this->completion->hasEnded($formId) && $request->hasPreviousSession()) {
            $request->getSession()->remove(self::FIRST_SHOWN);
        }
    }
}
