<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\AddressLines;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderProgress;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SectionAction;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionTimelineInterface;
use Yiggle\Hive\Submission\Application\Admin\TimelineEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * On top of an order: how and where the goods go, and the buttons for what comes next.
 *
 * @internal
 */
final readonly class FulfilmentDetailContributor implements SubmissionSectionsInterface, SubmissionTimelineInterface
{
    public const string DIALOG = 'order_delivery';

    private const string ROUTE = 'hive_shop_order_move';

    private const string PACKING_SLIP = 'hive_shop_packing_slip';

    private const string LABEL = 'yiggle_hive.shop.orders.';

    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private OrderRepositoryInterface $orders,
        private OrderedGoods $goods,
        private FormAccessInterface $access,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $fulfilment = $this->fulfilments->ofSubmission($submission->getUuid());
        $order = $fulfilment === null ? null : $this->orders->findBySubmission($submission);
        if ($fulfilment === null || $order === null || self::hasEnded($order, $fulfilment)) {
            return [];
        }
        $notice = SubmissionDetailSection::notice($this->tone($order, $fulfilment), $this->text($order, $fulfilment, $locale));
        if ($fulfilment->getTrackingUrl() !== null) {
            $notice = $notice->withLink($fulfilment->getTrackingUrl(), $this->trans('notice.follow', [], $locale));
        }
        if (! $this->access->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            return [$notice, ...$this->toPack($submission, $order, $locale)];
        }

        return [$notice->withActions(...array_map(fn (FulfilmentState $next): SectionAction => new SectionAction(
            'order_' . $next->value,
            $this->trans('action.' . $next->value, [], $locale),
            self::ROUTE,
            [
                'uuid' => $submission->getUuid(),
                'state' => $next->value,
            ],
            dialog: FulfilmentMailType::of($next) === null ? null : self::DIALOG,
        ), $fulfilment->getState()->next($fulfilment->getWay()))), ...$this->toPack($submission, $order, $locale)];
    }

    #[\Override]
    public function events(SubmissionInterface $submission): array
    {
        $fulfilment = $this->fulfilments->ofSubmission($submission->getUuid());
        $at = $fulfilment?->getChangedAt();

        return $fulfilment === null || $at === null || $fulfilment->getState() === FulfilmentState::Open ? [] : [new TimelineEvent('yiggle_hive.submission.timeline.order_' . $fulfilment->getState()->value, $at)];
    }

    /**
     * @return list<SubmissionDetailSection>
     */
    private function toPack(SubmissionInterface $submission, OrderInterface $order, string $locale): array
    {
        return [SubmissionDetailSection::goods(array_map(static fn (OrderLineInterface $line): array => [
            'quantity' => $line->getQuantity(),
            'label' => $line->getLabel(),
            'number' => $line->getArticleNumber(),
        ], $this->goods->linesOf($order))), SubmissionDetailSection::documents([[
            'label' => $this->trans('packing_slip', [], $locale),
            'href' => $this->urls->generate(self::PACKING_SLIP, [
                'uuid' => $submission->getUuid(),
            ]),
        ]])];
    }

    /**
     * Nothing has to be sent any more for an order that was cancelled or paid back before it went out.
     */
    private static function hasEnded(OrderInterface $order, Fulfilment $fulfilment): bool
    {
        return $fulfilment->getState() === FulfilmentState::Open && OrderProgress::hasEnded($order);
    }

    private function tone(OrderInterface $order, Fulfilment $fulfilment): NoticeTone
    {
        return $fulfilment->getState() === FulfilmentState::Open && $order->getState() === OrderState::Placed && $order->getTotal()->minor > 0 ? NoticeTone::Pending : NoticeTone::Info;
    }

    private function text(OrderInterface $order, Fulfilment $fulfilment, string $locale): string
    {
        $key = 'notice.' . ($fulfilment->getState() === FulfilmentState::Open ? $fulfilment->getWay()->value . ($fulfilment->getMethod() === null ? '_any' : '') : $fulfilment->getState()->value);
        $sentences = [
            $this->trans($key, [
                '%method%' => (string) $fulfilment->getMethod(),
                '%address%' => implode(', ', AddressLines::of($order, $locale)),
                '%date%' => (string) \IntlDateFormatter::formatObject($fulfilment->getChangedAt() ?? $order->getPlacedAt(), [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], $locale),
            ], $locale),
            $this->tone($order, $fulfilment) === NoticeTone::Pending ? $this->trans('notice.unpaid', [], $locale) : null,
        ];

        return implode(' ', array_filter($sentences));
    }

    /**
     * @param array<string, string> $parameters
     */
    private function trans(string $key, array $parameters, string $locale): string
    {
        return $this->translator->trans(self::LABEL . $key, $parameters, 'admin', $locale);
    }
}
