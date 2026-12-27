<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Payment\Application\PaymentNewsInterface;
use Yiggle\HiveStripe\Stripe;
use Yiggle\HiveStripe\Webhook\Sessions;
use Yiggle\HiveStripe\Webhook\Signature;

/**
 * Stripe says that something happened to a payment; what, is asked there.
 *
 * @internal
 */
#[AsController]
final readonly class WebhookController
{
    public function __construct(
        private Signature $signature,
        private Sessions $sessions,
        private PaymentNewsInterface $payments,
    ) {
    }

    #[Route('/_hive/stripe', name: 'hive_stripe_webhook', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        if (! $this->signature->isRight($request)) {
            throw new AccessDeniedHttpException();
        }
        $session = $this->sessions->in($request->toArray());
        if ($session !== null) {
            $this->payments->about(Stripe::ALIAS, $session);
        }

        // Also for a payment of another site on the same account.
        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
