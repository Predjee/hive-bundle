<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Picking;

use Yiggle\Hive\Picking\Application\Orders\Clues;
use Yiggle\Hive\Picking\Application\Orders\Destination;
use Yiggle\Hive\Picking\Application\Orders\GoodsToPick;
use Yiggle\Hive\Picking\Application\Orders\OrderToPick;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\WooCommerce;

/**
 * An order as WooCommerce writes it, as something to pick.
 *
 * @internal
 */
final readonly class ReadOrder
{
    /**
     * Of WooCommerce itself, in the old checkout and the one made of blocks.
     */
    private const array COLLECTED = ['local_pickup', 'pickup_location'];

    public function __construct(
        private WooCommerceClient $shop,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return OrderToPick|null null when nothing is left to send, or when it is an order Hive itself put there
     */
    public function order(array $row): ?OrderToPick
    {
        if (\in_array(WooCommerce::ORDER_FIELD, array_column(self::rows($row['meta_data'] ?? null), 'key'), true)) {
            return null;
        }
        $goods = $this->goods($row);
        $delivery = self::rows($row['shipping_lines'] ?? null)[0] ?? [];
        $to = self::address($row, 'shipping') ?? self::address($row, 'billing') ?? [];

        return $goods === [] ? null : new OrderToPick(
            (string) $row['id'],
            self::text($row['number'] ?? null) ?? (string) $row['id'],
            new \DateTimeImmutable(self::text($row['date_created_gmt'] ?? null) ?? 'now', new \DateTimeZone('UTC')),
            $goods,
            new Destination($to[0] ?? null, $to, self::text($delivery['method_title'] ?? null), isCollected: \in_array($delivery['method_id'] ?? null, self::COLLECTED, true)),
        );
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return list<GoodsToPick>
     */
    private function goods(array $row): array
    {
        $back = self::rows($row['refunds'] ?? null) === [] ? [] : $this->paidBack((int) $row['id']);
        $goods = [];
        foreach (self::rows($row['line_items'] ?? null) as $line) {
            $units = (int) $line['quantity'] - ($back[(int) $line['id']] ?? 0);
            if ($units > 0) {
                $goods[] = new GoodsToPick(
                    (string) $line['id'],
                    self::text($line['name'] ?? null) ?? '#' . $line['id'],
                    $units,
                    new Clues(
                        articleNumber: self::text($line['sku'] ?? null),
                        barcode: self::text($line['global_unique_id'] ?? null),
                        picture: \is_array($line['image'] ?? null) ? self::text($line['image']['src'] ?? null) : null,
                    ),
                    self::chosen($line),
                );
            }
        }

        return $goods;
    }

    /**
     * @return array<int, int> units by line
     */
    private function paidBack(int $orderId): array
    {
        $units = [];
        foreach ($this->shop->all('orders/' . $orderId . '/refunds') as $refund) {
            foreach (self::rows($refund['line_items'] ?? null) as $line) {
                $of = array_column(self::rows($line['meta_data'] ?? null), 'value', 'key')['_refunded_item_id'] ?? null;
                if (is_numeric($of)) {
                    $units[(int) $of] = ($units[(int) $of] ?? 0) + abs((int) $line['quantity']);
                }
            }
        }

        return $units;
    }

    /**
     * What the customer chose or typed. WooCommerce starts what is not meant to be read with an underscore, and an
     * attribute, which is in the name already, with `pa_`.
     *
     * @param array<string, mixed> $line
     */
    private static function chosen(array $line): ?string
    {
        $texts = [];
        foreach (self::rows($line['meta_data'] ?? null) as $meta) {
            $key = self::text($meta['key'] ?? null) ?? '_';
            $value = self::text($meta['display_value'] ?? null);
            if ($value !== null && ! str_starts_with($key, '_') && ! str_starts_with($key, 'pa_')) {
                $texts[] = strip_tags((self::text($meta['display_key'] ?? null) ?? $key) . ': ' . $value);
            }
        }

        return $texts === [] ? null : implode("\n", $texts);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return list<string>|null line by line, the name first
     */
    private static function address(array $row, string $which): ?array
    {
        $of = \is_array($row[$which] ?? null) ? $row[$which] : [];
        $text = static fn (string ...$keys): string => trim(implode(' ', array_map(static fn (string $key): string => self::text($of[$key] ?? null) ?? '', $keys)));
        $lines = array_values(array_filter([$text('company'), $text('first_name', 'last_name'), $text('address_1'), $text('address_2'), $text('postcode', 'city'), $text('state'), $text('country')], static fn (string $line): bool => $line !== ''));

        return $text('address_1') === '' && $which === 'shipping' || $lines === [] ? null : $lines;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function rows(mixed $rows): array
    {
        return \is_array($rows) ? array_values(array_filter($rows, is_array(...))) : [];
    }

    private static function text(mixed $value): ?string
    {
        return \is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }
}
