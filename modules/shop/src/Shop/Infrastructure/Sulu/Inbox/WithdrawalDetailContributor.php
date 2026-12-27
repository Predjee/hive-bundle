<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalFormKind;
use Yiggle\Hive\Shop\Domain\Model\Withdrawal;
use Yiggle\Hive\Shop\Domain\Repository\WithdrawalRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SectionAction;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionTimelineInterface;
use Yiggle\Hive\Submission\Application\Admin\TimelineEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * On an order: that the customer withdrew, in their words, until the editor settles it. On a withdrawal: whose order it
 * is about, or that no order matched. Above where the goods go, as it may stop them.
 *
 * @internal
 */
#[AsTaggedItem(priority: 10)]
final readonly class WithdrawalDetailContributor implements SubmissionSectionsInterface, SubmissionTimelineInterface
{
    private const string ROUTE = 'hive_shop_withdrawal_settle';

    private const string LABEL = 'yiggle_hive.shop.withdrawal.notice.';

    public function __construct(
        private WithdrawalRepositoryInterface $withdrawals,
        private OrderedGoods $goods,
        private FormAccessInterface $access,
        private TranslatorInterface $translator,
        private SiteClock $clock,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        if ($submission->getForm()->getKind() === WithdrawalFormKind::KEY) {
            return [$this->aboutOrder($submission, $locale)];
        }
        $open = array_values(array_filter($this->withdrawals->ofOrder($submission->getUuid()), static fn (Withdrawal $withdrawal): bool => $withdrawal->isOpen()));
        if ($open === []) {
            return [];
        }
        $notices = array_map(fn (Withdrawal $withdrawal): SubmissionDetailSection => $this->withdrew($withdrawal, $locale), $open);
        if ($this->access->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            $notices[] = array_pop($notices)->withActions(new SectionAction('settle_withdrawal', $this->trans('settle', [], $locale), self::ROUTE, [
                'uuid' => $submission->getUuid(),
            ]));
        }

        return $notices;
    }

    #[\Override]
    public function events(SubmissionInterface $submission): array
    {
        return array_map(static fn (Withdrawal $withdrawal): TimelineEvent => new TimelineEvent('yiggle_hive.submission.timeline.order_withdrawn', $withdrawal->getReceivedAt()), $this->withdrawals->ofOrder($submission->getUuid()));
    }

    private function aboutOrder(SubmissionInterface $submission, string $locale): SubmissionDetailSection
    {
        $order = $this->withdrawals->of($submission->getUuid())?->getOrder();

        return $order === null
            ? SubmissionDetailSection::notice(NoticeTone::Problem, $this->trans('no_order', [], $locale))
            : SubmissionDetailSection::notice(NoticeTone::Info, $this->trans('about', [
                '%reference%' => $order->getSubmission()->getReference(),
                '%name%' => (string) $order->getBilling()->name,
            ], $locale));
    }

    private function withdrew(Withdrawal $withdrawal, string $locale): SubmissionDetailSection
    {
        $excluded = $this->goods->excludedFromWithdrawal($withdrawal->getOrder());
        $words = self::words($withdrawal);
        $sentences = [
            $this->trans('withdrew', [
                '%date%' => $this->clock->dateText($withdrawal->getReceivedAt(), $locale),
            ], $locale),
            $words === '' ? null : $this->trans('words', [
                '%words%' => $words,
            ], $locale),
            $excluded === [] ? null : $this->trans('excluded', [
                '%products%' => implode(', ', $excluded),
            ], $locale),
        ];

        return SubmissionDetailSection::notice(NoticeTone::Problem, Joined::with(' ', $sentences));
    }

    /**
     * What they typed in the large text fields, such as which products it is about.
     */
    private static function words(Withdrawal $withdrawal): string
    {
        $words = [];
        $data = $withdrawal->getSubmission()->getData();
        foreach ($withdrawal->getSubmission()->answeredForm()->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $answer = $data[$step->getUuid()][$stepField->getField()->getName()] ?? null;
                if ($stepField->getField()->getType() === CoreFieldType::TEXTAREA && \is_string($answer) && trim($answer) !== '') {
                    $words[] = trim($answer);
                }
            }
        }

        return implode(' ', $words);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function trans(string $key, array $parameters, string $locale): string
    {
        return $this->translator->trans(self::LABEL . $key, $parameters, 'admin', $locale);
    }
}
