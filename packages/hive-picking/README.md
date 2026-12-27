# yiggle/hive-picking

Order picking for Sulu 3: the goods of several orders in one round, of the shop of Yiggle Hive or of another.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

## Install

```bash
composer require yiggle/hive-picking
bin/console yiggle:hive:install
```

It switches the part on, which is `yiggle_hive.picking.enabled: true` in `config/packages/yiggle_hive.yaml`. Then follow the [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md).

1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.

## What comes along

Composer gets [`yiggle/hive-core`](https://github.com/Predjee/hive-core) with it, and nothing else of Hive. `yiggle/hive-bundle` installs every part at once.

## For who builds or runs the site

| Page | What you will know |
|------|--------------------|
| [Picking orders](https://github.com/Predjee/hive-bundle/blob/main/docs/user/picking.md) | How to pick several orders in one round, on a phone, with a scanner or on paper, and how they go out. |

## For developers

| Page | What you will know |
|------|--------------------|
| [Orders to pick from another shop](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/orders-to-pick.md) |  |

## License

MIT, see [LICENSE](LICENSE).
