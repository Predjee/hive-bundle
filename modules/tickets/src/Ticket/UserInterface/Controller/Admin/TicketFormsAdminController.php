<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Model\TicketTerms;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketTermsRepositoryInterface;

/**
 * What there are tickets for, with how many came today.
 *
 * @internal
 */
#[AsController]
final readonly class TicketFormsAdminController
{
    public function __construct(
        private TicketTermsRepositoryInterface $terms,
        private TicketRepositoryInterface $tickets,
        private FormRepositoryInterface $forms,
        private EventDay $day,
        private SiteClock $clock,
    ) {
    }

    #[Route('/admin/api/hive/tickets', name: 'hive_ticket_forms', methods: ['GET'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(): JsonResponse
    {
        $counts = $this->tickets->counts($this->day->of($this->clock->now()));
        $terms = $this->terms->all();
        // Without those in the trash.
        $forms = array_map(static fn (FormInterface $form): string => $form->getUuid(), $this->forms->findByUuids(array_map(static fn (TicketTerms $terms): string => $terms->getForm()->getUuid(), $terms)));
        $shown = array_values(array_filter($terms, static fn (TicketTerms $terms): bool => \in_array($terms->getForm()->getUuid(), $forms, true)));
        usort($shown, static fn (TicketTerms $one, TicketTerms $other): int => strnatcasecmp($one->getForm()->getTitle(), $other->getForm()->getTitle()));

        return new JsonResponse([
            'forms' => array_map(static fn (TicketTerms $terms): array => [
                'id' => $terms->getForm()->getUuid(),
                'title' => $terms->getForm()->getTitle(),
                'rule' => $terms->getRule()->value,
                'from' => $terms->getValidFrom()?->format(\DATE_ATOM),
                'until' => $terms->getValidUntil()?->format(\DATE_ATOM),
                'made' => $counts[$terms->getForm()->getUuid()]['made'] ?? 0,
                'in' => $counts[$terms->getForm()->getUuid()]['in'] ?? 0,
            ], $shown),
        ]);
    }
}
