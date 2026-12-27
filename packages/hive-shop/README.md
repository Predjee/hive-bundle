# yiggle/hive-shop

A shop for Sulu 3 on the catalogue of Yiggle Hive: prices, cart, checkout, delivery, orders and withdrawals.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

## Install

```bash
composer require yiggle/hive-shop
bin/console yiggle:hive:install
```

It switches the part on, which is `yiggle_hive.shop.enabled: true` in `config/packages/yiggle_hive.yaml`. Then follow the [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md).

1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.

## What comes along

Composer gets [`yiggle/hive-core`](https://github.com/Predjee/hive-core), [`yiggle/hive-catalog`](https://github.com/Predjee/hive-catalog), [`yiggle/hive-forms`](https://github.com/Predjee/hive-forms), [`yiggle/hive-commerce`](https://github.com/Predjee/hive-commerce) with it, and nothing else of Hive. `yiggle/hive-bundle` installs every part at once.

## For who builds or runs the site

| Page | What you will know |
|------|--------------------|
| [Selling products](https://github.com/Predjee/hive-bundle/blob/main/docs/user/shop.md) | How a product gets a price, what visitors see, and how the cart behaves. |
| [Selling by the rules](https://github.com/Predjee/hive-bundle/blob/main/docs/user/selling-rules.md) | What Hive takes care of, what only you can fill in, and how to show each country its own texts. |

## For developers

| Page | What you will know |
|------|--------------------|
| [Shipping services](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/shipping-services.md) | How Hive asks for a label, how customers choose a pick-up point, and how you tell what happens to a parcel. |
| [Connecting another shop or stock](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/another-shop.md) | The one class each of them needs, and who answers when several do. |

## License

MIT, see [LICENSE](LICENSE).
