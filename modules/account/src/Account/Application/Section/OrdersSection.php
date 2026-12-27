<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Customer\OrderAftercareInterface;

/**
 * What somebody ordered: the latest on the first page, all of them on their own, and each with what they can still do with it.
 *
 * @internal
 */
final readonly class OrdersSection implements AccountPageInterface
{
    public const string SLUG = 'orders';

    private const int ON_FIRST_PAGE = 3;

    private const string LIST = '@YiggleHive/account/_orders.html.twig';

    public function __construct(
        private OrdersOfCustomer $orders,
        private TranslatorInterface $translator,
        private ?OrderAftercareInterface $aftercare = null,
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
    public function slug(): string
    {
        return self::SLUG;
    }

    #[\Override]
    public function title(string $locale): string
    {
        return $this->translator->trans('yiggle_hive.account.orders.title', [], 'yiggle_hive', $locale);
    }

    #[\Override]
    public function template(): string
    {
        return self::LIST;
    }

    #[\Override]
    public function view(Customer $customer, string $locale): ?array
    {
        $orders = $this->orders->latest($customer, self::ON_FIRST_PAGE + 1);

        return $orders === null ? null : [
            'orders' => \array_slice($orders, 0, self::ON_FIRST_PAGE),
            'hasMore' => \count($orders) > self::ON_FIRST_PAGE,
        ];
    }

    #[\Override]
    public function page(Customer $customer, string $locale, ?string $item): ?AccountPage
    {
        if ($item !== null) {
            return $this->order($customer, $locale, $item);
        }
        $orders = $this->orders->latest($customer, OrdersOfCustomer::LATEST);

        return $orders === null ? null : new AccountPage(self::LIST, [
            'orders' => $orders,
            'hasMore' => false,
        ]);
    }

    private function order(Customer $customer, string $locale, string $reference): ?AccountPage
    {
        $row = $this->orders->one($customer, $reference);
        $order = $row['order'] ?? null;

        return $row === null || ! $order instanceof OrderInterface ? null : new AccountPage('@YiggleHive/account/_order.html.twig', [
            'order' => $row,
            'lines' => $order->getLines(),
            'billing' => $order->getBilling(),
            'deliveryAddress' => $order->getDeliveryAddress(),
            'again' => $this->aftercare?->orderAgain($order, $locale),
            'withdrawalUrl' => $this->aftercare?->withdrawalUrl($order, $locale),
            'downloadsUrl' => $this->aftercare?->downloadsUrl($order, $locale),
            'reviewUrl' => $this->aftercare?->reviewUrl($order, $locale),
            'links' => $this->aftercare?->links($order, $locale) ?? [],
        ]);
    }
}
