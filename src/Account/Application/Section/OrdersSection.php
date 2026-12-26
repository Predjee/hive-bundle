<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceLinkGeneratorInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;

/**
 * What somebody ordered, from the checkout and from forms with prices.
 *
 * @internal
 */
final readonly class OrdersSection implements AccountSectionInterface
{
    private const int LATEST = 50;

    public function __construct(
        private ContactLinkRepositoryInterface $links,
        private OrderPayLink $payLink,
        private ?OrdersOfSubmissionsInterface $orders = null,
        private ?InvoiceRepositoryInterface $invoices = null,
        private ?InvoiceLinkGeneratorInterface $invoiceLinks = null,
        private ?FulfilmentRepositoryInterface $fulfilments = null,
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
        $submissions = $this->links->submissionsOf($customer->contactIds, true, [], 1, self::LATEST);
        $uuids = array_map(static fn (\Yiggle\Hive\Submission\Domain\Model\Submission $submission): string => $submission->getUuid(), $submissions);
        $orders = $this->orders->ordersOf($uuids);
        $invoices = $this->invoices?->forSubmissions($uuids) ?? [];
        $fulfilments = $this->fulfilments?->ofSubmissions($uuids) ?? [];

        return [
            'orders' => array_values(array_map(fn (string $uuid): array => $this->row($orders[$uuid], $invoices[$uuid] ?? [], $fulfilments[$uuid] ?? null), array_values(array_intersect($uuids, array_keys($orders))))),
        ];
    }

    /**
     * @param list<InvoiceInterface> $invoices
     *
     * @return array<string, mixed>
     */
    private function row(OrderInterface $order, array $invoices, ?Fulfilment $fulfilment): array
    {
        $submission = $order->getSubmission();

        return [
            'reference' => $submission->getReference(),
            'placedAt' => $order->getPlacedAt(),
            'items' => self::items($order),
            'total' => $order->getTotal(),
            'state' => $order->getState()->value,
            'payUrl' => $this->payLink->of($order),
            'delivery' => $fulfilment === null ? null : $fulfilment->getState()->value,
            'trackingUrl' => $fulfilment?->getTrackingUrl(),
            'invoices' => array_values(array_filter(array_map(fn (InvoiceInterface $invoice): array => [
                'number' => $invoice->getNumber(),
                'url' => $this->invoiceLinks?->generate($invoice),
            ], $invoices), static fn (array $invoice): bool => $invoice['url'] !== null)),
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

        return array_values(array_map(static fn (OrderLineInterface $line): string => $line->getItemTitle() ?? $line->getDescription() ?? $line->getLabel(), $goods === [] ? $lines : $goods));
    }
}
