<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\ProductTabInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;

/**
 * As the Shop's selling tab will: one field, kept per product.
 */
final class TestProductTab implements ProductTabInterface
{
    /**
     * @var array<string, string>
     */
    public static array $prices = [];

    #[\Override]
    public static function key(): string
    {
        return 'test_selling';
    }

    #[\Override]
    public function title(): string
    {
        return 'yiggle_hive.catalog.product.products';
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('testPrice', 'yiggle_hive.catalog.product.name');
    }

    #[\Override]
    public function read(string $productId, string $locale): array
    {
        return [
            'testPrice' => self::$prices[$productId] ?? null,
        ];
    }

    #[\Override]
    public function write(string $productId, array $data, string $locale): void
    {
        if (\is_string($data['testPrice'] ?? null)) {
            self::$prices[$productId] = $data['testPrice'];
        }
    }
}
