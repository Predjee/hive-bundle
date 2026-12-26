<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Order;

use Yiggle\Hive\Ordering\Application\Connection\OrderRefused;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingOrder;
use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\HiveWooCommerce\Client\WooCommerceRefusal;

/**
 * An order as WooCommerce wants it. WooCommerce works out VAT itself when its taxes are on, so it then gets amounts without; with taxes off
 * it gets what the customer paid.
 *
 * @internal
 */
final readonly class OrderPayload
{
    /**
     * A custom field of the order, so it is found again when an answer got lost.
     */
    public const string ID_FIELD = 'hive_order';

    public function __construct(
        private Articles $articles,
    ) {
    }

    /**
     * @return array<string, mixed>|null null when WooCommerce has nothing to do with the order
     *
     * @throws OrderRefused
     * @throws WooCommerceRefusal
     */
    public function of(OutgoingOrder $order, bool $withoutTax): ?array
    {
        $goods = [];
        $rest = [];
        $currency = Currency::of($order->order->getCurrency());
        foreach ($order->order->getLines() as $line) {
            $amount = $withoutTax ? self::withoutTax($line, $currency) : $currency->toDecimal($line->getGrossMinor());
            $article = $line->getArticleNumber();
            if ($article === null) {
                $rest[] = [
                    'name' => self::name($line),
                    'total' => $amount,
                ];
                continue;
            }
            $goods[] = ($this->articles->find($article) ?? throw new OrderRefused(\sprintf('WooCommerce has no product with SKU %s.', $article))) + [
                'quantity' => $line->getQuantity(),
                'subtotal' => $amount,
                'total' => $amount,
            ];
        }

        return $goods === [] ? null : [
            'status' => 'pending',
            'currency' => $currency->code,
            'payment_method' => 'hive',
            'payment_method_title' => 'Hive ' . $order->number(),
            'billing' => self::address($order->buyer->name, $order->buyer->street, $order->buyer->postalCode, $order->buyer->city, $order->buyer->country) + ($order->buyer->email === null ? [] : [
                'email' => $order->buyer->email,
            ]),
            'shipping' => self::delivery($order->deliverTo()),
            'line_items' => $goods,
            'fee_lines' => $rest,
            'meta_data' => [[
                'key' => self::ID_FIELD,
                'value' => $order->id(),
            ], [
                'key' => 'hive_number',
                'value' => $order->number(),
            ]],
        ];
    }

    /**
     * Not rounded to cents: WooCommerce adds the VAT again and then ends at what the customer paid.
     */
    private static function withoutTax(OrderLineInterface $line, Currency $currency): string
    {
        $rate = $line->getTaxDecision()?->ratePpm;
        if ($rate === null || $line->getTaxMinor() === 0) {
            return $currency->toDecimal($line->getNetMinor());
        }

        return \sprintf('%.6F', $line->getGrossMinor() / (1 + $rate / (100 * TaxDecision::PPM_PER_PERCENT)) / 10 ** $currency->fractionDigits);
    }

    private static function name(OrderLineInterface $line): string
    {
        return $line->getDescription() ?? $line->getLabel();
    }

    /**
     * @return array<string, string>
     */
    private static function delivery(DeliveryAddress $address): array
    {
        return self::address($address->name, $address->street, $address->postalCode, $address->city, $address->country);
    }

    /**
     * @return array<string, string>
     */
    private static function address(?string $name, ?string $street, ?string $postalCode, ?string $city, ?string $country): array
    {
        $names = explode(' ', trim((string) $name), 2);

        return [
            'first_name' => $names[0],
            'last_name' => $names[1] ?? '',
            'address_1' => (string) $street,
            'postcode' => (string) $postalCode,
            'city' => (string) $city,
            'country' => (string) $country,
        ];
    }
}
