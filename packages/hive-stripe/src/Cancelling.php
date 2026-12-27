<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Yiggle\HiveStripe\Client\StripeClient;

/**
 * Stripe keeps a payment open when the customer goes back, and does not say so. This ends it, so the site can offer to try again.
 *
 * @internal
 */
final readonly class Cancelling
{
    public const string ROUTE = 'hive_stripe_cancel';

    /**
     * As long as Stripe keeps a session open.
     */
    private const int SECONDS = 86_400;

    public function __construct(
        private StripeClient $stripe,
        private CacheInterface $cache,
        private UrlGeneratorInterface $urls,
        private UriSigner $signer,
    ) {
    }

    public function url(string $ticket, string $returnUrl): string
    {
        return $this->signer->sign($this->urls->generate(self::ROUTE, [
            'ticket' => $ticket,
            'to' => $returnUrl,
        ], UrlGeneratorInterface::ABSOLUTE_URL));
    }

    /**
     * Stripe names the session only after it was told where a customer goes back to.
     */
    public function remember(string $ticket, string $sessionId): void
    {
        $this->cache->get(self::key($ticket), static function (ItemInterface $item) use ($sessionId): string {
            $item->expiresAfter(self::SECONDS);

            return $sessionId;
        });
    }

    public function cancel(string $ticket): void
    {
        $sessionId = $this->cache->get(self::key($ticket), static function (ItemInterface $item, bool &$save): ?string {
            $save = false;

            return null;
        });
        if (! \is_string($sessionId)) {
            return;
        }
        $path = 'checkout/sessions/' . rawurlencode($sessionId);
        try {
            $this->stripe->post($path, [
                'metadata' => [
                    SessionStatus::CANCELLED => '1',
                ],
            ]);
            $this->stripe->post($path . '/expire');
        } catch (\RuntimeException) {
            // Paid or ended in the meantime: the page the customer returns to asks how it stands.
        }
    }

    private static function key(string $ticket): string
    {
        return 'hive_stripe.cancel.' . hash('xxh128', $ticket);
    }
}
