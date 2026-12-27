<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceList;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceListCriteria;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceListView;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * The invoices and credit notes of the invoice workspace, a page of the chosen view with the count of every view and
 * the forms to filter on. Needs the invoices permission; invoices of a form whose submissions the editor may not see
 * are left out.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class InvoiceListAdminController
{
    public function __construct(
        private InvoiceList $invoices,
        private FormAccessInterface $formAccess,
        private SiteClock $clock,
    ) {
    }

    #[Route('/admin/api/hive/invoices', name: 'hive_invoices_list', methods: ['GET'])]
    public function __invoke(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $denied = $this->formAccess->deniedFormUuids(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $criteria = InvoiceListCriteria::fromQuery($list->filter, (string) $list->search(), $denied, $this->clock);
        $view = InvoiceListView::fromQuery($list->chip);
        $result = $this->invoices->page($criteria, $view, $list->page(), $list->limit(), $request->getLocale());

        return ListAnswer::page(InvoicingAdminKeys::RESOURCE_KEY_INVOICES, $result['rows'], $result['total'], $list, [
            'counts' => $result['counts'],
            'forms' => $this->invoices->forms($denied),
        ]);
    }
}
