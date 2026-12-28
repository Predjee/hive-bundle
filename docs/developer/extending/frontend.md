# Frontend

> **Who is this for:** frontend developers who fit Hive into a site, change what visitors see or add something of their own.
> **What you will know:** what the browser gets from Hive, which page tells you how to change each part, and how to add a widget and a script without copying a template.

Hive renders its pages on the server with Twig. Turbo replaces parts of a page, Stimulus adds behaviour, and there is
no build step. Ordering and filling in forms [also work without JavaScript](#without-javascript), so a script of yours only has
to add to that.

## What do you want to change?

| You want to | Use | Read |
|---|---|---|
| Change colours, corners and fonts | The house style in the admin, or `--hive-*` in your CSS | [Styling](../../user/styling.md) |
| Take the house style from somewhere else | A brand provider | [Brand](brand.md) |
| Use Tailwind, Bootstrap or your own classes | `theme.classes` | [Templates and styling](templates.md) |
| Put the pages of Hive in your own layout | `theme.page_template` | [Configuration](../../user/configuration.md#look-of-the-form) |
| Change the HTML in one place | `bin/console yiggle:hive:template` | [Templates and blocks](templates.md#templates-and-blocks) |
| Show something extra with a product | A section of your own | [Below](#add-a-widget-to-the-product-page) |
| Put the cart, the account or a wish list in your header | `hive_cart_link()`, `hive_account_link()`, `hive_wish_list_link()` | [Templates and blocks](templates.md#templates-and-blocks) |
| Add, replace or switch off browser behaviour | A Stimulus controller | [Stimulus controllers](stimulus.md) |
| Know when something was put in the cart | An event of Turbo | [Below](#follow-what-a-visitor-does) |
| Build a page of your own with the products | The Twig functions, or the interfaces for reading | [Twig functions](templates.md#twig-functions) |
| Change a screen of the admin | The parts the admin screens are built from | [Admin screens](../admin-ui.md) |

## Add a widget to the product page

As an example: reviews from another service. A class gives the HTML, a template holds it and a controller fills it.
Nothing of Hive is copied, so there is nothing to compare after an update.

```php
// src/Product/ReviewWidget.php
namespace App\Product;

use Twig\Environment;
use Yiggle\Hive\Catalog\Application\View\ProductSectionInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;

final readonly class ReviewWidget implements ProductSectionInterface
{
    public function __construct(
        private Environment $twig,
    ) {
    }

    public function section(ProductView $product): string
    {
        return $this->twig->render('product/review_widget.html.twig', [
            'product' => $product,
        ]);
    }

    public function facts(ProductView $product): array
    {
        return [];
    }
}
```

```twig
{# templates/product/review_widget.html.twig #}
<section data-controller="review-widget" data-review-widget-product-value="{{ product.id }}"></section>
```

```js
// assets/controllers/review_widget_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = { product: String };

    connect() {
        this.element.textContent = `Reviews of ${this.productValue}`;
    }

    disconnect() {
        this.element.textContent = '';
    }
}
```

Symfony finds the class and the controller by themselves. `facts()` adds to what search engines read of the product,
such as `aggregateRating`. To show something on the cards of a list or beside the price, implement
`ProductDisplayInterface` instead.

When your reviews replace those of Hive, switch [`shop.reviews`](../../user/configuration.md) off.

## Follow what a visitor does

Forms and links that change a part of a page name the Turbo frame that gets the answer. Listen for the events of Turbo
on an element around them and look at that name. This tells an analytics tool what was put in the cart:

```js
// assets/controllers/shop_analytics_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    connect() {
        this.element.addEventListener('turbo:submit-end', this.sent);
    }

    disconnect() {
        this.element.removeEventListener('turbo:submit-end', this.sent);
    }

    sent = ({ target, detail }) => {
        if (detail.success && target.dataset.turboFrame === 'hive-cart-added') {
            window.dataLayer?.push({ event: 'add_to_cart', product: new FormData(target).get('product') });
        }
    };
}
```

Put it on the `<body>` of your layout: `<body data-controller="shop-analytics">`. `detail.success` says that the shop
answered, not that there was enough in stock. For what really was ordered or paid, listen on the server:
[Events](events.md).

| Frame | Holds |
|---|---|
| `hive-frame-{form id}` | A form, one step at a time |
| `hive-catalog-listing` | A list of products beside its filters |
| `hive-catalog-product` | A product, drawn again when the visitor chooses a variant |
| `hive-finder-{code}` | The questions of a [finder](finder.md) |
| `hive-cart` | The cart |
| `hive-cart-added` | What came of *Add to cart* |
| `hive-wish-added` | What came of *Keep on my wish list* |
| `hive-stock-alert` | What came of *Mail me when it is back* |
| `hive-account-{part}` | A part of the account on a page of your own |

## Without JavaScript

A script can be blocked, or fail to load on a bad connection. A visitor can then still search, filter, fill the cart, order, pay and
send any form. Only this differs:

| Part | Without JavaScript |
|---|---|
| A question that follows an answer | One that has to be answered appears after *Next*, with a message. One that may stay empty is there from the start |
| Rows in a group | *Add* and *Remove* send the step, which comes back with a row more or less and everything that was filled in |
| Totals, errors, filters | Follow after the button instead of at once |
| A signature | A file to upload |
| The number in the link to the cart, parts of the account on a page of your own | Not shown; the cart and the account themselves work |
| A captcha | Needs JavaScript. Switch it on only when the other checks against spam are not enough |

That an optional question is there from the start relies on `hive.css`. A site without that stylesheet copies the rule for `scripting: none` from it.

## How the stylesheet is built

A site loads one file, `hive.css`: about 12 kB compressed for the forms, the catalogue, the shop and the account together. Its
source has one file per component, such as `shop/cart-line.css` or `forms/choices.css`. Looking for what styles an element? Search
for its class in [`assets/css`](https://github.com/Predjee/hive-bundle/tree/main/assets/css). Class names say what
something is: `hive-cart__line` is a part of `hive-cart`, and `is-unavailable` a state of it.

## Four things to keep to

- **Pages of the catalogue are cached for everybody.** Never put something of one visitor in a section, a card or an
  override of them. Fetch it in the browser, as the number in `hive_cart_link()` does.
- **No inline scripts, styles or `on…` handlers.** The templates work under a strict Content Security Policy. A widget
  of another service also needs its address in your policy, and often the visitor's consent first.
- **Work in `connect()` and clean up in `disconnect()`.** Turbo draws parts again without loading the page, so
  `DOMContentLoaded` comes only once.
- **Keep the ids, `data-*` attributes and labels** when you override a template. The
  [JavaScript contract](templates.md#javascript-contract-keep-these-when-you-override) lists what the scripts and screen
  readers rely on.

After a change run `bin/console yiggle:hive:check`: it warns when an original changed below an override of yours, or
when your site does not start Stimulus.
