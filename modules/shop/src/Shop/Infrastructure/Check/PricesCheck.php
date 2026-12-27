<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Check;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Psr\Clock\ClockInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Price\Prices;

/**
 * Active products nobody can order, because neither they nor one of their variants has a price.
 *
 * @internal
 */
final readonly class PricesCheck implements SetupCheckInterface
{
    private const string LABEL = 'Shop prices';

    private const string WITHOUT_PRICE = <<<'SQL'
        SELECT COUNT(*) FROM hive_catalog_products product WHERE product.enabled = 1 AND NOT EXISTS (
            SELECT 1 FROM hive_shop_prices price
            WHERE price.product_id = product.id AND price.currency = :currency AND price.starts_at <= :now AND price.amount_cents IS NOT NULL
            AND NOT EXISTS (
                SELECT 1 FROM hive_shop_prices later
                WHERE later.product_id = price.product_id AND later.item_id = price.item_id AND later.currency = price.currency AND later.starts_at <= :now
                AND (later.starts_at > price.starts_at OR (later.starts_at = price.starts_at AND later.id > price.id))
            )
        )
        SQL;

    public function __construct(
        private Connection $connection,
        private Prices $prices,
        private ClockInterface $clock,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $count = (int) $this->connection->fetchOne(self::WITHOUT_PRICE, [
            'currency' => $this->prices->currency->code,
            'now' => $this->clock->now(),
        ], [
            'now' => Types::DATETIME_IMMUTABLE,
        ]);

        return [$count === 0
            ? CheckResult::ok(self::LABEL, 'Every active product has a price.')
            : CheckResult::warning(self::LABEL, \sprintf('%d active products have no price in %s: visitors see them and cannot order them.', $count, $this->prices->currency->code))];
    }
}
