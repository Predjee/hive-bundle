<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\ItemField;
use Yiggle\Hive\Catalog\Application\Admin\ItemFieldsInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;

/**
 * A slice that is not the shop: a shelf per product or variant, kept in memory.
 */
final class TestItemFields implements ItemFieldsInterface
{
    /**
     * @var array<string, string>
     */
    public static array $shelves = [];

    #[\Override]
    public static function key(): string
    {
        return 'test_item_fields';
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('testShelf', 'yiggle_hive.catalog.product.name');
    }

    #[\Override]
    public function fields(): array
    {
        return [new ItemField('testShelf', 'yiggle_hive.catalog.product.name', 'shelf')];
    }

    #[\Override]
    public function read(string $productId, array $itemIds, string $locale): array
    {
        return array_map(static fn (string $shelf): array => [
            'testShelf' => $shelf,
        ], array_intersect_key(self::$shelves, array_flip($itemIds)));
    }

    #[\Override]
    public function write(string $productId, string $itemId, array $data, string $locale): void
    {
        if (! \array_key_exists('testShelf', $data)) {
            return;
        }
        if ($data['testShelf'] === 'nowhere') {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.unknown_language');
        }
        unset(self::$shelves[$itemId]);
        if (\is_string($data['testShelf'])) {
            self::$shelves[$itemId] = $data['testShelf'];
        }
    }
}
