<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Order;

use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrdersInterface;
use Yiggle\Hive\Ordering\Application\Connection\OrderRefused;
use Yiggle\Hive\Ordering\Application\Connection\OrderReply;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingOrder;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Client\WooCommerceRefusal;
use Yiggle\HiveWooCommerce\WooCommerce;

/**
 * Hive's orders in WooCommerce, which lowers its stock by them.
 *
 * @internal
 */
final readonly class WooCommerceOrders implements ConnectedOrdersInterface
{
    /**
     * VAT rounded per line here and per order there.
     */
    private const int ROUNDING_CENTS_PER_LINE = 1;

    public function __construct(
        private WooCommerceClient $shop,
        private OrderPayload $payload,
    ) {
    }

    #[\Override]
    public function name(): string
    {
        return WooCommerce::NAME;
    }

    #[\Override]
    public function tell(OutgoingOrder $order, ?string $reference): OrderReply
    {
        try {
            $known = $reference === null ? $this->find($order) : $this->shop->get('orders/' . $reference);
            $stored = $known === null ? $this->make($order) : $this->bringUpToDate($order, $known);
            if ($stored === null) {
                return OrderReply::notForUs();
            }
            $this->refund($order, $stored);
        } catch (WooCommerceRefusal $refusal) {
            throw new OrderRefused($refusal->getMessage(), $refusal);
        }
        $this->requireSameTotal($order, $stored);

        return OrderReply::taken((string) $stored['id'], $this->shop->orderUrl($stored['id']));
    }

    /**
     * An answer that got lost leaves an order without a reference. The API cannot search on our id, so those of this customer since the
     * order was placed are looked through.
     *
     * @return array<string, mixed>|null
     */
    private function find(OutgoingOrder $order): ?array
    {
        $since = $order->order->getPlacedAt()->modify('-1 day')->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s');
        foreach ($this->shop->all('orders', [
            'after' => $since,
            'status' => 'any',
        ] + ($order->buyer->email === null ? [] : [
            'search' => $order->buyer->email,
        ])) as $candidate) {
            if (\in_array($order->id(), array_column((array) ($candidate['meta_data'] ?? []), 'value', 'key'), true)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Made as pending first and then moved on, as WooCommerce lowers its stock at that step.
     *
     * @return array<string, mixed>|null
     */
    private function make(OutgoingOrder $order): ?array
    {
        $taxes = $this->shop->get('settings/general/woocommerce_calc_taxes');
        $payload = $this->payload->of($order, ($taxes['value'] ?? null) === 'yes');

        return $payload === null ? null : $this->bringUpToDate($order, $this->shop->post('orders', $payload));
    }

    /**
     * @param array<string, mixed> $known
     *
     * @return array<string, mixed>
     */
    private function bringUpToDate(OutgoingOrder $order, array $known): array
    {
        $isPaid = ($known['date_paid'] ?? null) !== null;
        $status = match ($order->state()) {
            OrderState::Placed => $known['status'] === 'pending' ? 'on-hold' : null,
            OrderState::Cancelled => 'cancelled',
            OrderState::ChargedBack => 'on-hold',
            default => null,
        };
        $isBought = \in_array($order->state(), [OrderState::Paid, OrderState::PartiallyRefunded, OrderState::Refunded], true);
        $change = [
            ...($status === null || $status === $known['status'] ? [] : [
                'status' => $status,
            ]),
            ...($isBought && ! $isPaid ? [
                'set_paid' => true,
            ] : []),
            ...$this->correctedAddresses($order, $known),
        ];

        return $change === [] ? $known : $this->shop->put('orders/' . $known['id'], $change);
    }

    /**
     * Only when an editor corrected them in Hive since, so an address that was changed there stays.
     *
     * @param array<string, mixed> $known
     *
     * @return array<string, mixed>
     */
    private function correctedAddresses(OutgoingOrder $order, array $known): array
    {
        $mark = $this->payload->addressesMark($order);
        $told = array_column((array) ($known['meta_data'] ?? []), 'value', 'key')[WooCommerce::ADDRESSES_FIELD] ?? null;

        return $told === $mark ? [] : $this->payload->addresses($order) + [
            'meta_data' => [[
                'key' => WooCommerce::ADDRESSES_FIELD,
                'value' => $mark,
            ]],
        ];
    }

    /**
     * Only what WooCommerce does not have yet. Hive paid the money back, so WooCommerce books it and pays nothing.
     *
     * @param array<string, mixed> $stored
     */
    private function refund(OutgoingOrder $order, array $stored): void
    {
        $currency = Currency::of($order->order->getCurrency());
        $booked = 0;
        foreach ((array) ($stored['refunds'] ?? []) as $refund) {
            $booked += abs($currency->toMinor(ltrim((string) $refund['total'], '-')));
        }
        $open = $order->refunded->minor - $booked;
        if ($open > 0) {
            $this->shop->post('orders/' . $stored['id'] . '/refunds', [
                'amount' => $currency->toDecimal($open),
                'reason' => 'Hive ' . $order->number(),
                'api_refund' => false,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $stored
     */
    private function requireSameTotal(OutgoingOrder $order, array $stored): void
    {
        $currency = Currency::of($order->order->getCurrency());
        $total = $order->order->getTotal()->minor;
        $there = $currency->toMinor($stored['total']);
        if (abs($there - $total) > self::ROUNDING_CENTS_PER_LINE * \count($order->order->getLines())) {
            throw new OrderRefused(\sprintf('WooCommerce makes this order %1$s %2$s, while the customer has %1$s %3$s. Check the tax rates in WooCommerce, correct order %4$s there and try again.', $currency->code, $currency->toDecimal($there), $currency->toDecimal($total), $stored['id']));
        }
    }
}
