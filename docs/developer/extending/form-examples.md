# Form examples

> **Who is this for:** developers whose editors keep making the same kind of form.
> **What you will know:** how to offer an example under *Forms > Add*, and what editors can do with it.

| `@api` type | Role |
|-------------|------|
| `Form\Application\Template\FormTemplateInterface` | One example (autoconfigured). |
| `Form\Application\Template\FormTemplateSourceInterface` | Examples made for one thing of yours, such as the tickets of an event. They are in no list: your own screen posts `{title, template}` to `/admin/api/hive/forms` with the key, and the form starts with its questions (autoconfigured). |
| `Form\Application\Kind\StarterField` | A question it places: step, name, type, label and settings. |
| `Form\Application\Kind\StarterPlacement` | Whether it is required, and its width in twelfths. |

An example only places questions in a new form. From then on the form is the editor's: nothing links it to the example,
so changing the example later changes no form.

```php
// src/HiveForm/MembershipExample.php
<?php

declare(strict_types=1);

namespace App\HiveForm;

use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Kind\StarterPlacement;
use Yiggle\Hive\Form\Application\Template\FormTemplateInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;

final readonly class MembershipExample implements FormTemplateInterface
{
    public function key(): string
    {
        return 'app.membership';
    }

    public function position(): int
    {
        return 150;
    }

    public function label(): string
    {
        return 'app.membership.label';
    }

    public function description(): string
    {
        return 'app.membership.description';
    }

    public function icon(): ?string
    {
        return null;
    }

    public function steps(): array
    {
        return [
            'you' => 'About you',
        ];
    }

    public function fields(): array
    {
        return [
            new StarterField('you', 'first_name', CoreFieldType::TEXT, 'First name', new StarterPlacement(true, 6), [
                'role' => FieldRole::FirstName->value,
            ]),
            new StarterField('you', 'last_name', CoreFieldType::TEXT, 'Last name', new StarterPlacement(true, 6), [
                'role' => FieldRole::LastName->value,
            ]),
            new StarterField('you', 'email', CoreFieldType::EMAIL, 'Email address', new StarterPlacement(true)),
        ];
    }
}
```

`label()` and `description()` are translation keys in the domain `admin`. Titles of steps and labels of fields are text, or
keys in the domain `yiggle_hive`, translated once into the language of the form. The first email field gets the
confirmation mail. Try the example by making a form with it: a field type that does not exist only shows then.

A kind of form that always needs certain steps is a [form kind](form-kinds.md) instead.
