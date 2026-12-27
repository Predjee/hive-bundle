<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

/**
 * Sends an order with a label of the shipping service its delivery method uses, as *Mark as sent* does.
 *
 * @api
 *
 * @use-only
 */
interface LabelledParcelsInterface
{
    /**
     * @param list<string> $orderIds
     *
     * @return array<string, string> the name of the service by order; one that is sent without is left out
     */
    public function services(array $orderIds): array;

    /**
     * @param array<int, int>|null $units by the id of the order line, null for everything that is left
     *
     * @throws \DomainException when the service refuses it, or there is nothing to send. The message is an `admin` translation key
     */
    public function send(string $orderId, ?array $units = null, bool $restFollows = true, bool $tellCustomer = true): void;

    /**
     * The labels of the last parcel of these orders, to print.
     *
     * @param list<string> $orderIds
     */
    public function print(array $orderIds): ?PrintedLabels;
}
