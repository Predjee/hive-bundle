# Your own addresses for the pages

The pages of the bundle are at `/_hive/<language>/…` until you give them an address that fits your site:

```yaml
# config/packages/yiggle_hive.yaml
yiggle_hive:
  pages:
    cart: { nl: /winkelwagen, en: /cart }
    checkout: { nl: /afrekenen, en: /checkout }
    account: { nl: /mijn-account, en: /my-account }
    catalog/search: { nl: /producten, en: /products }
    wish-list: /wish-list # the same in every language
```

`bin/console yiggle:hive:install` proposes them all, or adds them with `--addresses`. What stays under `/_hive` is nothing a visitor reads: webhooks, stylesheets, and where a form or the door sends its answers.

The key is what comes after the language: `/_hive/nl/cart` is `cart`. Everything below a page moves along, so `/_hive/nl/account/orders` becomes `/mijn-account/orders`. A key that is no page names the ones there are.

| Page | Key |
|---|---|
| Cart, checkout | `cart`, `checkout` |
| Product search | `catalog/search` |
| Account and wish list | `account`, `wish-list` |
| Announcing a return, one return | `return` |
| Withdrawing from a purchase | `withdraw` |
| Writing a review, downloads | `review`, `downloads` |
| Paying again, an invoice | `pay`, `invoice` |
| Tickets, the door that scans them | `tickets`, `door` |
| Which mails somebody wants | `mail-consent` |
| Going on with a form later | `continue` |

## Languages and webspaces

Write the address without the language. Sulu's part comes before it: with `{host}/{localization}` in your webspace the cart is at `/nl/winkelwagen`, with a domain per language at `/winkelwagen`. A language you do not
name keeps the address under `/_hive`.

One webspace can differ from the others, by its key:

```yaml
yiggle_hive:
  pages:
    cart: { nl: /winkelwagen }
  webspace_pages:
    tea:
      cart: { nl: /theemand }
```

`/theemand` then only exists on that website. On the other one it is free for a page of your own.

## Links

Use the route name, as before: `path('hive_shop_cart', { _locale: app.locale })`. The names did not change, and the link follows the website the visitor is on. Do not write an address in a template.

Links in mails have the new address when it is the same on every webspace. When webspaces differ they stay under `/_hive`, as such a link opens on each of them.

## What stays under /_hive

Webhooks, the frames of forms, and everything a button sends. Keep `/_hive/…` open in your firewall and your HTTP cache. The old addresses of the pages keep working too, so a link in an older mail still opens.

## When a page does not show

- An address here wins from a page in Sulu with the same one. `bin/console yiggle:hive:check` names those.
- `bin/websiteconsole debug:router | grep hive` shows what became of your configuration.
- Clear both caches after a change: `bin/adminconsole cache:clear` and `bin/websiteconsole cache:clear`.

Why it works this way is in [ADR 093](../../adr/093-pages-have-addresses-of-the-project.md).
