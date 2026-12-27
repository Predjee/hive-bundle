<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Webhook;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Client\WooCommerceRefusal;
use Yiggle\HiveWooCommerce\Feed\WooCommerceFeed;
use Yiggle\HiveWooCommerce\WooCommerce;

/**
 * WooCommerce says that something changed. What changed is asked back, so an old or a copied message does no harm.
 *
 * @internal
 */
#[AsController]
final readonly class WebhookController
{
    private const string DONE = 'completed';

    public function __construct(
        private WooCommerceClient $shop,
        private WooCommerceFeed $feed,
        private OrdersElsewhereInterface $orders,
        private OrderHandlingInterface $handling,
        private ClockInterface $clock,
        private ?string $webhookSecret,
    ) {
    }

    #[Route('/_hive/woocommerce', name: 'hive_woocommerce_webhook', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        if ($this->webhookSecret === null) {
            throw new NotFoundHttpException();
        }
        // Sent once without a signature when the webhook is saved.
        if (preg_match('/^webhook_id=\d+$/D', $request->getContent()) === 1) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }
        $signature = base64_encode(hash_hmac('sha256', $request->getContent(), $this->webhookSecret, true));
        if (! hash_equals($signature, (string) $request->headers->get('X-WC-Webhook-Signature'))) {
            throw new AccessDeniedHttpException();
        }
        $id = $request->getPayload()->getInt('id');
        try {
            match ($request->headers->get('X-WC-Webhook-Resource')) {
                'order' => $this->moveOrder($id),
                'product' => $this->readProduct($id),
                default => null,
            };
        } catch (WooCommerceRefusal) {
            // Gone there in the meantime. After five errors in a row WooCommerce stops sending messages.
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Completed in WooCommerce is sent in Hive, with the parcel's address when a tracking plugin stored one.
     */
    private function moveOrder(int $id): void
    {
        $orderId = $this->orders->orderIdOf(WooCommerce::NAME, (string) $id);
        $order = $orderId === null ? [] : $this->shop->get('orders/' . $id);
        if ($orderId === null || ($order['status'] ?? null) !== self::DONE) {
            return;
        }
        try {
            $this->handling->move($orderId, FulfilmentState::Sent, self::tracking($order));
        } catch (\DomainException) {
            // Nothing to send, or picked up: Hive's own editors handle those.
        }
    }

    private function readProduct(int $id): void
    {
        $before = $this->clock->now();
        /** @var array<string, mixed> $product */
        $product = $this->shop->get('products/' . $id);
        $this->feed->takeProduct($product, $before);
    }

    /**
     * As *WooCommerce Shipment Tracking* keeps it.
     *
     * @param array<mixed> $order
     */
    private static function tracking(array $order): ?string
    {
        foreach ((array) ($order['meta_data'] ?? []) as $field) {
            $link = ($field['key'] ?? null) === '_wc_shipment_tracking_items' ? $field['value'][0]['custom_tracking_link'] ?? null : null;
            if (\is_string($link) && preg_match('#^https?://#i', $link) === 1) {
                return $link;
            }
        }

        return null;
    }
}
