# Stimulus controllers

> **Who is this for:** developers who add browser behaviour to the form or replace one of the bundle's controllers.
> **What you will know:** which controllers the bundle ships, how to add your own to the form, and how to switch one off or replace it.

The bundle ships its controllers as a Symfony UX package (`@yiggle/hive-bundle`) for AssetMapper, with no
build step ([ADR 013](../../adr/013-frontend-assets-per-context.md)). `bin/console yiggle:hive:install` adds them to your
`assets/controllers.json`.

| Controller | Identifier | Loaded | Does |
|------------|------------|--------|------|
| `condition` | `yiggle--hive-bundle--condition` | eager | Shows and hides fields, steps and options as answers change. |
| `field-validation` | `yiggle--hive-bundle--field-validation` | eager | Validates a field while the visitor types and when it loses focus, and shows the errors in `.hive-errors`. |
| `frame-exit` | `yiggle--hive-bundle--frame-exit` | lazy | Takes the whole page to another site, such as the payment provider, when the form inside its Turbo frame finishes there; only http and https addresses. |
| `receipt-trigger` | `yiggle--hive-bundle--receipt-trigger` | eager | Refreshes the receipt when a priced answer changes. Commerce only. |
| `repeatable` | `hive-repeatable` | eager | Adds and removes rows of a repeatable group. |
| `count` | `yiggle--hive-bundle--count` | lazy | Buttons beside a number, where people say how many of each ticket they want. |
| `calendar` | `yiggle--hive-bundle--calendar` | lazy | Shows a calendar one month at a time, and the times of the day somebody opens. |
| `row-list` | `yiggle--hive-bundle--row-list` | lazy | Fills the rows of a repeatable group with a list somebody pastes from a spreadsheet, or a CSV file. The file stays in the browser. |
| `step-focus` | `yiggle--hive-bundle--step-focus` | eager | After a step change moves focus to the step heading, or to the error summary after a failed validation, and announces "Step x of y: title". |
| `calculation` | `yiggle--hive-bundle--calculation` | lazy | Works a *Calculation* out while the visitor types; the server does it again. |
| `color` | `yiggle--hive-bundle--color` | lazy | The colour picker of the browser beside the code of a colour. |
| `signature` | `yiggle--hive-bundle--signature` | lazy | A pad to draw or type a signature on, instead of the file input. |
| `captcha` | `yiggle--hive-bundle--captcha` | lazy | Loads and renders the Turnstile widget. |
| `catalog-search` | `yiggle--hive-bundle--catalog-search` | lazy | Submits the catalogue's search field and filters into the list's Turbo frame as the visitor types or ticks, keeps focus on the control used and reads out the new count. Catalogue only. |
| `catalog-finder` | `yiggle--hive-bundle--catalog-finder` | lazy | Asks the next question of a [finder](finder.md) at once and remembers in the browser what the visitor has. Catalogue only. |
| `catalog-fit` | `yiggle--hive-bundle--catalog-fit` | lazy | Narrows a category to what fits what the visitor has. Catalogue only. |
| `catalog-range` | `yiggle--hive-bundle--catalog-range` | lazy | Two handles to slide over the *From* and *To* boxes of a number filter. Catalogue only. |
| `cart-fit` | `yiggle--hive-bundle--cart-fit` | lazy | Says in the cart that a product does not fit what the visitor chose. Shop and catalogue. |
| `own-price` | `yiggle--hive-bundle--own-price` | lazy | Asks what this visitor pays where [prices are agreed](../../user/shop.md#prices-for-a-group-or-for-more-at-once) with a group, so pages can be cached for everybody. Shop only. |
| `own-texts` | `yiggle--hive-bundle--own-texts` | lazy | One field for each unit of a product the customer [writes a text for](../../user/shop.md). Shop only. |
| `cart` | `yiggle--hive-bundle--cart` | lazy | Sends a changed number in the cart at once and keeps the visitor's place when the cart is drawn again. Shop only. |
| `cart-count` | `yiggle--hive-bundle--cart-count` | lazy | Shows how many units are in the cart in the link from `hive_cart_link()`, read from the cookie `hive_cart_units`. Shop only. |

`hive_form_attributes()` puts `field-validation` and `condition` on the form's `<form>`, and `receipt-trigger` when the form
shows what it costs; the others sit on their own elements.

Before 0.6 the package was `@yiggle/form-wizard-bundle` and the identifiers started with `yiggle--form-wizard-bundle--`.
They are no longer registered: rename the key in `assets/controllers.json` and the identifiers in your
own markup ([UPGRADE.md](../../../UPGRADE.md#05-to-06-renamed-names)).

## Add your own controller

Pass your controller to `hive_form_attributes()` in an overridden layout; it is appended to the bundle's:

```twig
{# templates/bundles/YiggleHiveBundle/submission/flow/variants/card.html.twig #}
{{ form_start(form, { attr: hive_form_attributes(formId, { 'data-controller': 'form-analytics' }, hive_shows_receipt(hiveForm)) }) }}
```

```js
// assets/controllers/form_analytics_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    connect() {
        this.element.addEventListener('submit', () => {
            window.dataLayer?.push({ event: 'step', form: this.element.id });
        });
    }
}
```

The form renders inside a Turbo frame and replaces the form on every step. Do your work in `connect()` and clean
up in `disconnect()`; never rely on `DOMContentLoaded`.

## Switch off or replace a bundle controller

Set `enabled` to `false` in your `assets/controllers.json`:

```json
{
    "controllers": {
        "@yiggle/hive-bundle": {
            "field-validation": {
                "enabled": false,
                "fetch": "eager"
            }
        }
    }
}
```

To replace it, register your own controller under the same identifier in `assets/stimulus_bootstrap.js`:

```js
// assets/stimulus_bootstrap.js
import { startStimulusApp } from '@symfony/stimulus-bundle';
import FieldValidation from './hive/field_validation_controller.js';

const app = startStimulusApp();
app.register('yiggle--hive-bundle--field-validation', FieldValidation);
```

Keep the markup contract in [Templates and styling](templates.md#javascript-contract-keep-these-when-you-override):
the server-side rules and conditions stay in force whatever the browser does, so a replaced controller changes
only what the visitor sees before posting.
