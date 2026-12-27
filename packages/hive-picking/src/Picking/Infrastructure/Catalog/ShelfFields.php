<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\ItemField;
use Yiggle\Hive\Catalog\Application\Admin\ItemFieldsInterface;
use Yiggle\Hive\Picking\Application\Shelf\ShelfPlacesInterface;
use Yiggle\Hive\Picking\Domain\Model\ShelfPlace;
use Yiggle\Hive\Picking\Domain\Repository\ShelfPlaceRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;

/**
 * *Place on the shelf* on what is sold, unless something else keeps the places.
 *
 * @internal
 */
final readonly class ShelfFields implements ItemFieldsInterface
{
    public const string PLACE = 'shelfPlace';

    private const string LABEL = 'yiggle_hive.picking.shelf.';

    public function __construct(
        private ShelfPlaceRepositoryInterface $places,
        private ShelfPlacesInterface $shown,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'hive_picking_shelf';
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        if ($this->isKeptHere()) {
            $form->field(self::PLACE, 'text_line', self::LABEL . 'place')->help(self::LABEL . 'place_info')->colspan(6);
        }
    }

    #[\Override]
    public function fields(): array
    {
        return $this->isKeptHere() ? [new ItemField(self::PLACE, self::LABEL . 'place', 'shelf_place')] : [];
    }

    #[\Override]
    public function read(string $productId, array $itemIds, string $locale): array
    {
        return array_map(static fn (string $place): array => [
            self::PLACE => $place,
        ], $this->places->of($itemIds));
    }

    #[\Override]
    public function write(string $productId, string $itemId, array $data, string $locale): void
    {
        if ($this->isKeptHere() && \array_key_exists(self::PLACE, $data)) {
            $place = \is_scalar($data[self::PLACE]) ? trim((string) $data[self::PLACE]) : '';
            $this->places->put($productId, $itemId, mb_substr($place, 0, ShelfPlace::MAX_LENGTH));
        }
    }

    private function isKeptHere(): bool
    {
        return $this->shown instanceof ShelfPlaceRepositoryInterface;
    }
}
