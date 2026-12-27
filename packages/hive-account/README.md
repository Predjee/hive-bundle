# yiggle/hive-account

An account for the customers of a Sulu 3 site: their orders, what they sent and their details.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

## Install

```bash
composer require yiggle/hive-account
bin/console yiggle:hive:install
```

It switches the part on, which is `yiggle_hive.account.enabled: true` in `config/packages/yiggle_hive.yaml`. Then follow the [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md).

1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.

## What comes along

Composer gets [`yiggle/hive-core`](https://github.com/Predjee/hive-core), [`yiggle/hive-forms`](https://github.com/Predjee/hive-forms), [`yiggle/hive-crm`](https://github.com/Predjee/hive-crm) with it, and nothing else of Hive. `yiggle/hive-bundle` installs every part at once.

## For who builds or runs the site

| Page | What you will know |
|------|--------------------|
| [Customer account](https://github.com/Predjee/hive-bundle/blob/main/docs/user/account.md) | How customers log in, what they see, and how to show content to some customers only. |

## For developers

| Page | What you will know |
|------|--------------------|
| [The customer account](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/account.md) | How to make the account look like your site, add a section, use another login, and know in your own code who is looking. |

## License

MIT, see [LICENSE](LICENSE).
