<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Infrastructure\Sulu\Inbox;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Returns\Application\ReturnableGoods;
use Yiggle\Hive\Returns\Application\ReturnLabels;
use Yiggle\Hive\Returns\Application\ReturnPeriod;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;

/**
 * @internal
 */
final readonly class ReturnNotices
{
    public const string REGISTER_DIALOG = 'return_register';

    public const string RECEIVE_DIALOG = 'return_receive';

    public const string REFUND_DIALOG = 'return_refund';

    private const string KEY = 'yiggle_hive.returns.notice.';

    public function __construct(
        private ReturnLabels $labels,
        private ReturnableGoods $goods,
        private ReturnPeriod $period,
        private ReturnActions $actions,
        private TranslatorInterface $translator,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return non-empty-list<SubmissionDetailSection>
     */
    public function of(CustomerReturn $return, bool $canEdit, string $locale): array
    {
        $label = $return->getState() === ReturnState::Announced ? $this->labels->of($return) : null;
        $notice = SubmissionDetailSection::notice(match ($return->getState()) {
            ReturnState::Announced => NoticeTone::Pending,
            ReturnState::Received => NoticeTone::Problem,
            default => NoticeTone::Info,
        }, Joined::with(' ', [
            $this->trans($return->getState()->value, [
                '%number%' => $return->getNumber(),
                '%goods%' => implode(', ', $return->texts()),
                '%date%' => $this->clock->dateText($return->getChangedAt(), $locale),
            ], $locale),
            $return->getReason() === null ? null : $this->translator->trans('yiggle_hive.returns.reason.' . $return->getReason()->value, [], 'yiggle_hive', $locale) . '.',
            $return->getNote() === null ? null : $this->trans('note', [
                '%note%' => $return->getNote(),
            ], $locale),
        ]));
        if ($canEdit) {
            $notice = $notice->withActions(...$this->actions->of($return, $label === null && $this->labels->areMade(), $locale));
        }

        return $label === null ? [$notice] : [$notice, $this->actions->labelFile($return, $locale)];
    }

    /**
     * Null while the customer has nothing that can come back.
     */
    public function offer(OrderInterface $order, string $locale): ?SubmissionDetailSection
    {
        $lastDay = $this->period->lastDay($order);
        if ($lastDay === null || $this->goods->of($order) === []) {
            return null;
        }

        return SubmissionDetailSection::notice(NoticeTone::Info, $this->trans($this->period->isOpen($order) ? 'possible' : 'over', [
            '%date%' => SiteClock::dayText($lastDay, $locale),
        ], $locale))->withActions($this->actions->register($order->getSubmission()->getUuid(), $locale));
    }

    /**
     * @param array<string, string> $parameters
     */
    private function trans(string $key, array $parameters, string $locale): string
    {
        return $this->translator->trans(self::KEY . $key, $parameters, 'admin', $locale);
    }
}
