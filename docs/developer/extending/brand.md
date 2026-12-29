# Brand

> **Who is this for:** developers who keep a site's house style in code, or give each webspace its own.
> **What you will know:** where the brand comes from, in which order, and how to add a source of your own.

| `@api` type | Role |
|-------------|------|
| `Shared\Domain\Brand\Brand` | The house style: colours by role, typography, corner radii and logo. |
| `Shared\Domain\Brand\BrandOverrides` | What one source sets; everything left out keeps the value before it. |
| `Shared\Domain\Brand\BrandContext` | Where the brand is shown (`BrandChannel`), and for which webspace and form. |
| `Shared\Application\Brand\BrandProviderInterface` | A source of your own, tagged and ordered by priority. |

One brand styles the form, its mails and its invoices. Each source lays its values over the ones before it, a later
one winning:

1. The bundle's defaults, the values of `assets/styles/hive.css`.
2. `yiggle_hive.brand` in the configuration (see [Configuration](../../user/configuration.md#house-style)).
3. The providers, from the lowest tag priority to the highest.
4. The *House style* screen, where an editor changes what they may (permission `yiggle.hive.brand`).
5. The [look](../../user/configuration.md#a-look-for-one-event) an editor chose for the form.
6. The form's own main colour and logo. An invoice belongs to the shop and skips these two.

Every value is checked when it is made: a colour is `#rrggbb`, a radius 0–40 whole pixels, a font file a public
`.woff2` or `.ttf` path. A wrong value in the configuration fails the container build.

## Add a provider

```php
// src/Brand/WebspaceBrandProvider.php
<?php

declare(strict_types=1);

namespace App\Brand;

use Yiggle\Hive\Shared\Application\Brand\BrandProviderInterface;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;

final readonly class WebspaceBrandProvider implements BrandProviderInterface
{
    public function overrides(BrandContext $context): BrandOverrides
    {
        return $context->webspace === 'shop'
            ? new BrandOverrides(colors: ['primary' => BrandColor::fromHex('#0f766e')])
            : BrandOverrides::none();
    }
}
```

The interface is autoconfigured. Give the service `#[AsTaggedItem(priority: 10)]` to run after providers with a
lower priority. What an editor sets on the *House style* screen still wins; take away the screen's permission when the
brand belongs in code only.

## How the form gets it

The form links a small stylesheet from the site's own origin, `/_hive/brand/<form>.css`, scoped to the form's root
element (`data-hive-brand`, with `data-hive-look` for CSS of your own). It holds only the tokens that differ from `hive.css` and the `@font-face` rules of the
fonts in use, so it works under `style-src 'self'` and a form without a brand links nothing. The link carries the
brand's version, so browsers keep the file until the brand changes.

`yiggle:hive:check` reports a configured font file that is missing under `public/`.
