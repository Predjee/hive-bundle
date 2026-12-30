<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Crm\Application\Linking\ContactSubmissionsInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceLink;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceLinksInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Ordering\Application\Refund\RefundedUnitsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Shop\Application\Fulfilment\DeliveriesInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\Delivery;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What somebody ordered, from the checkout and from forms with prices.
 *
 * @internal
 */
final readonly class OrdersOfCustomer
{
    /**
     * Older ones are found by nobody here, so the list and the pages behind it hold the same.
     */
    public const int LATEST = 100;

    public function __construct(
        private ContactSubmissionsInterface $sent,
        private OrderPayLink $payLink,
        private ?OrdersOfSubmissionsInterface $orders = null,
        private ?InvoiceLinksInterface $invoices = null,
        private ?DeliveriesInterface $deliveries = null,
        private ?RefundedUnitsInterface $refunds = null,
    ) {
    }

    /**
     * @return list<array<string, mixed>>|null newest first; null when nothing can be ordered here
     */
    public function latest(Customer $customer, int $limit): ?array
    {
        return $this->orders === null ? null : $this->rows($this->sent->latestOf($customer->contactIds, true, $limit));
    }

    /**
     * @return array<string, mixed>|null the row, with the `order` itself
     */
    public function one(Customer $customer, string $reference): ?array
    {
        $submission = array_find($this->sent->latestOf($customer->contactIds, true, self::LATEST), static fn (SubmissionInterface $one): bool => $one->getReference() === $reference);

        return $submission === null ? null : $this->rows([$submission])[0] ?? null;
    }

    /**
     * @param list<SubmissionInterface> $submissions
     *
     * @return list<array<string, mixed>>
     */
    private function rows(array $submissions): array
    {
        $uuids = array_map(static fn (SubmissionInterface $submission): string => $submission->getUuid(), $submissions);
        $orders = $this->orders?->ordersOf($uuids) ?? [];
        $invoices = $this->invoices?->ofSubmissions($uuids) ?? [];
        $deliveries = $this->deliveries?->ofSubmissions($uuids) ?? [];

        return array_map(fn (string $uuid): array => $this->row($orders[$uuid], $invoices[$uuid] ?? [], $deliveries[$uuid] ?? null), array_values(array_intersect($uuids, array_keys($orders))));
    }

    /**
     * @param list<InvoiceLink> $invoices
     *
     * @return array<string, mixed>
     */
    private function row(OrderInterface $order, array $invoices, ?Delivery $delivery): array
    {
        $submission = $order->getSubmission();

        return [
            'order' => $order,
            'reference' => $submission->getReference(),
            'placedAt' => $order->getPlacedAt(),
            'items' => self::items($order),
            'total' => $order->getTotal(),
            'refunded' => $this->refunds?->amountOf($order),
            'state' => $order->getState()->value,
            'payUrl' => $this->payLink->of($order),
            'delivery' => $delivery?->state->value,
            'trackingUrl' => $delivery?->trackingUrl,
            'parcels' => $delivery->parcels ?? [],
            'invoices' => $invoices,
        ];
    }

    /**
     * What was bought by name, without delivery beside it.
     *
     * @return list<string>
     */
    private static function items(OrderInterface $order): array
    {
        $lines = array_filter($order->getLines(), static fn (OrderLineInterface $line): bool => $line->getKind() === OrderLineKind::Item);
        $goods = array_filter($lines, static fn (OrderLineInterface $line): bool => $line->getItemReference() !== null);

        return array_values($goods === [] ? array_unique(array_map(self::nameOf(...), $lines)) : array_map(self::nameOf(...), self::oncePerProduct($goods)));
    }

    /**
     * A field of a form has its question as label and says what was chosen in the description; from the cart the label is the product.
     * The title of a row, such as `# 1`, says nothing about what it is.
     */
    private static function nameOf(OrderLineInterface $line): string
    {
        if ($line->getSourceField() === null) {
            return $line->getLabel();
        }

        return ($line->getRow() === null ? $line->getItemTitle() : null) ?? ($line->getSourceOption() === null ? null : $line->getDescription()) ?? $line->getLabel();
    }

    /**
     * Units a promotion gave for less are on a line of their own.
     *
     * @param array<OrderLineInterface> $goods
     *
     * @return list<OrderLineInterface>
     */
    private static function oncePerProduct(array $goods): array
    {
        $products = [];
        foreach ($goods as $line) {
            $products[$line->getItemReference()] ??= $line;
        }

        return array_values($products);
    }
}
