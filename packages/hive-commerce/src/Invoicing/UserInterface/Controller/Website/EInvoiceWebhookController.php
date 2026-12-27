<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Controller\Website;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\EInvoiceStatusUpdates;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolChannel;

/**
 * The Peppol access point posts here how far an e-invoice got. Only a request it signed counts; anything else is
 * refused without saying why.
 *
 * @internal
 */
#[AsController]
final readonly class EInvoiceWebhookController
{
    public function __construct(
        private PeppolChannel $peppol,
        private EInvoiceStatusUpdates $updates,
        private LoggerInterface $logger,
    ) {
    }

    #[Route('/_hive/e-invoice/webhook', name: 'hive_e_invoice_webhook', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $headers = array_map(static fn (array $values): string => (string) ($values[0] ?? ''), $request->headers->all());
        $update = $this->peppol->webhook($request->getContent(), $headers);
        if ($update === null) {
            $this->logger->notice('E-invoice webhook: not signed by the access point, or not about a delivery');

            return new Response('', Response::HTTP_FORBIDDEN);
        }
        if (! $this->updates->apply(PeppolChannel::ALIAS, $update)) {
            $this->logger->notice('E-invoice webhook: no delivery for message {id}', [
                'id' => $update->messageId,
            ]);
        }

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
