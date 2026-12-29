<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Shared\Application\Session\SubmissionFlowSession;
use Yiggle\Hive\Submission\Application\Receipt\ReceiptResolver;
use Yiggle\Hive\Submission\Application\Rows\CountedRows;
use Yiggle\Hive\Submission\UserInterface\Preview\ShownForm;
use Yiggle\Hive\Submission\UserInterface\Security\SpamGuard;

/**
 * @internal
 */
final readonly class FormInProgress implements FormInProgressInterface
{
    public function __construct(
        private ShownForm $forms,
        private ReceiptResolver $receipts,
        private FlowPrefill $prefill,
        private ?SpamGuard $spamGuard = null,
    ) {
    }

    #[\Override]
    public function shown(Request $request, string $formId): ?FormInterface
    {
        return $this->forms->find($request, $formId);
    }

    #[\Override]
    public function mayAsk(Request $request): bool
    {
        return $this->spamGuard?->allowPreview($request) !== false;
    }

    #[\Override]
    public function posted(Request $request, FormInterface $form): array
    {
        $posted = $request->request->all('hive_flow');
        foreach ($this->prefill->enforced($request, $form) as $stepUuid => $values) {
            $step = $posted[$stepUuid] ?? [];
            $posted[$stepUuid] = array_replace(\is_array($step) ? $step : [], $values);
        }

        return CountedRows::inAnswers($form, $posted);
    }

    #[\Override]
    public function receipt(Request $request, FormInterface $form, array $posted): ReceiptInterface
    {
        $saved = $request->getSession()->get(SubmissionFlowSession::answersKey($form->getUuid()));

        return $this->receipts->fromSessionWithPost($form, \is_array($saved) ? $saved : null, $posted);
    }
}
