<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Returns\Application\CustomerOrders;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionTimelineInterface;
use Yiggle\Hive\Submission\Application\Admin\TimelineEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The returns of an order beside it, and what the editor can do with them.
 *
 * @internal
 */
final readonly class ReturnDetailContributor implements SubmissionSectionsInterface, SubmissionTimelineInterface
{
    public function __construct(
        private ReturnRepositoryInterface $returns,
        private ReturnNotices $notices,
        private CustomerOrders $orders,
        private FormAccessInterface $access,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $canEdit = $this->access->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT);
        $sections = [];
        $hasOpen = false;
        foreach ($this->returns->ofSubmission($submission->getUuid()) as $return) {
            $hasOpen = $hasOpen || $return->getState()->isOpen();
            array_push($sections, ...$this->notices->of($return, $canEdit, $locale));
        }
        $order = $canEdit && ! $hasOpen ? $this->orders->of($submission->getUuid()) : null;
        $offer = $order === null ? null : $this->notices->offer($order, $locale);

        return $offer === null ? $sections : [...$sections, $offer];
    }

    #[\Override]
    public function events(SubmissionInterface $submission): array
    {
        $events = [];
        foreach ($this->returns->ofSubmission($submission->getUuid()) as $return) {
            $events[] = self::event(ReturnState::Announced, $return->getAnnouncedAt());
            if ($return->getReceivedAt() !== null) {
                $events[] = self::event(ReturnState::Received, $return->getReceivedAt());
            }
            if (! $return->getState()->isOpen()) {
                $events[] = self::event($return->getState(), $return->getChangedAt());
            }
        }

        return $events;
    }

    private static function event(ReturnState $state, \DateTimeImmutable $at): TimelineEvent
    {
        return new TimelineEvent('yiggle_hive.returns.timeline.' . $state->value, $at);
    }
}
