# ADR 065: One cart port that fits the large shops, each in a package of its own

## Status

Proposed (2026-12-25), to be built before 1.0. Goes one step further than
[ADR 064](064-ask-hive-first-then-what-is-connected.md), which stays: Hive first, one seller per product.

## Context

- With a connected shop, a visitor now leaves the site at *Order*. Sites want the cart in their own look as well.
- One shop as the example gives an interface that fits one shop. So the documentation of the large ones was compared first:

  | Shop | Cart known by | Going to its checkout |
  |------|---------------|-----------------------|
  | [Shopify](https://shopify.dev/docs/storefronts/headless/building-with-the-storefront-api/cart/manage) | Cart id with a secret key | `checkoutUrl` in every cart |
  | [BigCommerce](https://docs.bigcommerce.com/developer/docs/storefront/headless/cart-and-checkout/carts) | Cart id | An address to ask for, [good for one visit](https://docs.bigcommerce.com/developer/api-reference/rest/admin/management/carts/redirects/create-cart-redirect-url) |
  | [WooCommerce](https://developer.woocommerce.com/docs/apis/store-api/cart-tokens/) | `Cart-Token` header | No address documented; needs a piece in the shop |
  | [Magento / Adobe Commerce](https://developer.adobe.com/commerce/webapi/graphql/tutorials/checkout/create-cart) | Cart id | No address found; needs a piece in the shop |
  | [Shopware](https://hub.shopware.com/learn/unit/using-the-store-api.md) | `sw-context-token` header | No address found, and passing the token along [is reported not to work](https://forum.shopware.com/t/warenkorb-ueber-context-token-aus-externer-quelle-uebernehmen/106739); needs a piece in the shop |
  | [Sylius](https://docs.sylius.com/getting-started-with-sylius/using-api) | `tokenValue` | No address found; needs a piece in the shop |

- They agree on the cart: a key only the visitor holds, lines with a product and a number, and every change answers with the cart or
  with what is wrong. They differ in how a visitor gets from that cart to their checkout.
- The large PIMs and CRMs agree in the same way. Akeneo and Pimcore list products by when they changed. Salesforce
  ([external id](https://developer.salesforce.com/docs/atlas.en-us.api_rest.meta/api_rest/resources_sobject_upsert_patch.htm)),
  Dynamics 365 ([alternate keys](https://learn.microsoft.com/en-us/powerapps/developer/data-platform/data-synchronization)) and HubSpot
  update a contact by a key of our own.

## Decision

1. **The port holds what they share:** read a cart, change the number of an item, and give an address to check out at. The key of
   the cart is opaque: the bridge makes it, Hive keeps it in the visitor's cookie and shows it to nobody.
2. **Every change answers with the whole cart as that shop sees it:** lines, amounts, and messages per line. Hive shows it and
   calculates nothing.
3. **The checkout address is asked for at the click,** as it may work once or for a short time.
4. **A bridge that cannot give that address says so,** and the visitor orders with the button of today. A bridge may bring a small
   module for the other side.
5. **Checkout, payment and orders stay outside the port.** They differ in every shop, and an amount is worked out in one place.
6. **Each bridge is a package:** `yiggle/hive-woocommerce`, `yiggle/hive-shopify` and so on, on `@api` types only.
7. **The port is frozen after two bridges of different kinds work:** Shopify, which gives an address, and WooCommerce, which does
   not. They are also the two most used in the Netherlands according to several counts.
8. **What bridges need moves to a small contracts package** once the first bridge is outside this repository.

## Consequences

### Positive

- One cart page, whichever shop is behind it.
- What is promised about a shop has been tried with that shop.

### Negative

- A shop without a checkout address needs a module installed there, which not every owner can do.
- Every bridge is a promise to follow that shop's API versions. So there are few, and others can write theirs.

## Alternatives considered

- **Bridges for every large shop at once.** Six packages to keep working before anybody uses one.
- **Checkout through the port as well.** See [ADR 062](062-move-between-blocks-in-steps.md).
- **An outside service that speaks to all shops.** Costs per order, and customer data goes past one more party.

## Affected contexts

`Catalog` (the port), `Shop` (the cart page).

## Enforcement

One set of tests every bridge runs: an empty cart, a change, an item that is gone, a price that changed, no answer.
