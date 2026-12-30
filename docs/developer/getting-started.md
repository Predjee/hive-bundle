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

This page builds one extension end to end: the number of a member card, which knows when somebody mistypes it. The other extension points work
the same way; [Where next](#where-next) points to them.

## 1. Generate it

With `symfony/maker-bundle` installed (as a dev dependency):

```bash
bin/console make:hive-field-type MemberCard
```

This writes `src/HiveForm/FieldType/MemberCardFieldTypeHandler.php` (a text field to start from) and a unit test in
`tests/HiveForm/FieldType/`, and adds the type's name to `translations/admin.<language>.yaml` for every language the
Sulu admin is translated into (`sulu_core.translations`; without Sulu, `framework.enabled_locales`), or prints the lines to add when the file exists. Name other
languages with `--locale`, once per language: `--locale=de --locale=fr`. The attribute `#[AsFieldType]` registers it;
there is nothing else to wire.

## 2. Make it a member card

The class extends `AbstractFieldTypeHandler`, which has sensible defaults, so you only write what differs. Change what
the maker wrote into:

```php
// src/HiveForm/FieldType/MemberCardFieldTypeHandler.php
namespace App\HiveForm\FieldType;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Assert;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;

#[AsFieldType(self::KEY)]
final class MemberCardFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface
{
    public const string KEY = 'member_card';

    // The builder: one setting, and a place in the palette.
    public function getSuluProperties(): array
    {
        return FieldSetting::list(
            FieldSetting::textLine('help', 'app.hive.member_card.help'),
        );
    }

    public function getAdminIcon(): string
    {
        return 'su-user';
    }

    public function getAdminCategory(): string
    {
        return self::CATEGORY_BASIC;
    }

    // The website: any form type of Symfony, with its options, and any constraint. The last digit proves the others.
    public function getSymfonyType(): string
    {
        return TextType::class;
    }

    public function getConstraints(array $config): array
    {
        return [
            ...parent::getConstraints($config),
            new Assert\Luhn(message: 'This is not the number of a card. Did you type it right?'),
        ];
    }

    public function buildSymfonyOptions(array $config): array
    {
        return [
            'attr' => ['inputmode' => 'numeric'],
            'help' => $config['help'] ?? null,
        ];
    }

    protected function maxLength(): int
    {
        return 20;
    }
}
```

The base class checks on the server that a required answer is there and how long it is; you never rely on the browser alone.

## 3. Name it

The maker added the type's name. Add the setting's label next to it, in every file it wrote:

```yaml
# translations/admin.en.yaml
yiggle_hive:
    form:
        field:
            type:
                member_card: 'Member card'
app:
    hive:
        member_card:
            help: 'What visitors read below it'
```

```yaml
# translations/admin.nl.yaml
yiggle_hive:
    form:
        field:
            type:
                member_card: 'Ledenkaart'
app:
    hive:
        member_card:
            help: 'Wat bezoekers eronder lezen'
```

## 4. Try it

```bash
bin/adminconsole cache:clear
bin/console debug:hive          # lists "member_card" among the field types
```

Open a form's *Steps & fields* tab: *Add field* shows *Member card* under *Basic*. Add it, set the form *Online* and
fill it in on the website. The answer shows in the inbox, the export and the mails like any other, and a later field
can be shown only when a card is filled in.

## 5. Test it

The generated test was written for the text field you replaced: keep its key and required cases, and test what is
your own instead of the placeholder:

```php
public function testWhatTheEditorWritesIsBelowIt(): void
{
    $options = (new MemberCardFieldTypeHandler())->buildSymfonyOptions(['help' => 'It is on the back of your card.']);

    self::assertSame('It is on the back of your card.', $options['help']);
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
