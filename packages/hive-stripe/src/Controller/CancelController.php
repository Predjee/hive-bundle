<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe\Controller;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\HiveStripe\Cancelling;

/**
 * The customer goes back from the page of Stripe without paying.
 *
 * @internal
 */
#[AsController]
final readonly class CancelController
{
    public function __construct(
        private Cancelling $cancelling,
        private UriSigner $signer,
    ) {
    }

    #[Route('/_hive/stripe/cancel/{ticket}', name: Cancelling::ROUTE, requirements: [
        'ticket' => '[0-9a-f]{32}',
    ], methods: ['GET'])]
    public function __invoke(Request $request, string $ticket): RedirectResponse
    {
        if (! $this->signer->checkRequest($request)) {
            throw new NotFoundHttpException();
        }
        $this->cancelling->cancel($ticket);
        $response = new RedirectResponse($request->query->getString('to'));
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
