# Property types

> **Who is this for:** developers implementing the catalogue or adding a kind of property in a host or another slice.
> **What you will know:** the contract of a property type, the types the bundle ships, and how values reach search.

A property type is a service with a key, built like a [field type](../extending/field-types.md): one class made of
parts, each an `@api` interface in `Catalog\Domain\AttributeType`, registered with `#[AsAttributeType('key')]`.
Keys are unique; a duplicate fails the container build (`UniqueTaggedKeysPass`). Everything a type decides is in PHP:
no form fragment, list XML or admin JavaScript per type ([ADR 023](../../adr/023-one-package-with-catalog-and-shop.md) §4,
[ADR 053](../../adr/053-catalog-model-after-sulu-product-bundle.md) §2).

## The contract

| `@api` type | Role |
|-------------|------|
| `AsAttributeType` | Attribute that registers the type, or another part, under its key. |
| `AttributeTypeInterface` | The sum of the definition, admin and website parts; what every type implements. |
| `AttributeTypeDefinitionInterface` | The rules: value parts, multiple values, settings, constraints, axis and uniqueness support, filter and sort. |
| `AdminAttributeTypeInterface` | The settings properties of the property form, the value field of the product form, its icon and its editor word. |
| `WebsiteAttributeTypeInterface` | The text and raw value a `ProductView` shows. |
| `AsksNumberInterface` | Optional: its values are whole numbers a visitor can pick one of in a [finder](../extending/finder.md), such as a year. |
| `AbstractAttributeType` | Base class with the defaults: one value, no settings or choices, not an axis, not unique, not filterable or sortable. |
| `ValuePart` | A part's name and its `StorageKind`. |
| `StorageKind` | Enum: `String`, `Text`, `Integer`, `Boolean`, `Date`, `DateTime`, `Option`, `Reference`, `Structured`; each maps to one column of the value table. |
| `AttributeValue` | A value as parts of `StoredValue`, the only thing a type reads or writes; it never sees a column. |
| `StoredValue` | What one row holds, made by `string()`, `text()`, `integer()`, `boolean()`, `date()`, `dateTime()`, `option()`, `reference()` or `structured()`. |
| `AttributeSettings` | The property's validated settings, read through typed getters. |
| `FilterKind` | Enum: `None`, `Choice` (facet), `Range`, `Fit` (what a product fits); decides how search indexes the value. |
| `InvalidAttributeInput` | Thrown for settings or a value the type refuses; its message is an `admin` translation key, and the admin answers it with the same 422 as every refused input. |
| `PresentationContext` | The settings, the locale and the labels of the options and references a value points to. |
| `PresentedValue` | The text a visitor reads and the raw value a template may use. |

### Definition

| Method | Returns | Used for |
|--------|---------|----------|
| `valueParts(AttributeSettings $settings)` | `non-empty-list<ValuePart>` | Which rows a value takes. A range returns `from` and `to`, both `Integer`. |
| `multiple(AttributeSettings $settings)` | `bool` | Several values in order (`position`), as for several choices or images. |
| `usesChoices()` | `bool` | Whether its values are choices an administrator defines on the property. |
| `normaliseSettings(array $input)` | `AttributeSettings` | Validates the settings an administrator entered; throws `InvalidAttributeInput`. |
| `denormalise(mixed $input, AttributeSettings $settings)` | `AttributeValue` | Turns the admin's input into stored parts; an empty input gives an empty value; throws `InvalidAttributeInput`. |
| `normalise(AttributeValue $value, AttributeSettings $settings)` | `mixed` | The value as the admin and the API read it. |
| `fixedSettings()` | `list<string>` | Settings keys that change what stored values mean (a scale, a measurement family); they cannot change once values exist. |
| `canBeAxis()` | `bool` | Whether a product type may make it a variant axis; only single choice and yes/no ship with `true`. |
| `canBeUnique()` | `bool` | Whether *No two products the same* is offered. |
| `filterKind(AttributeSettings $settings)` | `FilterKind` | Whether and how it can be filtered on. |
| `sortable()` | `bool` | Whether lists may sort on it. |

### Admin

| Method | Returns | Used for |
|--------|---------|----------|
| `settingsProperties()` | `list<array<string, mixed>>` | Sulu form properties of the type's settings on the property form, named after their settings key. |
| `valueProperty(AttributeSettings $settings)` | `array<string, mixed>` | The Sulu form property of the value on the product form; the catalogue sets name, title and required. A value of several parts returns `parts`, one property per part, shown side by side. Choices are filled in by the catalogue. |
| `labelKey()` | `string` | Translation key of the editor word in the *Kind of property* select (EN + NL, domain `admin`). |
| `icon()` | `string` | Sulu icon of the type in lists. |

### Website

| Method | Returns | Used for |
|--------|---------|----------|
| `present(AttributeValue $value, PresentationContext $context)` | `PresentedValue` | The display text (`12.5 kg`, `10–20 cm`, `Red`) and the raw value for Twig and the frontend contract. |

### Search

The bundle builds the search document from the storage kinds and `filterKind()`, so a host's type is searchable and
filterable without search code of its own:

- `Choice`: each value becomes a token `<code>:<value>` in the multi-valued, faceted field `attribute_values` (choices
  by option code, yes/no as `1` or `0`, strings as they are). A new property never changes the index schema.
- `Range`: a filterable property gets one of 16 search slots. Its `Integer` parts go into the multi-valued integer field
  `number_<slot>` to filter on, and the lowest of them into `sort_<slot>` to sort on. The schema has every slot from
  the start, so making a number filterable only indexes the products with its values again; a seventeenth filterable
  number is refused.
- `Fit`: a linked product becomes a token `<code>:<product id>` in the field `fits`, or `<code>:*` for a product that fits everything. Visitors
  filter on it with a [finder](../extending/finder.md).
- `Text` parts of translatable properties are searchable text in the locale's document.

`CatalogSearchInterface` (`@api`) searches the index with a `CatalogQuery`; the Shop will add price to the documents
when it needs it.

## Shipped types

Editor words are EN / NL. *Axis*: can be a variant axis. *Unique*: can be *No two products the same*.

| Key | Editor word | Parts and storage | Settings | Filter | Axis | Unique |
|-----|-------------|-------------------|----------|--------|------|--------|
| `text` | Text / Tekst | `String` | max length (≤ 255), pattern hint | `Choice` | | yes |
| `long_text` | Long text / Lange tekst | `Text` | max length | `None` | | |
| `rich_text` | Formatted text / Opgemaakte tekst | `Text`, sanitized with `symfony/html-sanitizer` | allowed formatting (headings, lists, links) | `None` | | |
| `whole_number` | Whole number / Geheel getal | `Integer` | min, max, suffix, plain | `Range` | | yes |
| `decimal` | Number with decimals / Getal met decimalen | `Integer` at scale | scale (1–6), min, max, suffix | `Range` | | |
| `range` | From – to / Van – tot | `from`, `to`: `Integer` at scale | scale, min, max, suffix, plain | `Range` | | |
| `measurement` | Measurement / Maat | `Integer` in the family's base unit | family, unit shown and entered, decimals shown | `Range` | | |
| `yes_no` | Yes or no / Ja of nee | `Boolean` | labels for yes and no | `Choice` | yes | |
| `date` | Date / Datum | `Date` | earliest, latest | `Range` | | |
| `choice` | One choice / Eén keuze | `Option` | the choices, display as list or swatches | `Choice` | yes | |
| `choices` | Several choices / Meerdere keuzes | `Option`, multiple | the choices, at most how many | `Choice` | | |
| `link` | Web address / Webadres | `String`, `https` or `http` only | | `None` | | |
| `media` | Images and files / Afbeeldingen en bestanden | `Reference` to Sulu media, multiple | images only or any file, at most how many | `None` | | |
| `product` | Linked products / Gekoppelde producten | `Reference` to product or variant, multiple | products, variants or both; product types allowed; whether a product without any fits everything | `Fit`, for products | | |
| `page` | Linked page / Gekoppelde pagina | `Reference` to a Sulu page | | `None` | | |

Relations such as accessories, cross-sell and spare parts are `product` properties
([ADR 053](../../adr/053-catalog-model-after-sulu-product-bundle.md) §6). `Structured` is a storage kind for a host's
type (a size table), not a shipped type.

## Measurements

`measurement` stores an integer in the base unit of its family; the property's unit only decides how editors enter
and visitors see it. Changing that unit changes no data.

| `@api` type | Role |
|-------------|------|
| `MeasurementFamilyInterface` | Its key, base unit and units, each with a symbol, a translation key and an exact integer factor to the base unit. |
| `AsMeasurementFamily` | Registers a family under its key; keys are unique, checked at build time. |
| `Unit` | A unit of a family: code, symbol, factor. |

| Family | Base unit | Units |
|--------|-----------|-------|
| `weight` | milligram | mg, g, kg |
| `length` | micrometre | mm, cm, m |
| `volume` | microlitre | ml, cl, l |

A host adds a family (area, duration, power) by implementing the interface; its values are filterable like the
shipped ones. Factors are integers, so a unit smaller than the base unit needs a family with a finer base unit.
