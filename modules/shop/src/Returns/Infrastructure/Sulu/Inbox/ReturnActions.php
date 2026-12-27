<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Ordering\Application\Refund\MoneyOfOrdersInterface;
use Yiggle\Hive\Returns\Application\Admin\ReturnRefund;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Submission\Application\Admin\SectionAction;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;

/**
 * What an editor can do next with a return.
 *
 * @internal
 */
final readonly class ReturnActions
{
    private const string KEY = 'yiggle_hive.returns.action.';

    public function __construct(
        private ReturnRefund $refund,
        private FormAccessInterface $access,
        private UrlGeneratorInterface $urls,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<SectionAction>
     */
    public function of(CustomerReturn $return, bool $lacksLabel, string $locale): array
    {
        return match ($return->getState()) {
            ReturnState::Announced => [
                $this->action('receive', $return, 'hive_return_receive', $locale, ReturnNotices::RECEIVE_DIALOG),
                ...($lacksLabel ? [$this->action('make_label', $return, 'hive_return_label_make', $locale)] : []),
                $this->action('cancel', $return, 'hive_return_end', $locale, state: ReturnState::Cancelled),
            ],
            ReturnState::Received => [
                ...($this->canRefund($return) ? [$this->action('refund', $return, 'hive_return_refund', $locale, ReturnNotices::REFUND_DIALOG)] : []),
                $this->action('settle', $return, 'hive_return_end', $locale, state: ReturnState::Settled),
            ],
            default => [],
        };
    }

    public function register(string $submissionUuid, string $locale): SectionAction
    {
        return new SectionAction('return_register', $this->trans('register', $locale), 'hive_return_register', [
            'uuid' => $submissionUuid,
        ], dialog: ReturnNotices::REGISTER_DIALOG);
    }

    public function labelFile(CustomerReturn $return, string $locale): SubmissionDetailSection
    {
        return SubmissionDetailSection::documents([[
            'label' => $this->trans('label_file', $locale),
            'href' => $this->urls->generate('hive_return_label', [
                'id' => $return->getId(),
            ]),
        ]]);
    }

    private function canRefund(CustomerReturn $return): bool
    {
        $form = $return->getOrder()->getSubmission()->getForm()->getUuid();

        return $this->access->isGranted($form, MoneyOfOrdersInterface::SECURITY_CONTEXT, PermissionTypes::VIEW) && $this->access->isGranted($form, MoneyOfOrdersInterface::SECURITY_CONTEXT, PermissionTypes::EDIT) && $this->refund->isPossible($return->getOrder());
    }

    private function action(string $key, CustomerReturn $return, string $route, string $locale, ?string $dialog = null, ?ReturnState $state = null): SectionAction
    {
        return new SectionAction('return_' . $key, $this->trans($key, $locale), $route, [
            'id' => $return->getId(),
            ...($state === null ? [] : [
                'state' => $state->value,
            ]),
        ], dialog: $dialog);
    }

    private function trans(string $key, string $locale): string
    {
        return $this->translator->trans(self::KEY . $key, [], 'admin', $locale);
    }
}
