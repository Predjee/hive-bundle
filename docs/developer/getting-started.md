# Getting started: your first extension

> **Who is this for:** a Symfony developer who wants to add something to Yiggle Hive for the first time.
> **What you will know:** how an extension is made, registered, named, tried and tested, in about fifteen minutes.

You extend Yiggle Hive from your own project, never by changing the bundle. Every extension follows the same three
rules:

1. **Build on `@api` types only.** They keep their signature within a minor version; anything `@internal` may change
   in any release.
2. **Register with an attribute or an interface.** `#[AsFieldType]`, `#[AsPaymentProvider]`, … or an autoconfigured
   interface; no service configuration needed.
3. **Name everything in both languages.** Editors see English or Dutch, so every label goes into
   `translations/admin.en.yaml` and `admin.nl.yaml`.

This page builds one extension end to end: a colour that visitors pick, such as for a glaze or a team shirt. The other extension points work
the same way; [Where next](#where-next) points to them.

## 1. Generate it

With `symfony/maker-bundle` installed (as a dev dependency):

```bash
bin/console make:hive-field-type Colour
```

This writes `src/HiveForm/FieldType/ColourFieldTypeHandler.php` (a text field to start from) and a unit test in
`tests/HiveForm/FieldType/`, and adds the type's name to `translations/admin.<language>.yaml` for every language the
Sulu admin is translated into (`sulu_core.translations`; without Sulu, `framework.enabled_locales`), or prints the lines to add when the file exists. Name other
languages with `--locale`, once per language: `--locale=de --locale=fr`. The attribute `#[AsFieldType]` registers it;
there is nothing else to wire.

## 2. Make it a colour

The class extends `AbstractFieldTypeHandler`, which has sensible defaults, so you only write what differs. Change what
the maker wrote into:

```php
// src/HiveForm/FieldType/ColourFieldTypeHandler.php
namespace App\HiveForm\FieldType;

use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;

#[AsFieldType(self::KEY)]
final class ColourFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface
{
    public const string KEY = 'colour';

    // The builder: one setting, and a place in the palette.
    public function getSuluProperties(): array
    {
        return FieldSetting::list(
            FieldSetting::textLine('help', 'app.hive.colour.help'),
        );
    }

    public function getAdminIcon(): string
    {
        return 'su-paint';
    }

    public function getAdminCategory(): string
    {
        return self::CATEGORY_CHOICE;
    }

    // The website: any form type of Symfony, with its options.
    public function getSymfonyType(): string
    {
        return ColorType::class;
    }

    public function buildSymfonyOptions(array $config): array
    {
        return [
            'html5' => true, // refuses what is no #rrggbb
            'help' => $config['help'] ?? null,
        ];
    }
}
```

That a required colour is filled in is checked on the server by the base class; you never rely on the browser alone.

## 3. Name it

The maker added the type's name. Add the setting's label next to it, in every file it wrote:

```yaml
# translations/admin.en.yaml
yiggle_hive:
    form:
        field:
            type:
                colour: 'Colour'
app:
    hive:
        colour:
            help: 'What visitors read below it'
```

```yaml
# translations/admin.nl.yaml
yiggle_hive:
    form:
        field:
            type:
                colour: 'Kleur'
app:
    hive:
        colour:
            help: 'Wat bezoekers eronder lezen'
```

## 4. Try it

```bash
bin/adminconsole cache:clear
bin/console debug:hive          # lists "colour" among the field types
```

Open a form's *Steps & fields* tab: *Add field* shows *Colour* under *Choices*. Add it, set the form *Online* and
fill it in on the website. The answer shows in the inbox, the export and the mails like any other, and a later field
can be shown only when a colour is filled in.

## 5. Test it

The generated test was written for the text field you replaced: keep its key and required cases, and test what is
your own instead of the placeholder:

```php
public function testWhatTheEditorWritesIsBelowIt(): void
{
    $options = (new ColourFieldTypeHandler())->buildSymfonyOptions(['help' => 'We mix it for you.']);

    self::assertSame('We mix it for you.', $options['help']);
}
```

```bash
vendor/bin/phpunit tests/HiveForm/FieldType
```

[Testing your extension](testing.md) shows how to test listeners, payment providers and the wiring.

## Where next

| You want to | Read |
|-------------|------|
| Give an answer a price | [Field types: a price](extending/field-types.md#a-price) |
| Change what visitors see, or add to it | [Frontend](extending/frontend.md) |
| Store your own data on a form, with a setting in the admin | [Own data](extending/own-data.md) |
| Do something when a submission is completed | [Events](extending/events.md) |
| Send answers to another system | [Webhook keys and export columns](extending/webhook-and-export-data.md) |
| Hold a submission until someone approves it | [Completion gates](extending/completion-gates.md) |
| Take payments through another provider | [Payment providers](extending/payment-providers.md) |
| See every extension point | [Extending](extending/README.md) |
