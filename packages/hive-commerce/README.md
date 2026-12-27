# yiggle/hive-commerce

Payments, VAT, discount codes, orders, invoices and refunds for the forms and the shop of Yiggle Hive.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

## Install

```bash
composer require yiggle/hive-commerce
bin/console yiggle:hive:install
```

It switches the part on, which is `yiggle_hive.commerce.enabled: true` in `config/packages/yiggle_hive.yaml`. Then follow the [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md).

1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.

## What comes along

Composer gets [`yiggle/hive-core`](https://github.com/Predjee/hive-core), [`yiggle/hive-forms`](https://github.com/Predjee/hive-forms) with it, and nothing else of Hive. `yiggle/hive-bundle` installs every part at once.

## For who builds or runs the site

| Page | What you will know |
|------|--------------------|
| [Payments](https://github.com/Predjee/hive-bundle/blob/main/docs/user/payments.md) | How prices, payments, VAT and discount codes work on a form. |
| [Refunds](https://github.com/Predjee/hive-bundle/blob/main/docs/user/refunds.md) | How to refund all or part of an order from the inbox, what happens afterwards, and why the button is sometimes missing. |
| [Invoices and credit notes](https://github.com/Predjee/hive-bundle/blob/main/docs/user/invoices.md) | How to turn invoices on, when an invoice and a credit note are made and how they are numbered. |
| [Invoice layout](https://github.com/Predjee/hive-bundle/blob/main/docs/user/invoice-layout.md) | How to give invoices your logo, colour and texts, where each part of the invoice goes, and what happens to invoices you already sent. |
| [Revenue and VAT](https://github.com/Predjee/hive-bundle/blob/main/docs/user/revenue.md) | What you sold in a period, how much VAT is in it, and which orders are behind it. |
| [Tax](https://github.com/Predjee/hive-bundle/blob/main/docs/user/tax.md) | Which tax rules apply to your shop, what each set of rules charges, and where you set it up. |
| [Business settings](https://github.com/Predjee/hive-bundle/blob/main/docs/user/shop-settings.md) | How to enter your business details, tax status, tax rates and invoice numbers, what the setup check on a form's overview tells you, and who is told when something changes. |

## For developers

| Page | What you will know |
|------|--------------------|
| [Payment providers](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/payment-providers.md) | How to write and register a provider, which URLs it must use, and what the bundle guarantees around it. |
| [Payment references](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/payment-references.md) | How to add a payment reference scheme and how the business settings use it. |
| [Order line sources](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/order-line-sources.md) | How to add those lines, what the bundle checks and how they are stored and reserved. |
| [Tax rates and decisions](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/tax.md) | How the bundle decides tax on a sale, where the rates come from, and how to add a tax regime. |
| [Writing a tax regime](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/tax-regime.md) | How to write, register and test a regime, and what to watch with an external service. |
| [E-invoice channels and Peppol access points](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/e-invoice-channels.md) | How a channel and an access point are written and registered, and what the bundle does around them. |
| [Orders, stock and prices of another system](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/orders-elsewhere.md) | How orders go there, how stock, prices and *sent* come back, and what Hive does for you. |

## License

MIT, see [LICENSE](LICENSE).
