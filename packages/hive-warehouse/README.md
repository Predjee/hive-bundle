# yiggle/hive-warehouse

A warehouse for Sulu 3: what lies on which shelf, what came in, moved and went out.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

## Install

```bash
composer require yiggle/hive-warehouse
bin/console yiggle:hive:install
```

It switches the part on, which is `yiggle_hive.warehouse.enabled: true` in `config/packages/yiggle_hive.yaml`. Then follow the [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md).

1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.

## What comes along

Composer gets [`yiggle/hive-core`](https://github.com/Predjee/hive-core), [`yiggle/hive-catalog`](https://github.com/Predjee/hive-catalog) with it, and nothing else of Hive. `yiggle/hive-bundle` installs every part at once.

## For who builds or runs the site

| Page | What you will know |
|------|--------------------|
| [Warehouse](https://github.com/Predjee/hive-bundle/blob/main/docs/user/warehouse.md) | How to name your places, put goods away, move and count them, and what the shop and order picking do with it. |

## License

MIT, see [LICENSE](LICENSE).
