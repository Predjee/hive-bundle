<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrders;
use Yiggle\Hive\Ordering\Domain\Model\OrderHandover;
use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SectionAction;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailContributorInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Where else an order is known, and what to do when it did not arrive there.
 *
 * @internal
 */
final readonly class HandoverDetailContributor implements SubmissionDetailContributorInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private OrderHandoverRepositoryInterface $handovers,
        private ConnectedOrders $systems,
        private FormAccessInterface $access,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $order = $this->orders->findBySubmission($submission);
        if ($order === null) {
            return [];
        }

        return array_values(array_filter(array_map(fn (OrderHandover $handover): ?SubmissionDetailSection => $this->section($handover, $submission, $locale), $this->handovers->ofOrder($order->getId()))));
    }

    #[\Override]
    public function actionRoutes(): array
    {
        return [OrderingAdminKeys::HANDOVER_ROUTE];
    }

    #[\Override]
    public function timeline(SubmissionInterface $submission): array
    {
        return [];
    }

    private function section(OrderHandover $handover, SubmissionInterface $submission, string $locale): ?SubmissionDetailSection
    {
        $connected = $this->systems->find($handover->getSystem()) !== null;

        return match (true) {
            $connected && $handover->isStuck() => $this->stuck($handover, $submission, $locale),
            $connected && $handover->isBehind() => SubmissionDetailSection::notice(NoticeTone::Pending, $this->trans('on_its_way', $handover, $locale)),
            $handover->getReference() !== null => $this->known($handover, $locale),
            default => null,
        };
    }

    private function known(OrderHandover $handover, string $locale): SubmissionDetailSection
    {
        $notice = SubmissionDetailSection::notice(NoticeTone::Info, $this->trans('known', $handover, $locale));

        return $handover->getUrl() === null ? $notice : $notice->withLink($handover->getUrl(), $this->trans('open', $handover, $locale));
    }

    private function stuck(OrderHandover $handover, SubmissionInterface $submission, string $locale): SubmissionDetailSection
    {
        $notice = SubmissionDetailSection::notice(NoticeTone::Problem, $this->trans($handover->getProblem() === null ? 'no_answer' : 'refused', $handover, $locale));
        if (! $this->access->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            return $notice;
        }

        return $notice->withActions(new SectionAction('hand_over_' . $handover->getSystem(), $this->trans('try_again', $handover, $locale), OrderingAdminKeys::HANDOVER_ROUTE, [
            'uuid' => $submission->getUuid(),
            'system' => $handover->getSystem(),
        ]));
    }

    private function trans(string $key, OrderHandover $handover, string $locale): string
    {
        return $this->translator->trans('yiggle_hive.commerce.handover.' . $key, [
            '%system%' => $this->systems->nameOf($handover->getSystem()),
            '%reference%' => (string) $handover->getReference(),
            '%reason%' => (string) $handover->getProblem(),
        ], 'admin', $locale);
    }
}
