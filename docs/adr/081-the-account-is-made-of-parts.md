# ADR 081: The account is made of parts a site places

## Status

Accepted (2026-12-26). Builds on [ADR 067](067-a-customer-proves-an-address.md).

## Context

The account was one page with every section below the other. An order could not be opened, and a site that wanted a layout of its own had to override
templates. Two shops with the bundle would look the same where customers come back most. Pages of a Sulu site are cached for everybody, while an
account is personal.

## Decision

- **A section can have a page.** `AccountPageInterface` adds a slug, a title for the menu and a page, also of one thing in it, such as an order. One
  controller serves them all, so a section of a host is no different from ours.
- **Every part can be placed on a page of the site** with `hive_account_part()`. It writes an empty Turbo frame that is the same for everybody; what fills it
  is a request of its own that is never cached.
- **The page of the site knows how to log in.** The part `login` asks for the address, and the link in the mail leads back to that page.
  `ReturnPath` accepts a path on this site only.
- **The shop says what can still be done with an order** in `OrderAftercareInterface`; the account checks whose order it is. *Order again* posts items, not
  an order, so its address gives nothing away.
- No settings screen for the order of the sections: a Sulu page does that better, with texts and pictures between them.

## Consequences

### Positive

- An editor makes the account like any other page, and it stays in the cache.
- A host adds a page without a controller, a route or a check on who is logged in.

### Negative

- Parts on a page need Turbo and JavaScript. The pages under `/_hive/…/account` do not.
- Each part is a request.

## Alternatives considered

- **A screen to switch sections on and order them.** A second, poorer page builder.
- **Sulu's target groups for the parts.** They decide on relevance, not on who may see something.
- **Edge side includes.** They need a cache in front that supports them, and the cookie in its key.

## Affected contexts

`Account`, `Shop` (`Application\Customer`).

## Enforcement

`tests/Functional/Account/AccountFunctionalTest.php` (an order of somebody else is not found, a cached page gets no personal markup),
`tests/Unit/Account/ReturnPathTest.php`.
