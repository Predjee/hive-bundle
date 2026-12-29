# Option sources

> **Who is this for:** developers who keep choices and prices outside the form, such as a shop catalogue.
> **What you will know:** how to offer those choices in a form, what the bundle checks and what editors see.

An option source gives a *Choice with price* field its options: value, label, unit price, tax category and the item
a choice reserves. Editors pick the source under *Options from* in the field's settings; the options then show the
source's list and cannot be changed in the form. The bundle never stores them, so the source stays the only place they
change. Conditions, the export, mails and the order summary see them like options an editor entered.

| `@api` type | Role |
|-------------|------|
| `Form\Application\OptionSource\OptionSourceInterface` | Implement it for your source. |
| `Form\Application\OptionSource\AsOptionSource` | Registers the class under a key: `#[AsOptionSource('workshops')]`. |
| `Form\Application\OptionSource\SourceOption` | One option: value, label, unit price in minor units, tax category, item reference, supply kind; `->soldOut()` shows it without letting anyone choose it, `->notOffered()` keeps only its label for earlier answers, `->withHint()` adds text such as the price where a visitor chooses, `->asSurcharge()` says that its price comes on top of what is bought, so a discount code can leave it out. |
| `Form\Application\OptionSource\FollowsAnswersInterface` | Add it to a list source whose options depend on earlier answers. |
| `Form\Application\OptionSource\OptionListsInterface` | Implement it instead for a source with many lists, such as one per category. |
| `Form\Application\OptionSource\KnownChoicesInterface` | Implement it for lists the site answers by itself, see [below](#what-the-site-knows-by-itself). |
| `Form\Application\OptionSource\OptionRequest` | For which language and form a list is read. |
| `Shared\Domain\Tax\TaxCategory` | The option's VAT category; `null` uses the field's VAT setting. |
| `Shared\Domain\Tax\SupplyKind` | What the option sells, which decides whose VAT applies abroad ([tax](tax.md)); `null` uses the field's, else admission. |

`bin/console make:hive-option-source` writes a skeleton.

```php
use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceInterface;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

#[AsOptionSource('workshops')]
final class WorkshopOptionSource implements OptionSourceInterface
{
    public function __construct(
        private readonly WorkshopCatalogue $catalogue,
    ) {
    }

    public function label(): string
    {
        return 'app.option_source.workshops';
    }

    public function options(): array
    {
        $options = [];
        foreach ($this->catalogue->upcoming() as $workshop) {
            $options[] = new SourceOption(
                value: $workshop->sku,
                label: $workshop->title,
                unitMinor: $workshop->priceMinor,
                taxCategory: TaxCategory::Reduced,
                itemReference: 'workshop:' . $workshop->sku,
            );
        }

        return $options;
    }
}
```

The class is autoconfigured. Two sources with the same key fail the container build. Put the label translation in the
`admin` domain, in every admin language you support. The *Options from* setting only appears once a source is
registered, also on a question in the rows of a group.

```mermaid
sequenceDiagram
    actor Editor
    actor Visitor
    participant Hive
    participant You as Your source
    Editor->>Hive: chooses your source under Options from
    Hive->>You: options(request)
    You-->>Hive: SourceOption per choice: label, price, tax, item
    Hive-->>Visitor: the choices, the sold out ones greyed
    Visitor->>Hive: sends the form
    Hive->>You: options(request), once more
    Hive->>Hive: still there? priced and reserved
```

## Many lists in one source

An `OptionListsInterface` offers every list as a choice of its own under *Options from*. A field stores the source's key
and the list's, as in `plants:trees`.

```php
#[AsOptionSource('plants')]
final class PlantLists implements OptionListsInterface
{
    public function lists(string $locale): array
    {
        return ['trees' => 'Trees', 'shrubs' => 'Shrubs'];
    }

    public function options(string $list, OptionRequest $request): array
    {
        return $this->options->in($list, $request->locale);
    }

    public function pricesIncludeTax(): ?bool
    {
        return true;
    }
}
```

- `OptionRequest::$locale` is the form's language; `$form` is null while a form is not saved yet.
- `pricesIncludeTax()` decides for every field that uses the source; `null` leaves it to the field.
- A source that also implements `FollowsAnswersInterface` gets the visitor's saved answers in `OptionRequest::$answers`,
  per step; `null` in the admin and in workers. Ask in a later step than the answers it reads.
- A field that has nothing to offer is left out of the form, also when it is required.
- With `true` or `false` from `pricesIncludeTax()`, a buyer who pays no VAT pays the price without yours, as in a shop.
- Say more than a name with `describedAs()`, `onDay()`, `withLeft()` and `startingAt()`: cards show the sentence and how few there are, a calendar needs the day. `onTop()` says that it goes with
  another option, such as a drink with a ticket.
- Return no options for a list that is gone. The form overview then warns, as `lists()` no longer has it.

The shop's own source, `shop_products`, works this way ([shop](../../user/shop.md)), and so do the `tickets`, `ticket_days` and `ticket_times` of an event
([tickets](../../user/tickets.md)).

## What the site knows by itself

A `KnownChoicesInterface` is an `OptionListsInterface` with one more method: `known()` says which options apply to the visitor of this
request. Editors choose the list in the field *What we already know* and use it in the rules of other questions. The bundle comes with
`shop_cart:products` and `customer:groups`; this adds how somebody found the shop:

```php
#[AsOptionSource('visit')]
final readonly class VisitChoices implements KnownChoicesInterface
{
    public function __construct(
        private RequestStack $requests,
    ) {
    }

    public function lists(string $locale): array
    {
        return ['campaign' => 'Campaign of this visit'];
    }

    public function options(string $list, OptionRequest $request): array
    {
        return [new SourceOption('spring', 'Spring sale'), new SourceOption('dealer', 'Dealer portal')];
    }

    public function known(string $list, OptionRequest $request): array
    {
        $campaign = $this->requests->getMainRequest()?->cookies->get('campaign');

        return $campaign === null ? [] : [$campaign];
    }

    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
```

- `known()` may return anything; values that are no option of the list are ignored, so a cookie cannot make up an answer.
- It is asked on every step, and the last answer counts for every rule. Keep it fast.
- It is only asked while the page is for one visitor: in the checkout, or once a form was sent a step. On a page kept in the cache for
  everybody nothing is known until then.
- The answer is stored with the submission, as rules are read again for mails and exports. It is left out of what the customer sees, but its
  value is in the source of the page: use ids or plain codes, and never keep a secret in one.

## What the bundle enforces

- **Checked options.** `SourceOption` refuses a negative price and an empty value, label or item reference, or one
  longer than 255 bytes or with control characters. A source that throws, returns anything but `SourceOption`s or
  offers a value twice offers nothing, and the bundle logs an error; the form then has no options to choose from.
- **Server-side prices.** The price, tax category and item come from the source when the answer is priced, never from
  the browser. An answer the source does not offer is refused.
- **Text only.** Labels are always shown as text: HTML in a label is escaped on the website, in mails and on invoices.
- **Never stored.** Saving a field with a source drops any options sent along; the field keeps the source key only.
- **Validity.** A field whose source is no longer registered offers no options, and the form overview warns about it.

## Prices, VAT and availability

- `unitMinor` is in the currency of the form that uses the source; a form in another currency charges the same number.
- The option's tax category comes before the field's *Tax rate* (`taxCategory`). Whether the price includes tax follows
  the field's *Prices are entered excluding tax* setting (`pricesExcludeTax`).
- A chosen option with an item reference reserves one unit of it, through the `AvailabilityInterface` that supports
  the reference (see [Availability and reservations](availability.md)). Without such an availability nothing is held.
  Use your own prefix: references starting with `form:` belong to the bundle.

## Pictures

`->withImage($url)` gives an option a picture, shown when the field has all its choices in view (*Presentation*). A list has no
room for it. The label has to say what it is: the picture has no text of its own.

## Rules for your implementation

- Values are stored with every submission and used in conditions: never change the value of an option once
  submissions or rules use it. Use a stable id such as a SKU.
- `options()` is called at most once per request (and again after a Messenger worker resets services). Keep it fast
  and free of side effects; cache a remote catalogue yourself.
- The key is stored in the field's settings. Use lowercase letters, digits and `_`, and do not rename it.
