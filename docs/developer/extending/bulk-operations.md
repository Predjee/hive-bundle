# Bulk operations

> **Who is this for:** developers adding a change editors can make to many products at once.
> **What you will know:** how to write and register a bulk operation, and what the catalogue does around it.

*Products › Change products* offers every bulk operation. An editor picks one, fills in its fields, and the catalogue
applies it to the ticked products, or to every product the list's search and filters find. The work runs in the
background in batches; a product that refuses the change is listed with its reason and the others go on.

The catalogue ships seven, in this order: *Set a value* (any property, with the same field the product form has),
*Empty a value*, *Set stock*, *Add to stock*, *Take from stock*, *Categories* (add to or take out of) and *Activate or
deactivate*. A host adds its own as a PHP service.

| `@api` type | Role |
|-------------|------|
| `Catalog\Application\Bulk\BulkOperationInterface` | The operation: its key, label, fields and what it does to one product. |
| `Catalog\Application\Bulk\BulkFields` | Its part of the form: ordinary fields, a property choice, value fields. |
| `Catalog\Application\Bulk\BulkInput` | What the editor filled in. |
| `Catalog\Application\Bulk\ProductEditorInterface` | One product, changed only through the catalogue's rules. |
| `Catalog\Application\Bulk\BulkRefusal` | This product does not take the change, with an `admin` translation key. |

## 1. Write the operation

Marking products as a seasonal item through a yes/no property `seasonal`:

```php
// src/Catalog/MarkSeasonalOperation.php
<?php

declare(strict_types=1);

namespace App\Catalog;

use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\BulkRefusal;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;

final readonly class MarkSeasonalOperation implements BulkOperationInterface
{
    public static function key(): string
    {
        return 'mark_seasonal';
    }

    public function label(): string
    {
        return 'app.catalog.mark_seasonal';
    }

    public function fields(BulkFields $fields): void
    {
        $fields->fields()->switch('mark_seasonal_on', 'app.catalog.seasonal');
    }

    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        if (! $product->has('seasonal')) {
            throw BulkRefusal::because('app.catalog.no_seasonal');
        }
        $product->setValue('seasonal', $input->bool('mark_seasonal_on'));
    }
}
```

With autoconfiguration the interface registers the service; keys are unique. An operation without a priority comes
after the catalogue's; `#[AsTaggedItem(priority: 55)]` on the class places it between them (the catalogue's run from
70 for *Set a value* down to 10 for *Activate or deactivate*). Start field names with the key, so they
never clash with another operation's: the form shows only the chosen operation's fields. Add the labels to
`translations/admin.en.yaml` and `admin.nl.yaml`.

## 2. What the catalogue does

- **Rules hold.** `ProductEditorInterface` changes a product through the same writers as the product form: a value
  is validated by its property type, a unique value is checked, an axis cannot be set in bulk, and the name cannot
  be emptied. A rule's refusal becomes the product's `BulkRefusal`.
- **Values per variant.** A property set per variant is set on every variant; one set on the product, on the
  product. Translated values are set in the list's language.
- **Batches.** The job works through 50 products per message, on the async transport the
  [installation](../../user/installation.md) routes the catalogue's background work to, so a big change never times
  out a request. Apply the same input twice and the result is the same: a retried batch
  does no harm.
- **After a change** completeness is recounted and the search index follows, as after a save in the form.
