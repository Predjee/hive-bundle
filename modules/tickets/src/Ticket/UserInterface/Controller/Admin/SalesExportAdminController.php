<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Submission\UserInterface\Http\ExportDownloadInterface;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Repository\DoorSaleRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * What was sold at the door, to add up the cash box and for the bookkeeper.
 *
 * @internal
 */
#[AsController]
final readonly class SalesExportAdminController
{
    private const string LABEL = 'yiggle_hive.tickets.sales.';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private DoorSaleRepositoryInterface $sales,
        private ExportDownloadInterface $download,
        private TranslatorInterface $translator,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
    ) {
    }

    #[Route('/admin/api/hive/tickets/{id}/sales/export', name: 'hive_ticket_sales_export', methods: ['GET'], priority: 1)]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function __invoke(string $id, Request $request): Response
    {
        $occasion = $this->occasions->find($id) ?? throw new TicketNotFound();
        $locale = $request->getLocale();
        $text = fn (string $key): string => $this->translator->trans(self::LABEL . $key, [], 'admin', $locale);
        $currency = Currency::of($this->currency);

        return $this->download->send('sales', $occasion->getTitle(), $id, array_map($text, ['when', 'kind', 'tickets', 'amount', 'currency', 'paid_with', 'by', 'taken_back']), array_map(static fn (DoorSale $sale): array => [
            $sale->getSoldAt(),
            $sale->getKind()->getName(),
            $sale->getQuantity(),
            (float) $currency->toDecimal($sale->getAmountMinor()),
            $currency->code,
            $text($sale->getPaidWith()->value),
            $sale->getSoldBy(),
            $sale->getTakenBackAt(),
        ], $this->sales->ofOccasion($occasion)));
    }
}
