<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\UserInterface\Http\ExportDownloadInterface;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketTermsRepositoryInterface;

/**
 * Who came on how many days, such as for the medals.
 *
 * @internal
 */
#[AsController]
final readonly class TicketExportAdminController
{
    private const string LABEL = 'yiggle_hive.tickets.export.';

    public function __construct(
        private TicketTermsRepositoryInterface $terms,
        private TicketRepositoryInterface $tickets,
        private ExportDownloadInterface $download,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route('/admin/api/hive/tickets/{form}/export', name: 'hive_ticket_export', methods: ['GET'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $form, Request $request): Response
    {
        $terms = $this->terms->ofForm($form) ?? throw new TicketNotFound();
        $locale = $request->getLocale();
        $headers = array_map(fn (string $column): string => $this->translator->trans(self::LABEL . $column, [], 'admin', $locale), ['name', 'kind', 'reference', 'state', 'days', 'first', 'last']);

        return $this->download->send('tickets', $terms->getForm()->getTitle(), $form, $headers, $this->rows($this->tickets->ofForm($form), $locale));
    }

    /**
     * @param list<Ticket> $tickets
     *
     * @return \Generator<int, list<string|int|\DateTimeInterface|null>>
     */
    private function rows(array $tickets, string $locale): \Generator
    {
        foreach ($tickets as $ticket) {
            $entries = $ticket->getEntries();
            yield [
                $ticket->getHolder(),
                $ticket->getKind(),
                $ticket->getSubmission()->getReference(),
                $this->translator->trans('yiggle_hive.tickets.state.' . $ticket->getState()->value, [], 'admin', $locale),
                $ticket->days(),
                array_first($entries)?->getAt(),
                array_last($entries)?->getAt(),
            ];
        }
    }
}
