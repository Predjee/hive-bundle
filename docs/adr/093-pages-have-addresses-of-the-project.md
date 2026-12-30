# ADR 093: The pages of Hive have the addresses a project gives them

## Status

Accepted (2026-12-28).

## Context

The cart, the checkout and the account were at `/_hive/nl/cart`, whatever the site around them was called. Such an address belongs to no page tree, repeats the language after a domain that says it already, and
cannot be read out to a customer. Every route came from one loader already, and links in mails were made from the same routes in a worker without a website.

## Decision

1. **One place says it**: `yiggle_hive.pages`, by what comes after `/_hive/<language>/`, per language; `yiggle_hive.webspace_pages` differs for one webspace. A page nobody named, or two pages at one
   address, is refused when the routes are built.
2. **The loader adds routes, and changes none.** `hive_shop_cart` stays where it was and `hive_shop_cart.nl` comes beside it, the way Symfony itself names the route of a language. So `path('hive_shop_cart')`,
   controllers and the host's own code find the new address without a change, and every link that was ever signed or mailed keeps working.
3. **What comes first in an address is Sulu's.** The prefix of a language is read from the webspaces. A domain per language gets none.
4. **Only what a visitor sees moves**: routes that answer GET. Actions, webhooks and frames stay under `/_hive`, where rate limits and firewalls know them.
5. **Webspaces that differ share one route with a condition.** The request says which website it is, so an address of one website is free for a page in Sulu on the other. The same information makes the links on
   the page.
6. **A link without a website uses `/_hive`** when the websites differ. A worker that mails cannot know who opens it where; the address under `/_hive` opens on all of them. Where all webspaces agree, mails have
   the new address.
7. **A page an editor made at the same address loses**, so `yiggle:hive:check` looks for it and names both.

```mermaid
flowchart LR
    Config["yiggle_hive.pages"] --> Addresses["PageAddresses"]
    Webspaces["Webspaces of Sulu"] --> Addresses
    Addresses --> Loader["HiveRouteLoader"]
    Loader --> Match["Which page is this?"]
    Loader --> Links["path() in templates"]
    Loader --> Mails["WebsitePaths, in mails"]
```

## Pages an editor manages

Whether the cart or the account should be a page in Sulu's tree was weighed too.

| | Address in configuration | A page type in Sulu | Parts on any page |
|---|---|---|---|
| Who decides | The developer, once | An editor | An editor, on a page a developer made |
| Can it break | No | A cart that is unpublished, moved or missing in a language stops the shop | No: the page of Hive stays |
| Cost | This decision | A page template, a rule for one per webspace, links that follow it, and the HTTP cache per page | There already: `hive_form()`, `hive_account_part()` and the cart in Twig |

For 1.0 the address is configuration, and an editor who wants texts around it uses the parts. A page type can be added later without changing this: it would be one more source of `PageAddresses`.

## Consequences

*Positive.* No controller, no template and no listener of a project changes. Nothing is written in two places.

*Negative.* The parts of the account, such as `/mijn-account/orders`, keep their English word. The two addresses of a page both answer; none of them is meant for search engines, except the product search, which
a site links to at one address.

## Alternatives considered

- **Sulu's `portal` route type.** Rejected: it puts `{prefix}` before every route, webhooks too, and a worker has no prefix to fill in.
- **Redirecting the old addresses.** Rejected: a signature covers the address, so a redirect breaks it or signs again what somebody else sent.
- **Slugs in the database.** Rejected for now: routes are compiled, and an address changes once in the life of a site.

## Affected contexts

`Shared`, and every context with a page for visitors.

## Enforcement

- `tests/Functional/Shop/PageAddressesFunctionalTest.php` and `tests/Unit/Shared/Infrastructure/Symfony/PageRoutesTest.php`: both addresses, per language and webspace.
- `tests/Unit/Shared/AddressesVisitorsSeeTest.php`: a page a visitor sees can have an address of the site.
- `tests/Unit/Shared/Infrastructure/Sulu/PageAddressCheckTest.php`: a page of an editor at the same address is named.
