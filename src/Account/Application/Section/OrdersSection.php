<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Crm\Application\Linking\ContactSubmissionsInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceLink;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceLinksInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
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
final readonly class OrdersSection implements AccountSectionInterface
{
    private const int LATEST = 50;

    public function __construct(
        private ContactSubmissionsInterface $sent,
        private OrderPayLink $payLink,
        private ?OrdersOfSubmissionsInterface $orders = null,
        private ?InvoiceLinksInterface $invoices = null,
        private ?DeliveriesInterface $deliveries = null,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return 'account.orders';
    }

    #[\Override]
    public function position(): int
    {
        return 100;
    }

    #[\Override]
    public function template(): string
    {
        return '@YiggleHive/account/_orders.html.twig';
    }

    #[\Override]
    public function view(Customer $customer, string $locale): ?array
    {
        if ($this->orders === null) {
            return null;
        }
        $submissions = $this->sent->latestOf($customer->contactIds, true, self::LATEST);
        $uuids = array_map(static fn (SubmissionInterface $submission): string => $submission->getUuid(), $submissions);
        $orders = $this->orders->ordersOf($uuids);
        $invoices = $this->invoices?->ofSubmissions($uuids) ?? [];
        $deliveries = $this->deliveries?->ofSubmissions($uuids) ?? [];

        return [
            'orders' => array_values(array_map(fn (string $uuid): array => $this->row($orders[$uuid], $invoices[$uuid] ?? [], $deliveries[$uuid] ?? null), array_values(array_intersect($uuids, array_keys($orders))))),
        ];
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
            'reference' => $submission->getReference(),
            'placedAt' => $order->getPlacedAt(),
            'items' => self::items($order),
            'total' => $order->getTotal(),
            'state' => $order->getState()->value,
            'payUrl' => $this->payLink->of($order),
            'delivery' => $delivery?->state->value,
            'trackingUrl' => $delivery?->trackingUrl,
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

        return array_values(array_map(static fn (OrderLineInterface $line): string => $line->getItemTitle() ?? $line->getDescription() ?? $line->getLabel(), $goods === [] ? $lines : self::oncePerProduct($goods)));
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
