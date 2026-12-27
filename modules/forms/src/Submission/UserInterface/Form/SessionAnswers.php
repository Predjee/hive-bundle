<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form;

use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Form\Application\OptionSource\VisitorAnswersInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Session\SubmissionFlowSession;
use Yiggle\Hive\Submission\Application\Flow\SubmissionFlowData;
use Yiggle\Hive\Submission\UserInterface\HttpCache\VisitorSession;

/**
 * @internal
 */
final readonly class SessionAnswers implements VisitorAnswersInterface
{
    private const string ADMIN = '/admin/';

    public function __construct(
        private RequestStack $requests,
    ) {
    }

    #[\Override]
    public function of(FormInterface $form): ?array
    {
        $request = $this->requests->getMainRequest();
        if ($request === null || str_starts_with($request->getPathInfo(), self::ADMIN)) {
            return null;
        }
        if (! VisitorSession::exists($request)) {
            return [];
        }
        $saved = $request->getSession()->get(SubmissionFlowSession::answersKey($form->getUuid()), []);

        return SubmissionFlowData::fromArray(\is_array($saved) ? $saved : [])->steps;
    }
}
