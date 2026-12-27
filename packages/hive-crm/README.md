# yiggle/hive-crm

Who sent and bought what, on the contacts of Sulu, with groups, notes and consent for mailings.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

## Install

```bash
composer require yiggle/hive-crm
bin/console yiggle:hive:install
```

It switches the part on, which is `yiggle_hive.crm.enabled: true` in `config/packages/yiggle_hive.yaml`. Then follow the [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md).

1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.

## What comes along

Composer gets [`yiggle/hive-core`](https://github.com/Predjee/hive-core), [`yiggle/hive-forms`](https://github.com/Predjee/hive-forms) with it, and nothing else of Hive. `yiggle/hive-bundle` installs every part at once.

## For who builds or runs the site

| Page | What you will know |
|------|--------------------|
| [Contacts](https://github.com/Predjee/hive-bundle/blob/main/docs/user/contacts.md) | Where to see everything a person sent and bought, how contacts are made, and what happens to the data. |

## For developers

| Page | What you will know |
|------|--------------------|
| [Contacts in another CRM](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/people-elsewhere.md) | The class that takes, and what the bundle asks of it. |

## License

MIT, see [LICENSE](LICENSE).
