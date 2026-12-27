# yiggle/hive-core

What every part of Yiggle Hive for Sulu 3 stands on: the house style, the admin, the queue, checks and the installer.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

## Install

```bash
composer require yiggle/hive-core
bin/console yiggle:hive:install
```

It asks what your site will use, gets the other packages for it and connects them. Then follow the [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md).

1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.

## What comes along

Nothing: every other package of Hive stands on this one. `yiggle/hive-bundle` installs all of them at once.

## For who builds or runs the site

| Page | What you will know |
|------|--------------------|
| [Installation](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md) | How to go from `composer require` to a working first form, including the Messenger worker and scheduled commands. |
| [Configuration](https://github.com/Predjee/hive-bundle/blob/main/docs/user/configuration.md) | What every option does, its default, and when to change it. |
| [Styling](https://github.com/Predjee/hive-bundle/blob/main/docs/user/styling.md) | Which colours and sizes you can change, how your CSS wins over the bundle's, and what stays stable when you upgrade. |
| [Operating](https://github.com/Predjee/hive-bundle/blob/main/docs/user/operating.md) | What to monitor, how to handle failed messages and spam, and how to fix common problems. |
| [Upgrading](https://github.com/Predjee/hive-bundle/blob/main/docs/user/upgrading.md) | Where the upgrade steps are and how to apply them safely. |

## For developers

| Page | What you will know |
|------|--------------------|
| [Extending the bundle](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/README.md) | Which extension points exist, which `@api` types each uses and how it is registered. |
| [Templates and styling](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/templates.md) | The class map of the forms and the catalogue, which templates and blocks to override, the Twig functions, and the markup the JavaScript relies on. |
| [Stimulus controllers](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/stimulus.md) | Which controllers the bundle ships, how to add your own to the form, and how to switch one off or replace it. |
| [Brand](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/brand.md) | Where the brand comes from, in which order, and how to add a source of your own. |
| [Events](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/events.md) | Which events the bundle dispatches, what they carry and how to listen safely. |
| [Figures and messages on *Processing*](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/processing.md) | How to add a figure, a row and the name of a failed message to *Settings > Processing*. |
| [Rules of a market](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/market-rules.md) | How `yiggle:hive:check` learns what the law there asks. |
| [Moving to another PIM or shop](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/switching.md) | The steps for each block, what stays, and how to go back. |
| [Bulk operations](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/bulk-operations.md) | How to write and register a bulk operation, and what the catalogue does around it. |

## License

MIT, see [LICENSE](LICENSE).
