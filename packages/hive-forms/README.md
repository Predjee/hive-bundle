# yiggle/hive-forms

Multi-step forms for Sulu 3 with a visual builder, conditions, submissions, mails and webhooks.

> **This repository is a copy**, made at every change. The code, the documentation, the issues and the pull requests are in [Predjee/hive-bundle](https://github.com/Predjee/hive-bundle).

## Install

```bash
composer require yiggle/hive-forms
bin/console yiggle:hive:install
```

Forms are on as soon as they are installed. Then follow the [installation guide](https://github.com/Predjee/hive-bundle/blob/main/docs/user/installation.md).

1.0 is in development on `main`. Until its first release, Composer needs `:1.0.x-dev` behind the name.

## What comes along

Composer gets [`yiggle/hive-core`](https://github.com/Predjee/hive-core) with it, and nothing else of Hive. `yiggle/hive-bundle` installs every part at once.

## For who builds or runs the site

| Page | What you will know |
|------|--------------------|
| [Building forms](https://github.com/Predjee/hive-bundle/blob/main/docs/user/building-forms.md) | How to set up steps, fields, conditions, mails, places and webhooks, and how a visitor moves through the form. Prices and payments are in [Payments](payments.md). |
| [Form overview](https://github.com/Predjee/hive-bundle/blob/main/docs/user/form-overview.md) | What the *Overview* tab shows and what each warning asks you to do. |
| [Submissions](https://github.com/Predjee/hive-bundle/blob/main/docs/user/submissions.md) | How to find, read and export submissions in the inbox, and how retention removes them. |
| [Permissions per form](https://github.com/Predjee/hive-bundle/blob/main/docs/user/form-permissions.md) | How to limit a form, and everything that belongs to it, to the roles of one team. |
| [Integrations](https://github.com/Predjee/hive-bundle/blob/main/docs/user/integrations.md) | How to set up a connection, check that it works, change its secret, and what the receiving system gets. |

## For developers

| Page | What you will know |
|------|--------------------|
| [Field types](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/field-types.md) | How to write, register, translate and test a field type handler. |
| [Form examples](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/form-examples.md) | How to offer an example under *Forms > Add*, and what editors can do with it. |
| [Form kinds](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/form-kinds.md) | What a form kind decides, how to register one and what the bundle enforces. |
| [Option sources](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/option-sources.md) | How to offer those choices in a form, what the bundle checks and what editors see. |
| [Around a form](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/around-a-form.md) |  |
| [Beside a submission](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/submission-sections.md) | How to show it in the admin with buttons, add to the history, and fill in answers for a visitor. |
| [Mails](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/mails.md) | How to register lifecycle mail types, offer variables and files of your own, add mail templates and change one part of a mail. |
| [Webhook keys and export columns](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/webhook-and-export-data.md) | How to add keys to the webhook payload and columns to the submission export. |
| [Availability and reservations](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/availability.md) | How the bundle counts and holds places, and how to plug in stock kept elsewhere. |
| [Completion gates](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/completion-gates.md) | How the gate decides, how Commerce uses it, and how to replace or decorate it. |
| [Captcha](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/captcha.md) | How to write a verifier, render its widget and make the bundle use it. |
| [Personal data](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/personal-data.md) | How to add a section to the personal-data overview and export. |
| [Own data on forms and submissions](https://github.com/Predjee/hive-bundle/blob/main/docs/developer/extending/own-data.md) | Where to keep own data next to a form or submission, how to add admin fields and list columns. |

## License

MIT, see [LICENSE](LICENSE).
