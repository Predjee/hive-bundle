<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderAddress;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderProgress;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\SectionAction;
use Yiggle\Hive\Submission\Application\Admin\SectionActionTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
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

    public const string ADDRESS_DIALOG = 'order_address';

    private const string ROUTE = 'hive_shop_order_move';

    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private OrderRepositoryInterface $orders,
        private FulfilmentNotice $notice,
        private GoodsToPack $goods,
        private FormAccessInterface $access,
        private TranslatorInterface $translator,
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
        $notice = $this->notice->of($order, $fulfilment, $locale);
        $parcels = $this->notice->parcels($fulfilment, $locale);
        $sections = [...$parcels, ...$this->goods->sections($submission, $order, $locale)];
        if (! $this->access->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            return [$notice, ...$sections];
        }

        return [$notice->withActions(...$this->actions($submission, $fulfilment, $parcels !== [], $locale), ...$this->addressAction($order, $fulfilment, $locale)), ...$sections];
    }

    #[\Override]
    public function events(SubmissionInterface $submission): array
    {
        $fulfilment = $this->fulfilments->ofSubmission($submission->getUuid());
        $at = $fulfilment?->getChangedAt();

        return $fulfilment === null || $at === null || $fulfilment->getState() === FulfilmentState::Open ? [] : [new TimelineEvent('yiggle_hive.submission.timeline.order_' . $fulfilment->getState()->value, $at)];
    }

    /**
     * What the editor can do next; a parcel of an order that goes in parts can be taken back.
     *
     * @return list<SectionAction>
     */
    private function actions(SubmissionInterface $submission, Fulfilment $fulfilment, bool $inParts, string $locale): array
    {
        $state = $fulfilment->getState();
        $next = $inParts && $state === FulfilmentState::Open ? [...$state->next($fulfilment->getWay()), $state] : $state->next($fulfilment->getWay());

        return array_map(fn (int $place, FulfilmentState $to): SectionAction => new SectionAction(
            'order_' . $to->value,
            $this->translator->trans('yiggle_hive.shop.orders.action.' . ($to === $state ? 'take_back' : $to->value), [], 'admin', $locale),
            self::ROUTE,
            [
                'uuid' => $submission->getUuid(),
                'state' => $to->value,
            ],
            self::tone($state, $place),
            FulfilmentMailType::of($to) === null ? null : self::DIALOG,
        ), array_keys($next), $next);
    }

    /**
     * @return list<SectionAction>
     */
    private function addressAction(OrderInterface $order, Fulfilment $fulfilment, string $locale): array
    {
        return OrderAddress::canChange($order, $fulfilment) ? [new SectionAction(
            'order_address',
            $this->translator->trans('yiggle_hive.shop.orders.action.address', [], 'admin', $locale),
            'hive_shop_order_address_change',
            [
                'uuid' => $order->getSubmission()->getUuid(),
            ],
            dialog: self::ADDRESS_DIALOG,
        )] : [];
    }

    private static function tone(FulfilmentState $state, int $place): SectionActionTone
    {
        return $place === 0 && $state === FulfilmentState::Open ? SectionActionTone::Primary : SectionActionTone::Default;
    }

    /**
     * Nothing has to be sent any more for an order that was cancelled or paid back before it went out.
     */
    private static function hasEnded(OrderInterface $order, Fulfilment $fulfilment): bool
    {
        return $fulfilment->getState() === FulfilmentState::Open && OrderProgress::hasEnded($order);
    }
}
