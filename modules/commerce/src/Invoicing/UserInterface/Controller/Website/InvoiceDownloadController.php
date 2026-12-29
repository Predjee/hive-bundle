<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Controller\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRendererInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Invoicing\UserInterface\Http\InvoiceResponse;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;

/**
 * A link that is changed, expired or names another order is not found, so nobody learns which invoices exist.
 *
 * @internal
 */
#[AsController]
final readonly class InvoiceDownloadController
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private InvoiceRendererInterface $renderer,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private UriSigner $uriSigner,
    ) {
    }

    #[Route('/_hive/{_locale}/invoice/{invoice}', name: 'hive_invoice', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    // In mails that were sent before.
    #[Route('/_hive/invoice/{invoice}', name: 'hive_invoice_before', methods: ['GET'])]
    public function __invoke(Request $request, string $invoice): Response
    {
        $found = $this->uriSigner->checkRequest($request) ? $this->invoices->find($invoice) : null;
        $order = $found?->getOrder();
        if ($found === null || $order === null || $order->getId() !== $request->query->getString('order')) {
            throw new NotFoundHttpException();
        }

        return InvoiceResponse::inline($this->renderer->render($found, $request->getLocale()));
    }
}
