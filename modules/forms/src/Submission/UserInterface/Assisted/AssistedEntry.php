<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Assisted;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Shared\Application\Session\SubmissionFlowSession;
use Yiggle\Hive\Submission\Application\Assisted\AssistedEntryInterface;
use Yiggle\Hive\Submission\Application\Completion\CompletionStateInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\UserInterface\HttpCache\VisitorSession;

/**
 * Kept in the editor's session on the website, for one submission and at most an hour.
 *
 * @internal
 */
final readonly class AssistedEntry implements AssistedEntryInterface
{
    private const string NOW = 'hive_assisted';

    private const string FINISHED = 'hive_assisted_finished';

    private const int LIFETIME = 3600;

    public function __construct(
        private RequestStack $requests,
        private CompletionStateInterface $completion,
        private ClockInterface $clock,
    ) {
    }

    /**
     * It starts empty, whatever the editor filled in before.
     *
     * @param list<string> $formUuids any of them, as a shop can have a checkout per language
     */
    public function begin(Request $request, array $formUuids, int $editor): void
    {
        $session = $request->getSession();
        foreach ($formUuids as $formUuid) {
            $session->remove(SubmissionFlowSession::answersKey($formUuid));
            $this->completion->clear($formUuid);
        }
        $session->set(self::NOW, [
            'forms' => $formUuids,
            'editor' => $editor,
            'until' => $this->clock->now()->getTimestamp() + self::LIFETIME,
        ]);
    }

    #[\Override]
    public function editorOf(string $formUuid): ?int
    {
        $request = $this->requests->getMainRequest();
        $now = $request !== null && VisitorSession::exists($request) ? $request->getSession()->get(self::NOW) : null;

        return \is_array($now) && $now['until'] > $this->clock->now()->getTimestamp() && \in_array($formUuid, $now['forms'], true) ? $now['editor'] : null;
    }

    #[\Override]
    public function finish(SubmissionInterface $submission): void
    {
        $session = $this->requests->getMainRequest()?->getSession();
        $session?->remove(self::NOW);
        $session?->set(self::FINISHED, $submission->getUuid());
    }

    /**
     * The submission an editor just finished in this form, told once; null for a visitor.
     */
    public function takeFinished(Request $request, string $formUuid): ?string
    {
        $submission = VisitorSession::exists($request) ? $request->getSession()->remove(self::FINISHED) : null;
        if (! \is_string($submission)) {
            return null;
        }
        // The next one the editor fills in is for somebody else.
        $request->getSession()->remove(SubmissionFlowSession::answersKey($formUuid));
        $this->completion->clear($formUuid);

        return $submission;
    }
}
