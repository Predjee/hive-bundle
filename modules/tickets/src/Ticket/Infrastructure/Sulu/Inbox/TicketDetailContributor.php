<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * With a registration: how many tickets it has, and who came.
 *
 * @internal
 */
final readonly class TicketDetailContributor implements SubmissionSectionsInterface
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private TranslatorInterface $translator,
        private SecurityCheckerInterface $security,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $valid = array_filter($this->tickets->ofSubmission($submission->getUuid()), static fn (Ticket $ticket): bool => $ticket->getState() !== TicketState::Cancelled);
        if ($valid === []) {
            return [];
        }
        $section = SubmissionDetailSection::notice(NoticeTone::Info, $this->translator->trans('yiggle_hive.tickets.on_registration', [
            '%count%' => \count($valid),
            '%came%' => \count(array_filter($valid, static fn (Ticket $ticket): bool => $ticket->getEntries() !== [])),
        ], 'admin', $locale));

        return [$this->security->hasPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)
            ? $section->withLink(TicketAdminKeys::doorPath(array_values($valid)[0]->getOccasion()->getId()), $this->translator->trans('yiggle_hive.tickets.navigation', [], 'admin', $locale))
            : $section];
    }
}
