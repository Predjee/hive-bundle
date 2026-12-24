<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceList;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceListCriteria;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceListView;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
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
    private const int DEFAULT_LIMIT = 20;

    private const int MAX_LIMIT = 100;

    public function __construct(
        private InvoiceList $invoices,
        private FormAccessInterface $formAccess,
    ) {
    }

    #[Route('/admin/api/hive/invoices', name: 'hive_invoices_list', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', self::DEFAULT_LIMIT)));
        $filter = $request->query->all('filter');
        $denied = $this->formAccess->deniedFormUuids(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $criteria = InvoiceListCriteria::fromQuery($filter, $request->query->getString('search'), $denied);
        $view = InvoiceListView::fromQuery($request->query->getString('chip'));
        $result = $this->invoices->page($criteria, $view, $page, $limit, $request->getLocale());

        return new JsonResponse([
            '_embedded' => [
                InvoicingAdminKeys::RESOURCE_KEY_INVOICES => $result['rows'],
            ],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / $limit)),
            'limit' => $limit,
            'counts' => $result['counts'],
            'forms' => $this->invoices->forms($denied),
        ]);
    }
}
