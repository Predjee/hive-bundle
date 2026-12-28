# WooCommerce for Yiggle Hive

Sell on your Sulu site with [Yiggle Hive](https://github.com/Predjee/hive-bundle) while WooCommerce keeps the books. Visitors never leave your
site: cart, checkout, payment, mails and invoice are Hive's.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

| | |
|---|---|
| Orders | Go to WooCommerce once they are paid, or placed to be paid later. Cancelled and refunded follow. |
| Stock | WooCommerce counts, Hive follows every ten minutes and at once with a webhook. |
| Prices | Off by default. Turn it on when WooCommerce sets them. |
| Sent | *Completed* in WooCommerce is *Sent* in Hive, and the customer gets Hive's mail. |

Products belong together by their SKU: the article number in Hive.

**Only want to pick?** Customers can also keep ordering in WooCommerce while your warehouse uses Hive's
[order picking](https://github.com/Predjee/hive-bundle/blob/main/docs/user/picking.md), without a shop in Hive:

```yaml
# config/packages/hive_woocommerce.yaml
hive_woocommerce:
    url: '%env(WOOCOMMERCE_URL)%'
    key: '%env(WOOCOMMERCE_KEY)%'
    secret: '%env(WOOCOMMERCE_SECRET)%'
    orders: false
    stock: false
    picking: true
```

Orders on *Processing* are what waits. Once its box is packed an order is *Completed*, so WooCommerce mails the customer; a tracking link goes along as a
note. It takes no part of an order. This way needs no webhooks, routes or messenger.

## Install

```bash
composer require "yiggle/hive-woocommerce:^1.0@dev"
```

1. In WooCommerce, add a key with *Read/Write* under *Settings > Advanced > REST API*.
2. Configure it. Keep the secrets in `.env.local` or your secrets vault:

```yaml
# config/packages/hive_woocommerce.yaml
hive_woocommerce:
    url: '%env(WOOCOMMERCE_URL)%'           # https://shop.example.com
    key: '%env(WOOCOMMERCE_KEY)%'
    secret: '%env(WOOCOMMERCE_SECRET)%'
    webhook_secret: '%env(WOOCOMMERCE_WEBHOOK_SECRET)%'
    prices: false
```

```yaml
# config/routes/hive_woocommerce.yaml
hive_woocommerce:
    resource: '@HiveWooCommerceBundle/config/routes.php'
```

```yaml
# config/packages/messenger.yaml, under framework.messenger.routing
'Yiggle\HiveWooCommerce\Feed\ReadWooCommerce': async
```

3. In WooCommerce, add two webhooks under *Settings > Advanced > Webhooks*: *Order updated* and *Product updated*, to
   `https://your-site.example/_hive/woocommerce`, with the same secret.
4. Bring in the first numbers with `bin/console hive:woocommerce:read`, and check everything with `bin/console yiggle:hive:check`.

## Set WooCommerce up for it

- **Turn off its mails to customers** (*Settings > Emails*): *Processing order*, *Completed order*, *Order on-hold* and *Refunded order*.
  Otherwise the customer gets two mails about one order.
- **Permalinks** may not be *Plain*, or the API does not answer.
- **Taxes.** With taxes on, WooCommerce works out VAT itself, from the amounts without VAT. Its rates have to be those of Hive. When the totals
  differ, the order is under *To do* in Hive and says so.
- **Prices.** When WooCommerce sets them, both have to mean the same: with or without VAT.

## Good to know

- Delivery and discounts are fee lines in the WooCommerce order.
- A refund you give in Hive is booked in WooCommerce; no money moves there. A refund in WooCommerce does not come to Hive.
- An order for something WooCommerce has no SKU of stays under *To do*, with the SKU. Orders without products, such as a course, do not go there.
- Between two counts WooCommerce itself can sell the last one. See
  [Orders, stock and prices of another system](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/orders-elsewhere.md#stock).
