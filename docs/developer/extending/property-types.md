# Property types

> **Who is this for:** developers adding a kind of property to the catalogue, or a kind of measurement.
> **What you will know:** how to write, register and translate a property type and a measurement family.

A property type is a service with a key. It decides how a value is stored, what an editor may enter, how the admin
shows it and how the website presents it. Everything is PHP; the catalogue derives search and filters from what the
type declares. The full contract is in [Property types](../catalog/attribute-types.md).

| `@api` type | Role |
|-------------|------|
| `Catalog\Domain\AttributeType\AsAttributeType` | Attribute that registers a type under its key; keys are unique. |
| `Catalog\Domain\AttributeType\AbstractAttributeType` | Base class with the defaults. |
| `Catalog\Domain\AttributeType\ValuePart` | A part of the value and its `StorageKind`. |
| `Catalog\Domain\AttributeType\StoredValue` | What one part holds. |
| `Catalog\Domain\AttributeType\AttributeValue` | A whole value: its stored parts. |
| `Catalog\Domain\AttributeType\InvalidAttributeInput` | A refusal, with an `admin` translation key. |
| `Catalog\Domain\Measurement\AsMeasurementFamily` | Attribute that registers a measurement family. |
| `Catalog\Domain\Measurement\MeasurementFamilyInterface` | Units that convert exactly into a base unit. |

## 1. Write the type

A width and a height, in whole centimetres:

```php
// src/Catalog/DimensionsType.php
<?php

declare(strict_types=1);

namespace App\Catalog;

use Yiggle\Hive\Catalog\Domain\AttributeType\AbstractAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;

#[AsAttributeType('dimensions')]
final class DimensionsType extends AbstractAttributeType
{
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::named('width', StorageKind::Integer), ValuePart::named('height', StorageKind::Integer)];
    }

    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        $input = \is_array($input) ? $input : [];
        foreach (['width', 'height'] as $part) {
            if (isset($input[$part]) && ! \is_int($input[$part])) {
                throw InvalidAttributeInput::because('app.catalog.whole_centimetres');
            }
        }

        return AttributeValue::parts([
            'width' => isset($input['width']) ? StoredValue::integer($input['width']) : null,
            'height' => isset($input['height']) ? StoredValue::integer($input['height']) : null,
        ]);
    }

    public function normalise(AttributeValue $value, AttributeSettings $settings): array
    {
        return [
            'width' => $value->first('width')?->asInteger(),
            'height' => $value->first('height')?->asInteger(),
        ];
    }

    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'parts' => [
                'width' => ['type' => 'number', 'title' => 'app.catalog.width'],
                'height' => ['type' => 'number', 'title' => 'app.catalog.height'],
            ],
        ];
    }

    public function labelKey(): string
    {
        return 'app.catalog.dimensions';
    }

    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $size = $this->normalise($value, $context->settings);

        return new PresentedValue(\sprintf('%d × %d cm', $size['width'], $size['height']), $size);
    }
}
```

With autoconfiguration the attribute registers it. A key the bundle or another type already uses fails the container
build.

## 2. Translate it

Add every key to `translations/admin.en.yaml` and `admin.nl.yaml` of your project: the editor word (`labelKey()`),
the titles of its settings and parts, and the refusals it throws.

The type then shows wherever an editor chooses a kind: on *Catalogue › Setup › Properties*, and when a product type
makes a property where it is chosen (*New property "…"*), after the catalogue's common kinds.

## 3. A measurement family

A family stores every value in its base unit; each unit is an exact whole number of base units.

```php
// src/Catalog/AreaFamily.php
<?php

declare(strict_types=1);

namespace App\Catalog;

use Yiggle\Hive\Catalog\Domain\Measurement\AsMeasurementFamily;
use Yiggle\Hive\Catalog\Domain\Measurement\MeasurementFamilyInterface;
use Yiggle\Hive\Catalog\Domain\Measurement\Unit;

#[AsMeasurementFamily('area')]
final readonly class AreaFamily implements MeasurementFamilyInterface
{
    public function labelKey(): string
    {
        return 'app.catalog.area';
    }

    public function units(): array
    {
        return [
            new Unit('cm2', 'cm²', 1),
            new Unit('m2', 'm²', 10_000),
        ];
    }
}
```

*Measurement* properties then offer *Area* as a kind of measurement, filterable like weight or length.

## A section on every product

A slice or a host adds a section to every product's page by implementing `Catalog\Application\Admin\ProductTabInterface`
(`@api`). It builds its form like any admin form (`build()` with an `AdminFormBuilder`), reads its fields with the
product (`read()`) and writes them in the same save as the product (`write()`), keyed by the product's id. `title()`
is the section's heading in the page's index. `read()` and `write()` are also used
to copy a product and to bring it back from the trash.

## Fields on every sellable item

A price, a shelf or a supplier's number belongs to what is sold: a product without variants, or each variant. Implement
`Catalog\Application\Admin\ItemFieldsInterface` (`@api`) to add such fields. They show on the product's page, in each
variant's details, and as a column of the variants' table when they are a text line or a number. A field with a
`column` is also a column of import and export files. The shop adds its prices this way.

```php
use Yiggle\Hive\Catalog\Application\Admin\ItemField;
use Yiggle\Hive\Catalog\Application\Admin\ItemFieldsInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;

final class ShelfFields implements ItemFieldsInterface
{
    public function __construct(private Shelves $shelves) {}

    public static function key(): string
    {
        return 'app_shelf';
    }

    public function build(AdminFormBuilder $form): void
    {
        $form->text('shelf', 'app.shelf');
    }

    public function fields(): array
    {
        return [new ItemField('shelf', 'app.shelf', column: 'shelf')];
    }

    public function read(string $productId, array $itemIds, string $locale): array
    {
        return array_map(static fn (string $shelf): array => ['shelf' => $shelf], $this->shelves->of($itemIds));
    }

    public function write(string $productId, string $itemId, array $data, string $locale): void
    {
        if (array_key_exists('shelf', $data)) {
            $this->shelves->put($itemId, $data['shelf']);
        }
    }
}
```

- An item is the id of a product or of a variant. A product with variants has the fields too: an empty field of a variant
  means the product's value, and your code reads it that way.
- `write()` runs in the transaction that saves the product. An emptied field is `null`; a field without a column in an
  imported file is not in `$data`. A file gives text, so accept `12,50` as well as a number.
- Throw a `CatalogRuleViolation` to refuse a value: the page shows it, an import lists it at the row.
- A product with variants comes with its own id as an item too. Remove your rows with the product: listen to `ProductRemovedEvent`, or give them a foreign key that cascades.

## A number to filter and sort on

What your slice keeps can also help visitors find products. Implement
`Catalog\Application\Search\CatalogNumberInterface` (`@api`): the number becomes a field of the search index, a filter
with boxes or a slider that a category page can offer, and two entries (low to high, high to low) in the list's order.
Without such a number the list has no order to choose.

```php
final class ShippingWeight implements CatalogNumberInterface
{
    public static function key(): string { return 'app_weight'; }
    public function label(string $locale): string { return $locale === 'nl' ? 'Gewicht (kg)' : 'Weight (kg)'; }
    public function decimals(): int { return 3; } // stored in grams, read in kilograms
    public function display(): FilterDisplay { return FilterDisplay::Slider; }
    public function of(string $productId, array $itemIds): array { return $this->weights->of($itemIds); }
}
```

- The key is in the page's address (`range[app_weight][min]`, `sort=-app_weight`) and goes before a property with the same
  code, so start it with your project's name.
- `of()` gets the product's id, or those of its active variants. A product is found by any of its numbers and sorted on
  the lowest.
- Build the index again once after adding or removing a number: `bin/console cmsig:seal:reindex --index=hive_catalog
  --drop`. Saving a product indexes it again; when a number changes by itself, dispatch
  `Catalog\Application\Product\Message\ProductsChanged` with the products' ids.

## Show it on the website

Implement `Catalog\Application\View\ProductDisplayInterface` (`@api`) to add HTML to the cards of a product list
(`cards()`, asked for the whole list at once so one query is enough), to a product's page (`page()`) and fields to its
schema.org offer (`offer()`). The shop shows its prices this way. The pages are cached for every visitor: never show what
belongs to one. A site that overrides the block `selling` of `catalog/product.html.twig` decides on its own.
